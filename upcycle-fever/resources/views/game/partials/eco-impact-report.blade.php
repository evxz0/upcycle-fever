<div class="text-[#472b16] text-left" data-testid="eco-impact-report">
    <header class="relative overflow-hidden bg-gradient-to-br from-teal-700 to-teal-900 px-5 py-3 text-white">
        <svg aria-hidden="true" class="absolute right-0 bottom-0 w-32 sm:w-64 opacity-25 sm:opacity-100" viewBox="0 0 260 130" fill="none">
            <circle cx="183" cy="64" r="48" fill="#fff8cb" opacity=".14"/>
            <circle cx="183" cy="64" r="35" fill="#ffda67"/>
            <path d="M108 54h51c-1-7-6-10-13-9-7-18-24-13-26 0-7-1-11 3-12 9Z" fill="#e2ffef"/>
            <path d="M18 130Q90 46 180 89T300 70V130Z" fill="#65c98a"/>
            <path d="M71 130Q147 76 260 61V130Z" fill="#30996d"/>
            <path d="M134 130Q167 101 201 97Q160 115 169 130" fill="#b0e488"/>
            <g fill="#105f54"><path d="M219 42l-20 43h10l-17 26h54l-17-26h10Z"/><path d="M91 71 76 98h8l-14 20h42l-14-20h8Z"/></g>
            <path d="M0 130Q40 84 126 130M164 130Q202 104 260 98V130" fill="#194e48"/>
            <path d="M68 34q7-3 11 4 3-9 10-9m-6-12q6-1 8 4 4-6 9-5" stroke="#b9f4d6" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <div class="relative">
            <div class="flex items-center gap-2 font-black text-xs uppercase tracking-wider">
                <span>Stage <span x-text="stageRecap.stage_number"></span></span>
                <span class="bg-[#ffe083] text-[#583811] rounded-full px-2.5 py-0.5 text-[11px]" x-text="stageRecap.passed ? '✓ Lulus' : 'Belum lulus'"></span>
            </div>
            <h2 class="font-display font-extrabold text-2xl sm:text-4xl mt-1">Laporan Eco-Impact</h2>
            <p class="font-bold text-sm text-teal-50">
                <span class="text-amber-300 text-lg tracking-widest" x-text="'★'.repeat(stageRecap.stars) + '☆'.repeat(3 - stageRecap.stars)"></span>
                <span x-text="stageRecap.passed ? `${stageRecap.orders_completed} pesanan selesai` : 'Target: 1 pesanan selesai'"></span>
            </p>
        </div>
    </header>
    <div class="px-4 sm:px-6 py-3 space-y-3">
        <dl aria-label="Rekapitulasi Skor" class="grid grid-cols-4 text-center divide-x divide-amber-200 rounded-2xl py-2 bg-white border border-amber-200">
            <div><dt class="text-[11px] sm:text-xs font-extrabold">Skor akhir</dt><dd class="font-display text-xl sm:text-2xl font-black text-teal-800" x-text="stageRecap.total_score"></dd></div>
            <div><dt class="text-[11px] sm:text-xs font-extrabold">Koin</dt><dd class="font-display text-xl sm:text-2xl font-black text-amber-700" x-text="'+' + stageRecap.coins_earned"></dd></div>
            <div><dt class="text-[11px] sm:text-xs font-extrabold">Poin Eco</dt><dd class="font-display text-xl sm:text-2xl font-black text-green-700" x-text="'+' + stageRecap.eco_points_earned"></dd></div>
            <div><dt class="text-[11px] sm:text-xs font-extrabold">Pelanggan pergi</dt><dd class="font-display text-xl sm:text-2xl font-black text-rose-700" x-text="stageRecap.orders_expired"></dd></div>
        </dl>
        <section>
            <h3 class="flex justify-between items-center font-display font-extrabold text-lg mb-2">
                Bahan terolah <span class="text-sm text-teal-800" x-text="`${stageRecap.total_materials} unit`"></span>
            </h3>
            <ul class="flex gap-1.5 sm:gap-3 text-center">
                <template x-for="item in stageRecap.materials" :key="item.label">
                    <li class="flex-1 min-w-0 border rounded-xl py-1.5" :class="item.quantity ? 'border-teal-300 bg-teal-50 text-teal-900' : 'border-stone-200 bg-white/60 text-stone-600'">
                        <span aria-hidden="true" class="text-xl sm:text-2xl block" x-text="item.icon"></span>
                        <span class="text-[10px] sm:text-xs block font-bold" x-text="item.label"></span>
                        <strong class="block font-display text-lg leading-tight" x-text="item.quantity"></strong>
                    </li>
                </template>
            </ul>
        </section>
        <section class="rounded-2xl bg-[#def4e6] text-[#125446] px-4 py-3">
            <div class="flex items-center justify-between flex-wrap gap-x-3">
                <h3 class="font-extrabold text-sm">🌿 Estimasi penghematan emisi</h3>
                <strong class="font-display text-2xl font-black"><span x-text="stageRecap.co2e_saved_grams.toLocaleString('id-ID', {minimumFractionDigits: 1})"></span> g CO₂e</strong>
            </div>
            <details class="text-xs leading-relaxed">
                <summary class="cursor-pointer font-extrabold underline underline-offset-2">Cara menghitung estimasi</summary>
                <p class="mt-2">Jumlahkan unit × asumsi berat (g/unit) × faktor (g CO₂e/g) tiap kategori, lalu bulatkan ke 0,1 g. CO₂e berarti setara karbon dioksida.</p>
                <ul class="my-2 font-bold">
                    <template x-for="item in stageRecap.materials" :key="item.label">
                        <li x-text="item.factor ? `${item.label}: ${item.quantity} × ${item.weight} g × ${item.factor.toLocaleString('id-ID', {maximumFractionDigits: 5})}` : 'Lainnya: belum ada faktor, dikecualikan dari estimasi.'"></li>
                    </template>
                </ul>
                <p>Simulasi membandingkan bahan baru dengan bahan daur ulang (kain: pakaian yang dipakai ulang). Acuan: plastik rata-rata, kertas/karton campuran, aluminium, pakaian, dan kaca. Berat tiap unit adalah asumsi permainan. Energi perakitan tidak dihitung.</p>
                <a class="font-black underline" href="https://www.gov.uk/government/publications/greenhouse-gas-reporting-conversion-factors-2025" target="_blank" rel="noopener noreferrer">Sumber: UK GHG Conversion Factors 2025 · Material use ↗</a>
            </details>
        </section>
        <section>
            <h3 class="font-display font-extrabold text-lg">Catatan untukmu <span x-show="stageRecap.source === 'gemini'" class="text-xs text-teal-800 ml-1">✦ Gemini</span></h3>
            <p class="text-sm leading-5 font-semibold break-words" x-text="stageRecap.narrative">{{ $recap['narrative'] ?? '' }}</p>
        </section>
    </div>
</div>
