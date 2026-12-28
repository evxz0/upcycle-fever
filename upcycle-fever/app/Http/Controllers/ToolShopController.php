<?php

namespace App\Http\Controllers;

use App\Services\Game\ToolShopService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ToolShopController extends Controller
{
    public function __construct(
        protected ToolShopService $toolShopService
    ) {}

    /**
     * GET /tool-shop — Halaman Katalog Tool Shop (PBI-025, PBI-026, & PBI-027).
     */
    public function index(Request $request): View
    {
        $catalog        = $this->toolShopService->getCatalog($request->user());
        $recipesCatalog = $this->toolShopService->getRecipesCatalog($request->user());

        return view('tool-shop.index', compact('catalog', 'recipesCatalog'));
    }

    /**
     * GET /api/tool-shop — Endpoint API katalog perkakas studio beserta status level pemain.
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $catalog = $this->toolShopService->getCatalog($request->user());

        return response()->json(array_merge(['success' => true], $catalog));
    }

    /**
     * POST /api/tool-shop/upgrade — Transaksi atomik upgrade alat kerja pemain (PBI-026).
     */
    public function apiUpgrade(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tool_id' => 'required|integer|exists:tools,id',
        ]);

        $result = $this->toolShopService->upgradeTool(
            $request->user(),
            (int) $validated['tool_id']
        );

        $status = $result['status'] ?? ($result['success'] ? 200 : 422);
        unset($result['status']);

        return response()->json($result, $status);
    }

    /**
     * GET /api/tool-shop/recipes — Endpoint API daftar cetak biru resep di Tool Shop (PBI-027).
     */
    public function apiRecipes(Request $request): JsonResponse
    {
        $recipesCatalog = $this->toolShopService->getRecipesCatalog($request->user());

        return response()->json(array_merge(['success' => true], $recipesCatalog));
    }

    /**
     * POST /api/tool-shop/recipes/unlock — Transaksi atomik pembukaan resep tingkat lanjut (PBI-027).
     */
    public function apiUnlockRecipe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recipe_id' => 'required|integer|exists:recipes,id',
        ]);

        $result = $this->toolShopService->unlockRecipe(
            $request->user(),
            (int) $validated['recipe_id']
        );

        $status = $result['status'] ?? ($result['success'] ? 200 : 422);
        unset($result['status']);

        return response()->json($result, $status);
    }
}

