<?php

namespace App\Http\Controllers;

use App\Services\Game\CraftingService;
use App\Services\Game\ToolShopService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CraftingController extends Controller
{
    public function __construct(
        protected CraftingService $craftingService
    ) {}

    /**
     * API Endpoint: Proses perakitan produk di Meja Kerja (PBI-005)
     */
    public function apiCraft(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'material_ids' => 'required|array|min:1|max:4',
            'material_ids.*' => 'integer|exists:materials,id',
            'tool_id' => 'required|integer|exists:tools,id',
            'stage_session_id' => 'nullable|integer|min:1',
        ]);

        $userId = auth()->id();
        $result = $this->craftingService->craft(
            $userId,
            $validated['material_ids'],
            $validated['tool_id'],
            $validated['stage_session_id'] ?? null
        );

        $status = $result['success'] ? 200 : 422;

        return response()->json($result, $status);
    }

    /**
     * API Endpoint: Daftar Resep Upcycling aktif pemain (PBI-027)
     */
    public function apiRecipes(): JsonResponse
    {
        $recipes = $this->craftingService->getRecipes(auth()->id());

        return response()->json([
            'success' => true,
            'count' => $recipes->count(),
            'data' => $recipes,
        ]);
    }

    /**
     * API Endpoint: Daftar Alat Kerja (Tools) beserta level & durasi crafting pemain (PBI-026)
     */
    public function apiTools(ToolShopService $toolShopService): JsonResponse
    {
        $tools = $toolShopService->getToolsWithUserLevels(auth()->id());

        return response()->json([
            'success' => true,
            'count' => count($tools),
            'data' => $tools,
        ]);
    }
}
