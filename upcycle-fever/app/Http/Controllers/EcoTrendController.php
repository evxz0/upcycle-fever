<?php

namespace App\Http\Controllers;

use App\Services\Game\EcoTrendService;
use Illuminate\Http\JsonResponse;

class EcoTrendController extends Controller
{
    public function __construct(
        protected EcoTrendService $ecoTrendService
    ) {}

    /**
     * GET /api/game/eco-trend/active — Ambil tren lingkungan mingguan yang sedang aktif (PBI-016).
     */
    public function apiActive(): JsonResponse
    {
        $trend = $this->ecoTrendService->getActiveTrend();

        return response()->json([
            'success' => true,
            'data'    => $this->ecoTrendService->formatTrend($trend),
        ]);
    }

    /**
     * POST /api/eco-trends/refresh — Pemicu pembaruan narasi Eco-Trend via Gemini API / Fallback (PBI-018).
     */
    public function apiRefresh(): JsonResponse
    {
        $result = $this->ecoTrendService->refreshWeeklyTrend();

        return response()->json([
            'success'       => $result['success'],
            'source'        => $result['source'],
            'fallback_used' => $result['fallback_used'],
            'reason'        => $result['reason'],
            'data'          => $result['trend'],
        ], $result['success'] ? 200 : 500);
    }
}
