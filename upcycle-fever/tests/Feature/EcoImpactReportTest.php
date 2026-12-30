<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\StageSession;
use App\Models\User;
use App\Services\Game\InventoryService;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\ToolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EcoImpactReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_timer_saves_one_private_report_from_successful_crafts_and_gemini(): void
    {
        $this->seed([MaterialSeeder::class, ToolSeeder::class, RecipeSeeder::class]);
        $player = User::factory()->create();
        app(InventoryService::class)->seedStarterPack($player->id);
        $stage = StageSession::create([
            'user_id' => $player->id, 'stage_number' => 3, 'ends_at' => now()->addSeconds(30),
            'orders_completed' => 1, 'coins_earned' => 60, 'eco_points_earned' => 35, 'orders_expired' => 1,
        ]);
        $recipe = Recipe::where('slug', 'pot-gantung-tanaman-hias')->firstOrFail();
        $session = ['stage_session_id' => $stage->id];
        $craft = $session + ['material_ids' => $recipe->ingredients->modelKeys(), 'tool_id' => $recipe->tool_id];
        $this->actingAs($player);
        $this->postJson(route('api.workbench.craft'), $craft)->assertOk();
        $this->postJson(route('api.workbench.craft'), $craft)->assertOk();
        $this->postJson(route('api.workbench.craft'), ['material_ids' => [$craft['material_ids'][0]]] + $craft)
            ->assertUnprocessable();

        $this->travel(31)->seconds();
        $this->postJson(route('api.workbench.craft'), $craft)->assertUnprocessable();
        config(['services.gemini.key' => 'test-key']);
        $text = 'Dua botol kini punya fungsi baru. Gunakan juga kain sisa untuk membuat tali pot.';
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => $text]]]]],
        ])]);
        $response = $this->postJson(route('api.game.stage.spawn'), $session)
            ->assertOk()->assertJsonPath('stage_ended', true)
            ->assertJsonPath('recap.total_materials', 4)
            ->assertJsonPath('recap.co2e_saved_grams', 1171.8)
            ->assertJsonPath('recap.passed', true)
            ->assertJsonPath('recap.coins_earned', 60)
            ->assertJsonPath('recap.total_score', 110)
            ->assertJsonPath('recap.narrative', $text);
        $this->assertSame(['Plastik' => 2, 'Karton' => 0, 'Kaleng' => 0, 'Kain' => 2, 'Kaca' => 0],
            array_column($response->json('recap.materials'), 'quantity', 'label'));
        $this->postJson(route('api.game.stage.finish'), $session)
            ->assertOk()->assertJsonPath('recap.narrative', $text);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('eco_impact_reports', 1);
        $this->assertDatabaseHas('eco_impact_reports', $session + ['user_id' => $player->id, 'source' => 'gemini', 'narrative' => $text]);
        $this->get(route('profile.show'))->assertSee(route('profile.impact'));
        $this->get(route('profile.impact'))->assertOk()->assertSeeText($text);

        $this->actingAs(User::factory()->create());
        $this->postJson(route('api.game.stage.finish'), $session)->assertUnprocessable()->assertDontSee($text);
        $this->get(route('profile.impact'))->assertOk()->assertDontSee($text)->assertSeeText('laporan pertamamu');
    }

    public function test_empty_stage_saves_fallback_when_gemini_is_unavailable(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['*' => Http::response([], 429)]);
        $player = User::factory()->create();
        $stage = StageSession::create(['user_id' => $player->id]);
        $response = $this->actingAs($player)->postJson(route('api.game.stage.finish'), [
            'stage_session_id' => $stage->id, 'coins_earned' => 1000, 'total_materials' => 999,
        ])->assertOk()->assertJsonPath('recap.passed', false)
            ->assertJsonPath('recap.total_materials', 0)
            ->assertJsonPath('recap.co2e_saved_grams', 0)
            ->assertJsonPath('recap.total_score', 0)
            ->assertJsonPath('recap.source', 'fallback');
        Http::assertSentCount(1);
        $this->assertDatabaseHas('eco_impact_reports', ['narrative' => $response->json('recap.narrative')]);
        $this->get(route('profile.impact'))->assertSeeText('Belum ada bahan yang dirakit');
    }

    public function test_guest_cannot_use_another_session_or_save_profile_history(): void
    {
        $this->get(route('profile.impact'))->assertRedirect(route('login'));
        $stage = $this->postJson(route('api.game.stage.start'))->assertOk()->json('stage.id');
        $this->postJson(route('api.game.stage.finish'), ['stage_session_id' => $stage])
            ->assertOk()->assertJsonPath('recap.source', 'fallback');
        $this->flushSession();
        $this->postJson(route('api.game.stage.finish'), ['stage_session_id' => $stage])->assertUnprocessable();
        $this->assertDatabaseCount('eco_impact_reports', 0);
    }

    public function test_unmapped_materials_count_without_inventing_emissions_and_invalid_ai_text_is_discarded(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => '<script>alert(1)</script>']]]]],
        ])]);
        $player = User::factory()->create();
        $stage = StageSession::create(['user_id' => $player->id]);
        $stage->processed_materials = ['Kertas/Karton' => 2, 'Logam' => 2, 'Kaca' => 1, 'Kayu' => 3];
        $stage->save();

        $this->actingAs($player)->postJson(route('api.game.stage.finish'), ['stage_session_id' => $stage->id])
            ->assertOk()->assertJsonPath('recap.total_materials', 8)
            ->assertJsonPath('recap.co2e_saved_grams', 403.5)
            ->assertJsonPath('recap.source', 'fallback');
        Http::assertSentCount(1);
        $this->get(route('profile.impact'))->assertSeeText('Kamu mengolah 8 unit')->assertDontSee('alert(1)');
    }
}
