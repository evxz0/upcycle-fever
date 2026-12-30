<?php

namespace App\Services\Game;

use App\Models\StageSession;
use App\Services\Ai\GeminiService;
use Illuminate\Support\Facades\DB;

class EcoImpactService
{
    /** UK GHG Conversion Factors 2025, Material use: primary minus closed-loop (clothing: re-used), kg CO₂e/kg. */
    private const MATERIALS = [
        'Plastik' => ['Plastik', '🧴', 20, 1.59711],
        'Kertas/Karton' => ['Karton', '📦', 100, 0.21973],
        'Logam' => ['Kaleng', '🥫', 15, 8.12082],
        'Tekstil' => ['Kain', '🧵', 25, 22.15775],
        'Kaca' => ['Kaca', '🍾', 200, 0.57958],
    ];

    public function __construct(private GeminiService $gemini) {}

    public function summarize(StageSession $stage): array
    {
        $counts = $stage->processed_materials ?? [];
        $materials = [];
        $grams = 0;
        foreach (self::MATERIALS as $category => [$label, $icon, $weight, $factor]) {
            $quantity = $counts[$category] ?? 0;
            $grams += $quantity * $weight * $factor;
            $materials[] = compact('label', 'icon', 'quantity', 'weight', 'factor');
        }
        $other = array_sum(array_diff_key($counts, self::MATERIALS));
        if ($other > 0) {
            $materials[] = ['label' => 'Lainnya', 'icon' => '♻️', 'quantity' => $other, 'factor' => null, 'weight' => null];
        }

        $penalty = $stage->orders_expired * ServingService::EXPIRE_SCORE_PENALTY;
        $stars = match (true) {
            $stage->orders_completed >= 5 => 3,
            $stage->orders_completed >= 2 => 2,
            $stage->orders_completed >= 1 => 1,
            default => 0,
        };

        return [
            'stage_session_id' => $stage->id,
            'stage_number' => $stage->stage_number,
            'duration_seconds' => $stage->duration_seconds,
            'orders_completed' => $stage->orders_completed,
            'orders_expired' => $stage->orders_expired,
            'coins_earned' => $stage->coins_earned,
            'eco_points_earned' => $stage->eco_points_earned,
            'xp_earned' => $stage->xp_earned,
            'penalty_score' => $penalty,
            'total_score' => max(0, $stage->coins_earned + $stage->eco_points_earned * 2 - $penalty),
            'stars' => $stars,
            'passed' => $stars > 0,
            'materials' => $materials,
            'total_materials' => array_sum($counts),
            'co2e_saved_grams' => round($grams, 1),
        ];
    }

    public function fallback(array $summary): string
    {
        $count = $summary['total_materials'];
        if (! $count) {
            return 'Belum ada bahan yang dirakit di babak ini. Coba mulai dari satu kardus bekas dan ubah menjadi tempat pensil agar bisa dipakai lagi.';
        }

        $grams = number_format($summary['co2e_saved_grams'], 1, ',', '.');

        return "Kamu mengolah {$count} unit bahan dan menyelesaikan {$summary['orders_completed']} pesanan. Estimasi penghematan dalam simulasi ini mencapai {$grams} g CO₂e. Di rumah, coba manfaatkan kemasan bersih sebagai wadah sebelum membeli yang baru.";
    }

    public function save(StageSession $stage, array $summary, string $narrative): void
    {
        DB::table('eco_impact_reports')->insert([
            'stage_session_id' => $stage->id,
            'user_id' => $stage->user_id,
            'summary' => json_encode($summary, JSON_THROW_ON_ERROR),
            'narrative' => $narrative,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function generateNarrative(array $summary): ?string
    {
        $data = [
            'stage' => $summary['stage_number'],
            'pesanan_selesai' => $summary['orders_completed'],
            'skor' => $summary['total_score'],
            'bahan' => array_column($summary['materials'], 'quantity', 'label'),
            'estimasi_gram_CO2e' => $summary['co2e_saved_grams'],
        ];
        $prompt = 'Tulis satu paragraf singkat (maksimal 45 kata) untuk pemain Upcycle Fever dalam bahasa Indonesia. '
            .'Evaluasi hasil perakitan, sebutkan bahwa penghematan adalah estimasi simulasi, lalu sarankan satu aksi nyata. '
            .'Gunakan angka yang diberikan saja, tanpa Markdown, judul, atau perhitungan baru. Data: '.json_encode($data);
        $text = $this->gemini->generate($prompt, ['text' => null])['text'] ?? null;
        if (! is_string($text) || ! trim($text) || mb_strlen($text) > 800 || strip_tags($text) !== $text) {
            return null;
        }

        return preg_replace('/\s+/u', ' ', trim($text));
    }
}
