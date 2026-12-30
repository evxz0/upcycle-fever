<div x-show="showEcoTrendModal && activeEcoTrend" x-cloak data-testid="eco-trend-modal"
     @keydown.escape.window="closeEcoTrendModal()" @click.self="closeEcoTrendModal()"
     class="fixed inset-0 z-[9999] grid place-items-center bg-[#25152fbb] p-3">
    <section class="trend-news" role="dialog" aria-labelledby="trend-title">
        <div class="hub-header-ribbon">
            <i class="sprite" data-icon="📰"></i>
            <h3>AI Eco-Trend &amp; News Alert</h3>
            <button type="button" class="pixel-btn square" @click="closeEcoTrendModal()" aria-label="Tutup pengumuman tren">×</button>
        </div>
        <div class="news-body">
            <span data-testid="eco-trend-source-badge" x-text="activeEcoTrend?.source_label || 'Edukasi Kurasi'"></span>
            <h2 id="trend-title" x-text="activeEcoTrend?.title"></h2>
            <p x-text="activeEcoTrend?.description"></p>
            <div class="trend-bonus">
                <i class="sprite" data-icon="🪙"></i>
                <span x-text="activeEcoTrend ? `${activeEcoTrend.target_material_category} · ${formatTrendMultiplier(activeEcoTrend.multiplier)}x Koin & Skor` : ''"></span>
            </div>
            <p>Cari tanda bonus Eco di pesanan pelanggan untuk mendapatkan pengali ini.</p>
            <button type="button" @click="closeEcoTrendModal()" data-testid="eco-trend-start-btn" class="pixel-btn honey w-full">
                <svg aria-hidden="true"><use href="#play"/></svg>Mulai Bermain
            </button>
        </div>
    </section>
</div>
