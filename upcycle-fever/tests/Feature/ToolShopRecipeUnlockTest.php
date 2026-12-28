<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Recipe;
use App\Models\Tool;
use App\Models\User;
use App\Models\UserRecipe;
use App\Services\Ai\GeminiService;
use App\Services\Game\InventoryService;
use App\Services\Game\ServingService;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\ToolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class ToolShopRecipeUnlockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MaterialSeeder::class);
        $this->seed(ToolSeeder::class);
        $this->seed(RecipeSeeder::class);
    }

    public function test_recipes_unlock_schema_and_seeded_advanced_recipes_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('recipes', [
            'is_locked_by_default',
            'unlock_cost',
            'tier',
        ]));

        $this->assertTrue(Schema::hasColumns('user_recipes', [
            'user_id',
            'recipe_id',
            'unlocked_at',
        ]));

        $this->assertSame(5, Recipe::where('is_locked_by_default', false)->count());
        $this->assertSame(3, Recipe::where('is_locked_by_default', true)->count());

        $advancedNames = Recipe::where('is_locked_by_default', true)
            ->orderBy('unlock_cost')
            ->pluck('name')
            ->all();

        $this->assertSame([
            'Tas Tote Denim Patchwork',
            'Rak Organizer Meja Modular',
            'Vas Mozaik Kaca & Aluminium',
        ], $advancedNames);
    }

    public function test_guest_cannot_unlock_recipe(): void
    {
        $adv = Recipe::where('slug', 'tas-tote-denim-patchwork')->firstOrFail();

        $this->postJson(route('api.tool-shop.recipes.unlock'), [
            'recipe_id' => $adv->id,
        ])->assertStatus(401);
    }

    public function test_api_lists_recipes_catalog_with_locked_and_unlocked_statuses(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 160,
        ]);

        $response = $this->actingAs($player)->getJson(route('api.tool-shop.recipes'));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_authenticated', true)
            ->assertJsonPath('player_coins', 160)
            ->assertJsonPath('count', 8)
            ->assertJsonPath('unlocked_count', 5)
            ->assertJsonPath('locked_count', 3);

        $data = collect($response->json('data'));
        $tote = $data->firstWhere('slug', 'tas-tote-denim-patchwork');
        $vase = $data->firstWhere('slug', 'vas-mozaik-kaca-aluminium');

        $this->assertFalse($tote['is_unlocked']);
        $this->assertTrue($tote['can_afford']);
        $this->assertSame(140, $tote['unlock_cost']);

        $this->assertFalse($vase['is_unlocked']);
        $this->assertFalse($vase['can_afford']);
        $this->assertSame(60, $vase['coins_needed']);
    }

    public function test_unlock_recipe_atomically_deducts_coins_and_prevents_duplicates(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 200,
        ]);

        $tote    = Recipe::where('slug', 'tas-tote-denim-patchwork')->firstOrFail();
        $vase    = Recipe::where('slug', 'vas-mozaik-kaca-aluminium')->firstOrFail();
        $starter = Recipe::where('slug', 'pot-gantung-tanaman-hias')->firstOrFail();

        // Koin tidak cukup untuk Vas Mozaik (220 > 200)
        $this->actingAs($player)->postJson(route('api.tool-shop.recipes.unlock'), [
            'recipe_id' => $vase->id,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'INSUFFICIENT_COINS');
        $this->assertSame(200, $player->fresh()->coins);

        // Resep dasar tidak bisa dibeli ulang
        $this->actingAs($player)->postJson(route('api.tool-shop.recipes.unlock'), [
            'recipe_id' => $starter->id,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'ALREADY_UNLOCKED');

        // Berhasil membuka Tas Tote Denim Patchwork (cost 140 -> sisa 60)
        $res = $this->actingAs($player)->postJson(route('api.tool-shop.recipes.unlock'), [
            'recipe_id' => $tote->id,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('coins_spent', 140)
            ->assertJsonPath('player_coins', 60)
            ->assertJsonPath('unlocked_recipe.slug', 'tas-tote-denim-patchwork')
            ->assertJsonPath('recipes_catalog.unlocked_count', 6)
            ->assertJsonPath('recipes_catalog.locked_count', 2)
            ->assertJsonPath('tools_catalog.player_coins', 60);

        $this->assertSame(60, $player->fresh()->coins);
        $this->assertDatabaseHas('user_recipes', [
            'user_id'   => $player->id,
            'recipe_id' => $tote->id,
        ]);

        // Verifikasi relasi Eloquent
        $userRecipe = UserRecipe::where('user_id', $player->id)->where('recipe_id', $tote->id)->firstOrFail();
        $this->assertNotNull($userRecipe->unlocked_at);
        $this->assertTrue($userRecipe->user->is($player));
        $this->assertTrue($userRecipe->recipe->is($tote));
        $this->assertTrue($player->unlockedRecipes->contains($tote));
        $this->assertTrue($tote->users->contains($player));

        // Upaya pembelian ulang ditolak (anti double-spend)
        $this->actingAs($player)->postJson(route('api.tool-shop.recipes.unlock'), [
            'recipe_id' => $tote->id,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'ALREADY_UNLOCKED');
        $this->assertSame(60, $player->fresh()->coins);
    }

    public function test_locked_recipes_never_spawn_and_unlocked_recipe_enters_active_pool_and_crafting(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 250,
        ]);

        $tote     = Recipe::where('slug', 'tas-tote-denim-patchwork')->firstOrFail();
        $scissors = Tool::where('slug', 'gunting-serbaguna')->firstOrFail();
        $kain     = Material::where('slug', 'kain-perca-denim-katun')->firstOrFail();
        $kardus   = Material::where('slug', 'kardus-karton-bekas')->firstOrFail();

        $invService = new InventoryService();
        $invService->addToInventory($player->id, $kain->id, 2);
        $invService->addToInventory($player->id, $kardus->id, 2);

        // 1) Sebelum dibuka: tidak boleh dirakit
        $this->actingAs($player)->postJson(route('api.workbench.craft'), [
            'material_ids' => [$kain->id, $kardus->id],
            'tool_id'      => $scissors->id,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'RECIPE_LOCKED');

        // 2) Sebelum dibuka: generator pesanan tidak boleh menyertakan resep terkunci
        $lockedIds = Recipe::where('is_locked_by_default', true)->pluck('id')->all();
        $servingService = app(ServingService::class);

        $mockGeminiBefore = Mockery::mock(GeminiService::class);
        $mockGeminiBefore->shouldReceive('generateOrder')
            ->times(15)
            ->andReturnUsing(function (int $stage, array $recipes) use ($lockedIds) {
                $ids = array_column($recipes, 'id');
                $this->assertEmpty(array_intersect($ids, $lockedIds));

                return [
                    'customer_name'   => 'Pak Kumis',
                    'customer_avatar' => '👨',
                    'recipe_id'       => $ids[0],
                    'difficulty'      => 'mudah',
                ];
            });
        $this->app->instance(GeminiService::class, $mockGeminiBefore);

        for ($i = 0; $i < 15; $i++) {
            $order = $servingService->spawnCustomer($player->id, $i % 3);
            $this->assertNotContains($order->recipe_id, $lockedIds);
        }

        // 3) Buka Tas Tote Denim Patchwork
        $this->actingAs($player)->postJson(route('api.tool-shop.recipes.unlock'), [
            'recipe_id' => $tote->id,
        ])->assertStatus(200);

        // 4) Setelah dibuka: muncul di /api/recipes (6 resep aktif) & boleh dirakit
        $this->actingAs($player)->getJson(route('api.recipes.index'))
            ->assertStatus(200)
            ->assertJsonPath('count', 6);

        $this->actingAs($player)->postJson(route('api.workbench.craft'), [
            'material_ids' => [$kain->id, $kardus->id],
            'tool_id'      => $scissors->id,
        ])->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('product.id', $tote->id);

        // 5) Generator pesanan kini menyertakan Tas Tote (tetapi masih mengecualikan 2 resep lain yang terkunci)
        $stillLockedIds = Recipe::where('is_locked_by_default', true)
            ->where('id', '!=', $tote->id)
            ->pluck('id')
            ->all();

        $mockGeminiAfter = Mockery::mock(GeminiService::class);
        $mockGeminiAfter->shouldReceive('generateOrder')
            ->once()
            ->andReturnUsing(function (int $stage, array $recipes) use ($tote, $stillLockedIds) {
                $ids = array_column($recipes, 'id');
                $this->assertContains($tote->id, $ids);
                $this->assertEmpty(array_intersect($ids, $stillLockedIds));

                return [
                    'customer_name'   => 'Dosen Eco',
                    'customer_avatar' => '🧑‍🏫',
                    'recipe_id'       => $tote->id,
                    'difficulty'      => 'sulit',
                ];
            });
        $this->app->instance(GeminiService::class, $mockGeminiAfter);

        $newOrder = $servingService->spawnCustomer($player->id, 0);
        $this->assertSame($tote->id, $newOrder->recipe_id);
    }

    public function test_tool_shop_page_renders_recipes_tab_and_unlock_controls(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 150,
        ]);

        $response = $this->actingAs($player)->get(route('tool-shop.index'));

        $response->assertStatus(200)
            ->assertSee('data-testid="shop-tab-recipes"', false)
            ->assertSee('Cetak Biru Resep')
            ->assertSee('data-testid="tool-shop-recipes-grid"', false)
            ->assertSee('Tas Tote Denim Patchwork')
            ->assertSee('Rak Organizer Meja Modular')
            ->assertSee('Vas Mozaik Kaca')
            ->assertSee('Buka Resep')
            ->assertSee(':disabled="!isAuthenticated || !recipe.can_afford || unlockingRecipeId !== null"', false);
    }
}

