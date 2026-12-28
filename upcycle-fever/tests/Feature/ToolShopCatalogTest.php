<?php

namespace Tests\Feature;

use App\Models\Tool;
use App\Models\User;
use App\Models\UserTool;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\ToolSeeder;
use Database\Seeders\UserToolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ToolShopCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MaterialSeeder::class);
        $this->seed(ToolSeeder::class);
        $this->seed(RecipeSeeder::class);
    }

    public function test_tools_and_user_tools_schema_and_seeder_data_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('tools', [
            'name',
            'slug',
            'icon',
            'action_type',
            'description',
            'level_required',
            'coin_cost',
            'max_level',
            'is_shop_item',
            'effect_description',
            'upgrade_tiers',
            'sort_order',
        ]));

        $this->assertTrue(Schema::hasColumns('user_tools', [
            'user_id',
            'tool_id',
            'level',
            'upgraded_at',
        ]));

        $shopTools = Tool::where('is_shop_item', true)->orderBy('sort_order')->pluck('name')->all();
        $this->assertSame([
            'Gunting Cepat',
            'Dispenser Lem Efisien',
            'Kuas Cat Presisi',
        ], $shopTools);

        // Pastikan relasi resep eksisting tetap terhubung ke slug alat semula
        $this->assertNotNull(Tool::where('slug', 'gunting-serbaguna')->first()?->recipes()->first());
    }

    public function test_user_tool_seeder_creates_default_level_one_rows_and_eloquent_relations_work(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 150,
        ]);

        $this->seed(UserToolSeeder::class);

        $this->assertSame(3, $player->userTools()->count());
        $this->assertSame(3, $player->tools()->count());

        $scissors = Tool::where('slug', 'gunting-serbaguna')->firstOrFail();
        $userTool = UserTool::where('user_id', $player->id)->where('tool_id', $scissors->id)->firstOrFail();

        $this->assertSame(1, $userTool->level);
        $this->assertTrue($userTool->user->is($player));
        $this->assertTrue($userTool->tool->is($scissors));
        $this->assertTrue($scissors->users->contains($player));
        $this->assertSame(1, $scissors->users()->where('users.id', $player->id)->first()->pivot->level);
    }

    public function test_api_returns_default_level_one_for_player_without_user_tools_records(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 110,
        ]);

        // Sengaja tidak membuat record user_tools
        $this->assertSame(0, UserTool::where('user_id', $player->id)->count());

        $response = $this->actingAs($player)->getJson(route('api.tool-shop.index'));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_authenticated', true)
            ->assertJsonPath('player_coins', 110)
            ->assertJsonPath('count', 3)
            ->assertJsonPath('data.0.name', 'Gunting Cepat')
            ->assertJsonPath('data.0.current_level', 1)
            ->assertJsonPath('data.0.max_level', 3)
            ->assertJsonPath('data.0.next_level', 2)
            ->assertJsonPath('data.0.upgrade_cost', 100)
            ->assertJsonPath('data.0.can_afford', true)
            ->assertJsonPath('data.0.coins_needed', 0)
            ->assertJsonPath('data.1.name', 'Dispenser Lem Efisien')
            ->assertJsonPath('data.1.current_level', 1)
            ->assertJsonPath('data.1.upgrade_cost', 120)
            ->assertJsonPath('data.1.can_afford', false)
            ->assertJsonPath('data.1.coins_needed', 10)
            ->assertJsonPath('data.2.name', 'Kuas Cat Presisi')
            ->assertJsonPath('data.2.current_level', 1)
            ->assertJsonPath('data.2.upgrade_cost', 150)
            ->assertJsonPath('data.2.can_afford', false)
            ->assertJsonPath('data.2.coins_needed', 40);

        foreach ($response->json('data') as $item) {
            $this->assertNotEmpty($item['effect_description']);
            $this->assertNotEmpty($item['current_effect']);
            $this->assertNotEmpty($item['next_level_effect']);
            $this->assertCount(3, $item['tiers']);
        }
    }

    public function test_api_reflects_player_upgraded_and_max_level_tools(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 250,
        ]);

        $scissors = Tool::where('slug', 'gunting-serbaguna')->firstOrFail();
        $brush    = Tool::where('slug', 'kuas-cat-warna')->firstOrFail();

        UserTool::create([
            'user_id'     => $player->id,
            'tool_id'     => $scissors->id,
            'level'       => 2,
            'upgraded_at' => now(),
        ]);

        UserTool::create([
            'user_id'     => $player->id,
            'tool_id'     => $brush->id,
            'level'       => 3,
            'upgraded_at' => now(),
        ]);

        $response = $this->actingAs($player)->getJson(route('api.tool-shop.index'));

        $response->assertStatus(200)
            // Gunting Cepat: LV2 -> next LV3 (cost 200)
            ->assertJsonPath('data.0.current_level', 2)
            ->assertJsonPath('data.0.is_max_level', false)
            ->assertJsonPath('data.0.next_level', 3)
            ->assertJsonPath('data.0.upgrade_cost', 200)
            ->assertJsonPath('data.0.can_afford', true)
            // Dispenser Lem Efisien: belum diupgrade -> default LV1 -> next LV2 (cost 120)
            ->assertJsonPath('data.1.current_level', 1)
            ->assertJsonPath('data.1.upgrade_cost', 120)
            // Kuas Cat Presisi: sudah maksimal LV3
            ->assertJsonPath('data.2.current_level', 3)
            ->assertJsonPath('data.2.is_max_level', true)
            ->assertJsonPath('data.2.next_level', null)
            ->assertJsonPath('data.2.upgrade_cost', null)
            ->assertJsonPath('data.2.can_afford', false);
    }

    public function test_guest_can_preview_tool_shop_page_and_api(): void
    {
        $apiResponse = $this->getJson(route('api.tool-shop.index'));
        $apiResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_authenticated', false)
            ->assertJsonPath('player_coins', null)
            ->assertJsonPath('count', 3);

        $pageResponse = $this->get(route('tool-shop.index'));
        $pageResponse->assertStatus(200)
            ->assertSee('Tool Shop')
            ->assertSee('Gunting Cepat')
            ->assertSee('Dispenser Lem Efisien')
            ->assertSee('Kuas Cat Presisi')
            ->assertSee('data-testid="tool-shop-grid"', false)
            ->assertSee(':data-testid="`tool-card-${tool.slug}`"', false)
            ->assertSee(':data-testid="`tool-level-${tool.slug}`"', false)
            ->assertSee(':data-testid="`tool-upgrade-price-${tool.slug}`"', false)
            ->assertSee(':data-testid="`tool-effect-${tool.slug}`"', false)
            ->assertSee('gunting-serbaguna')
            ->assertSee('lem-tembak-panas')
            ->assertSee('kuas-cat-warna')
            ->assertSee('Biaya Upgrade ke LV');
    }

    public function test_workbench_page_links_to_tool_shop_without_blade_errors(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
        ]);

        $response = $this->actingAs($player)->get(route('game.workbench'));

        $response->assertStatus(200)
            ->assertSee(route('tool-shop.index'), false)
            ->assertSee('Buka Katalog Tool Shop');
    }
}

