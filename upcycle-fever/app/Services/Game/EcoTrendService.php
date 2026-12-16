<?php

namespace App\Services\Game;

use App\Models\EcoTrend;
use App\Models\Recipe;
use Database\Seeders\EcoTrendSeeder;

class EcoTrendService
{
    /**
     * Alias kategori agar pencocokan tetap akurat baik memakai nama pendek (kardus/kaleng/kain)
     * maupun nama kategori master data (Kertas/Karton, Logam, Tekstil, Plastik, Kaca).
     */
    private const CATEGORY_ALIASES = [
        'plastik' => ['plastik'],
        'kardus'  => ['kertas', 'karton', 'kardus'],
        'kertas'  => ['kertas', 'karton', 'kardus'],
        'kaleng'  => ['logam', 'kaleng', 'aluminium'],
        'logam'   => ['logam', 'kaleng', 'aluminium'],
        'kain'    => ['tekstil', 'kain', 'perca'],
        'tekstil' => ['tekstil', 'kain', 'perca'],
        'kaca'    => ['kaca', 'beling'],
    ];

    /**
     * Ambil satu tren lingkungan mingguan yang sedang aktif.
     * Jika tabel eco_trends masih kosong, otomatis isi data awal dari EcoTrendSeeder.
     */
    public function getActiveTrend(): ?EcoTrend
    {
        if (EcoTrend::count() === 0) {
            (new EcoTrendSeeder())->run();
        }

        return EcoTrend::active()->latest('id')->first();
    }

    /**
     * Format objek EcoTrend menjadi array siap kirim ke API/Frontend.
     */
    public function formatTrend(?EcoTrend $trend): ?array
    {
        if (!$trend) {
            return null;
        }

        return [
            'id'                       => $trend->id,
            'title'                    => $trend->title,
            'description'              => $trend->description,
            'target_material_category' => $trend->target_material_category,
            'multiplier'               => (float) $trend->multiplier,
            'is_active'                => (bool) $trend->is_active,
        ];
    }

    /**
     * Cek apakah suatu kategori bahan cocok dengan target kategori tren aktif.
     */
    public function categoryMatches(string $materialCategory, string $targetCategory): bool
    {
        $mat = mb_strtolower(trim($materialCategory));
        $target = mb_strtolower(trim($targetCategory));

        if ($mat === '' || $target === '') {
            return false;
        }

        if ($mat === $target || str_contains($mat, $target) || str_contains($target, $mat)) {
            return true;
        }

        foreach (self::CATEGORY_ALIASES as $key => $aliases) {
            if (str_contains($target, $key)) {
                foreach ($aliases as $alias) {
                    if (str_contains($mat, $alias)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Cek apakah resep mengandung minimal 1 bahan yang sesuai dengan target tren aktif.
     */
    public function recipeMatchesTrend(Recipe $recipe, ?EcoTrend $trend): bool
    {
        if (!$trend || !$trend->is_active || (float) $trend->multiplier <= 1.0) {
            return false;
        }

        $recipe->loadMissing('ingredients');

        foreach ($recipe->ingredients as $ingredient) {
            if ($this->categoryMatches((string) $ingredient->category, (string) $trend->target_material_category)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Terapkan pengali Eco-Trend ke imbalan koin, eco-points, dan skor pesanan (PBI-017).
     */
    public function applyMultiplierToReward(array $reward, Recipe $recipe, ?EcoTrend $trend = null): array
    {
        $trend ??= $this->getActiveTrend();

        if (!$this->recipeMatchesTrend($recipe, $trend)) {
            return array_merge($reward, [
                'eco_trend_applied'     => false,
                'eco_trend_multiplier'  => 1.0,
                'eco_trend_title'       => null,
                'eco_trend_category'    => null,
                'eco_trend_bonus_coins' => 0,
                'eco_trend_bonus_eco'   => 0,
                'eco_trend_bonus_score' => 0,
            ]);
        }

        $multiplier = (float) $trend->multiplier;
        $preCoins = (int) ($reward['coins'] ?? 0);
        $preEco   = (int) ($reward['eco_points'] ?? 0);
        $preScore = (int) ($reward['score'] ?? 0);

        $finalCoins = (int) round($preCoins * $multiplier);
        $finalEco   = (int) round($preEco * $multiplier);
        $finalScore = (int) round($preScore * $multiplier);

        return array_merge($reward, [
            'coins'                 => $finalCoins,
            'eco_points'            => $finalEco,
            'score'                 => $finalScore,
            'eco_trend_applied'     => true,
            'eco_trend_multiplier'  => $multiplier,
            'eco_trend_title'       => $trend->title,
            'eco_trend_category'    => $trend->target_material_category,
            'eco_trend_bonus_coins' => $finalCoins - $preCoins,
            'eco_trend_bonus_eco'   => $finalEco - $preEco,
            'eco_trend_bonus_score' => $finalScore - $preScore,
        ]);
    }
}
