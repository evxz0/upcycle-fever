<?php

namespace App\Services\Game;

use App\Models\CustomerOrder;
use App\Models\StageSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StageService
{
    public const DEFAULT_DURATION = 120;

    public const DEFAULT_SPAWN_INTERVAL = 15;

    protected AchievementService $achievementService;

    public function __construct(
        protected ServingService $servingService,
        protected EcoImpactService $impact,
        ?AchievementService $achievementService = null
    ) {
        $this->achievementService = $achievementService ?? app(AchievementService::class);
    }

    /**
     * Ambil sesi stage yang sedang aktif untuk user, atau mulai sesi baru jika tidak ada / sudah habis.
     */
    public function getOrStartStage(
        ?int $userId,
        int $stageNumber = 1,
        int $duration = self::DEFAULT_DURATION,
        int $spawnInterval = self::DEFAULT_SPAWN_INTERVAL
    ): StageSession {
        $existing = StageSession::forPlayer($userId)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if ($existing && $existing->remainingSeconds() > 0) {
            $this->syncExpiredOrders($existing);
            if (! $existing->orders()->where('status', 'waiting')->exists()) {
                $this->servingService->spawnCustomer($userId, 0, $existing->id, $existing->stage_number);
            }

            return $existing->fresh();
        }

        return $this->startNewStage($userId, $stageNumber, $duration, $spawnInterval);
    }

    /**
     * Mulai sesi stage baru secara paksa (menutup sesi lama jika masih aktif).
     */
    public function startNewStage(
        ?int $userId,
        int $stageNumber = 1,
        int $duration = self::DEFAULT_DURATION,
        int $spawnInterval = self::DEFAULT_SPAWN_INTERVAL
    ): StageSession {
        $previous = StageSession::forPlayer($userId)->where('status', 'active')->get();
        foreach ($previous as $stage) {
            $this->finishStage($userId, $stage->id);
        }

        CustomerOrder::where('user_id', $userId)
            ->when(! $userId, fn ($query) => $query->where('stage_session_id', session('guest_stage_id', 0)))
            ->where('status', 'waiting')
            ->update(['status' => 'expired', 'patience_remaining' => 0]);

        $now = now();
        $stage = StageSession::create([
            'user_id' => $userId,
            'stage_number' => $stageNumber,
            'duration_seconds' => $duration,
            'spawn_interval_seconds' => $spawnInterval,
            'started_at' => $now,
            'ends_at' => $now->copy()->addSeconds($duration),
            'status' => 'active',
        ]);

        if (! $userId) {
            session(['guest_stage_id' => $stage->id]);
        }

        // Munculkan 1 pelanggan awal agar pemain langsung memiliki pesanan saat stage mulai
        $this->servingService->spawnCustomer($userId, 0, $stage->id, $stageNumber);

        return $stage;
    }

    /**
     * Munculkan pesanan pelanggan baru secara berkala sesuai laju spawn stage (PBI-010).
     */
    public function spawnPeriodicOrder(?int $userId, int $stageSessionId): array
    {
        $stage = StageSession::forPlayer($userId)->whereKey($stageSessionId)
            ->first();

        if (! $stage) {
            return ['success' => false, 'message' => 'Sesi stage tidak ditemukan.'];
        }

        if ($stage->status !== 'active' || $stage->remainingSeconds() <= 0) {
            $recap = $this->finishStage($userId, $stage->id);

            return [
                'success' => false,
                'stage_ended' => true,
                'message' => 'Waktu sesi stage telah berakhir.',
                'recap' => $recap['recap'] ?? null,
                'newly_unlocked_achievements' => $recap['newly_unlocked_achievements'] ?? [],
            ];
        }

        $this->syncExpiredOrders($stage);

        $waitingOrders = CustomerOrder::where('stage_session_id', $stage->id)
            ->where('status', 'waiting')
            ->orderBy('slot_index')
            ->get();

        // Batas maksimal antrean di counter (3 slot)
        if ($waitingOrders->count() >= ServingService::MAX_SLOTS) {
            return [
                'success' => true,
                'spawned' => false,
                'reason' => 'Antrean pelanggan sudah penuh.',
                'remaining_seconds' => $stage->remainingSeconds(),
                'customers' => $this->servingService->getStageCustomers($stage),
            ];
        }

        // Validasi laju spawn: jika antrean tidak kosong, wajib menunggu interval spawn_interval_seconds
        if ($waitingOrders->isNotEmpty()) {
            $lastOrder = CustomerOrder::where('stage_session_id', $stage->id)
                ->latest('spawned_at')
                ->latest('id')
                ->first();

            if ($lastOrder && $lastOrder->spawned_at) {
                $elapsed = (int) $lastOrder->spawned_at->diffInSeconds(now(), false);
                if ($elapsed < $stage->spawn_interval_seconds) {
                    return [
                        'success' => true,
                        'spawned' => false,
                        'reason' => 'Belum mencapai interval spawn berikutnya.',
                        'next_spawn_in' => $stage->spawn_interval_seconds - max(0, $elapsed),
                        'remaining_seconds' => $stage->remainingSeconds(),
                        'customers' => $this->servingService->getStageCustomers($stage),
                    ];
                }
            }
        }

        // Cari slot kosong pertama (0..2)
        $occupiedSlots = $waitingOrders->pluck('slot_index')->toArray();
        $freeSlot = null;
        for ($i = 0; $i < ServingService::MAX_SLOTS; $i++) {
            if (! in_array($i, $occupiedSlots)) {
                $freeSlot = $i;
                break;
            }
        }

        if ($freeSlot === null) {
            return [
                'success' => true,
                'spawned' => false,
                'remaining_seconds' => $stage->remainingSeconds(),
                'customers' => $this->servingService->getStageCustomers($stage),
            ];
        }

        $newOrder = $this->servingService->spawnCustomer($userId, $freeSlot, $stage->id, $stage->stage_number);

        return [
            'success' => true,
            'spawned' => (bool) $newOrder,
            'order' => $newOrder ? $this->servingService->formatOrder($newOrder) : null,
            'remaining_seconds' => $stage->remainingSeconds(),
            'customers' => $this->servingService->getStageCustomers($stage),
        ];
    }

    /**
     * Akhiri sesi stage saat timer mencapai 0 dan kembalikan rekapitulasi skor (PBI-010 AC 2).
     */
    public function finishStage(?int $userId, int $stageSessionId): array
    {
        $newlyUnlockedAchievements = [];
        $saved = false;

        $recap = DB::transaction(function () use ($userId, $stageSessionId, &$saved, &$newlyUnlockedAchievements) {
            $stage = StageSession::forPlayer($userId)->whereKey($stageSessionId)
                ->lockForUpdate()
                ->first();

            if (! $stage) {
                return null;
            }

            $active = $stage->status === 'active';
            if ($active) {
                $this->syncExpiredOrders($stage);

                $stage->update([
                    'status' => 'completed',
                    'ended_at' => now(),
                ]);

                // Tutup pesanan yang masih menunggu saat bel waktu habis tanpa menambah penalti expired
                CustomerOrder::where('stage_session_id', $stage->id)
                    ->where('status', 'waiting')
                    ->update(['status' => 'expired', 'patience_remaining' => 0]);

                $stage->refresh();

                // PBI-030: Evaluasi dan simpan lencana baru dari total kumulatif pemain
                if ($userId) {
                    $user = User::find($userId);
                    if ($user) {
                        $newlyUnlockedAchievements = $this->achievementService->evaluateAndUnlockForUser($user);
                    }
                }
            } elseif ($userId) {
                $report = DB::table('eco_impact_reports')->where('stage_session_id', $stage->id)->first();
                if ($report) {
                    return json_decode($report->summary, true, flags: JSON_THROW_ON_ERROR)
                        + ['narrative' => $report->narrative, 'source' => $report->source];
                }
            }

            $summary = $this->impact->summarize($stage);
            $fallback = $this->impact->fallback($summary);
            if ($active && $userId) {
                $this->impact->save($stage, $summary, $fallback);
                $saved = true;
            }

            return $summary + ['narrative' => $fallback, 'source' => 'fallback'];
        });

        if (! $recap) {
            return ['success' => false, 'message' => 'Sesi stage tidak ditemukan.'];
        }

        // Jangan menahan kunci stage selama menunggu Gemini.
        if ($saved && ($narrative = $this->impact->generateNarrative($recap))) {
            $recap['narrative'] = $narrative;
            $recap['source'] = 'gemini';
            DB::table('eco_impact_reports')->where('stage_session_id', $stageSessionId)
                ->update(['narrative' => $narrative, 'source' => 'gemini', 'updated_at' => now()]);
        }

        $user = $userId ? User::find($userId) : null;
        $recap['player_totals'] = [
            'coins' => $user->coins ?? $recap['coins_earned'],
            'eco_points' => $user->eco_points ?? $recap['eco_points_earned'],
            'xp' => $user->xp ?? $recap['xp_earned'],
        ];

        return [
            'success' => true,
            'message' => 'Sesi stage berakhir! Berikut rekapitulasi skor Anda.',
            'newly_unlocked_achievements' => $newlyUnlockedAchievements,
            'recap' => $recap,
        ];
    }

    /**
     * Format state sesi stage untuk dikirim ke view/JSON.
     */
    public function formatStageState(StageSession $stage): array
    {
        return [
            'id' => $stage->id,
            'stage_number' => $stage->stage_number,
            'duration_seconds' => $stage->duration_seconds,
            'spawn_interval_seconds' => $stage->spawn_interval_seconds,
            'remaining_seconds' => $stage->remainingSeconds(),
            'status' => $stage->status,
            'orders_completed' => $stage->orders_completed,
            'orders_expired' => $stage->orders_expired,
            'coins_earned' => $stage->coins_earned,
            'eco_points_earned' => $stage->eco_points_earned,
            'xp_earned' => $stage->xp_earned,
        ];
    }

    /**
     * Sinkronisasi pesanan yang kesabarannya sudah habis berdasarkan expires_at server.
     */
    protected function syncExpiredOrders(StageSession $stage): void
    {
        $expiredCount = CustomerOrder::where('stage_session_id', $stage->id)
            ->where('status', 'waiting')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => 'expired',
                'patience_remaining' => 0,
            ]);

        if ($expiredCount > 0) {
            $stage->increment('orders_expired', $expiredCount);
            $this->servingService->applyExpirePenalty($stage->user_id, $expiredCount);
        }
    }
}
