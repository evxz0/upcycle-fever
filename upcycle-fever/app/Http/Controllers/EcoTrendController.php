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
}
