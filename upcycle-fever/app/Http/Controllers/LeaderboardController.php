<?php

namespace App\Http\Controllers;

use App\Services\Leaderboard\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function __construct(
        protected LeaderboardService $leaderboardService
    ) {}

    /**
     * GET /leaderboard — Halaman Papan Peringkat Global publik (dapat diakses tanpa login).
     */
    public function index(): View
    {
        return view('leaderboard.index');
    }

    /**
     * GET /api/leaderboard — Endpoint API publik 10 skor tertinggi pemain terdaftar + preview 4 lencana.
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $payload = $this->leaderboardService->getPublicLeaderboard($request->user());

        return response()->json([
            'success'              => true,
            'data'                 => $payload['data'],
            'achievement_previews' => $payload['achievement_previews'],
            'meta'                 => $payload['meta'],
        ]);
    }
}
