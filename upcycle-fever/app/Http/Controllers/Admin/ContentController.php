<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Material;
use App\Models\Recipe;
use App\Models\Tool;
use App\Models\WasteCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentController extends Controller
{
    public const CRITERIA_TYPES = [
        'orders_completed'         => 'Pesanan Selesai',
        'plastic_bottles_recycled' => 'Botol Plastik Didaur Ulang',
        'eco_points'               => 'Total Eco-Points',
        'coins'                    => 'Saldo Koin Studio',
        'stages_completed'         => 'Sesi Stage Selesai',
        'xp'                       => 'Total XP Studio',
    ];

    public function index(Request $request): View
    {
        $validTabs = ['categories', 'materials', 'recipes', 'tools', 'achievements'];
        $activeTab = in_array($request->query('tab'), $validTabs, true)
            ? $request->query('tab')
            : 'categories';

        $categories   = WasteCategory::ensureDefaults();
        $materials    = Material::orderBy('category')->orderBy('name')->get();
        $tools        = Tool::orderBy('sort_order')->orderBy('id')->get();
        $recipes      = Recipe::with(['tool', 'ingredients'])->orderBy('id')->get();
        $achievements = Achievement::orderBy('sort_order')->orderBy('id')->get();
        $criteriaTypes = self::CRITERIA_TYPES;

        return view('admin.content', compact(
            'activeTab',
            'categories',
            'materials',
            'tools',
            'recipes',
            'achievements',
            'criteriaTypes'
        ));
    }

    // ═══ KATEGORI GUDANG PILAH ═══

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:80|unique:waste_categories,name',
            'icon'        => 'nullable|string|max:20',
            'description' => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer|min:0|max:999',
        ]);

        WasteCategory::create([
            'name'        => trim($validated['name']),
            'icon'        => $validated['icon'] ?: '📦',
            'description' => $validated['description'] ?? null,
            'sort_order'  => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()->route('admin.content', ['tab' => 'categories'])
            ->with('success', 'Kategori Gudang Pilah berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, WasteCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:80', Rule::unique('waste_categories', 'name')->ignore($category->id)],
            'icon'        => 'nullable|string|max:20',
            'description' => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer|min:0|max:999',
        ]);

        DB::transaction(function () use ($category, $validated) {
            $oldName = $category->name;
            $newName = trim($validated['name']);

            $category->update([
                'name'        => $newName,
                'icon'        => $validated['icon'] ?: '📦',
                'description' => $validated['description'] ?? null,
                'sort_order'  => (int) ($validated['sort_order'] ?? 0),
            ]);

            if ($oldName !== $newName) {
                Material::where('category', $oldName)->update(['category' => $newName]);
            }
        });

        return redirect()->route('admin.content', ['tab' => 'categories'])
            ->with('success', 'Kategori Gudang Pilah berhasil diperbarui.');
    }

    public function destroyCategory(WasteCategory $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('admin.content', ['tab' => 'categories'])
            ->with('success', 'Kategori Gudang Pilah berhasil dihapus.');
    }

    // ═══ ENSIKLOPEDIA (MATERIALS) ═══

    public function storeMaterial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'category'    => 'required|string|max:80',
            'type'        => 'nullable|string|max:50',
            'icon'        => 'nullable|string|max:20',
            'eco_impact'  => 'required|integer|min:1|max:1000',
            'description' => 'nullable|string|max:1000',
            'is_active'   => 'nullable|boolean',
        ]);

        Material::create([
            'name'        => trim($validated['name']),
            'slug'        => $this->uniqueSlug(Material::class, $validated['name']),
            'category'    => trim($validated['category']),
            'type'        => $validated['type'] ?: 'Anorganik',
            'icon'        => $validated['icon'] ?: '📦',
            'eco_impact'  => (int) $validated['eco_impact'],
            'description' => $validated['description'] ?? null,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.content', ['tab' => 'materials'])
            ->with('success', 'Bahan Ensiklopedia berhasil ditambahkan.');
    }

    public function updateMaterial(Request $request, Material $material): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'category'    => 'required|string|max:80',
            'type'        => 'nullable|string|max:50',
            'icon'        => 'nullable|string|max:20',
            'eco_impact'  => 'required|integer|min:1|max:1000',
            'description' => 'nullable|string|max:1000',
            'is_active'   => 'nullable|boolean',
        ]);

        $material->update([
            'name'        => trim($validated['name']),
            'category'    => trim($validated['category']),
            'type'        => $validated['type'] ?: 'Anorganik',
            'icon'        => $validated['icon'] ?: '📦',
            'eco_impact'  => (int) $validated['eco_impact'],
            'description' => $validated['description'] ?? null,
            'is_active'   => $request->boolean('is_active', false),
        ]);

        return redirect()->route('admin.content', ['tab' => 'materials'])
            ->with('success', 'Bahan Ensiklopedia berhasil diperbarui.');
    }

    public function destroyMaterial(Material $material): RedirectResponse
    {
        $material->delete();

        return redirect()->route('admin.content', ['tab' => 'materials'])
            ->with('success', 'Bahan Ensiklopedia berhasil dihapus.');
    }

    // ═══ BLUEPRINT (RECIPES) ═══

    public function storeRecipe(Request $request): RedirectResponse
    {
        $validated = $this->validateRecipe($request);

        DB::transaction(function () use ($request, $validated) {
            $recipe = Recipe::create([
                'name'                    => trim($validated['name']),
                'slug'                    => $this->uniqueSlug(Recipe::class, $validated['name']),
                'tool_id'                 => $validated['tool_id'] ?? null,
                'output_icon'             => $validated['output_icon'] ?: '🪴',
                'description'             => $validated['description'] ?? null,
                'estimated_utility_value' => $validated['estimated_utility_value'] ?? null,
                'fun_fact'                => $validated['fun_fact'] ?? null,
                'eco_points'              => (int) $validated['eco_points'],
                'coin_reward'             => (int) $validated['coin_reward'],
                'is_locked_by_default'    => $request->boolean('is_locked_by_default', false),
                'unlock_cost'             => (int) ($validated['unlock_cost'] ?? 0),
                'tier'                    => $validated['tier'] ?? 'starter',
            ]);

            $this->syncRecipeIngredients($recipe, $validated['ingredients'] ?? []);
        });

        return redirect()->route('admin.content', ['tab' => 'recipes'])
            ->with('success', 'Blueprint / Resep berhasil ditambahkan.');
    }

    public function updateRecipe(Request $request, Recipe $recipe): RedirectResponse
    {
        $validated = $this->validateRecipe($request);

        DB::transaction(function () use ($request, $recipe, $validated) {
            $recipe->update([
                'name'                    => trim($validated['name']),
                'tool_id'                 => $validated['tool_id'] ?? null,
                'output_icon'             => $validated['output_icon'] ?: '🪴',
                'description'             => $validated['description'] ?? null,
                'estimated_utility_value' => $validated['estimated_utility_value'] ?? null,
                'fun_fact'                => $validated['fun_fact'] ?? null,
                'eco_points'              => (int) $validated['eco_points'],
                'coin_reward'             => (int) $validated['coin_reward'],
                'is_locked_by_default'    => $request->boolean('is_locked_by_default', false),
                'unlock_cost'             => (int) ($validated['unlock_cost'] ?? 0),
                'tier'                    => $validated['tier'] ?? 'starter',
            ]);

            $this->syncRecipeIngredients($recipe, $validated['ingredients'] ?? []);
        });

        return redirect()->route('admin.content', ['tab' => 'recipes'])
            ->with('success', 'Blueprint / Resep berhasil diperbarui.');
    }

    public function destroyRecipe(Recipe $recipe): RedirectResponse
    {
        $recipe->delete();

        return redirect()->route('admin.content', ['tab' => 'recipes'])
            ->with('success', 'Blueprint / Resep berhasil dihapus.');
    }

    // ═══ TOOL SHOP (TOOLS) ═══

    public function storeTool(Request $request): RedirectResponse
    {
        $validated = $this->validateTool($request);
        $maxLevel = (int) $validated['max_level'];
        $coinCost = (int) ($validated['coin_cost'] ?? 0);

        Tool::create([
            'name'               => trim($validated['name']),
            'slug'               => $this->uniqueSlug(Tool::class, $validated['name']),
            'icon'               => $validated['icon'] ?: '🔨',
            'action_type'        => trim($validated['action_type']),
            'description'        => $validated['description'] ?? null,
            'level_required'     => 1,
            'coin_cost'          => $coinCost,
            'max_level'          => $maxLevel,
            'is_shop_item'       => $request->boolean('is_shop_item', false),
            'effect_description' => $validated['effect_description'] ?? null,
            'upgrade_tiers'      => $this->buildUpgradeTiers($maxLevel, $coinCost, $validated),
            'sort_order'         => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()->route('admin.content', ['tab' => 'tools'])
            ->with('success', 'Perkakas Tool Shop berhasil ditambahkan.');
    }

    public function updateTool(Request $request, Tool $tool): RedirectResponse
    {
        $validated = $this->validateTool($request);
        $maxLevel = (int) $validated['max_level'];
        $coinCost = (int) ($validated['coin_cost'] ?? 0);

        $tool->update([
            'name'               => trim($validated['name']),
            'icon'               => $validated['icon'] ?: '🔨',
            'action_type'        => trim($validated['action_type']),
            'description'        => $validated['description'] ?? null,
            'coin_cost'          => $coinCost,
            'max_level'          => $maxLevel,
            'is_shop_item'       => $request->boolean('is_shop_item', false),
            'effect_description' => $validated['effect_description'] ?? null,
            'upgrade_tiers'      => $this->buildUpgradeTiers($maxLevel, $coinCost, $validated),
            'sort_order'         => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()->route('admin.content', ['tab' => 'tools'])
            ->with('success', 'Perkakas Tool Shop berhasil diperbarui.');
    }

    public function destroyTool(Tool $tool): RedirectResponse
    {
        $tool->delete();

        return redirect()->route('admin.content', ['tab' => 'tools'])
            ->with('success', 'Perkakas Tool Shop berhasil dihapus.');
    }

    // ═══ LENCANA (ACHIEVEMENTS) ═══

    public function storeAchievement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code'           => 'nullable|string|max:100|unique:achievements,code',
            'icon'           => 'nullable|string|max:20',
            'name'           => 'required|string|max:120',
            'criteria_type'  => ['required', Rule::in(array_keys(self::CRITERIA_TYPES))],
            'criteria_label' => 'required|string|max:255',
            'hint'           => 'required|string|max:255',
            'target'         => 'required|integer|min:1|max:1000000',
            'sort_order'     => 'nullable|integer|min:0|max:999',
        ]);

        $code = !empty($validated['code'])
            ? Str::slug($validated['code'], '_')
            : $this->uniqueAchievementCode($validated['name']);

        Achievement::create([
            'code'           => $code,
            'icon'           => $validated['icon'] ?: '⬆️',
            'name'           => trim($validated['name']),
            'criteria_type'  => $validated['criteria_type'],
            'criteria_label' => trim($validated['criteria_label']),
            'hint'           => trim($validated['hint']),
            'target'         => (int) $validated['target'],
            'sort_order'     => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()->route('admin.content', ['tab' => 'achievements'])
            ->with('success', 'Lencana berhasil ditambahkan.');
    }

    public function updateAchievement(Request $request, Achievement $achievement): RedirectResponse
    {
        $validated = $request->validate([
            'code'           => ['nullable', 'string', 'max:100', Rule::unique('achievements', 'code')->ignore($achievement->id)],
            'icon'           => 'nullable|string|max:20',
            'name'           => 'required|string|max:120',
            'criteria_type'  => ['required', Rule::in(array_keys(self::CRITERIA_TYPES))],
            'criteria_label' => 'required|string|max:255',
            'hint'           => 'required|string|max:255',
            'target'         => 'required|integer|min:1|max:1000000',
            'sort_order'     => 'nullable|integer|min:0|max:999',
        ]);

        $achievement->update([
            'code'           => !empty($validated['code']) ? Str::slug($validated['code'], '_') : $achievement->code,
            'icon'           => $validated['icon'] ?: '⬆️',
            'name'           => trim($validated['name']),
            'criteria_type'  => $validated['criteria_type'],
            'criteria_label' => trim($validated['criteria_label']),
            'hint'           => trim($validated['hint']),
            'target'         => (int) $validated['target'],
            'sort_order'     => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()->route('admin.content', ['tab' => 'achievements'])
            ->with('success', 'Lencana berhasil diperbarui.');
    }

    public function destroyAchievement(Achievement $achievement): RedirectResponse
    {
        $achievement->delete();

        return redirect()->route('admin.content', ['tab' => 'achievements'])
            ->with('success', 'Lencana berhasil dihapus.');
    }

    // ═══ HELPERS ═══

    protected function validateRecipe(Request $request): array
    {
        return $request->validate([
            'name'                    => 'required|string|max:120',
            'tool_id'                 => 'nullable|integer|exists:tools,id',
            'output_icon'             => 'nullable|string|max:20',
            'description'             => 'nullable|string|max:1000',
            'estimated_utility_value' => 'nullable|string|max:255',
            'fun_fact'                => 'nullable|string|max:1000',
            'eco_points'              => 'required|integer|min:1|max:10000',
            'coin_reward'             => 'required|integer|min:1|max:100000',
            'is_locked_by_default'    => 'nullable|boolean',
            'unlock_cost'             => 'nullable|integer|min:0|max:100000',
            'tier'                    => ['nullable', Rule::in(['starter', 'advanced'])],
            'ingredients'             => 'nullable|array',
            'ingredients.*.material_id' => 'nullable|integer|exists:materials,id',
            'ingredients.*.quantity'    => 'nullable|integer|min:1|max:20',
        ]);
    }

    protected function syncRecipeIngredients(Recipe $recipe, array $rows): void
    {
        $syncData = [];
        foreach ($rows as $row) {
            $matId = isset($row['material_id']) ? (int) $row['material_id'] : 0;
            if ($matId <= 0) {
                continue;
            }
            $qty = max(1, (int) ($row['quantity'] ?? 1));
            $syncData[$matId] = ['quantity' => $qty];
        }
        $recipe->ingredients()->sync($syncData);
    }

    protected function validateTool(Request $request): array
    {
        return $request->validate([
            'name'               => 'required|string|max:100',
            'icon'               => 'nullable|string|max:20',
            'action_type'        => 'required|string|max:50',
            'description'        => 'nullable|string|max:1000',
            'coin_cost'          => 'nullable|integer|min:0|max:100000',
            'max_level'          => 'required|integer|min:1|max:5',
            'is_shop_item'       => 'nullable|boolean',
            'effect_description' => 'nullable|string|max:1000',
            'sort_order'         => 'nullable|integer|min:0|max:999',
            'lv2_cost'           => 'nullable|integer|min:0|max:100000',
            'lv3_cost'           => 'nullable|integer|min:0|max:100000',
        ]);
    }

    protected function buildUpgradeTiers(int $maxLevel, int $baseCost, array $validated): array
    {
        $tiers = [];
        for ($lv = 1; $lv <= $maxLevel; $lv++) {
            $cost = match ($lv) {
                1       => 0,
                2       => isset($validated['lv2_cost']) && $validated['lv2_cost'] !== '' ? (int) $validated['lv2_cost'] : $baseCost,
                3       => isset($validated['lv3_cost']) && $validated['lv3_cost'] !== '' ? (int) $validated['lv3_cost'] : ($baseCost * 2),
                default => $baseCost * ($lv - 1),
            };
            $speedPct = min(70, ($lv - 1) * 20);
            $durationSec = number_format(max(0.6, 2.0 * (1 - $speedPct / 100)), 1, ',', '.');
            $tiers[] = [
                'level'  => $lv,
                'cost'   => $cost,
                'effect' => $lv === 1
                    ? "Durasi kerja standar {$durationSec} detik (0% lebih cepat)."
                    : "Durasi kerja {$speedPct}% lebih cepat ({$durationSec} detik).",
            ];
        }

        return $tiers;
    }

    protected function uniqueSlug(string $modelClass, string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $i = 1;
        while ($modelClass::where('slug', $slug)->exists()) {
            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }

    protected function uniqueAchievementCode(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'lencana';
        $code = $base;
        $i = 1;
        while (Achievement::where('code', $code)->exists()) {
            $code = $base . '_' . (++$i);
        }

        return $code;
    }
}
