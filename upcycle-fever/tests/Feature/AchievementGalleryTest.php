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
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AchievementGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected User $player;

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
            'coins'      => 250,
            'eco_points' => 120,
            'xp'         => 60,
        ]);
    }

    public function test_guest_cannot_access_achievements_api_or_page(): void
    {
        $apiResponse = $this->getJson(route('api.achievements.index'));
        $apiResponse->assertStatus(401);

        $webResponse = $this->get(route('achievements.index'));
        $webResponse->assertRedirect(route('login'));
    }

    public function test_achievement_seeder_populates_achievements_including_50_plastic_bottles(): void
    {
        $this->assertGreaterThanOrEqual(8, Achievement::count());

        $plasticBadge = Achievement::where('code', 'recycle_plastic_bottles_50')->first();
        $this->assertNotNull($plasticBadge);
        $this->assertEquals('Daur ulang 50 botol plastik', $plasticBadge->criteria_label);
        $this->assertEquals('plastic_bottles_recycled', $plasticBadge->criteria_type);
        $this->assertEquals(50, $plasticBadge->target);
        $this->assertNotEmpty($plasticBadge->icon);
        $this->assertNotEmpty($plasticBadge->name);
        $this->assertNotEmpty($plasticBadge->hint);

        // Idempoten jika dijalankan ulang
        $countBefore = Achievement::count();
        $this->seed(AchievementSeeder::class);
        $this->assertEquals($countBefore, Achievement::count());
    }

    public function test_user_achievements_table_enforces_unique_user_and_achievement_pair(): void
    {
        $achievement = Achievement::first();

        UserAchievement::create([
            'user_id'        => $this->player->id,
            'achievement_id' => $achievement->id,
            'achieved_at'    => now(),
        ]);

        $this->expectException(QueryException::class);

        UserAchievement::create([
            'user_id'        => $this->player->id,
            'achievement_id' => $achievement->id,
            'achieved_at'    => now(),
        ]);
    }

    public function test_api_returns_all_achievements_with_unlocked_and_locked_progress_details(): void
    {
        $firstUpcycle = Achievement::where('code', 'first_upcycle')->firstOrFail();
        $plasticBadge = Achievement::where('code', 'recycle_plastic_bottles_50')->firstOrFail();
        $achievedDate = Carbon::create(2026, 12, 10, 14, 30, 0);

        UserAchievement::create([
            'user_id'        => $this->player->id,
            'achievement_id' => $firstUpcycle->id,
            'achieved_at'    => $achievedDate,
        ]);

        // Simulasikan 3 pesanan selesai berbahan Botol Plastik PET (Pot Gantung Tanaman Hias menggunakan 1 botol PET)
        $plasticRecipe = Recipe::where('slug', 'pot-gantung-tanaman-hias')->firstOrFail();
        for ($i = 0; $i < 3; $i++) {
            CustomerOrder::create([
                'user_id'            => $this->player->id,
                'slot_index'         => $i % 3,
                'customer_name'      => 'Warga Eco ' . ($i + 1),
                'customer_avatar'    => '👩',
                'recipe_id'          => $plasticRecipe->id,
                'patience_max'       => 60,
                'patience_remaining' => 40,
                'spawned_at'         => now()->subMinutes(5),
                'expires_at'         => now()->addMinutes(5),
                'status'             => 'completed',
            ]);
        }

        // Simulasikan 1 stage selesai
        StageSession::create([
            'user_id'                => $this->player->id,
            'stage_number'           => 1,
            'duration_seconds'       => 120,
            'spawn_interval_seconds' => 15,
            'started_at'             => now()->subMinutes(5),
            'ends_at'                => now()->subMinutes(3),
            'ended_at'               => now()->subMinutes(3),
            'status'                 => 'completed',
            'orders_completed'       => 3,
        ]);

        $response = $this->actingAs($this->player)->getJson(route('api.achievements.index'));
        $totalCount = Achievement::count();

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('summary.unlocked_count', 1)
            ->assertJsonPath('summary.locked_count', $totalCount - 1)
            ->assertJsonPath('summary.total_count', $totalCount)
            ->assertJsonPath('summary.progress_label', "1 dari {$totalCount} diraih")
            ->assertJsonStructure([
                'success',
                'summary' => [
                    'unlocked_count',
                    'locked_count',
                    'total_count',
                    'progress_percent',
                    'progress_label',
                ],
                'data' => [
                    '*' => [
                        'id',
                        'code',
                        'icon',
                        'name',
                        'criteria_type',
                        'criteria',
                        'hint',
                        'target',
                        'progress',
                        'progress_text',
                        'progress_percent',
                        'status',
                        'status_label',
                        'is_unlocked',
                        'achieved_at',
                        'achieved_at_formatted',
                    ],
                ],
            ]);

        $items = collect($response->json('data'));

        // Cek kartu diraih
        $unlockedItem = $items->firstWhere('code', 'first_upcycle');
        $this->assertTrue($unlockedItem['is_unlocked']);
        $this->assertEquals('unlocked', $unlockedItem['status']);
        $this->assertEquals('Diraih', $unlockedItem['status_label']);
        $this->assertEquals('10 Des 2026', $unlockedItem['achieved_at_formatted']);

        // Cek kartu terkunci (Daur ulang 50 botol plastik -> progres 3/50)
        $plasticItem = $items->firstWhere('code', $plasticBadge->code);
        $this->assertFalse($plasticItem['is_unlocked']);
        $this->assertEquals('locked', $plasticItem['status']);
        $this->assertEquals('Terkunci', $plasticItem['status_label']);
        $this->assertEquals('Daur ulang 50 botol plastik', $plasticItem['criteria']);
        $this->assertNotEmpty($plasticItem['hint']);
        $this->assertEquals(3, $plasticItem['progress']);
        $this->assertEquals(50, $plasticItem['target']);
        $this->assertEquals('3/50', $plasticItem['progress_text']);
        $this->assertNull($plasticItem['achieved_at']);

        // Cek progres eco_points (120/200) dan coins (250/500)
        $ecoItem = $items->firstWhere('code', 'eco_guardian_200');
        $this->assertEquals('120/200', $ecoItem['progress_text']);

        $coinItem = $items->firstWhere('code', 'coin_collector_500');
        $this->assertEquals('250/500', $coinItem['progress_text']);
    }

    public function test_achievement_gallery_page_renders_required_ui_elements(): void
    {
        $response = $this->actingAs($this->player)->get(route('achievements.index'));

        $response->assertStatus(200);
        $response->assertSee('Koleksi Lencana');
        $response->assertSee('data-testid="achievement-progress-bar"', false);
        $response->assertSee('data-testid="achievement-progress-label"', false);
        $response->assertSee('data-testid="filter-tab-all"', false);
        $response->assertSee('data-testid="filter-tab-unlocked"', false);
        $response->assertSee('data-testid="filter-tab-locked"', false);
        $response->assertSee('grid-cols-2 lg:grid-cols-4', false);
        $response->assertSee('data-testid="achievements-loading-skeleton"', false);
        $response->assertSee('data-testid="achievements-empty-state"', false);
        $response->assertSee('data-testid="achievements-error-state"', false);
        $response->assertSee('data-testid="locked-padlock-icon"', false);
        $response->assertSee('data-testid="achievement-hint"', false);
        $response->assertSee('data-testid="achievement-progress-count"', false);
        $response->assertSee('data-testid="achieved-date"', false);
    }
}
