<?php

namespace App\Services\Game;

use App\Models\Achievement;
use App\Models\CustomerOrder;
use App\Models\StageSession;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AchievementService
{
    private const MONTHS_ID = [
        1  => 'Jan',
        2  => 'Feb',
        3  => 'Mar',
        4  => 'Apr',
        5  => 'Mei',
        6  => 'Jun',
        7  => 'Jul',
        8  => 'Agu',
        9  => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * Ambil seluruh daftar lencana beserta status diraih/terkunci dan progres untuk pemain.
     */
    public function getUserAchievementsGallery(User $user): array
    {
        $achievements = Achievement::orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $unlockedMap = UserAchievement::where('user_id', $user->id)
            ->get()
            ->keyBy('achievement_id');

        $metrics = $this->resolveUserMetrics($user);

        $items = $achievements->map(function (Achievement $achievement) use ($unlockedMap, $metrics) {
            /** @var UserAchievement|null $record */
            $record = $unlockedMap->get($achievement->id);
            $isUnlocked = $record !== null;
            $target = max(1, (int) $achievement->target);

            $rawProgress = (int) ($metrics[$achievement->criteria_type] ?? 0);
            $progress = $isUnlocked ? $target : min($target, max(0, $rawProgress));
            $progressPercent = $isUnlocked ? 100 : (int) round(($progress / $target) * 100);

            return [
                'id'                    => $achievement->id,
                'code'                  => $achievement->code,
                'icon'                  => $achievement->icon,
                'name'                  => $achievement->name,
                'criteria_type'         => $achievement->criteria_type,
                'criteria'              => $achievement->criteria_label,
                'hint'                  => $achievement->hint,
                'target'                => $target,
                'progress'              => $progress,
                'progress_text'         => "{$progress}/{$target}",
                'progress_percent'      => max(0, min(100, $progressPercent)),
                'status'                => $isUnlocked ? 'unlocked' : 'locked',
                'status_label'          => $isUnlocked ? 'Diraih' : 'Terkunci',
                'is_unlocked'           => $isUnlocked,
                'achieved_at'           => $record?->achieved_at?->toIso8601String(),
                'achieved_at_formatted' => $record?->achieved_at ? $this->formatDateIndonesian($record->achieved_at) : null,
            ];
        })->values()->all();

        $totalCount = count($items);
        $unlockedCount = count(array_filter($items, fn(array $item) => $item['is_unlocked']));
        $lockedCount = $totalCount - $unlockedCount;
        $overallPercent = $totalCount > 0 ? (int) round(($unlockedCount / $totalCount) * 100) : 0;

        return [
            'summary' => [
                'unlocked_count'   => $unlockedCount,
                'locked_count'     => $lockedCount,
                'total_count'      => $totalCount,
                'progress_percent' => $overallPercent,
                'progress_label'   => "{$unlockedCount} dari {$totalCount} diraih",
            ],
            'data' => $items,
        ];
    }

    /**
     * PBI-030: Evaluasi seluruh kriteria kumulatif pemain di akhir sesi stage,
     * simpan lencana baru ke user_achievements tanpa duplikat, dan kembalikan
     * daftar lencana yang baru saja terbuka pada evaluasi ini.
     */
    public function evaluateAndUnlockForUser(User $user): array
    {
        $achievements = Achievement::orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($achievements->isEmpty()) {
            return [];
        }

        $alreadyUnlockedIds = UserAchievement::where('user_id', $user->id)
            ->pluck('achievement_id')
            ->map(fn($id) => (int) $id)
            ->all();

        $metrics = $this->resolveUserMetrics($user);
        $now = now();
        $newlyUnlocked = [];

        foreach ($achievements as $achievement) {
            if (in_array((int) $achievement->id, $alreadyUnlockedIds, true)) {
                continue;
            }

            $target = max(1, (int) $achievement->target);
            $currentValue = (int) ($metrics[$achievement->criteria_type] ?? 0);

            if ($currentValue < $target) {
                continue;
            }

            $inserted = DB::table('user_achievements')->insertOrIgnore([
                'user_id'        => $user->id,
                'achievement_id' => $achievement->id,
                'achieved_at'    => $now,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);

            if ($inserted > 0) {
                $newlyUnlocked[] = [
                    'id'                    => $achievement->id,
                    'code'                  => $achievement->code,
                    'icon'                  => $achievement->icon,
                    'name'                  => $achievement->name,
                    'criteria_type'         => $achievement->criteria_type,
                    'criteria'              => $achievement->criteria_label,
                    'target'                => $target,
                    'achieved_at'           => $now->toIso8601String(),
                    'achieved_at_formatted' => $this->formatDateIndonesian($now),
                ];
            }
        }

        return $newlyUnlocked;
    }

    /**
     * Hitung metrik progres aktual pemain dari tabel gameplay untuk berbagai jenis kriteria.
     */
    public function resolveUserMetrics(User $user): array
    {
        $plasticFromOrders = (int) DB::table('customer_orders')
            ->join('recipe_ingredients', 'customer_orders.recipe_id', '=', 'recipe_ingredients.recipe_id')
            ->join('materials', 'recipe_ingredients.material_id', '=', 'materials.id')
            ->where('customer_orders.user_id', $user->id)
            ->where('customer_orders.status', 'completed')
            ->where('materials.slug', 'botol-plastik-pet')
            ->sum('recipe_ingredients.quantity');

        $completedOrdersCount = CustomerOrder::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();

        $stageOrdersSum = (int) StageSession::where('user_id', $user->id)
            ->sum('orders_completed');

        $stagesCompleted = StageSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();

        $savedProgress = data_get($user->preferences, 'achievement_progress', []);
        if (!is_array($savedProgress)) {
            $savedProgress = [];
        }

        return [
            'plastic_bottles_recycled' => max($plasticFromOrders, (int) ($savedProgress['plastic_bottles_recycled'] ?? 0)),
            'orders_completed'         => max($completedOrdersCount, $stageOrdersSum, (int) ($savedProgress['orders_completed'] ?? 0)),
            'eco_points'               => max(0, (int) ($user->eco_points ?? 0)),
            'coins'                    => max(0, (int) ($user->coins ?? 0)),
            'stages_completed'         => max($stagesCompleted, (int) ($savedProgress['stages_completed'] ?? 0)),
            'xp'                       => max(0, (int) ($user->xp ?? 0)),
        ];
    }

    /**
     * Format tanggal dalam Bahasa Indonesia yang konsisten (mis. "10 Des 2026").
     */
    protected function formatDateIndonesian(Carbon $date): string
    {
        $month = self::MONTHS_ID[$date->month] ?? $date->format('M');

        return "{$date->day} {$month} {$date->year}";
    }
}
