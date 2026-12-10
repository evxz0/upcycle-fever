{{-- PBI-030: Komponen Pop-up Ucapan Selamat Lencana Baru --}}
<div x-show="showAchievementModal && currentUnlockedAchievement"
     x-cloak
     role="dialog"
     aria-modal="true"
     aria-labelledby="achievement-unlock-title"
     data-testid="achievement-unlock-modal"
     style="z-index: 10000;"
     class="fixed inset-0 flex items-center justify-center bg-[#0d2d33]/80 backdrop-blur-sm p-4">

    {{-- Confetti Ringan (otomatis nonaktif jika prefers-reduced-motion: reduce) --}}
    <div x-show="!prefersReducedMotion"
         aria-hidden="true"
         data-testid="achievement-confetti"
         class="achievement-confetti-layer pointer-events-none fixed inset-0 overflow-hidden">
        @php
            $confettiPieces = [
                ['left' => '12%', 'delay' => '0s',    'color' => '#38c169', 'rot' => '15deg'],
                ['left' => '20%', 'delay' => '0.12s', 'color' => '#ffd03b', 'rot' => '-25deg'],
                ['left' => '28%', 'delay' => '0.05s', 'color' => '#26a678', 'rot' => '40deg'],
                ['left' => '36%', 'delay' => '0.2s',  'color' => '#ff9429', 'rot' => '-18deg'],
                ['left' => '44%', 'delay' => '0.08s', 'color' => '#52da81', 'rot' => '32deg'],
                ['left' => '52%', 'delay' => '0.16s', 'color' => '#ffd03b', 'rot' => '-35deg'],
                ['left' => '60%', 'delay' => '0.03s', 'color' => '#34b6e4', 'rot' => '22deg'],
                ['left' => '68%', 'delay' => '0.18s', 'color' => '#38c169', 'rot' => '-28deg'],
                ['left' => '76%', 'delay' => '0.1s',  'color' => '#ffd03b', 'rot' => '48deg'],
                ['left' => '84%', 'delay' => '0.22s', 'color' => '#ff9429', 'rot' => '-12deg'],
                ['left' => '32%', 'delay' => '0.26s', 'color' => '#a7f3d0', 'rot' => '60deg'],
                ['left' => '64%', 'delay' => '0.24s', 'color' => '#ffe26a', 'rot' => '-45deg'],
            ];
        @endphp
        @foreach($confettiPieces as $piece)
            <span class="achievement-confetti-piece"
                  style="left: {{ $piece['left'] }}; animation-delay: {{ $piece['delay'] }}; background-color: {{ $piece['color'] }}; --confetti-rot: {{ $piece['rot'] }};"></span>
        @endforeach
    </div>

    {{-- Kartu Pop-up Utama (Mengikuti Design System Eco PBI-029) --}}
    <div :key="currentUnlockedAchievement ? currentUnlockedAchievement.id : 'none'"
         class="achievement-modal-card relative bg-[#fff8e7] rounded-[28px] shadow-[0_10px_0_#b87d0e,0_24px_48px_rgba(0,0,0,0.45)] max-w-md w-full p-6 sm:p-7 text-center space-y-4 border-4 border-[#ffd03b] overflow-hidden">

        {{-- Aksen Dekoratif Ramah Lingkungan --}}
        <div class="pointer-events-none absolute -top-10 -right-10 w-28 h-28 rounded-full bg-amber-300/25"></div>
        <div class="pointer-events-none absolute -bottom-10 -left-10 w-28 h-28 rounded-full bg-emerald-300/25"></div>

        {{-- Baris Atas: Pill Label & Penanda Urutan ("1 dari 3") bila > 1 lencana --}}
        <div class="relative flex items-center justify-center gap-2 flex-wrap">
            <span class="inline-flex items-center gap-1.5 bg-[#e8f8f0] border-2 border-emerald-300 text-emerald-800 px-3 py-0.5 rounded-full text-xs font-extrabold uppercase tracking-wider">
                <span>🌿</span>
                <span>Lencana Baru Terbuka!</span>
            </span>

            <template x-if="unlockedAchievementQueue.length > 1">
                <span data-testid="achievement-queue-indicator"
                      class="inline-flex items-center bg-[#fff3b8] border-2 border-[#ffd03b] text-[#7a4b00] px-2.5 py-0.5 rounded-full text-xs font-black"
                      x-text="`${currentAchievementIndex + 1} dari ${unlockedAchievementQueue.length}`"></span>
            </template>
        </div>

        {{-- Judul "Selamat!" --}}
        <h2 id="achievement-unlock-title"
            class="relative font-display font-extrabold text-3xl sm:text-4xl text-[#472b16] drop-shadow-[0_2px_0_rgba(255,208,59,0.5)]">
            Selamat!
        </h2>

        {{-- Ikon Lencana Besar --}}
        <div class="relative flex justify-center py-1">
            <div class="achievement-icon-badge relative w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-gradient-to-br from-[#e8f8f0] via-[#fffdf5] to-[#fff3b8] border-4 border-[#ffd03b] shadow-[0_6px_0_#d69300] grid place-items-center">
                <span class="text-5xl sm:text-6xl leading-none select-none"
                      data-testid="achievement-unlock-icon"
                      x-text="currentUnlockedAchievement ? currentUnlockedAchievement.icon : '🏆'"></span>
                <span class="absolute -bottom-2 -right-2 w-8 h-8 rounded-full bg-[#38c169] text-white border-3 border-white grid place-items-center text-sm font-black shadow">
                    ✓
                </span>
            </div>
        </div>

        {{-- Nama Lencana & Kriteria yang Dipenuhi --}}
        <div class="relative space-y-2">
            <h3 class="font-display font-extrabold text-xl sm:text-2xl text-[#472b16] leading-snug"
                data-testid="achievement-unlock-name"
                x-text="currentUnlockedAchievement ? currentUnlockedAchievement.name : ''"></h3>

            <div class="bg-[#fffdf5] border-2 border-emerald-300 rounded-2xl px-4 py-3 shadow-inner">
                <span class="block text-[10px] font-black uppercase tracking-wider text-emerald-700 mb-0.5">
                    Kriteria Terpenuhi
                </span>
                <p class="text-xs sm:text-sm font-extrabold text-emerald-950 leading-relaxed"
                   data-testid="achievement-unlock-criteria"
                   x-text="currentUnlockedAchievement ? currentUnlockedAchievement.criteria : ''"></p>
            </div>
        </div>

        {{-- Tombol Aksi: "Lanjut" dan "Lihat Koleksi" --}}
        <div class="relative flex flex-col sm:flex-row gap-2.5 pt-2">
            <a href="{{ route('achievements.index') }}"
               data-testid="achievement-unlock-gallery-btn"
               class="flex-1 btn-tactile btn-gold py-3 px-4 rounded-2xl font-display font-extrabold text-sm sm:text-base flex items-center justify-center gap-1.5">
                <span>🏆</span>
                <span>Lihat Koleksi</span>
            </a>

            <button type="button"
                    @click="advanceAchievementModal()"
                    data-testid="achievement-unlock-next-btn"
                    class="flex-1 btn-tactile btn-green py-3 px-4 rounded-2xl font-display font-extrabold text-sm sm:text-base cursor-pointer">
                Lanjut
            </button>
        </div>
    </div>
</div>
