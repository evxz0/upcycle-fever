<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Tool;
use App\Models\User;
use App\Models\UserTool;
use App\Services\Game\InventoryService;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\ToolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToolShopUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MaterialSeeder::class);
        $this->seed(ToolSeeder::class);
        $this->seed(RecipeSeeder::class);
    }

    public function test_guest_cannot_upgrade_tool(): void
    {
        $scissors = Tool::where('slug', 'gunting-serbaguna')->firstOrFail();

        $response = $this->postJson(route('api.tool-shop.upgrade'), [
            'tool_id' => $scissors->id,
        ]);

        $response->assertStatus(401);
    }

    public function test_player_can_upgrade_tool_from_default_lv1_to_max_lv3_atomically(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 350,
        ]);

        $scissors = Tool::where('slug', 'gunting-serbaguna')->firstOrFail();

        // LV1 -> LV2 (cost: 100, duration: 2000 -> 1600 ms / -20%)
        $resLv2 = $this->actingAs($player)->postJson(route('api.tool-shop.upgrade'), [
            'tool_id' => $scissors->id,
        ]);

        $resLv2->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('coins_spent', 100)
            ->assertJsonPath('player_coins', 250)
            ->assertJsonPath('upgraded_tool.previous_level', 1)
            ->assertJsonPath('upgraded_tool.current_level', 2)
            ->assertJsonPath('upgraded_tool.craft_duration_ms', 1600)
            ->assertJsonPath('upgraded_tool.speed_bonus_percent', 20)
            ->assertJsonPath('catalog.player_coins', 250)
            ->assertJsonPath('catalog.data.0.current_level', 2)
            ->assertJsonPath('catalog.data.0.upgrade_cost', 200)
            ->assertJsonPath('catalog.data.0.can_afford', true);

        $this->assertSame(250, $player->fresh()->coins);
        $this->assertDatabaseHas('user_tools', [
            'user_id' => $player->id,
            'tool_id' => $scissors->id,
            'level'   => 2,
        ]);
        $this->assertNotNull(
            UserTool::where('user_id', $player->id)->where('tool_id', $scissors->id)->firstOrFail()->upgraded_at
        );

        // LV2 -> LV3 (cost: 200, duration: 1600 -> 1200 ms / -40%)
        $resLv3 = $this->actingAs($player)->postJson(route('api.tool-shop.upgrade'), [
            'tool_id' => $scissors->id,
        ]);

        $resLv3->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('coins_spent', 200)
            ->assertJsonPath('player_coins', 50)
            ->assertJsonPath('upgraded_tool.previous_level', 2)
            ->assertJsonPath('upgraded_tool.current_level', 3)
            ->assertJsonPath('upgraded_tool.craft_duration_ms', 1200)
            ->assertJsonPath('upgraded_tool.speed_bonus_percent', 40)
            ->assertJsonPath('catalog.data.0.is_max_level', true)
            ->assertJsonPath('catalog.data.0.upgrade_cost', null)
            ->assertJsonPath('catalog.data.0.can_afford', false);

        $this->assertSame(50, $player->fresh()->coins);

        // LV3 -> ditolak karena sudah level maksimal
        $resMax = $this->actingAs($player)->postJson(route('api.tool-shop.upgrade'), [
            'tool_id' => $scissors->id,
        ]);

        $resMax->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'MAX_LEVEL');
        $this->assertSame(50, $player->fresh()->coins);
    }

    public function test_upgrade_rejected_when_insufficient_coins_and_prevents_double_spend(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 120,
        ]);

        $scissors = Tool::where('slug', 'gunting-serbaguna')->firstOrFail();
        $brush    = Tool::where('slug', 'kuas-cat-warna')->firstOrFail();

        // Kuas Cat Presisi butuh 150 koin -> ditolak
        $resInsufficient = $this->actingAs($player)->postJson(route('api.tool-shop.upgrade'), [
            'tool_id' => $brush->id,
        ]);

        $resInsufficient->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'INSUFFICIENT_COINS');
        $this->assertSame(120, $player->fresh()->coins);
        $this->assertSame(0, UserTool::where('user_id', $player->id)->count());

        // Gunting Cepat butuh 100 koin -> transaksi pertama sukses (sisa 20 koin)
        $first = $this->actingAs($player)->postJson(route('api.tool-shop.upgrade'), [
            'tool_id' => $scissors->id,
        ]);
        $first->assertStatus(200)->assertJsonPath('player_coins', 20);

        // Percobaan kedua (double-spend) -> gagal karena sisa koin 20 < 200
        $second = $this->actingAs($player)->postJson(route('api.tool-shop.upgrade'), [
            'tool_id' => $scissors->id,
        ]);
        $second->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'INSUFFICIENT_COINS');
        $this->assertSame(20, $player->fresh()->coins);
        $this->assertSame(
            2,
            UserTool::where('user_id', $player->id)->where('tool_id', $scissors->id)->value('level')
        );
    }

    public function test_non_shop_tool_cannot_be_upgraded(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 500,
        ]);

        $cutter = Tool::where('slug', 'pisau-cutter-presisi')->firstOrFail();

        $res = $this->actingAs($player)->postJson(route('api.tool-shop.upgrade'), [
            'tool_id' => $cutter->id,
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'NOT_UPGRADABLE');
        $this->assertSame(500, $player->fresh()->coins);
    }

    public function test_upgraded_tool_efficiency_immediately_applies_to_api_tools_and_crafting(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 500,
        ]);

        $scissors = Tool::where('slug', 'gunting-serbaguna')->firstOrFail();
        $botol    = Material::where('slug', 'botol-plastik-pet')->firstOrFail();
        $kain     = Material::where('slug', 'kain-perca-denim-katun')->firstOrFail();

        $invService = new InventoryService();
        $invService->addToInventory($player->id, $botol->id, 5);
        $invService->addToInventory($player->id, $kain->id, 5);

        // Sebelum upgrade (LV1 = 2000ms)
        $craftLv1 = $this->actingAs($player)->postJson(route('api.workbench.craft'), [
            'material_ids' => [$botol->id, $kain->id],
            'tool_id'      => $scissors->id,
        ]);
        $craftLv1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('crafting_meta.tool_level', 1)
            ->assertJsonPath('crafting_meta.craft_duration_ms', 2000)
            ->assertJsonPath('crafting_meta.speed_bonus_percent', 0);

        // Upgrade ke LV2 (1600ms, -20%)
        $this->actingAs($player)->postJson(route('api.tool-shop.upgrade'), [
            'tool_id' => $scissors->id,
        ])->assertStatus(200);

        // Cek endpoint /api/tools langsung merefleksikan LV2 & 1600ms
        $toolsRes = $this->actingAs($player)->getJson(route('api.tools.index'));
        $toolsRes->assertStatus(200);
        $scissorsPayload = collect($toolsRes->json('data'))->firstWhere('slug', 'gunting-serbaguna');
        $this->assertSame(2, $scissorsPayload['user_level']);
        $this->assertSame(1600, $scissorsPayload['craft_duration_ms']);
        $this->assertSame(20, $scissorsPayload['speed_bonus_percent']);

        // Craft ulang -> langsung memakai durasi 1600ms!
        $craftLv2 = $this->actingAs($player)->postJson(route('api.workbench.craft'), [
            'material_ids' => [$botol->id, $kain->id],
            'tool_id'      => $scissors->id,
        ]);
        $craftLv2->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('crafting_meta.tool_level', 2)
            ->assertJsonPath('crafting_meta.craft_duration_ms', 1600)
            ->assertJsonPath('crafting_meta.speed_bonus_percent', 20)
            ->assertJsonPath('product.craft_duration_ms', 1600);
    }

    public function test_tool_shop_page_renders_upgrade_button_duration_and_feedback_toast(): void
    {
        $player = User::factory()->create([
            'role'      => 'player',
            'is_active' => true,
            'coins'     => 100,
        ]);

        $response = $this->actingAs($player)->get(route('tool-shop.index'));

        $response->assertStatus(200)
            ->assertSee('Tingkatkan')
            ->assertSee(':disabled="!isAuthenticated || tool.is_max_level || !tool.can_afford || upgradingToolId !== null"', false)
            ->assertSee(':data-testid="`tool-upgrade-button-${tool.slug}`"', false)
            ->assertSee('data-testid="tool-shop-toast"', false)
            ->assertSee('craft_duration_ms', false);
    }
}

