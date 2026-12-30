@extends('layouts.app')
@section('title', 'Koleksi Lencana')

@section('content')
<div x-data="achievementGallery()" x-init="fetchAchievements()" class="space-y-6">

    {{-- Header Banner --}}
    <header class="px-banner">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <span class="px-banner-kicker">
                    <i class="sprite" data-icon="🌱"></i>
                    <span>Pencapaian SDG 12</span>
                </span>
                <h1 class="inline-flex items-center gap-2">
                    <svg class="w-10 h-10 shrink-0" aria-hidden="true"><use href="#trophy"/></svg>
                    <span>Koleksi Lencana</span>
                </h1>
                <p class="max-w-xl">
                    Tuntaskan berbagai tantangan daur ulang dan upcycling untuk membuka semua lencana ramah lingkungan di studiomu!
                </p>
            </div>

            {{-- Progress Card --}}
            <div class="px-panel tight w-full md:w-80 shrink-0 space-y-2" data-testid="achievement-progress-card">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-font text-lg text-[#1f6a47]">Progres Koleksi</span>
                    <template x-if="isLoading">
                        <span class="h-4 w-24 bg-[#e7d4a6] rounded animate-pulse inline-block"></span>
                    </template>
                    <template x-if="!isLoading">
                        <span class="px-font text-2xl text-[#42252a]"
                              data-testid="achievement-progress-label"
                              x-text="`${summary.unlocked_count} dari ${summary.total_count} diraih`">
                            0 dari 0 diraih
                        </span>
                    </template>
                </div>

                <div class="px-progress"
                     role="progressbar"
                     :aria-valuenow="summary.progress_percent"
                     aria-valuemin="0"
                     aria-valuemax="100"
                     data-testid="achievement-progress-bar">
                    <div :style="`width: ${isLoading ? 0 : summary.progress_percent}%`"></div>
                </div>

                <div class="flex items-center justify-between text-xs font-extrabold text-[#663c2d]">
                    <span x-text="isLoading ? 'Memuat progres...' : `${summary.progress_percent}% selesai`"></span>
                    <span x-show="!isLoading" x-text="`🔒 ${summary.locked_count} terkunci`"></span>
                </div>
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('admin.content', ['tab' => 'achievements']) }}" class="pixel-btn mint px-btn sm w-full">
                        + Kelola Lencana
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- Filter Tabs --}}
    <div class="px-panel tight flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 flex-wrap" role="tablist" aria-label="Filter koleksi lencana">
            <button type="button"
                    role="tab"
                    data-testid="filter-tab-all"
                    @click="activeFilter = 'all'"
                    :aria-selected="activeFilter === 'all'"
                    :class="activeFilter === 'all' ? 'green' : ''"
                    class="px-chip-btn">
                <span>Semua</span>
                <span class="px-badge dark" x-text="summary.total_count">0</span>
            </button>

            <button type="button"
                    role="tab"
                    data-testid="filter-tab-unlocked"
                    @click="activeFilter = 'unlocked'"
                    :aria-selected="activeFilter === 'unlocked'"
                    :class="activeFilter === 'unlocked' ? 'gold' : ''"
                    class="px-chip-btn">
                <span>Diraih</span>
                <span class="px-badge mint" x-text="summary.unlocked_count">0</span>
            </button>

            <button type="button"
                    role="tab"
                    data-testid="filter-tab-locked"
                    @click="activeFilter = 'locked'"
                    :aria-selected="activeFilter === 'locked'"
                    :class="activeFilter === 'locked' ? 'brown' : ''"
                    class="px-chip-btn">
                <span>Terkunci</span>
                <span class="px-badge gray" x-text="summary.locked_count">0</span>
            </button>
        </div>

        <a href="{{ route('game.workbench') }}" class="px-chip-btn teal">
            <i class="sprite" data-icon="🔨"></i>Ke Meja Studio
        </a>
    </div>

    {{-- Loading Skeleton --}}
    <div x-show="isLoading"
         data-testid="achievements-loading-skeleton"
         class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <template x-for="n in 8" :key="n">
            <div class="px-card animate-pulse flex flex-col justify-between min-h-[240px] space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="w-14 h-14 bg-[#e7d4a6] rounded"></div>
                    <div class="w-16 h-5 bg-[#e7d4a6] rounded"></div>
                </div>
                <div class="space-y-2">
                    <div class="h-5 bg-[#e7d4a6] rounded w-4/5"></div>
                    <div class="h-3 bg-[#efe0ba] rounded w-full"></div>
                    <div class="h-3 bg-[#efe0ba] rounded w-2/3"></div>
                </div>
                <div class="h-4 bg-[#e7d4a6] rounded w-full"></div>
            </div>
        </template>
    </div>

    {{-- Error State --}}
    <div x-show="!isLoading && errorMessage"
         x-cloak
         data-testid="achievements-error-state"
         class="px-card danger p-6 sm:p-8 text-center space-y-3">
        <div class="text-4xl">⚠️</div>
        <h2 class="px-font text-3xl text-[#7c2420]">Gagal Memuat Koleksi Lencana</h2>
        <p class="text-sm font-bold text-[#8c312b] max-w-md mx-auto" x-text="errorMessage"></p>
        <button type="button" @click="fetchAchievements()" data-testid="achievements-retry-button" class="pixel-btn honey px-btn sm">
            Coba Lagi
        </button>
    </div>

    {{-- Empty State --}}
    <div x-show="!isLoading && !errorMessage && filteredAchievements.length === 0"
         x-cloak
         data-testid="achievements-empty-state"
         class="px-panel text-center py-10 space-y-3">
        <div class="text-5xl" x-text="activeFilter === 'unlocked' ? '🌱' : (activeFilter === 'locked' ? '🎉' : '🏆')"></div>
        <h2 class="px-font text-3xl text-[#42252a]" x-text="emptyStateTitle"></h2>
        <p class="text-sm font-bold text-[#663c2d] max-w-md mx-auto leading-relaxed" x-text="emptyStateDescription"></p>
        <div class="pt-2 flex flex-wrap justify-center gap-3">
            <button type="button" x-show="activeFilter !== 'all'" @click="activeFilter = 'all'" class="pixel-btn honey px-btn sm">
                Lihat Semua Lencana
            </button>
            <a href="{{ route('game.workbench') }}" class="pixel-btn mint px-btn sm">
                <i class="sprite" data-icon="🔨"></i>Mulai di Studio
            </a>
        </div>
    </div>

    {{-- Grid Kartu Lencana --}}
    <div x-show="!isLoading && !errorMessage && filteredAchievements.length > 0"
         x-cloak
         data-testid="achievements-grid"
         class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <template x-for="badge in filteredAchievements" :key="badge.id">
            <article :data-testid="`achievement-card-${badge.code}`"
                     :data-status="badge.status"
                     :class="badge.is_unlocked ? 'unlocked interactive' : 'locked'"
                     class="px-card flex flex-col justify-between gap-3">

                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="relative shrink-0">
                            <div class="px-icon-box" :class="badge.is_unlocked ? 'mint' : 'locked'">
                                <span :class="badge.is_unlocked ? '' : 'grayscale opacity-55'" x-text="badge.icon"></span>
                            </div>

                            <span x-show="!badge.is_unlocked"
                                  data-testid="locked-padlock-icon"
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
                              x-text="badge.status_label"></span>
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
                            <span class="text-[#144225]"
                                  data-testid="achieved-date"
                                  x-text="badge.achieved_at_formatted || '-'"></span>
                        </div>
                    </template>

                    <template x-if="!badge.is_unlocked">
                        <div class="space-y-2.5">
                            <div class="px-well amber">
                                <span class="block px-font text-base uppercase text-[#7a440d]">Petunjuk Tugas</span>
                                <p class="text-[11px] font-bold text-[#5a3a23] leading-snug"
                                   data-testid="achievement-hint"
                                   x-text="badge.hint"></p>
                            </div>

                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs font-extrabold text-[#5e544d]">
                                    <span>Progres</span>
                                    <span class="px-font text-lg text-[#42252a]"
                                          data-testid="achievement-progress-count"
                                          x-text="badge.progress_text"></span>
                                </div>
                                <div class="px-progress gold">
                                    <div :style="`width: ${badge.progress_percent}%`"></div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </article>
        </template>
    </div>

</div>

<script>
function achievementGallery() {
    return {
        achievements: [],
        summary: {
            unlocked_count: 0,
            locked_count: 0,
            total_count: 0,
            progress_percent: 0,
            progress_label: '0 dari 0 diraih',
        },
        activeFilter: 'all',
        isLoading: true,
        errorMessage: '',

        get filteredAchievements() {
            if (this.activeFilter === 'unlocked') {
                return this.achievements.filter(item => item.is_unlocked);
            }
            if (this.activeFilter === 'locked') {
                return this.achievements.filter(item => !item.is_unlocked);
            }
            return this.achievements;
        },

        get emptyStateTitle() {
            if (this.activeFilter === 'unlocked') return 'Belum Ada Lencana yang Diraih';
            if (this.activeFilter === 'locked') return 'Luar Biasa! Semua Lencana Sudah Diraih';
            return 'Belum Ada Daftar Lencana';
        },

        get emptyStateDescription() {
            if (this.activeFilter === 'unlocked') {
                return 'Ayo mulai merakit produk daur ulang di Meja Studio dan selesaikan pesanan warga untuk membuka lencana pertamamu!';
            }
            if (this.activeFilter === 'locked') {
                return 'Kamu telah menuntaskan seluruh tantangan ramah lingkungan yang tersedia saat ini. Pertahankan semangat SDG 12!';
            }
            return 'Daftar lencana pencapaian belum tersedia saat ini. Silakan kembali beberapa saat lagi.';
        },

        async fetchAchievements() {
            this.isLoading = true;
            this.errorMessage = '';

            try {
                const response = await fetch('{{ route('api.achievements.index') }}', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    const errData = await response.json().catch(() => ({}));
                    throw new Error(errData.message || `Gagal memuat data lencana (Kode ${response.status}).`);
                }

                const payload = await response.json();
                if (!payload.success || !Array.isArray(payload.data)) {
                    throw new Error('Format data lencana tidak valid.');
                }

                this.achievements = payload.data;
                if (payload.summary) {
                    this.summary = payload.summary;
                }
            } catch (error) {
                this.errorMessage = error.message || 'Terjadi gangguan koneksi saat memuat koleksi lencana. Silakan coba lagi.';
            } finally {
                this.isLoading = false;
            }
        },
    };
}
</script>
@endsection
