<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Services\Game\CraftingService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class BlueprintController extends Controller
{
    /**
     * Halaman publik Galeri Katalog Upcycling Blueprint (PBI-020 / F-07).
     * Dapat diakses langsung tanpa login; jika login sebagai pemain, menampilkan status resep yang sudah dibuka.
     */
    public function index(): View
    {
        $recipes = Recipe::with(['tool', 'ingredients'])->get();

        $unlockedRecipeIds = auth()->check()
            ? InventoryItem::where('user_id', auth()->id())
                ->where('item_type', 'product')
                ->pluck('recipe_id')
                ->filter()
                ->unique()
                ->values()
                ->toArray()
            : [];

        return view('blueprints.index', compact('recipes', 'unlockedRecipeIds'));
    }

    /**
     * API Endpoint (PBI-021): Ambil fakta unik & blueprint resep dengan caching basis data.
     */
    public function apiFunFact(Recipe $recipe, CraftingService $craftingService): JsonResponse
    {
        $data = $craftingService->getOrGenerateBlueprint($recipe);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }
}
