<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Recipe;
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
}
