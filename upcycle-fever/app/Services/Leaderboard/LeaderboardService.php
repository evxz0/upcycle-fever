<?php

namespace App\Services\Leaderboard;

use App\Models\Achievement;
use App\Models\User;
use App\Services\Game\AchievementService;
use App\Services\Game\ServingService;
use Illuminate\Support\Facades\DB;

class LeaderboardService
{
    public const TOP_LIMIT = 10;
    public const PREVIEW_ACHIEVEMENTS_LIMIT = 4;
    public const DEFAULT_AVATAR = '🧑‍🌾';

    protected AchievementService $achievementService;

    public function __construct(?AchievementService $achievementService = null)
    {
        $this->achievementService = $achievementService ?? app(AchievementService::class);
    }

    /**
     * Ambil data lengkap papan peringkat publik (10 skor tertinggi pemain terdaftar aktif
     * tanpa informasi pribadi + preview 4 lencana: terkunci untuk tamu, status aktual untuk pemain login).
     */
    public function getPublicLeaderboard(
        ?User $user = null,
        int $limit = self::TOP_LIMIT,
        int $previewLimit = self::PREVIEW_ACHIEVEMENTS_LIMIT
    ): array {
        $entries = $this->getTopPlayers($limit);
        $achievementPreviews = $user
            ? $this->getUserAchievementPreviews($user, $previewLimit)
            : $this->getLockedAchievementPreviews($previewLimit);

        return [
            'data'                 => $entries,
            'achievement_previews' => $achievementPreviews,
            'meta'                 => [
                'limit'       => $limit,
                'total_shown' => count($entries),
            ],
        ];
    }

    /**
     * Query 10 skor tertinggi pemain terdaftar aktif tanpa membocorkan email atau data pribadi.
     */
    public function getTopPlayers(int $limit = self::TOP_LIMIT): array
    {
        $penalty = ServingService::EXPIRE_SCORE_PENALTY;

        $stageTotalsSubquery = DB::table('stage_sessions')
            ->selectRaw(
                'user_id, SUM(CASE WHEN (coins_earned + (eco_points_earned * 2)) > (orders_expired * ?) THEN (coins_earned + (eco_points_earned * 2)) - (orders_expired * ?) ELSE 0 END) AS stage_score_total',
                [$penalty, $penalty]
            )
            ->where('status', 'completed')
            ->whereNotNull('user_id')
            ->groupBy('user_id');

        $rows = DB::table('users')
            ->leftJoinSub($stageTotalsSubquery, 'stage_scores', function ($join) {
                $join->on('users.id', '=', 'stage_scores.user_id');
            })
            ->where('users.role', 'player')
            ->where('users.is_active', true)
            ->select([
                'users.name',
                'users.preferences',
                'users.coins',
                'users.eco_points',
            ])
            ->selectRaw(
                'CASE WHEN COALESCE(stage_scores.stage_score_total, 0) > (COALESCE(users.coins, 0) + (COALESCE(users.eco_points, 0) * 2)) '
                . 'THEN COALESCE(stage_scores.stage_score_total, 0) '
                . 'ELSE (COALESCE(users.coins, 0) + (COALESCE(users.eco_points, 0) * 2)) END AS global_score'
            )
            ->orderByDesc('global_score')
            ->orderByDesc('users.eco_points')
            ->orderBy('users.id')
            ->limit($limit)
            ->get();

        return $rows->values()->map(function ($row, int $index) {
            $prefs = is_string($row->preferences)
                ? json_decode($row->preferences, true)
                : (is_array($row->preferences) ? $row->preferences : []);

            $avatar = is_array($prefs) && !empty($prefs['avatar']) && is_string($prefs['avatar'])
                ? $prefs['avatar']
                : self::DEFAULT_AVATAR;

            return [
                'rank'       => $index + 1,
                'name'       => (string) $row->name,
                'avatar'     => $avatar,
                'score'      => (int) $row->global_score,
                'eco_points' => (int) ($row->eco_points ?? 0),
            ];
        })->all();
    }

    /**
     * Ambil preview 4 lencana beserta status aktual (diraih/terkunci & progres) untuk pemain yang login.
     */
    public function getUserAchievementPreviews(User $user, int $limit = self::PREVIEW_ACHIEVEMENTS_LIMIT): array
    {
        $gallery = $this->achievementService->getUserAchievementsGallery($user);

        return array_slice($gallery['data'], 0, $limit);
    }

    /**
     * Ambil preview 4 lencana dalam keadaan terkunci untuk ditampilkan kepada tamu di leaderboard.
     */
    public function getLockedAchievementPreviews(int $limit = self::PREVIEW_ACHIEVEMENTS_LIMIT): array
    {
        return Achievement::orderBy('sort_order')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(function (Achievement $achievement) {
                return [
                    'code'                  => $achievement->code,
                    'icon'                  => $achievement->icon,
                    'name'                  => $achievement->name,
                    'criteria'              => $achievement->criteria_label,
                    'hint'                  => $achievement->hint,
                    'target'                => (int) $achievement->target,
                    'status'                => 'locked',
                    'status_label'          => 'Terkunci',
                    'is_unlocked'           => false,
                    'achieved_at'           => null,
                    'achieved_at_formatted' => null,
                    'progress_text'         => null,
                    'progress_percent'      => 0,
                ];
            })
            ->values()
            ->all();
    }
}
