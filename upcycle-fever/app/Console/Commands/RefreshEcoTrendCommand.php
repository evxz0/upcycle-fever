<?php

namespace App\Console\Commands;

use App\Services\Game\EcoTrendService;
use Illuminate\Console\Command;

class RefreshEcoTrendCommand extends Command
{
    protected $signature = 'ecotrend:refresh';

    protected $description = 'Perbarui narasi tren lingkungan mingguan via Gemini API dengan fallback otomatis.';

    public function handle(EcoTrendService $ecoTrendService): int
    {
        $result = $ecoTrendService->refreshWeeklyTrend();

        if (!$result['success']) {
            $this->error('Gagal memperbarui Eco-Trend: ' . ($result['reason'] ?? 'Unknown error'));
            return self::FAILURE;
        }

        $trend = $result['trend'];
        $sourceLabel = $result['fallback_used'] ? 'FALLBACK (' . ($result['reason'] ?? 'auto') . ')' : 'GEMINI AI';

        $this->info("[{$sourceLabel}] Tren aktif diperbarui:");
        $this->line("  Judul    : {$trend['title']}");
        $this->line("  Kategori : {$trend['target_material_category']} ({$trend['multiplier']}x)");

        return self::SUCCESS;
    }
}
