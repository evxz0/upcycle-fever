{{-- ═══ MODAL PENGUMUMAN AI ECO-TREND & NEWS ALERT (PBI-016) ═══ --}}
<div x-show="showEcoTrendModal && activeEcoTrend"
     x-cloak
     style="z-index: 9999;"
     data-testid="eco-trend-modal"
     class="fixed inset-0 z-50 flex items-center justify-center bg-[#0d2d33]/80 backdrop-blur-sm p-4">
    <div @click.away="closeEcoTrendModal()"
         class="bg-[#fff8e7] rounded-[28px] shadow-[0_10px_0_#15803d,0_24px_48px_rgba(0,0,0,0.45)] max-w-lg w-full p-6 space-y-4 border-4 border-emerald-500 relative overflow-hidden">

        {{-- Header Berita Eco-Trend --}}
        <div class="flex items-start justify-between gap-3 pb-3 border-b-2 border-emerald-200">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-600 text-white border-2 border-emerald-200 shadow-md flex items-center justify-center text-2xl shrink-0">
                    📰
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300 px-2.5 py-0.5 rounded-full">
                            <span>🌍</span> AI Eco-Trend & News Alert
                        </span>
                        <span data-testid="eco-trend-source-badge"
                              class="inline-flex items-center gap-1 text-[10px] font-black px-2 py-0.5 rounded-full border"
                              :class="activeEcoTrend && activeEcoTrend.source === 'gemini_ai'
                                  ? 'bg-indigo-100 text-indigo-800 border-indigo-300'
                                  : 'bg-amber-100 text-amber-900 border-amber-300'">
                            <span x-text="activeEcoTrend && activeEcoTrend.source === 'gemini_ai' ? '🤖' : '📚'"></span>
                            <span x-text="activeEcoTrend && activeEcoTrend.source_label ? activeEcoTrend.source_label : 'Edukasi Kurasi'"></span>
                        </span>
                    </div>
                    <h3 class="font-display font-extrabold text-lg sm:text-xl text-[#472b16] mt-1 leading-tight"
                        x-text="activeEcoTrend ? activeEcoTrend.title : ''"></h3>
                </div>
            </div>
            <button type="button"
                    @click="closeEcoTrendModal()"
                    class="text-gray-400 hover:text-gray-700 font-bold text-lg leading-none"
                    aria-label="Tutup pengumuman tren">✕</button>
        </div>

        {{-- Isi Berita & Sorotan Kategori Bahan --}}
        <div class="space-y-3 text-left">
            <div class="p-3.5 rounded-2xl bg-white border-2 border-emerald-200 shadow-sm">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 block mb-1">
                    Laporan Isu Lingkungan Mingguan
                </span>
                <p class="text-xs sm:text-sm text-gray-700 leading-relaxed font-semibold"
                   x-text="activeEcoTrend ? activeEcoTrend.description : ''"></p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="p-3 rounded-2xl bg-gradient-to-br from-sky-50 to-teal-50 border-2 border-sky-300">
                    <span class="text-[10px] font-extrabold uppercase text-sky-800 block">Bahan Sorotan</span>
                    <div class="mt-1 flex items-center gap-1.5">
                        <span class="text-lg">🎯</span>
                        <span class="font-display font-extrabold text-sm sm:text-base text-sky-950"
                              x-text="activeEcoTrend ? activeEcoTrend.target_material_category : ''"></span>
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-gradient-to-br from-amber-50 to-yellow-100 border-2 border-amber-400">
                    <span class="text-[10px] font-extrabold uppercase text-amber-800 block">Bonus Pengali</span>
                    <div class="mt-1 flex items-center gap-1.5">
                        <span class="text-lg">⚡</span>
                        <span class="font-display font-extrabold text-sm sm:text-base text-amber-950"
                              x-text="activeEcoTrend ? `${formatTrendMultiplier(activeEcoTrend.multiplier)}x Koin & Skor!` : ''"></span>
                    </div>
                </div>
            </div>

            <div class="p-2.5 rounded-xl bg-emerald-100/70 border border-emerald-300 text-[11px] font-bold text-emerald-900 flex items-center gap-2">
                <span>💡</span>
                <span>Prioritaskan pesanan dengan lencana <b>Eco-Trend Bonus</b> untuk memaksimalkan koin & skor stage!</span>
            </div>
        </div>

        {{-- Tombol Mulai Bermain --}}
        <button type="button"
                @click="closeEcoTrendModal()"
                data-testid="eco-trend-start-btn"
                class="w-full btn-tactile btn-green py-3 rounded-2xl font-display font-extrabold text-base shadow-md">
            Mulai Bermain! 🚀
        </button>
    </div>
</div>
