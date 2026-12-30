@extends('layouts.app')
@section('title', 'Papan Peringkat')

@section('content')
<div x-data="publicLeaderboard()" x-init="fetchLeaderboard()" class="space-y-6">

    {{-- Header Banner --}}
    <header class="px-banner">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <span class="px-banner-kicker">
                    <i class="sprite" data-icon="🌱"></i>
                    <span>Peringkat Global • SDG 12</span>
                </span>
                <h1 class="inline-flex items-center gap-2">
                    <svg class="w-10 h-10 shrink-0" aria-hidden="true"><use href="#trophy"/></svg>
                    <span>Papan Peringkat</span>
                </h1>
                <p class="max-w-xl">
                    Intip 10 perajin upcycling dengan skor tertinggi di Upcycle Fever dan lihat tantangan lencana ramah lingkungan yang menantimu!
                </p>
            </div>

            <div class="px-panel tight w-full md:w-72 shrink-0 flex items-center justify-between gap-3">
                <div>
                    <span class="px-font text-lg text-[#1f6a47] block leading-none">Peringkat Terbuka</span>
                    <span class="px-font text-3xl text-[#42252a] block leading-tight"
                          x-text="isLoading ? 'Memuat...' : `Top ${entries.length} Pemain`">Top 10 Pemain</span>
                    <span class="block text-xs font-bold text-[#663c2d]">Transparan &amp; diperbarui otomatis</span>
                </div>
                <div class="px-icon-box">
                    <svg class="w-9 h-9" aria-hidden="true"><use href="#trophy"/></svg>
                </div>
            </div>
        </div>
    </header>

    {{-- Loading Skeleton --}}
    <div x-show="isLoading" data-testid="leaderboard-loading-skeleton" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <template x-for="n in 3" :key="`podium-sk-${n}`">
                <div class="px-card animate-pulse text-center space-y-3">
                    <div class="w-20 h-6 mx-auto bg-[#e7d4a6] rounded"></div>
                    <div class="w-16 h-16 mx-auto bg-[#e7d4a6] rounded"></div>
                    <div class="h-5 bg-[#e7d4a6] rounded w-2/3 mx-auto"></div>
                    <div class="h-8 bg-[#efe0ba] rounded w-1/2 mx-auto"></div>
                </div>
            </template>
        </div>

        <div class="px-panel space-y-3 animate-pulse">
            <template x-for="n in 5" :key="`list-sk-${n}`">
                <div class="flex items-center justify-between gap-3 px-well">
                    <div class="flex items-center gap-3 flex-1">
                        <div class="w-9 h-9 bg-[#e7d4a6] rounded"></div>
                        <div class="w-10 h-10 bg-[#e7d4a6] rounded"></div>
                        <div class="h-4 bg-[#e7d4a6] rounded w-1/3"></div>
                    </div>
                    <div class="h-5 bg-[#e7d4a6] rounded w-20"></div>
                </div>
            </template>
        </div>
    </div>

    {{-- Error State --}}
    <div x-show="!isLoading && errorMessage"
         x-cloak
         data-testid="leaderboard-error-state"
         class="px-card danger p-6 sm:p-8 text-center space-y-3">
        <div class="text-4xl">⚠️</div>
        <h2 class="px-font text-3xl text-[#7c2420]">Gagal Memuat Papan Peringkat</h2>
        <p class="text-sm font-bold text-[#8c312b] max-w-md mx-auto" x-text="errorMessage"></p>
        <button type="button" @click="fetchLeaderboard()" data-testid="leaderboard-retry-button" class="pixel-btn honey px-btn sm">
            Coba Lagi
        </button>
    </div>

    {{-- Konten Utama --}}
    <div x-show="!isLoading && !errorMessage" x-cloak class="space-y-8">

        {{-- Empty State --}}
        <div x-show="entries.length === 0"
             data-testid="leaderboard-empty-state"
             class="px-panel text-center py-10 space-y-3">
            <div class="text-5xl"><i class="sprite" data-icon="🌱"></i></div>
            <h2 class="px-font text-3xl text-[#42252a]">Belum Ada Skor di Papan Peringkat</h2>
            <p class="text-sm font-bold text-[#663c2d] max-w-md mx-auto leading-relaxed">
                Jadilah perajin upcycling pertama yang mencatatkan skor terbaik dan memimpin puncak Papan Peringkat!
            </p>
            @guest
                <div class="pt-2">
                    <a href="{{ route('register') }}" class="pixel-btn mint px-btn">Daftar Sekarang</a>
                </div>
            @endguest
        </div>

        {{-- PODIUM 3 BESAR --}}
        <section x-show="topThree.length > 0"
                 data-testid="leaderboard-podium"
                 aria-label="Podium 3 Besar"
                 class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                <h2 class="px-section-title">
                    <svg class="w-7 h-7" aria-hidden="true"><use href="#trophy"/></svg>
                    <span>Podium 3 Besar</span>
                </h2>
                <span class="px-badge mint">Skor Tertinggi Global</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 md:items-end">
                <template x-for="player in topThree" :key="`podium-${player.rank}`">
                    <article :data-testid="`podium-rank-${player.rank}`"
                             :class="{
                                 'md:order-2 gold md:py-7 md:-mt-3': player.rank === 1,
                                 'md:order-1': player.rank === 2,
                                 'md:order-3': player.rank === 3
                             }"
                             class="px-card interactive text-center space-y-3">

                        <div class="flex justify-center">
                            <span :class="{
                                      'gold': player.rank === 1,
                                      'slate': player.rank === 2,
                                      'amber': player.rank === 3
                                  }"
                                  class="px-badge"
                                  style="font-size: 18px; padding: 4px 12px;"
                                  x-text="`${medalForRank(player.rank)} Peringkat #${player.rank}`"></span>
                        </div>

                        <div class="mx-auto px-icon-box"
                             :class="player.rank === 1 ? 'lg' : (player.rank === 2 ? 'slate' : '')">
                            <span x-text="player.avatar"></span>
                        </div>

                        <h3 class="px-font text-3xl text-[#42252a] truncate px-2 leading-none"
                            x-text="player.name"></h3>

                        <div class="px-well mint inline-flex flex-col items-center min-w-[150px]">
                            <span class="px-font text-base uppercase text-[#1f6a47]">Total Skor</span>
                            <span class="px-font text-4xl text-[#144225] leading-none"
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
                 class="px-panel space-y-3">
            <div class="flex items-center justify-between pb-2 border-b-2 border-dashed border-[#d99555]">
                <h2 class="px-font text-3xl text-[#42252a] leading-none">Peringkat 4 – 10</h2>
                <span class="px-font text-lg text-[#78513c]">Peringkat • Pemain • Skor</span>
            </div>

            <div class="space-y-2.5">
                <template x-for="player in restEntries" :key="`row-${player.rank}`">
                    <div :data-testid="`leaderboard-row-${player.rank}`"
                         class="px-well flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="px-badge dark w-11 justify-center shrink-0" style="font-size: 18px;"
                                  x-text="`#${player.rank}`"></span>

                            <div class="px-icon-box sm">
                                <span x-text="player.avatar"></span>
                            </div>

                            <div class="min-w-0">
                                <p class="px-font text-2xl text-[#42252a] truncate leading-none"
                                   x-text="player.name"></p>
                                <p class="text-xs font-extrabold text-[#1f6a47] inline-flex items-center gap-1 mt-0.5">
                                    <i class="sprite" data-icon="🌱" style="width:1em;height:1em"></i>
                                    <span x-text="`${formatNumber(player.eco_points)} Eco-Points`"></span>
                                </p>
                            </div>
                        </div>

                        <div class="text-right shrink-0">
                            <span class="block px-font text-sm uppercase text-[#78513c] leading-none">Skor</span>
                            <span class="px-font text-3xl text-[#42252a] leading-none"
                                  x-text="formatNumber(player.score)"></span>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- PREVIEW 4 LENCANA (Terkunci untuk Tamu, Status Aktual untuk Pemain Login) --}}
        <section x-show="achievementPreviews.length > 0"
                 data-testid="leaderboard-achievement-preview"
                 aria-label="Preview Lencana Pencapaian"
                 class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 px-1">
                <div>
                    <span class="px-badge dark mb-1">Preview Pencapaian</span>
                    <h2 class="px-section-title block">Tantangan Lencana Menantimu</h2>
                    <p class="text-sm font-bold text-[#fff1c9] drop-shadow-[0_1px_0_#2e1820]">
                        @auth
                            Pantau lencana ramah lingkungan yang sudah kamu raih dan tuntaskan tantangan berikutnya di studio!
                        @else
                            Masuk atau daftar akun untuk membuka lencana ramah lingkungan dan mencatat progresmu secara resmi.
                        @endauth
                    </p>
                </div>
                @auth
                    <a href="{{ route('achievements.index') }}" class="pixel-btn honey px-btn sm self-start sm:self-auto">
                        Koleksi Saya ›
                    </a>
                @endauth
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <template x-for="badge in achievementPreviews" :key="badge.code">
                    <article :data-testid="`preview-achievement-${badge.code}`"
                             :data-status="badge.status"
                             :class="badge.is_unlocked ? 'unlocked interactive' : 'locked'"
                             class="px-card flex flex-col justify-between gap-3">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="relative shrink-0">
                                    <div class="px-icon-box" :class="badge.is_unlocked ? 'mint' : 'locked'">
                                        <span :class="badge.is_unlocked ? '' : 'grayscale opacity-60'" x-text="badge.icon"></span>
                                    </div>

                                    <span x-show="!badge.is_unlocked"
                                          title="Lencana Terkunci"
                                          class="absolute -bottom-2 -right-2 px-badge dark"
                                          style="font-size: 12px; padding: 1px 4px;">🔒</span>

                                    <span x-show="badge.is_unlocked"
                                          title="Lencana Diraih"
                                          class="absolute -bottom-2 -right-2 px-badge green"
                                          style="font-size: 12px; padding: 1px 5px;">✓</span>
                                </div>

                                <span :class="badge.is_unlocked ? 'gold' : 'gray'"
                                      class="px-badge shrink-0"
                                      x-text="badge.status_label">Terkunci</span>
                            </div>

                            <div>
                                <h3 class="px-font text-2xl leading-tight break-words"
                                    :class="badge.is_unlocked ? 'text-[#42252a]' : 'text-[#4c423c]'"
                                    x-text="badge.name"></h3>
                                <p class="text-xs font-bold mt-1 leading-relaxed break-words"
                                   :class="badge.is_unlocked ? 'text-[#1f6a47]' : 'text-[#5e544d]'"
                                   x-text="badge.criteria"></p>
                            </div>
                        </div>

                        <div class="px-divider pt-3">
                            <template x-if="badge.is_unlocked">
                                <div class="px-well mint flex items-center justify-between gap-2 text-xs font-extrabold">
                                    <span class="text-[#1f6a47]">Diraih</span>
                                    <span class="text-[#144225]" x-text="badge.achieved_at_formatted || '-'"></span>
                                </div>
                            </template>

                            <template x-if="!badge.is_unlocked">
                                <div class="space-y-2.5">
                                    <div class="px-well amber">
                                        <span class="block px-font text-base uppercase text-[#7a440d]">Petunjuk Tugas</span>
                                        <p class="text-[11px] font-bold text-[#5a3a23] leading-snug"
                                           x-text="badge.hint"></p>
                                    </div>

                                    <template x-if="badge.progress_text">
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between text-xs font-extrabold text-[#5e544d]">
                                                <span>Progres</span>
                                                <span class="px-font text-lg text-[#42252a]" x-text="badge.progress_text"></span>
                                            </div>
                                            <div class="px-progress gold">
                                                <div :style="`width: ${badge.progress_percent || 0}%`"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- BANNER CTA REGISTRASI --}}
        <section data-testid="leaderboard-register-cta"
                 class="px-banner amber flex flex-col md:flex-row items-center justify-between gap-5">
            <div class="space-y-1.5 text-center md:text-left">
                <span class="px-banner-kicker">Simpan Progres &amp; Koleksi Lencana</span>
                <h1>Daftar dan raih peringkatmu!</h1>
                <p class="max-w-xl">
                    Buat akun gratis untuk menyimpan skor upcycling secara permanen, membuka lencana SDG 12, dan bersaing menembus 10 besar global!
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3 shrink-0">
                <a href="{{ route('register') }}"
                   data-testid="leaderboard-register-cta-button"
                   class="pixel-btn mint px-btn lg">
                    Daftar Sekarang
                </a>
                @guest
                    <a href="{{ route('login') }}" class="pixel-btn px-btn">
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
                    if (response.status >= 500) {
                        throw new Error('Gagal memuat papan peringkat. Silakan coba lagi beberapa saat.');
                    }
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
