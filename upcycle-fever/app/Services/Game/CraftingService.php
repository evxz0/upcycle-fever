<?php

namespace App\Services\Game;

use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\StageSession;
use App\Models\Tool;
use App\Models\UserTool;
use App\Services\Ai\GeminiService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CraftingService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function getTools(): Collection
    {
        return Tool::all();
    }

    public function getRecipes(?int $userId = null): Collection
    {
        return Recipe::with(['tool', 'ingredients'])
            ->availableForUser($userId)
            ->get();
    }

    /**
     * Cari resep yang cocok berdasarkan kumpulan material_ids dan tool_id
     */
    public function findMatchingRecipe(array $materialIds, int $toolId): ?Recipe
    {
        if (empty($materialIds) || empty($toolId)) {
            return null;
        }

        $materialCounts = array_count_values($materialIds);
        ksort($materialCounts);

        $recipes = Recipe::with('ingredients')->where('tool_id', $toolId)->get();

        foreach ($recipes as $recipe) {
            $requiredCounts = [];
            foreach ($recipe->ingredients as $ingredient) {
                $requiredCounts[$ingredient->id] = (int) $ingredient->pivot->quantity;
            }
            ksort($requiredCounts);

            if ($materialCounts === $requiredCounts) {
                return $recipe;
            }
        }

        return null;
    }

    /**
     * Memproses perakitan bahan di meja kerja (PBI-008 & PBI-009)
     * Menggunakan DB::transaction() agar pengurangan bahan & penambahan produk jadi bersifat atomik.
     */
    public function craft(?int $userId, array $materialIds, int $toolId, ?int $stageSessionId = null): array
    {
        $tool = Tool::find($toolId);
        if (! $tool) {
            return [
                'success' => false,
                'message' => 'Pilih salah satu perkakas kerja terlebih dahulu sebelum merakit.',
            ];
        }

        $recipe = $this->findMatchingRecipe($materialIds, $toolId);

        // PBI-009 AC 2 / PBI-005 AC 2: Jika kombinasi salah, sistem menolak dan tidak mengurangi stok
        if (! $recipe) {
            return [
                'success' => false,
                'message' => 'Kombinasi bahan sampah dan perkakas tidak cocok dengan formula resep manapun. Periksa kembali buku panduan resep!',
            ];
        }

        // PBI-027: Pastikan pemain tidak dapat merakit resep tingkat lanjut yang masih terkunci
        if (! $recipe->isUnlockedForUser($userId)) {
            return [
                'success' => false,
                'code' => 'RECIPE_LOCKED',
                'message' => "Resep {$recipe->name} masih terkunci! Buka cetak birunya di Tool Shop terlebih dahulu.",
            ];
        }

        $isFirstCraft = false;
        $error = DB::transaction(function () use ($userId, $stageSessionId, $recipe, &$isFirstCraft) {
            $stage = StageSession::forPlayer($userId)->where('status', 'active')
                ->when($stageSessionId, fn ($query) => $query->whereKey($stageSessionId))
                ->latest('id')->lockForUpdate()->first();
            $active = $stage && $stage->remainingSeconds() > 0;
            if ($stageSessionId && ! $active) {
                return 'Sesi stage tidak ditemukan atau sudah berakhir.';
            }

            if ($userId) {
                $stock = InventoryItem::where('user_id', $userId)->materials()
                    ->whereIn('material_id', $recipe->ingredients->modelKeys())
                    ->lockForUpdate()->get()->keyBy('material_id');
                foreach ($recipe->ingredients as $ingredient) {
                    $available = $stock->get($ingredient->id)?->quantity ?? 0;
                    $required = $ingredient->pivot->quantity;
                    if ($available < $required) {
                        return "Gagal merakit: Stok bahan '{$ingredient->name}' tidak mencukupi di inventaris (tersisa: {$available}, dibutuhkan: {$required}).";
                    }
                }
                foreach ($recipe->ingredients as $ingredient) {
                    $stock[$ingredient->id]->decrement('quantity', $ingredient->pivot->quantity);
                }
                $isFirstCraft = $this->inventoryService->addProductToInventory($userId, $recipe->id, 1)->wasRecentlyCreated;
            }

            if ($active) {
                $counts = $stage->processed_materials ?? [];
                foreach ($recipe->ingredients as $ingredient) {
                    $category = $ingredient->category;
                    $counts[$category] = ($counts[$category] ?? 0) + $ingredient->pivot->quantity;
                }
                $stage->processed_materials = $counts;
                $stage->save();
            }

            return null;
        });
        if ($error) {
            return ['success' => false, 'message' => $error];
        }
        if (! $userId) {
            // Mode tamu: lacak resep yang sudah dirakit di session
            if (request()->hasSession()) {
                $unlocked = session()->get('unlocked_recipes', []);
                $isFirstCraft = ! in_array($recipe->id, $unlocked);
                if ($isFirstCraft) {
                    $unlocked[] = $recipe->id;
                    session()->put('unlocked_recipes', $unlocked);
                }
            } else {
                $isFirstCraft = true;
            }
        }

        // Ambil stok inventaris terkini untuk pembaruan reaktif frontend tanpa reload penuh
        $updatedInventory = $this->inventoryService->getUserInventory($userId);

        // Hitung efisiensi durasi kerja berdasarkan level alat pemain saat ini (PBI-026)
        $toolLevel = 1;
        if ($userId) {
            $storedLevel = UserTool::where('user_id', $userId)
                ->where('tool_id', $tool->id)
                ->value('level');
            if ($storedLevel !== null) {
                $toolLevel = max(1, min(max(1, (int) $tool->max_level), (int) $storedLevel));
            }
        }
        $craftDurationMs = $tool->craftDurationMsForLevel($toolLevel);
        $speedBonusPercent = $tool->speedBonusPercentForLevel($toolLevel);

        // PBI-019 & PBI-021: Siapkan data Upcycling Blueprint (hanya untuk craft pertama kali)
        $blueprint = $isFirstCraft ? $this->getOrGenerateBlueprint($recipe) : null;

        return [
            'success' => true,
            'message' => "Selamat! Anda berhasil merakit {$recipe->name}!",
            'show_blueprint_modal' => $isFirstCraft,
            'blueprint' => $blueprint,
            'crafting_meta' => [
                'tool_id' => $tool->id,
                'tool_name' => $tool->name,
                'tool_level' => $toolLevel,
                'craft_duration_ms' => $craftDurationMs,
                'speed_bonus_percent' => $speedBonusPercent,
            ],
            'product' => [
                'id' => $recipe->id,
                'name' => $recipe->name,
                'output_icon' => $recipe->output_icon,
                'description' => $recipe->description,
                'eco_points' => $recipe->eco_points,
                'coin_reward' => $recipe->coin_reward,
                'tool_name' => $tool->name,
                'tool_level' => $toolLevel,
                'craft_duration_ms' => $craftDurationMs,
                'speed_bonus_percent' => $speedBonusPercent,
            ],
            'updated_inventory' => $updatedInventory,
        ];
    }

    /**
     * PBI-021 (F-07): Ambil fakta unik & nilai guna resep dari cache DB,
     * atau generate via Gemini API sekali saja lalu simpan ke DB.
     */
    public function getOrGenerateBlueprint(Recipe $recipe): array
    {
        $recipe->loadMissing('ingredients');
        $baseMaterials = $recipe->ingredients->map(fn ($ing) => [
            'name' => $ing->name,
            'icon' => $ing->icon,
            'quantity' => (int) ($ing->pivot->quantity ?? 1),
        ])->values()->toArray();

        // AC 2: Jika sudah tersimpan di basis data, langsung kembalikan tanpa memanggil Gemini API
        if (! empty($recipe->estimated_utility_value) && ! empty($recipe->fun_fact)) {
            return [
                'craft_name' => $recipe->name,
                'output_icon' => $recipe->output_icon,
                'base_materials' => $baseMaterials,
                'estimated_utility_value' => $recipe->estimated_utility_value,
                'fun_fact' => $recipe->fun_fact,
                'eco_points' => $recipe->eco_points,
                'coin_reward' => $recipe->coin_reward,
                'source' => 'database_cache',
            ];
        }

        // AC 1: Belum ada di DB -> generate via Gemini API lalu simpan permanen ke DB
        $materialsText = collect($baseMaterials)->pluck('name')->implode(', ');
        $generated = app(GeminiService::class)->generateBlueprint(
            $recipe->name,
            $materialsText,
            $recipe->estimated_utility_value,
            $recipe->fun_fact
        );

        $recipe->update([
            'estimated_utility_value' => $generated['estimated_utility_value'],
            'fun_fact' => $generated['fun_fact'],
        ]);

        return [
            'craft_name' => $recipe->name,
            'output_icon' => $recipe->output_icon,
            'base_materials' => $baseMaterials,
            'estimated_utility_value' => $recipe->estimated_utility_value,
            'fun_fact' => $recipe->fun_fact,
            'eco_points' => $recipe->eco_points,
            'coin_reward' => $recipe->coin_reward,
            'source' => 'gemini_api',
        ];
    }
}
