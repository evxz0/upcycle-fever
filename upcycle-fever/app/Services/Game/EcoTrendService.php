<?php

namespace App\Services\Game;

use App\Models\EcoTrend;
use App\Models\Recipe;
use Database\Seeders\EcoTrendFallbackSeeder;
use Database\Seeders\EcoTrendSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EcoTrendService
{
    private const GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent';
    private const TIMEOUT_SECONDS = 5;
    private const VALID_CATEGORIES = ['Plastik', 'Kertas/Karton', 'Logam', 'Tekstil', 'Kaca'];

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
     * Jika tabel eco_trends masih kosong, otomatis isi data awal dari seeder.
     */
    public function getActiveTrend(): ?EcoTrend
    {
        if (EcoTrend::count() === 0) {
            (new EcoTrendSeeder())->run();
            (new EcoTrendFallbackSeeder())->run();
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

        $source = $trend->source ?? 'fallback';

        return [
            'id'                       => $trend->id,
            'title'                    => $trend->title,
            'description'              => $trend->description,
            'target_material_category' => $trend->target_material_category,
            'multiplier'               => (float) $trend->multiplier,
            'is_active'                => (bool) $trend->is_active,
            'source'                   => $source,
            'source_label'             => $source === 'gemini_ai' ? 'AI Generated' : 'Edukasi Kurasi',
            'updated_at'               => $trend->updated_at?->toIso8601String(),
        ];
    }

    /**
     * PBI-018: Perbarui narasi tren lingkungan mingguan via Gemini API,
     * dengan mekanisme fallback otomatis ke database kurasi resmi jika API gagal/kosong/timeout.
     */
    public function refreshWeeklyTrend(): array
    {
        $apiKey = (string) config('services.gemini.key', '');

        if (trim($apiKey) === '') {
            Log::info('EcoTrendService: GEMINI_API_KEY kosong, beralih ke fallback resmi.');
            return $this->activateFallbackTrend('GEMINI_API_KEY kosong');
        }

        $categoriesJson = json_encode(self::VALID_CATEGORIES);
        $prompt = <<<PROMPT
Kamu adalah AI Eco-Trend Analyst untuk game edukasi Upcycle Fever (tema ekonomi sirkular dan UN SDG 12 Target 12.5).
Buat 1 pengumuman tren berita lingkungan mingguan yang segar, edukatif, dan menarik dalam Bahasa Indonesia.

Pilih tepat SATU kategori bahan limbah target dari daftar ini:
{$categoriesJson}

Balas HANYA dengan JSON valid (tanpa markdown, tanpa blok kode, tanpa penjelasan tambahan) dengan format persis:
{
  "title": "<tajuk berita singkat daur ulang, maksimal 8 kata>",
  "description": "<deskripsi isu lingkungan & ajakan upcycling 1-2 kalimat dalam Bahasa Indonesia>",
  "target_material_category": "<salah satu dari: Plastik | Kertas/Karton | Logam | Tekstil | Kaca>",
  "multiplier": <angka desimal antara 1.5 dan 2.5, misal 2.0>
}
PROMPT;

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->post(self::GEMINI_API_URL . '?key=' . $apiKey, [
                    'contents'         => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature'     => 0.85,
                        'maxOutputTokens' => 512,
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('EcoTrendService: Gemini API merespons non-2xx, menggunakan fallback.', [
                    'status' => $response->status(),
                ]);
                return $this->activateFallbackTrend("HTTP {$response->status()} dari Gemini API");
            }

            $rawText = (string) $response->json('candidates.0.content.parts.0.text', '');
            $cleanJson = preg_replace('/```json\s*|\s*```/i', '', trim($rawText));
            $parsed = json_decode($cleanJson, true);

            if (json_last_error() !== JSON_ERROR_NONE || !$this->isValidGeneratedTrend($parsed)) {
                Log::warning('EcoTrendService: Format JSON Gemini tidak valid, menggunakan fallback.', [
                    'raw' => substr($rawText, 0, 300),
                ]);
                return $this->activateFallbackTrend('Format JSON dari Gemini API tidak valid');
            }

            $normalizedCategory = $this->normalizeCategory((string) $parsed['target_material_category']);
            $multiplier = max(1.25, min(3.0, round((float) $parsed['multiplier'], 2)));

            $newTrend = DB::transaction(function () use ($parsed, $normalizedCategory, $multiplier) {
                EcoTrend::query()->update(['is_active' => false]);

                return EcoTrend::create([
                    'title'                    => trim((string) $parsed['title']),
                    'description'              => trim((string) $parsed['description']),
                    'target_material_category' => $normalizedCategory,
                    'multiplier'               => $multiplier,
                    'is_active'                => true,
                    'source'                   => 'gemini_ai',
                ]);
            });

            Log::info('EcoTrendService: Berhasil memperbarui tren via Gemini AI.', ['trend_id' => $newTrend->id]);

            return [
                'success'       => true,
                'source'        => 'gemini_ai',
                'fallback_used' => false,
                'reason'        => null,
                'trend'         => $this->formatTrend($newTrend),
            ];
        } catch (\Throwable $e) {
            Log::warning('EcoTrendService: Exception saat memanggil Gemini API, menggunakan fallback.', [
                'error' => $e->getMessage(),
            ]);
            return $this->activateFallbackTrend($e->getMessage());
        }
    }

    /**
     * Aktifkan salah satu narasi fallback resmi dari database secara rotasi.
     */
    public function activateFallbackTrend(?string $reason = null): array
    {
        if (EcoTrend::fallback()->count() === 0) {
            (new EcoTrendFallbackSeeder())->run();
        }

        $currentActiveId = EcoTrend::active()->value('id');

        $candidate = EcoTrend::fallback()
            ->when($currentActiveId, fn($q) => $q->where('id', '!=', $currentActiveId))
            ->inRandomOrder()
            ->first()
            ?? EcoTrend::fallback()->inRandomOrder()->first();

        if (!$candidate) {
            return [
                'success'       => false,
                'source'        => 'fallback',
                'fallback_used' => true,
                'reason'        => $reason ?? 'Tidak ada data fallback tersedia.',
                'trend'         => null,
            ];
        }

        $activated = DB::transaction(function () use ($candidate) {
            EcoTrend::query()->update(['is_active' => false]);
            $candidate->update(['is_active' => true]);
            return $candidate->fresh();
        });

        return [
            'success'       => true,
            'source'        => 'fallback',
            'fallback_used' => true,
            'reason'        => $reason,
            'trend'         => $this->formatTrend($activated),
        ];
    }

    protected function isValidGeneratedTrend(mixed $data): bool
    {
        if (!is_array($data)) {
            return false;
        }

        return !empty($data['title'])
            && !empty($data['description'])
            && !empty($data['target_material_category'])
            && isset($data['multiplier'])
            && is_numeric($data['multiplier']);
    }

    protected function normalizeCategory(string $rawCategory): string
    {
        foreach (self::VALID_CATEGORIES as $valid) {
            if ($this->categoryMatches($valid, $rawCategory)) {
                return $valid;
            }
        }

        return 'Plastik';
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
