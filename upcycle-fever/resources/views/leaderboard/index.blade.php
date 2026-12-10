@extends('layouts.app')
@section('title', 'Papan Peringkat')

@section('content')
<div x-data="publicLeaderboard()" x-init="fetchLeaderboard()" class="py-2 sm:py-4 space-y-6">

    {{-- Header Banner: Judul "Papan Peringkat" & Subjudul Singkat (Gaya Eco PBI-029) --}}
    <div class="bg-gradient-to-r from-[#17796f] via-[#1f937e] to-[#28a974] border-4 border-[#a7f3d0] rounded-[28px] p-5 sm:p-7 shadow-[0_8px_0_#0f544d] text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 bg-emerald-950/35 border border-amber-300/40 text-amber-200 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider">
                    <span>🌍</span>
                    <span>Peringkat Global • SDG 12</span>
                </div>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl tracking-tight drop-shadow-[0_2px_0_rgba(0,0,0,0.22)]">
                    🏅 Papan Peringkat
                </h1>
                <p class="text-xs sm:text-sm font-bold text-emerald-50/95 max-w-xl leading-relaxed">
                    Intip 10 perajin upcycling dengan skor tertinggi di Upcycle Fever dan lihat tantangan lencana ramah lingkungan yang menantimu!
                </p>
            </div>

            <div class="bg-[#fff8e7] text-[#472b16] border-2 border-[#ffe26a] rounded-2xl p-4 shadow-[0_4px_0_rgba(0,0,0,0.18)] w-full md:w-72 shrink-0 flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wide text-emerald-800 block">Peringkat Terbuka</span>
                    <span class="font-display font-extrabold text-lg text-[#472b16]"
                          x-text="isLoading ? 'Memuat...' : `Top ${entries.length} Pemain`">Top 10 Pemain</span>
                    <span class="block text-[11px] font-bold text-[#6e4c2b]">Transparan & diperbarui otomatis</span>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-[#fff3b8] border-2 border-[#ffd03b] grid place-items-center text-2xl shrink-0">
                    🏆
                </div>
            </div>
        </div>
    </div>

    {{-- Loading Skeleton --}}
    <div x-show="isLoading"
         data-testid="leaderboard-loading-skeleton"
         class="space-y-6">
        {{-- Skeleton Podium 3 Besar --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <template x-for="n in 3" :key="`podium-sk-${n}`">
                <div class="bg-[#fffdf5] border-2 border-[#e5d7b8] rounded-[26px] p-5 shadow-[0_6px_0_#e2d5b7] animate-pulse text-center space-y-3">
                    <div class="w-16 h-6 mx-auto rounded-full bg-[#efe5cd]"></div>
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-[#efe5cd]"></div>
                    <div class="h-4 bg-[#efe5cd] rounded-lg w-2/3 mx-auto"></div>
                    <div class="h-6 bg-[#f3ead6] rounded-xl w-1/2 mx-auto"></div>
                </div>
            </template>
        </div>

        {{-- Skeleton Daftar 4-10 --}}
        <div class="bg-[#fffdf5] border-2 border-[#e5d7b8] rounded-[26px] p-4 sm:p-5 shadow-[0_6px_0_#e2d5b7] space-y-3 animate-pulse">
            <template x-for="n in 5" :key="`list-sk-${n}`">
                <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-[#f7f0df]">
                    <div class="flex items-center gap-3 flex-1">
                        <div class="w-8 h-8 rounded-xl bg-[#e7d9b8]"></div>
                        <div class="w-10 h-10 rounded-xl bg-[#e7d9b8]"></div>
                        <div class="h-4 bg-[#e7d9b8] rounded-lg w-1/3"></div>
                    </div>
                    <div class="h-5 bg-[#e7d9b8] rounded-lg w-20"></div>
                </div>
            </template>
        </div>

        {{-- Skeleton Preview 4 Lencana --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
            <template x-for="n in 4" :key="`badge-sk-${n}`">
                <div class="bg-[#fffdf5] border-2 border-[#e5d7b8] rounded-[24px] p-4 shadow-[0_5px_0_#e2d5b7] animate-pulse space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-[#efe5cd]"></div>
                    <div class="h-4 bg-[#efe5cd] rounded-lg w-3/4"></div>
                    <div class="h-3 bg-[#f3ead6] rounded-lg w-full"></div>
                </div>
            </template>
        </div>
    </div>

    {{-- Error State --}}
    <div x-show="!isLoading && errorMessage"
         x-cloak
         data-testid="leaderboard-error-state"
         class="bg-[#fff5f5] border-2 border-red-300 rounded-[26px] p-6 sm:p-8 text-center shadow-[0_6px_0_#fca5a5] space-y-3">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-red-100 border-2 border-red-200 grid place-items-center text-3xl">
            ⚠️
        </div>
        <h2 class="font-display font-extrabold text-xl text-red-900">Gagal Memuat Papan Peringkat</h2>
        <p class="text-xs sm:text-sm font-bold text-red-700/90 max-w-md mx-auto" x-text="errorMessage"></p>
        <div class="pt-1">
            <button type="button"
                    @click="fetchLeaderboard()"
                    data-testid="leaderboard-retry-button"
                    class="btn-tactile btn-gold px-5 py-2.5 rounded-xl font-display font-extrabold text-sm cursor-pointer">
                🔄 Coba Lagi
            </button>
        </div>
    </div>

    {{-- Konten Utama Setelah Memuat --}}
    <div x-show="!isLoading && !errorMessage" x-cloak class="space-y-8">

        {{-- Empty State jika belum ada pemain di leaderboard --}}
        <div x-show="entries.length === 0"
             data-testid="leaderboard-empty-state"
             class="bg-[#fffdf5] border-2 border-dashed border-[#d4c39c] rounded-[26px] p-8 sm:p-10 text-center space-y-3">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-[#fff8e7] border-2 border-[#ffe26a] grid place-items-center text-3xl">
                🌱
            </div>
            <h2 class="font-display font-extrabold text-xl text-[#472b16]">Belum Ada Skor di Papan Peringkat</h2>
            <p class="text-xs sm:text-sm font-bold text-[#7c5c3b] max-w-md mx-auto leading-relaxed">
                Jadilah perajin upcycling pertama yang mencatatkan skor terbaik dan memimpin puncak Papan Peringkat!
            </p>
            @guest
                <div class="pt-2">
                    <a href="{{ route('register') }}"
                       class="btn-tactile btn-green inline-flex items-center gap-2 px-6 py-2.5 rounded-xl font-display font-extrabold text-sm">
                        <span>✨</span>
                        <span>Daftar Sekarang</span>
                    </a>
                </div>
            @endguest
        </div>

        {{-- PODIUM 3 BESAR --}}
        <section x-show="topThree.length > 0"
                 data-testid="leaderboard-podium"
                 aria-label="Podium 3 Besar"
                 class="space-y-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="font-display font-extrabold text-xl sm:text-2xl text-[#472b16] flex items-center gap-2">
                    <span>👑</span>
                    <span>Podium 3 Besar</span>
                </h2>
                <span class="text-xs font-extrabold text-emerald-800 bg-[#e8f8f0] border border-emerald-300 px-3 py-1 rounded-full">
                    Skor Tertinggi Global
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5 md:items-end">
                <template x-for="player in topThree" :key="`podium-${player.rank}`">
                    <article :data-testid="`podium-rank-${player.rank}`"
                             :class="{
                                 'md:order-2 bg-gradient-to-b from-[#fffdf5] via-[#fff8e7] to-[#fff1b8] border-[#ffd03b] shadow-[0_8px_0_#d69300] md:py-7 md:-mt-3': player.rank === 1,
                                 'md:order-1 bg-[#fffdf5] border-slate-300 shadow-[0_6px_0_#94a3b8]': player.rank === 2,
                                 'md:order-3 bg-[#fffdf5] border-amber-400/80 shadow-[0_6px_0_#b45309]': player.rank === 3
                             }"
                             class="rounded-[26px] border-3 p-5 text-center relative overflow-hidden transition-transform duration-150 hover:-translate-y-1">

                        {{-- Dekorasi sudut untuk Juara 1 --}}
                        <div x-show="player.rank === 1"
                             class="pointer-events-none absolute -top-8 -right-8 w-24 h-24 rounded-full bg-amber-300/25"></div>

                        {{-- Medali & Peringkat --}}
                        <div class="flex justify-center mb-3 relative">
                            <span :class="{
                                      'bg-[#ffd03b] text-[#5a3408] border-[#fff3b8]': player.rank === 1,
                                      'bg-slate-200 text-slate-800 border-white': player.rank === 2,
                                      'bg-amber-200 text-amber-950 border-amber-100': player.rank === 3
                                  }"
                                  class="inline-flex items-center gap-1 px-3.5 py-1 rounded-full border-2 text-xs font-black shadow-sm"
                                  x-text="`${medalForRank(player.rank)} Peringkat #${player.rank}`"></span>
                        </div>

                        {{-- Avatar Besar --}}
                        <div class="relative mx-auto mb-3 grid place-items-center rounded-3xl border-3 shadow-inner"
                             :class="player.rank === 1
                                 ? 'w-20 h-20 bg-gradient-to-br from-[#e8f8f0] to-[#fff3b8] border-[#ffd03b] text-5xl'
                                 : 'w-16 h-16 bg-[#fff8e7] border-[#e5d7b8] text-4xl'">
                            <span x-text="player.avatar"></span>
                        </div>

                        {{-- Nama Pemain --}}
                        <h3 class="font-display font-extrabold text-lg sm:text-xl text-[#472b16] truncate px-2"
                            x-text="player.name"></h3>

                        {{-- Skor --}}
                        <div class="mt-3 inline-flex flex-col items-center bg-[#e8f8f0] border-2 border-emerald-300 rounded-2xl px-4 py-2 min-w-[140px]">
                            <span class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Total Skor</span>
                            <span class="font-display font-extrabold text-2xl text-emerald-900 leading-tight"
                                  x-text="formatNumber(player.score)"></span>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- DAFTAR PERINGKAT 4-10 --}}
        <section x-show="restEntries.length > 0"
                 data-testid="leaderboard-list"
                 aria-label="Daftar Peringkat 4 hingga 10"
                 class="bg-[#fffdf5] border-2 border-[#e5d7b8] rounded-[26px] p-4 sm:p-6 shadow-[0_6px_0_#d8c7a3] space-y-3">
            <div class="flex items-center justify-between pb-2 border-b-2 border-[#f0e5cb]">
                <h2 class="font-display font-extrabold text-lg sm:text-xl text-[#472b16] flex items-center gap-2">
                    <span>📋</span>
                    <span>Peringkat 4 – 10</span>
                </h2>
                <span class="text-[11px] font-extrabold text-[#7c5c3b]">Peringkat • Pemain • Skor</span>
            </div>

            <div class="space-y-2.5">
                <template x-for="player in restEntries" :key="`row-${player.rank}`">
                    <div :data-testid="`leaderboard-row-${player.rank}`"
                         class="flex items-center justify-between gap-3 bg-[#fff8e7] hover:bg-[#fff3d1] border-2 border-[#eadbb8] rounded-2xl px-3.5 py-2.5 sm:px-4 sm:py-3 transition">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-emerald-100 border-2 border-emerald-300 text-emerald-900 font-display font-extrabold text-sm grid place-items-center shrink-0"
                                  x-text="`#${player.rank}`"></span>

                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-white border-2 border-[#e5d7b8] grid place-items-center text-2xl shrink-0">
                                <span x-text="player.avatar"></span>
                            </div>

                            <div class="min-w-0">
                                <p class="font-display font-extrabold text-sm sm:text-base text-[#472b16] truncate"
                                   x-text="player.name"></p>
                                <p class="text-[11px] font-bold text-emerald-700"
                                   x-text="`🌱 ${formatNumber(player.eco_points)} Eco-Points`"></p>
                            </div>
                        </div>

                        <div class="text-right shrink-0">
                            <span class="block text-[10px] font-black uppercase tracking-wide text-[#8a6a44]">Skor</span>
                            <span class="font-display font-extrabold text-base sm:text-lg text-[#472b16]"
                                  x-text="formatNumber(player.score)"></span>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- PREVIEW 4 LENCANA DALAM KEADAAN TERKUNCI (Gaya Kartu Terkunci PBI-029) --}}
        <section x-show="achievementPreviews.length > 0"
                 data-testid="leaderboard-achievement-preview"
                 aria-label="Preview Lencana Pencapaian"
                 class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 px-1">
                <div>
                    <span class="inline-flex items-center gap-1 text-[11px] font-black uppercase tracking-wider text-emerald-800 bg-[#e8f8f0] border border-emerald-300 px-2.5 py-0.5 rounded-full">
                        <span>🔒</span>
                        <span>Preview Pencapaian</span>
                    </span>
                    <h2 class="font-display font-extrabold text-xl sm:text-2xl text-[#472b16] mt-1">
                        🏆 Tantangan Lencana Menantimu
                    </h2>
                    <p class="text-xs sm:text-sm font-bold text-[#7c5c3b]">
                        Masuk atau daftar akun untuk membuka lencana ramah lingkungan dan mencatat progresmu secara resmi.
                    </p>
                </div>
                @auth
                    <a href="{{ route('achievements.index') }}"
                       class="btn-tactile btn-gold px-4 py-2 rounded-xl font-display font-extrabold text-xs sm:text-sm self-start sm:self-auto">
                        Lihat Koleksi Saya →
                    </a>
                @endauth
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
                <template x-for="badge in achievementPreviews" :key="badge.code">
                    <article :data-testid="`preview-achievement-${badge.code}`"
                             data-status="locked"
                             class="bg-[#f6f5f0] border-2 border-[#d6d3c9] shadow-[0_5px_0_#cbc7ba] rounded-[24px] p-3.5 sm:p-5 flex flex-col justify-between gap-3">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                {{-- Ikon Abu-abu + Gembok Identik PBI-029 --}}
                                <div class="relative shrink-0">
                                    <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-2xl bg-gray-200/90 border-2 border-gray-300 grid place-items-center text-2xl sm:text-4xl">
                                        <span class="grayscale opacity-55" x-text="badge.icon"></span>
                                    </div>
                                    <span title="Lencana Terkunci"
                                          class="absolute -bottom-1.5 -right-1.5 w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-gray-700 text-white border-2 border-white grid place-items-center text-[11px] sm:text-xs shadow">
                                        🔒
                                    </span>
                                </div>

                                <span class="bg-gray-200 text-gray-600 border border-gray-300 text-[10px] sm:text-[11px] font-black px-2 sm:px-2.5 py-0.5 rounded-full uppercase tracking-wide shrink-0"
                                      x-text="badge.status_label">Terkunci</span>
                            </div>

                            <div>
                                <h3 class="font-display font-extrabold text-sm sm:text-base text-gray-700 leading-snug break-words"
                                    x-text="badge.name"></h3>
                                <p class="text-[11px] sm:text-xs font-bold text-gray-600 mt-1 leading-relaxed break-words"
                                   x-text="badge.criteria"></p>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-gray-300/80">
                            <div class="bg-[#fff8e7] border border-amber-200 rounded-xl p-2 sm:p-2.5">
                                <span class="block text-[9px] sm:text-[10px] font-black uppercase tracking-wide text-amber-800 mb-0.5">
                                    💡 Petunjuk Tugas
                                </span>
                                <p class="text-[10px] sm:text-[11px] font-bold text-[#5d4023] leading-snug"
                                   x-text="badge.hint"></p>
                            </div>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- BANNER CTA REGISTRASI --}}
        <section data-testid="leaderboard-register-cta"
                 class="bg-gradient-to-r from-[#f6b25b] via-[#eba044] to-[#dd8928] border-4 border-[#ffe5b4] rounded-[28px] p-6 sm:p-8 shadow-[0_8px_0_#9c5b11] text-white flex flex-col md:flex-row items-center justify-between gap-5">
            <div class="space-y-1.5 text-center md:text-left">
                <span class="inline-block bg-amber-950/30 text-amber-100 text-xs font-extrabold px-3 py-0.5 rounded-full">
                    ✨ Simpan Progres & Koleksi Lencana
                </span>
                <h2 class="font-display font-extrabold text-2xl sm:text-3xl drop-shadow-[0_2px_0_rgba(0,0,0,0.22)]">
                    Daftar dan raih peringkatmu!
                </h2>
                <p class="text-xs sm:text-sm font-bold text-amber-50 max-w-xl">
                    Buat akun gratis untuk menyimpan skor upcycling secara permanen, membuka lencana SDG 12, dan bersaing menembus 10 besar global!
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3 shrink-0">
                <a href="{{ route('register') }}"
                   data-testid="leaderboard-register-cta-button"
                   class="btn-tactile btn-green px-7 py-3.5 rounded-2xl font-display font-extrabold text-base sm:text-lg flex items-center gap-2">
                    <span>🚀</span>
                    <span>Daftar Sekarang</span>
                </a>
                @guest
                    <a href="{{ route('login') }}"
                       class="btn-tactile bg-[#fff8e7] hover:bg-white text-[#472b16] border-2 border-white px-5 py-3.5 rounded-2xl font-display font-extrabold text-sm sm:text-base shadow-[0_4px_0_rgba(0,0,0,0.18)]">
                        Sudah Punya Akun? Masuk
                    </a>
                @endguest
            </div>
        </section>

    </div>
</div>

<script>
function publicLeaderboard() {
    return {
        entries: [],
        achievementPreviews: [],
        isLoading: true,
        errorMessage: '',

        get topThree() {
            return this.entries.slice(0, 3);
        },

        get restEntries() {
            return this.entries.slice(3, 10);
        },

        medalForRank(rank) {
            if (rank === 1) return '🥇';
            if (rank === 2) return '🥈';
            if (rank === 3) return '🥉';
            return '🏅';
        },

        formatNumber(val) {
            const num = Number(val || 0);
            return new Intl.NumberFormat('id-ID').format(num);
        },

        async fetchLeaderboard() {
            this.isLoading = true;
            this.errorMessage = '';

            try {
                const response = await fetch('{{ route('api.leaderboard.index') }}', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    const errData = await response.json().catch(() => ({}));
                    throw new Error(errData.message || `Gagal memuat papan peringkat (Kode ${response.status}).`);
                }

                const payload = await response.json();
                if (!payload.success || !Array.isArray(payload.data)) {
                    throw new Error('Format data papan peringkat tidak valid.');
                }

                this.entries = payload.data;
                this.achievementPreviews = Array.isArray(payload.achievement_previews)
                    ? payload.achievement_previews
                    : [];
            } catch (error) {
                this.errorMessage = error.message || 'Terjadi gangguan koneksi saat memuat papan peringkat. Silakan coba lagi.';
            } finally {
                this.isLoading = false;
            }
        },
    };
}
</script>
@endsection
