<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\CustomerOrder;
use App\Models\Recipe;
use App\Models\StageSession;
use App\Models\User;
use App\Models\UserAchievement;
use Database\Seeders\AchievementSeeder;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\ToolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AchievementUnlockNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $player;
    protected Recipe $plasticRecipe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MaterialSeeder::class);
        $this->seed(ToolSeeder::class);
        $this->seed(RecipeSeeder::class);
        $this->seed(AchievementSeeder::class);

        $this->player = User::factory()->create([
            'role'       => 'player',
            'is_active'  => true,
            'coins'      => 100,
            'eco_points' => 50,
            'xp'         => 20,
        ]);

        // Pot Gantung Tanaman Hias menggunakan 1 Botol Plastik PET per pesanan
        $this->plasticRecipe = Recipe::where('slug', 'pot-gantung-tanaman-hias')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function createCompletedPlasticOrders(int $count, int $stageSessionId): void
    {
        $now = now();
        $rows = [];

        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'user_id'            => $this->player->id,
                'stage_session_id'   => $stageSessionId,
                'slot_index'         => $i % 3,
                'customer_name'      => 'Warga Eco ' . ($i + 1),
                'customer_avatar'    => '👩',
                'recipe_id'          => $this->plasticRecipe->id,
                'patience_max'       => 60,
                'patience_remaining' => 45,
                'spawned_at'         => $now,
                'expires_at'         => $now->copy()->addSeconds(60),
                'status'             => 'completed',
                'created_at'         => $now,
                'updated_at'         => $now,
            ];
        }

        CustomerOrder::insert($rows);
    }

    protected function createActiveStage(int $stageNumber = 1, int $duration = 120): StageSession
    {
        $now = now();

        return StageSession::create([
            'user_id'                => $this->player->id,
            'stage_number'           => $stageNumber,
            'duration_seconds'       => $duration,
            'spawn_interval_seconds' => 15,
            'started_at'             => $now,
            'ends_at'                => $now->copy()->addSeconds($duration),
            'status'                 => 'active',
        ]);
    }

    /**
     * Skenario wajib PBI-030:
     * 1) 49 botol plastik belum membuka lencana "Daur ulang 50 botol plastik"
     * 2) 50 botol plastik membuka lencana, tersimpan di user_achievements, dan muncul di respons akhir stage
     * 3) Sesi berikutnya (51 botol) tidak memunculkan lencana yang sama dan tidak membuat duplikat
     */
    public function test_plastic_bottle_achievement_stays_locked_at_49_unlocks_at_50_and_never_repeats_next_session(): void
    {
        $plasticAchievement = Achievement::where('code', 'recycle_plastic_bottles_50')->firstOrFail();

        // === SESI 1: 49 botol plastik ===
        $stage1 = $this->createActiveStage(1);
        $this->createCompletedPlasticOrders(49, $stage1->id);

        $res49 = $this->actingAs($this->player)->postJson(route('api.game.stage.finish'), [
            'stage_session_id' => $stage1->id,
        ]);

        $res49->assertStatus(200)
            ->assertJsonPath('success', true);

        $unlockedCodesAt49 = collect($res49->json('newly_unlocked_achievements'))->pluck('code')->all();
        $this->assertNotContains('recycle_plastic_bottles_50', $unlockedCodesAt49, '49 botol tidak boleh membuka lencana 50 botol');
        $this->assertDatabaseMissing('user_achievements', [
            'user_id'        => $this->player->id,
            'achievement_id' => $plasticAchievement->id,
        ]);

        // === SESI 2: +1 botol lagi (total kumulatif = 50 botol plastik) ===
        $stage2 = $this->createActiveStage(2);
        $this->createCompletedPlasticOrders(1, $stage2->id);

        $res50 = $this->actingAs($this->player)->postJson(route('api.game.stage.finish'), [
            'stage_session_id' => $stage2->id,
        ]);

        $res50->assertStatus(200)
            ->assertJsonPath('success', true);

        $unlockedAt50 = collect($res50->json('newly_unlocked_achievements'));
        $plasticPayload = $unlockedAt50->firstWhere('code', 'recycle_plastic_bottles_50');

        $this->assertNotNull($plasticPayload, '50 botol harus membuka lencana recycle_plastic_bottles_50');
        $this->assertEquals('🧴', $plasticPayload['icon']);
        $this->assertEquals('Pahlawan Botol Plastik', $plasticPayload['name']);
        $this->assertEquals('Daur ulang 50 botol plastik', $plasticPayload['criteria']);
        $this->assertEquals(50, $plasticPayload['target']);

        $this->assertDatabaseHas('user_achievements', [
            'user_id'        => $this->player->id,
            'achievement_id' => $plasticAchievement->id,
        ]);
        $this->assertEquals(1, UserAchievement::where('user_id', $this->player->id)
            ->where('achievement_id', $plasticAchievement->id)
            ->count());

        // Panggilan ulang finish pada stage yang sama tidak boleh memunculkan ulang
        $resRepeatSameStage = $this->actingAs($this->player)->postJson(route('api.game.stage.finish'), [
            'stage_session_id' => $stage2->id,
        ]);
        $resRepeatSameStage->assertStatus(200)
            ->assertJsonCount(0, 'newly_unlocked_achievements');

        // === SESI 3: +1 botol lagi (total kumulatif = 51 botol plastik) ===
        $stage3 = $this->createActiveStage(3);
        $this->createCompletedPlasticOrders(1, $stage3->id);

        $res51 = $this->actingAs($this->player)->postJson(route('api.game.stage.finish'), [
            'stage_session_id' => $stage3->id,
        ]);

        $res51->assertStatus(200)
            ->assertJsonPath('success', true);

        $unlockedCodesAt51 = collect($res51->json('newly_unlocked_achievements'))->pluck('code')->all();
        $this->assertNotContains('recycle_plastic_bottles_50', $unlockedCodesAt51, 'Sesi berikutnya tidak boleh memunculkan lencana yang sama');
        $this->assertEquals(1, UserAchievement::where('user_id', $this->player->id)
            ->where('achievement_id', $plasticAchievement->id)
            ->count());
    }

    /**
     * Multi-lencana terbuka sekaligus dikembalikan berurutan tanpa duplikat.
     */
    public function test_multiple_achievements_unlocked_in_one_stage_are_returned_in_order(): void
    {
        $this->player->update([
            'coins'      => 600,  // Memenuhi coin_collector_500
            'eco_points' => 250,  // Memenuhi eco_guardian_200
            'xp'         => 200,  // Memenuhi xp_crafter_150
        ]);

        $stage = $this->createActiveStage(1);
        $this->createCompletedPlasticOrders(1, $stage->id); // Memenuhi first_upcycle

        $res = $this->actingAs($this->player)->postJson(route('api.game.stage.finish'), [
            'stage_session_id' => $stage->id,
        ]);

        $res->assertStatus(200);

        $unlockedCodes = collect($res->json('newly_unlocked_achievements'))->pluck('code')->all();
        $this->assertEquals([
            'first_upcycle',
            'eco_guardian_200',
            'coin_collector_500',
            'xp_crafter_150',
        ], $unlockedCodes);

        $this->assertEquals(4, UserAchievement::where('user_id', $this->player->id)->count());

        // Sesi berikutnya tanpa tambahan kriteria baru -> tidak ada lencana baru
        $stage2 = $this->createActiveStage(2);
        $res2 = $this->actingAs($this->player)->postJson(route('api.game.stage.finish'), [
            'stage_session_id' => $stage2->id,
        ]);

        $res2->assertStatus(200)
            ->assertJsonCount(0, 'newly_unlocked_achievements');
    }

    /**
     * Jalur auto-finish lewat spawn endpoint saat timer stage mencapai 0 juga mengembalikan lencana baru.
     */
    public function test_auto_finish_via_spawn_endpoint_returns_newly_unlocked_achievements(): void
    {
        $startTime = Carbon::parse('2026-12-10 14:00:00');
        Carbon::setTestNow($startTime);

        $stage = $this->createActiveStage(1, 30);
        $this->createCompletedPlasticOrders(1, $stage->id);

        Carbon::setTestNow($startTime->copy()->addSeconds(30));

        $res = $this->actingAs($this->player)->postJson(route('api.game.stage.spawn'), [
            'stage_session_id' => $stage->id,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('stage_ended', true);

        $unlockedCodes = collect($res->json('newly_unlocked_achievements'))->pluck('code')->all();
        $this->assertContains('first_upcycle', $unlockedCodes);
        $this->assertDatabaseHas('user_achievements', [
            'user_id'        => $this->player->id,
            'achievement_id' => Achievement::where('code', 'first_upcycle')->value('id'),
        ]);
    }

    /**
     * Halaman workbench merender komponen pop-up ucapan selamat beserta reduced motion & penanda urutan.
     */
    public function test_workbench_renders_achievement_unlock_popup_component_and_reduced_motion_rules(): void
    {
        $response = $this->actingAs($this->player)->get(route('game.workbench'));

        $response->assertStatus(200);
        $response->assertSee('data-testid="achievement-unlock-modal"', false);
        $response->assertSee('Selamat!');
        $response->assertSee('data-testid="achievement-queue-indicator"', false);
        $response->assertSee('dari ${unlockedAchievementQueue.length}', false);
        $response->assertSee('data-testid="achievement-unlock-icon"', false);
        $response->assertSee('data-testid="achievement-unlock-name"', false);
        $response->assertSee('data-testid="achievement-unlock-criteria"', false);
        $response->assertSee('data-testid="achievement-unlock-next-btn"', false);
        $response->assertSee('Lanjut');
        $response->assertSee('data-testid="achievement-unlock-gallery-btn"', false);
        $response->assertSee('Lihat Koleksi');
        $response->assertSee('data-testid="achievement-confetti"', false);
        $response->assertSee('prefers-reduced-motion: reduce', false);
    }
}
