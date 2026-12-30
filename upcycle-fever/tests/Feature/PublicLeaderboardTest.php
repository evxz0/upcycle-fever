<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\StageSession;
use App\Models\User;
use App\Models\UserAchievement;
use Database\Seeders\AchievementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PublicLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AchievementSeeder::class);
    }

    /**
     * AC 1: Tamu dapat mengakses endpoint API & halaman leaderboard tanpa login,
     * hanya menampilkan top 10 pemain terdaftar aktif, terurut dari skor tertinggi,
     * dan tidak membocorkan email maupun data pribadi lainnya.
     */
    public function test_guest_can_view_top_10_leaderboard_without_login_and_without_pii_leakage(): void
    {
        // Buat 12 pemain terdaftar aktif dengan skor berbeda
        for ($i = 1; $i <= 12; $i++) {
            User::factory()->create([
                'name'        => "Pemain Eco {$i}",
                'email'       => "rahasia{$i}@contoh.test",
                'role'        => 'player',
                'is_active'   => true,
                'coins'       => $i * 100,
                'eco_points'  => $i * 50,
                'preferences' => [
                    'avatar'          => $i === 12 ? '🦸' : '🧑‍🌾',
                    'sound_enabled'   => true,
                    'graphic_quality' => 'high',
                ],
            ]);
        }

        // Buat admin berskor sangat tinggi (tidak boleh masuk leaderboard pemain)
        User::factory()->create([
            'name'       => 'Admin Rahasia',
            'email'      => 'admin.secret@contoh.test',
            'role'       => 'admin',
            'is_active'  => true,
            'coins'      => 99999,
            'eco_points' => 99999,
        ]);

        // Buat akun nonaktif berskor tinggi (tidak boleh masuk leaderboard)
        User::factory()->create([
            'name'       => 'Pemain Nonaktif',
            'email'      => 'nonaktif@contoh.test',
            'role'       => 'player',
            'is_active'  => false,
            'coins'      => 88888,
            'eco_points' => 88888,
        ]);

        // Akses sebagai TAMU (tanpa actingAs)
        $response = $this->getJson(route('api.leaderboard.index'));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(10, 'data')
            ->assertJsonCount(4, 'achievement_previews')
            ->assertJsonPath('meta.limit', 10)
            ->assertJsonPath('meta.total_shown', 10);

        $entries = $response->json('data');

        // Peringkat 1 harus Pemain Eco 12 (coins=1200, eco=600 -> score = 1200 + 1200 = 2400)
        $this->assertEquals(1, $entries[0]['rank']);
        $this->assertEquals('Pemain Eco 12', $entries[0]['name']);
        $this->assertEquals('🦸', $entries[0]['avatar']);
        $this->assertEquals(2400, $entries[0]['score']);

        // Peringkat 10 harus Pemain Eco 3 (coins=300, eco=150 -> score = 600)
        $this->assertEquals(10, $entries[9]['rank']);
        $this->assertEquals('Pemain Eco 3', $entries[9]['name']);
        $this->assertEquals(600, $entries[9]['score']);

        // Pastikan urut menurun dari rank 1 sampai 10 dan tidak ada admin/nonaktif
        $names = array_column($entries, 'name');
        $this->assertNotContains('Admin Rahasia', $names);
        $this->assertNotContains('Pemain Nonaktif', $names);
        $this->assertNotContains('Pemain Eco 1', $names);
        $this->assertNotContains('Pemain Eco 2', $names);

        for ($idx = 0; $idx < count($entries) - 1; $idx++) {
            $this->assertGreaterThanOrEqual($entries[$idx + 1]['score'], $entries[$idx]['score']);
        }

        // Keamanan & Privasi: pastikan TIDAK ada email atau data pribadi yang bocor
        $rawBody = $response->getContent();
        $this->assertStringNotContainsString('@contoh.test', $rawBody);
        $this->assertStringNotContainsString('rahasia12', $rawBody);

        foreach ($entries as $entry) {
            $this->assertSame(['rank', 'name', 'avatar', 'score', 'eco_points'], array_keys($entry));
            $this->assertArrayNotHasKey('email', $entry);
            $this->assertArrayNotHasKey('password', $entry);
            $this->assertArrayNotHasKey('preferences', $entry);
            $this->assertArrayNotHasKey('last_login_at', $entry);
            $this->assertArrayNotHasKey('last_seen_at', $entry);
        }

        // Pastikan 4 preview lencana seluruhnya dalam status terkunci
        foreach ($response->json('achievement_previews') as $preview) {
            $this->assertEquals('locked', $preview['status']);
            $this->assertEquals('Terkunci', $preview['status_label']);
            $this->assertNotEmpty($preview['icon']);
            $this->assertNotEmpty($preview['name']);
            $this->assertNotEmpty($preview['criteria']);
        }
    }

    /**
     * Skor kumulatif dari stage_sessions yang lebih tinggi tetap diakui meski pemain membelanjakan koin.
     */
    public function test_leaderboard_recognizes_higher_completed_stage_scores(): void
    {
        $spender = User::factory()->create([
            'name'       => 'Pembeli Upgrade',
            'role'       => 'player',
            'is_active'  => true,
            'coins'      => 50,
            'eco_points' => 20,
        ]);

        StageSession::create([
            'user_id'                => $spender->id,
            'stage_number'           => 1,
            'duration_seconds'       => 120,
            'spawn_interval_seconds' => 15,
            'started_at'             => now()->subMinutes(10),
            'ends_at'                => now()->subMinutes(8),
            'ended_at'               => now()->subMinutes(8),
            'status'                 => 'completed',
            'orders_completed'       => 10,
            'orders_expired'         => 1,
            'coins_earned'           => 1000,
            'eco_points_earned'      => 500, // 1000 + 1000 - 20 = 1980
            'xp_earned'              => 100,
        ]);

        $res = $this->getJson(route('api.leaderboard.index'));
        $res->assertStatus(200)
            ->assertJsonPath('data.0.name', 'Pembeli Upgrade')
            ->assertJsonPath('data.0.score', 1980);
    }

    /**
     * AC 1 & AC 2: Halaman Papan Peringkat dapat diakses tamu tanpa login,
     * menampilkan seluruh elemen UI/UX serta tombol CTA registrasi yang valid menuju /register.
     */
    public function test_guest_can_open_leaderboard_page_and_follow_register_cta(): void
    {
        $pageResponse = $this->get(route('leaderboard.index'));

        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('Papan Peringkat');
        $pageResponse->assertSee('data-testid="leaderboard-podium"', false);
        $pageResponse->assertSee('data-testid="leaderboard-list"', false);
        $pageResponse->assertSee('data-testid="leaderboard-achievement-preview"', false);
        $pageResponse->assertSee('data-testid="leaderboard-loading-skeleton"', false);
        $pageResponse->assertSee('data-testid="leaderboard-empty-state"', false);
        $pageResponse->assertSee('data-testid="leaderboard-error-state"', false);

        // Banner & tombol CTA registrasi
        $pageResponse->assertSee('data-testid="leaderboard-register-cta"', false);
        $pageResponse->assertSee('Daftar dan raih peringkatmu!');
        $pageResponse->assertSee('Daftar Sekarang');
        $pageResponse->assertSee('href="' . route('register') . '"', false);

        // Verifikasi tujuan tombol CTA dapat diakses oleh tamu
        $registerResponse = $this->get(route('register'));
        $registerResponse->assertStatus(200);
    }

    /**
     * Pemain yang sudah login melihat status aktual (Diraih/Terkunci & progres) pada 4 preview lencana.
     */
    public function test_authenticated_player_sees_their_unlocked_achievements_in_leaderboard_preview(): void
    {
        $player = User::factory()->create([
            'role'       => 'player',
            'is_active'  => true,
            'coins'      => 300,
            'eco_points' => 250,
        ]);

        $firstUpcycle = Achievement::where('code', 'first_upcycle')->firstOrFail();
        $ecoGuardian  = Achievement::where('code', 'eco_guardian_200')->firstOrFail();

        UserAchievement::create([
            'user_id'        => $player->id,
            'achievement_id' => $firstUpcycle->id,
            'achieved_at'    => Carbon::create(2026, 12, 30, 14, 0, 0),
        ]);
        UserAchievement::create([
            'user_id'        => $player->id,
            'achievement_id' => $ecoGuardian->id,
            'achieved_at'    => Carbon::create(2026, 12, 30, 14, 15, 0),
        ]);

        $res = $this->actingAs($player)->getJson(route('api.leaderboard.index'));
        $res->assertStatus(200)->assertJsonCount(4, 'achievement_previews');

        $previews = collect($res->json('achievement_previews'));

        $first = $previews->firstWhere('code', 'first_upcycle');
        $this->assertTrue($first['is_unlocked']);
        $this->assertEquals('unlocked', $first['status']);
        $this->assertEquals('Diraih', $first['status_label']);
        $this->assertEquals('30 Des 2026', $first['achieved_at_formatted']);

        $eco = $previews->firstWhere('code', 'eco_guardian_200');
        $this->assertTrue($eco['is_unlocked']);
        $this->assertEquals('Diraih', $eco['status_label']);

        $plastic = $previews->firstWhere('code', 'recycle_plastic_bottles_50');
        $this->assertFalse($plastic['is_unlocked']);
        $this->assertEquals('Terkunci', $plastic['status_label']);
        $this->assertEquals('0/50', $plastic['progress_text']);
    }
}
