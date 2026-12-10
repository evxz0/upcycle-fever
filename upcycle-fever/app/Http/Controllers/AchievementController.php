<?php

namespace App\Http\Controllers;

use App\Services\Game\AchievementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AchievementController extends Controller
{
    public function __construct(
        protected AchievementService $achievementService
    ) {}

    /**
     * GET /achievements — Halaman Galeri Lencana dan Daftar Pencapaian (PBI-029).
     */
    public function index(): View
    {
        return view('achievements.index');
    }

    /**
     * GET /api/achievements — Endpoint API (wajib login) daftar semua lencana, status, dan progres.
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $gallery = $this->achievementService->getUserAchievementsGallery($request->user());

        return response()->json([
            'success' => true,
            'summary' => $gallery['summary'],
            'data'    => $gallery['data'],
        ]);
    }
}
