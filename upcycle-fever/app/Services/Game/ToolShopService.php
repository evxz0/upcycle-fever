<?php

namespace App\Services\Game;

use App\Models\Material;
use App\Models\Recipe;
use App\Models\Tool;
use App\Models\User;
use App\Models\UserRecipe;
use App\Models\UserTool;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\ToolSeeder;
use Illuminate\Support\Facades\DB;

class ToolShopService
{
    /**
     * Pastikan data master bahan, perkakas Tool Shop, dan resep sudah terisi otomatis
     * tanpa perlu menjalankan db:seed manual di setiap device.
     */
    protected function ensureCatalogSeeded(): void
    {
        if (Material::count() === 0) {
            (new MaterialSeeder())->run();
        }

        if (Tool::where('is_shop_item', true)->count() === 0) {
            (new ToolSeeder())->run();
        }

        if (Recipe::count() === 0 || Recipe::where('is_locked_by_default', true)->count() === 0) {
            (new RecipeSeeder())->run();
        }
    }

    /**
     * Ambil katalog perkakas Tool Shop beserta status level pemain saat ini,
     * harga upgrade ke level berikutnya, efisiensi durasi, dan deskripsi efek tiap tingkatan.
     */
    public function getCatalog(?User $user = null): array
    {
        $this->ensureCatalogSeeded();

        $tools = Tool::where('is_shop_item', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $userToolLevels = $user
            ? UserTool::where('user_id', $user->id)
                ->whereIn('tool_id', $tools->pluck('id'))
                ->get()
                ->keyBy('tool_id')
            : collect();

        $playerCoins = $user ? (int) ($user->coins ?? 0) : null;

        $items = $tools->map(function (Tool $tool) use ($userToolLevels, $playerCoins, $user) {
            $userTool     = $userToolLevels->get($tool->id);
            $maxLevel     = max(1, (int) $tool->max_level);
            $currentLevel = $userTool ? min($maxLevel, max(1, (int) $userTool->level)) : 1;
            $isMaxLevel   = $currentLevel >= $maxLevel;
            $nextLevel    = $isMaxLevel ? null : $currentLevel + 1;
            $upgradeCost  = $nextLevel ? $tool->upgradeCostForLevel($nextLevel) : null;

            $currentTier = $tool->tierForLevel($currentLevel);
            $nextTier    = $nextLevel ? $tool->tierForLevel($nextLevel) : null;

            $canAfford = ($user !== null && !$isMaxLevel && $upgradeCost !== null)
                ? ($playerCoins >= $upgradeCost)
                : false;

            $coinsNeeded = ($user !== null && !$isMaxLevel && $upgradeCost !== null && !$canAfford)
                ? ($upgradeCost - $playerCoins)
                : 0;

            return [
                'id'                       => $tool->id,
                'name'                     => $tool->name,
                'slug'                     => $tool->slug,
                'icon'                     => $tool->icon,
                'action_type'              => $tool->action_type,
                'description'              => $tool->description,
                'effect_description'       => $tool->effect_description ?: $tool->description,
                'current_level'            => $currentLevel,
                'max_level'                => $maxLevel,
                'is_max_level'             => $isMaxLevel,
                'next_level'               => $nextLevel,
                'upgrade_cost'             => $upgradeCost,
                'base_craft_duration_ms'   => Tool::BASE_CRAFT_DURATION_MS,
                'craft_duration_ms'        => $tool->craftDurationMsForLevel($currentLevel),
                'next_craft_duration_ms'   => $nextLevel ? $tool->craftDurationMsForLevel($nextLevel) : null,
                'duration_multiplier'      => $tool->durationMultiplierForLevel($currentLevel),
                'speed_bonus_percent'      => $tool->speedBonusPercentForLevel($currentLevel),
                'next_speed_bonus_percent' => $nextLevel ? $tool->speedBonusPercentForLevel($nextLevel) : null,
                'current_effect'           => $currentTier['effect'] ?? $tool->effect_description,
                'next_level_effect'        => $nextTier['effect'] ?? null,
                'can_afford'               => $canAfford,
                'coins_needed'             => $coinsNeeded,
                'upgraded_at'              => $userTool?->upgraded_at?->toIso8601String(),
                'tiers'                    => $tool->upgrade_tiers ?? [],
            ];
        })->values()->toArray();

        return [
            'is_authenticated' => $user !== null,
            'player_coins'     => $playerCoins,
            'count'            => count($items),
            'data'             => $items,
        ];
    }

    /**
     * Ambil seluruh alat crafting workbench dengan level & durasi aktif pemain saat ini.
     */
    public function getToolsWithUserLevels(?int $userId): array
    {
        $this->ensureCatalogSeeded();

        $tools = Tool::orderBy('sort_order')->orderBy('id')->get();
        $userToolLevels = $userId
            ? UserTool::where('user_id', $userId)
                ->whereIn('tool_id', $tools->pluck('id'))
                ->pluck('level', 'tool_id')
            : collect();

        return $tools->map(function (Tool $tool) use ($userToolLevels) {
            $maxLevel = max(1, (int) $tool->max_level);
            $level = min($maxLevel, max(1, (int) ($userToolLevels->get($tool->id) ?? 1)));

            return [
                'id'                     => $tool->id,
                'name'                   => $tool->name,
                'slug'                   => $tool->slug,
                'icon'                   => $tool->icon,
                'action_type'            => $tool->action_type,
                'description'            => $tool->description,
                'is_shop_item'           => (bool) $tool->is_shop_item,
                'user_level'             => $level,
                'max_level'              => $maxLevel,
                'base_craft_duration_ms' => Tool::BASE_CRAFT_DURATION_MS,
                'craft_duration_ms'      => $tool->craftDurationMsForLevel($level),
                'duration_multiplier'    => $tool->durationMultiplierForLevel($level),
                'speed_bonus_percent'    => $tool->speedBonusPercentForLevel($level),
            ];
        })->values()->toArray();
    }

    /**
     * Transaksi atomik pembelian peningkatan alat kerja (PBI-026).
     * Mengunci baris user terlebih dahulu untuk mencegah race condition & double-spend.
     */
    public function upgradeTool(User $user, int $toolId): array
    {
        return DB::transaction(function () use ($user, $toolId) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            $tool = Tool::where('id', $toolId)->where('is_shop_item', true)->first();
            if (!$tool) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'NOT_UPGRADABLE',
                    'message' => 'Perkakas ini tidak tersedia untuk ditingkatkan di Tool Shop.',
                ];
            }

            $userTool = UserTool::where('user_id', $lockedUser->id)
                ->where('tool_id', $tool->id)
                ->lockForUpdate()
                ->first();

            $maxLevel     = max(1, (int) $tool->max_level);
            $currentLevel = $userTool ? min($maxLevel, max(1, (int) $userTool->level)) : 1;

            if ($currentLevel >= $maxLevel) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'MAX_LEVEL',
                    'message' => "{$tool->name} sudah mencapai level maksimal (LV{$maxLevel})!",
                ];
            }

            $nextLevel = $currentLevel + 1;
            $cost      = $tool->upgradeCostForLevel($nextLevel);

            if ($cost === null || $cost < 0) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'INVALID_PRICE',
                    'message' => "Harga upgrade untuk {$tool->name} LV{$nextLevel} belum tersedia.",
                ];
            }

            if ((int) $lockedUser->coins < $cost) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'INSUFFICIENT_COINS',
                    'message' => "Koin tidak mencukupi! Dibutuhkan {$cost} Koin untuk meningkatkan {$tool->name} ke LV{$nextLevel} (saldo Anda: {$lockedUser->coins} Koin).",
                ];
            }

            $lockedUser->coins = (int) $lockedUser->coins - $cost;
            $lockedUser->save();

            if ($userTool) {
                $userTool->update([
                    'level'       => $nextLevel,
                    'upgraded_at' => now(),
                ]);
            } else {
                $userTool = UserTool::create([
                    'user_id'     => $lockedUser->id,
                    'tool_id'     => $tool->id,
                    'level'       => $nextLevel,
                    'upgraded_at' => now(),
                ]);
            }

            $durationMs   = $tool->craftDurationMsForLevel($nextLevel);
            $speedBonus   = $tool->speedBonusPercentForLevel($nextLevel);
            $freshUser    = $lockedUser->fresh();
            $freshCatalog = $this->getCatalog($freshUser);

            return [
                'success'       => true,
                'status'        => 200,
                'message'       => "🎉 {$tool->name} berhasil ditingkatkan ke LV{$nextLevel}! Durasi kerja {$speedBonus}% lebih cepat (" . number_format($durationMs / 1000, 1, ',', '.') . ' detik).',
                'coins_spent'   => $cost,
                'player_coins'  => (int) $freshUser->coins,
                'upgraded_tool' => [
                    'id'                  => $tool->id,
                    'name'                => $tool->name,
                    'slug'                => $tool->slug,
                    'previous_level'      => $currentLevel,
                    'current_level'       => $nextLevel,
                    'max_level'           => $maxLevel,
                    'craft_duration_ms'   => $durationMs,
                    'speed_bonus_percent' => $speedBonus,
                ],
                'catalog'       => $freshCatalog,
            ];
        });
    }

    /**
     * Ambil katalog cetak biru resep untuk tab Resep di Tool Shop (PBI-027).
     * Menampilkan status terkunci / sudah dibuka, harga koin, dan detail bahan & reward.
     */
    public function getRecipesCatalog(?User $user = null): array
    {
        $this->ensureCatalogSeeded();

        $recipes = Recipe::with(['tool', 'ingredients'])
            ->orderBy('is_locked_by_default', 'desc')
            ->orderBy('unlock_cost')
            ->orderBy('id')
            ->get();

        $unlockedMap = $user
            ? UserRecipe::where('user_id', $user->id)
                ->whereIn('recipe_id', $recipes->pluck('id'))
                ->get()
                ->keyBy('recipe_id')
            : collect();

        $playerCoins = $user ? (int) ($user->coins ?? 0) : null;

        $items = $recipes->map(function (Recipe $recipe) use ($unlockedMap, $playerCoins, $user) {
            $userRecipe  = $unlockedMap->get($recipe->id);
            $isStarter   = !$recipe->is_locked_by_default;
            $isUnlocked  = $isStarter || $userRecipe !== null;
            $unlockCost  = $isStarter ? 0 : (int) $recipe->unlock_cost;
            $canAfford   = ($user !== null && !$isUnlocked) ? ($playerCoins >= $unlockCost) : false;
            $coinsNeeded = ($user !== null && !$isUnlocked && !$canAfford) ? ($unlockCost - $playerCoins) : 0;

            return [
                'id'           => $recipe->id,
                'name'         => $recipe->name,
                'slug'         => $recipe->slug,
                'tier'         => $recipe->tier ?: ($isStarter ? 'starter' : 'advanced'),
                'output_icon'  => $recipe->output_icon,
                'description'  => $recipe->description,
                'eco_points'   => (int) $recipe->eco_points,
                'coin_reward'  => (int) $recipe->coin_reward,
                'is_starter'   => $isStarter,
                'is_unlocked'  => $isUnlocked,
                'unlock_cost'  => $unlockCost,
                'can_afford'   => $canAfford,
                'coins_needed' => $coinsNeeded,
                'unlocked_at'  => $userRecipe?->unlocked_at?->toIso8601String(),
                'tool'         => $recipe->tool ? [
                    'id'   => $recipe->tool->id,
                    'name' => $recipe->tool->name,
                    'icon' => $recipe->tool->icon,
                ] : null,
                'ingredients'  => $recipe->ingredients->map(fn ($ing) => [
                    'id'       => $ing->id,
                    'name'     => $ing->name,
                    'icon'     => $ing->icon,
                    'quantity' => (int) ($ing->pivot->quantity ?? 1),
                ])->values()->toArray(),
            ];
        })->values()->toArray();

        $unlockedCount = count(array_filter($items, fn ($r) => $r['is_unlocked']));
        $lockedCount   = count($items) - $unlockedCount;

        return [
            'is_authenticated' => $user !== null,
            'player_coins'     => $playerCoins,
            'count'            => count($items),
            'unlocked_count'   => $unlockedCount,
            'locked_count'     => $lockedCount,
            'data'             => $items,
        ];
    }

    /**
     * Transaksi atomik pembukaan resep tingkat lanjut dengan koin di Tool Shop (PBI-027).
     * Mengunci baris user untuk mencegah race condition & double-spend.
     */
    public function unlockRecipe(User $user, int $recipeId): array
    {
        return DB::transaction(function () use ($user, $recipeId) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            $recipe = Recipe::with(['tool', 'ingredients'])->find($recipeId);
            if (!$recipe) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'NOT_FOUND',
                    'message' => 'Cetak biru resep tidak ditemukan.',
                ];
            }

            if (!$recipe->is_locked_by_default) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'ALREADY_UNLOCKED',
                    'message' => "Resep {$recipe->name} adalah resep dasar dan sudah terbuka untuk Anda!",
                ];
            }

            $existing = UserRecipe::where('user_id', $lockedUser->id)
                ->where('recipe_id', $recipe->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'ALREADY_UNLOCKED',
                    'message' => "Cetak biru {$recipe->name} sudah Anda miliki sebelumnya!",
                ];
            }

            $cost = (int) $recipe->unlock_cost;
            if ((int) $lockedUser->coins < $cost) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'code'    => 'INSUFFICIENT_COINS',
                    'message' => "Koin tidak mencukupi! Butuh {$cost} Koin untuk membuka resep {$recipe->name} (saldo Anda: {$lockedUser->coins} Koin).",
                ];
            }

            $lockedUser->coins = (int) $lockedUser->coins - $cost;
            $lockedUser->save();

            UserRecipe::create([
                'user_id'     => $lockedUser->id,
                'recipe_id'   => $recipe->id,
                'unlocked_at' => now(),
            ]);

            $freshUser = $lockedUser->fresh();

            return [
                'success'         => true,
                'status'          => 200,
                'message'         => "🎉 Cetak biru {$recipe->name} berhasil dibuka! Pesanan bernilai tinggi ini kini dapat muncul di stage.",
                'coins_spent'     => $cost,
                'player_coins'    => (int) $freshUser->coins,
                'unlocked_recipe' => [
                    'id'          => $recipe->id,
                    'name'        => $recipe->name,
                    'slug'        => $recipe->slug,
                    'coin_reward' => (int) $recipe->coin_reward,
                    'eco_points'  => (int) $recipe->eco_points,
                ],
                'recipes_catalog' => $this->getRecipesCatalog($freshUser),
                'tools_catalog'   => $this->getCatalog($freshUser),
            ];
        });
    }
}
