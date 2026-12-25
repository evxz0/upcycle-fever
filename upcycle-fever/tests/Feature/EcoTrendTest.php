<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\EcoTrend;
use App\Models\Material;
use App\Models\Recipe;
use App\Models\StageSession;
use App\Models\User;
use Database\Seeders\EcoTrendFallbackSeeder;
use Database\Seeders\EcoTrendSeeder;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\ToolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EcoTrendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            MaterialSeeder::class,
            ToolSeeder::class,
            RecipeSeeder::class,
            EcoTrendSeeder::class,
        ]);
    }

    public function test_active_eco_trend_api_returns_active_weekly_trend(): void
    {
        $response = $this->getJson(route('api.game.eco-trend.active'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'target_material_category' => 'Plastik',
                    'multiplier'               => 2.0,
                    'is_active'                => true,
                ],
            ]);
    }

    public function test_workbench_renders_eco_trend_modal_and_order_bonus_badge(): void
    {
        $player = User::factory()->create(['role' => 'player', 'is_active' => true]);

        $response = $this->actingAs($player)->get(route('game.workbench'));

        $response->assertStatus(200)
            ->assertSee('eco-trend-modal', false)
            ->assertSee('AI Eco-Trend &amp; News Alert', false)
            ->assertSee('eco-trend-order-badge', false);
    }

    public function test_serving_matching_eco_trend_order_applies_multiplier_to_coins_eco_and_score(): void
    {
        $player = User::factory()->create([
            'role'       => 'player',
            'is_active'  => true,
            'coins'      => 100,
            'eco_points' => 10,
            'xp'         => 0,
        ]);

        // Pot Gantung Tanaman Hias menggunakan Botol Plastik PET (kategori: Plastik) -> cocok dengan EcoTrend aktif (2.0x)
        $plasticRecipe = Recipe::where('slug', 'pot-gantung-tanaman-hias')->firstOrFail();

        $stage = StageSession::create([
            'user_id'                => $player->id,
            'stage_number'           => 1,
            'duration_seconds'       => 120,
            'spawn_interval_seconds' => 15,
            'started_at'             => now(),
            'ends_at'                => now()->addSeconds(120),
            'status'                 => 'active',
        ]);

        // Beri patience_max = 60, spawned_at = 30 detik lalu agar sisa kesabaran ~50% (tidak kena Speed Bonus)
        $order = CustomerOrder::create([
            'user_id'            => $player->id,
            'stage_session_id'   => $stage->id,
            'slot_index'         => 0,
            'customer_name'      => 'Budi Eco',
            'customer_avatar'    => '👨',
            'recipe_id'          => $plasticRecipe->id,
            'patience_max'       => 60,
            'patience_remaining' => 30,
            'spawned_at'         => now()->subSeconds(30),
            'expires_at'         => now()->addSeconds(30),
            'status'             => 'waiting',
        ]);

        $response = $this->actingAs($player)->postJson(route('api.game.serve'), [
            'order_id'  => $order->id,
            'recipe_id' => $plasticRecipe->id,
        ]);

        $expectedCoins = (int) round($plasticRecipe->coin_reward * 2.0);
        $expectedEco   = (int) round($plasticRecipe->eco_points * 2.0);
        $expectedScore = $expectedCoins + ($expectedEco * 2);

        $response->assertStatus(200)
            ->assertJson([
                'success'           => true,
                'eco_trend_applied' => true,
                'reward'            => [
                    'coins'                => $expectedCoins,
                    'eco_points'           => $expectedEco,
                    'score'                => $expectedScore,
                    'eco_trend_applied'    => true,
                    'eco_trend_multiplier' => 2.0,
                ],
            ]);

        $this->assertDatabaseHas('stage_sessions', [
            'id'                => $stage->id,
            'coins_earned'      => $expectedCoins,
            'eco_points_earned' => $expectedEco,
        ]);

        $player->refresh();
        $this->assertSame(100 + $expectedCoins, $player->coins);
        $this->assertSame(10 + $expectedEco, $player->eco_points);
    }

    public function test_serving_non_matching_order_does_not_apply_eco_trend_multiplier(): void
    {
        $player = User::factory()->create([
            'role'       => 'player',
            'is_active'  => true,
            'coins'      => 100,
            'eco_points' => 10,
            'xp'         => 0,
        ]);

        // Wadah Pensil Karakter Meja menggunakan Kardus (Kertas/Karton) -> tidak cocok dengan tren aktif Plastik
        $cardboardRecipe = Recipe::where('slug', 'wadah-pensil-karakter-meja')->firstOrFail();

        $stage = StageSession::create([
            'user_id'                => $player->id,
            'stage_number'           => 1,
            'duration_seconds'       => 120,
            'spawn_interval_seconds' => 15,
            'started_at'             => now(),
            'ends_at'                => now()->addSeconds(120),
            'status'                 => 'active',
        ]);

        $order = CustomerOrder::create([
            'user_id'            => $player->id,
            'stage_session_id'   => $stage->id,
            'slot_index'         => 0,
            'customer_name'      => 'Siti Karton',
            'customer_avatar'    => '👩',
            'recipe_id'          => $cardboardRecipe->id,
            'patience_max'       => 60,
            'patience_remaining' => 30,
            'spawned_at'         => now()->subSeconds(30),
            'expires_at'         => now()->addSeconds(30),
            'status'             => 'waiting',
        ]);

        $response = $this->actingAs($player)->postJson(route('api.game.serve'), [
            'order_id'  => $order->id,
            'recipe_id' => $cardboardRecipe->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success'           => true,
                'eco_trend_applied' => false,
                'reward'            => [
                    'coins'             => $cardboardRecipe->coin_reward,
                    'eco_points'        => $cardboardRecipe->eco_points,
                    'eco_trend_applied' => false,
                ],
            ]);
    }

    public function test_refresh_endpoint_saves_gemini_ai_trend_and_deactivates_old_trends(): void
    {
        config(['services.gemini.key' => 'test-gemini-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'title'                    => 'Gelombang Daur Ulang Kaleng Nusantara!',
                                'description'              => 'Kaleng aluminium dapat didaur ulang berkali-kali dengan hemat energi 95%.',
                                'target_material_category' => 'Logam',
                                'multiplier'               => 2.25,
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->postJson(route('api.eco-trends.refresh'));

        $response->assertStatus(200)
            ->assertJson([
                'success'       => true,
                'source'        => 'gemini_ai',
                'fallback_used' => false,
                'data'          => [
                    'title'                    => 'Gelombang Daur Ulang Kaleng Nusantara!',
                    'target_material_category' => 'Logam',
                    'multiplier'               => 2.25,
                    'source'                   => 'gemini_ai',
                    'source_label'             => 'AI Generated',
                    'is_active'                => true,
                ],
            ]);

        $this->assertSame(1, EcoTrend::active()->count());
        $this->assertDatabaseHas('eco_trends', [
            'title'     => 'Gelombang Daur Ulang Kaleng Nusantara!',
            'source'    => 'gemini_ai',
            'is_active' => true,
        ]);
    }

    public function test_refresh_endpoint_falls_back_gracefully_on_gemini_quota_exceeded(): void
    {
        $this->seed(EcoTrendFallbackSeeder::class);
        config(['services.gemini.key' => 'test-gemini-key']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
        ]);

        $response = $this->postJson(route('api.eco-trends.refresh'));

        $response->assertStatus(200)
            ->assertJson([
                'success'       => true,
                'source'        => 'fallback',
                'fallback_used' => true,
                'data'          => [
                    'source'       => 'fallback',
                    'source_label' => 'Edukasi Kurasi',
                    'is_active'    => true,
                ],
            ]);

        $this->assertSame(1, EcoTrend::active()->count());
    }

    public function test_ecotrend_refresh_artisan_command_succeeds_with_fallback(): void
    {
        config(['services.gemini.key' => '']);

        $this->artisan('ecotrend:refresh')
            ->assertExitCode(0);

        $this->assertSame(1, EcoTrend::active()->count());
    }
}
