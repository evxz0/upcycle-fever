@extends('layouts.app')
@section('title', 'Koleksi Lencana')

@section('content')
<div x-data="achievementGallery()" x-init="fetchAchievements()" class="py-2 sm:py-4 space-y-6">

    {{-- Header Banner: Judul "Koleksi Lencana" & Progress Bar "x dari y diraih" --}}
    <div class="bg-gradient-to-r from-[#17796f] via-[#1f937e] to-[#28a974] border-4 border-[#a7f3d0] rounded-[28px] p-5 sm:p-7 shadow-[0_8px_0_#0f544d] text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 bg-emerald-950/35 border border-amber-300/40 text-amber-200 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider">
                    <span>🌿</span>
                    <span>Pencapaian SDG 12</span>
                </div>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl tracking-tight drop-shadow-[0_2px_0_rgba(0,0,0,0.22)]">
                    🏆 Koleksi Lencana
                </h1>
                <p class="text-xs sm:text-sm font-bold text-emerald-50/95 max-w-xl leading-relaxed">
                    Tuntaskan berbagai tantangan daur ulang dan upcycling untuk membuka semua lencana ramah lingkungan di studiomu!
                </p>
            </div>

            {{-- Progress Ringkasan "x dari y diraih" --}}
            <div class="bg-[#fff8e7] text-[#472b16] border-2 border-[#ffe26a] rounded-2xl p-4 shadow-[0_4px_0_rgba(0,0,0,0.18)] w-full md:w-80 shrink-0" data-testid="achievement-progress-card">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="text-xs font-extrabold uppercase tracking-wide text-emerald-800">Progres Koleksi</span>
                    <template x-if="isLoading">
                        <span class="h-4 w-24 rounded-full bg-amber-200/80 animate-pulse inline-block"></span>
                    </template>
                    <template x-if="!isLoading">
                        <span class="font-display font-extrabold text-sm sm:text-base text-[#472b16]"
                              data-testid="achievement-progress-label"
                              x-text="`${summary.unlocked_count} dari ${summary.total_count} diraih`">
                            0 dari 0 diraih
                        </span>
                    </template>
                </div>

                {{-- Progress Bar --}}
                <div class="w-full h-3.5 bg-[#e7dec8] rounded-full overflow-hidden border border-[#d6c7a5] p-0.5"
                     role="progressbar"
                     :aria-valuenow="summary.progress_percent"
                     aria-valuemin="0"
                     aria-valuemax="100"
                     data-testid="achievement-progress-bar">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#38c169] via-[#52da81] to-[#ffd03b] transition-all duration-500 ease-out"
                         :style="`width: ${isLoading ? 0 : summary.progress_percent}%`">
                    </div>
                </div>

                <div class="flex items-center justify-between mt-2 text-[11px] font-bold text-[#6e4c2b]">
                    <span x-text="isLoading ? 'Memuat progres...' : `${summary.progress_percent}% selesai`"></span>
                    <span x-show="!isLoading" x-text="`🔒 ${summary.locked_count} terkunci`"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Tabs: Semua, Diraih, Terkunci --}}
    <div class="bg-[#fffdf5] border-2 border-[#e5d7b8] rounded-2xl p-2.5 sm:p-3 shadow-[0_4px_0_#d8c7a3] flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 flex-wrap" role="tablist" aria-label="Filter koleksi lencana">
            <button type="button"
                    role="tab"
                    data-testid="filter-tab-all"
                    @click="activeFilter = 'all'"
                    :aria-selected="activeFilter === 'all'"
                    :class="activeFilter === 'all'
                        ? 'btn-green text-white'
                        : 'bg-[#fff8e7] hover:bg-amber-100/80 text-[#472b16] border-2 border-[#e5d7b8]'"
                    class="btn-tactile px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold flex items-center gap-1.5 cursor-pointer">
                <span>Semua</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black"
                      :class="activeFilter === 'all' ? 'bg-white/25 text-white' : 'bg-[#e8f8f0] text-emerald-800'"
                      x-text="summary.total_count">0</span>
            </button>

            <button type="button"
                    role="tab"
                    data-testid="filter-tab-unlocked"
                    @click="activeFilter = 'unlocked'"
                    :aria-selected="activeFilter === 'unlocked'"
                    :class="activeFilter === 'unlocked'
                        ? 'btn-gold text-[#5a3408]'
                        : 'bg-[#fff8e7] hover:bg-amber-100/80 text-[#472b16] border-2 border-[#e5d7b8]'"
                    class="btn-tactile px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold flex items-center gap-1.5 cursor-pointer">
                <span>✨ Diraih</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black"
                      :class="activeFilter === 'unlocked' ? 'bg-amber-900/15 text-[#5a3408]' : 'bg-emerald-100 text-emerald-800'"
                      x-text="summary.unlocked_count">0</span>
            </button>

            <button type="button"
                    role="tab"
                    data-testid="filter-tab-locked"
                    @click="activeFilter = 'locked'"
                    :aria-selected="activeFilter === 'locked'"
                    :class="activeFilter === 'locked'
                        ? 'bg-[#472b16] text-white border-2 border-[#754c2c] shadow-[0_4px_0_#2c1a0d]'
                        : 'bg-[#fff8e7] hover:bg-amber-100/80 text-[#472b16] border-2 border-[#e5d7b8]'"
                    class="btn-tactile px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold flex items-center gap-1.5 cursor-pointer">
                <span>🔒 Terkunci</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black"
                      :class="activeFilter === 'locked' ? 'bg-white/20 text-white' : 'bg-gray-200 text-gray-700'"
                      x-text="summary.locked_count">0</span>
            </button>
        </div>

        <a href="{{ route('game.workbench') }}"
           class="btn-tactile bg-[#e8f8f0] hover:bg-emerald-100 text-emerald-800 border-2 border-emerald-300 px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5">
            <span>🛠️</span>
            <span>Ke Meja Studio</span>
        </a>
    </div>

    {{-- Loading Skeleton (4 kolom desktop, 2 kolom mobile) --}}
    <div x-show="isLoading"
         data-testid="achievements-loading-skeleton"
         class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <template x-for="n in 8" :key="n">
            <div class="bg-[#fffdf5] border-2 border-[#e5d7b8] rounded-[24px] p-4 sm:p-5 shadow-[0_5px_0_#e2d5b7] animate-pulse flex flex-col justify-between min-h-[240px]">
                <div class="flex items-start justify-between gap-2">
                    <div class="w-14 h-14 rounded-2xl bg-[#efe5cd]"></div>
                    <div class="w-16 h-5 rounded-full bg-[#efe5cd]"></div>
                </div>
                <div class="space-y-2.5 my-4">
                    <div class="h-4 bg-[#efe5cd] rounded-lg w-4/5"></div>
                    <div class="h-3 bg-[#f3ead6] rounded-lg w-full"></div>
                    <div class="h-3 bg-[#f3ead6] rounded-lg w-2/3"></div>
                </div>
                <div class="space-y-2 pt-3 border-t border-[#efe5cd]">
                    <div class="h-2.5 bg-[#efe5cd] rounded-full w-full"></div>
                    <div class="h-3 bg-[#f3ead6] rounded-lg w-1/2"></div>
                </div>
            </div>
        </template>
    </div>

    {{-- Error State --}}
    <div x-show="!isLoading && errorMessage"
         x-cloak
         data-testid="achievements-error-state"
         class="bg-[#fff5f5] border-2 border-red-300 rounded-[26px] p-6 sm:p-8 text-center shadow-[0_6px_0_#fca5a5] space-y-3">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-red-100 border-2 border-red-200 grid place-items-center text-3xl">
            ⚠️
        </div>
        <h2 class="font-display font-extrabold text-xl text-red-900">Gagal Memuat Koleksi Lencana</h2>
        <p class="text-xs sm:text-sm font-bold text-red-700/90 max-w-md mx-auto" x-text="errorMessage"></p>
        <div class="pt-1">
            <button type="button"
                    @click="fetchAchievements()"
                    data-testid="achievements-retry-button"
                    class="btn-tactile btn-gold px-5 py-2.5 rounded-xl font-display font-extrabold text-sm cursor-pointer">
                🔄 Coba Lagi
            </button>
        </div>
    </div>

    {{-- Empty State --}}
    <div x-show="!isLoading && !errorMessage && filteredAchievements.length === 0"
         x-cloak
         data-testid="achievements-empty-state"
         class="bg-[#fffdf5] border-2 border-dashed border-[#d4c39c] rounded-[26px] p-8 sm:p-10 text-center space-y-3">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-[#fff8e7] border-2 border-[#ffe26a] grid place-items-center text-3xl"
             x-text="activeFilter === 'unlocked' ? '🌱' : (activeFilter === 'locked' ? '🎉' : '🏆')">
        </div>
        <h2 class="font-display font-extrabold text-xl text-[#472b16]" x-text="emptyStateTitle"></h2>
        <p class="text-xs sm:text-sm font-bold text-[#7c5c3b] max-w-md mx-auto leading-relaxed" x-text="emptyStateDescription"></p>
        <div class="pt-2 flex flex-wrap justify-center gap-3">
            <button type="button"
                    x-show="activeFilter !== 'all'"
                    @click="activeFilter = 'all'"
                    class="btn-tactile btn-gold px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold cursor-pointer">
                Lihat Semua Lencana
            </button>
            <a href="{{ route('game.workbench') }}"
               class="btn-tactile btn-green px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold">
                🛠️ Mulai Tantangan di Studio
            </a>
        </div>
    </div>

    {{-- Grid Kartu Lencana: 4 kolom desktop (lg:grid-cols-4), 2 kolom mobile (grid-cols-2) --}}
    <div x-show="!isLoading && !errorMessage && filteredAchievements.length > 0"
         x-cloak
         data-testid="achievements-grid"
         class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
        <template x-for="badge in filteredAchievements" :key="badge.id">
            <article :data-testid="`achievement-card-${badge.code}`"
                     :data-status="badge.status"
                     :class="badge.is_unlocked
                        ? 'bg-[#fffdf5] border-emerald-400 shadow-[0_6px_0_#34d399]'
                        : 'bg-[#f6f5f0] border-[#d6d3c9] shadow-[0_5px_0_#cbc7ba]'"
                     class="rounded-[24px] border-2 p-3.5 sm:p-5 flex flex-col justify-between gap-3 transition-transform duration-150 hover:-translate-y-0.5 relative overflow-hidden">

                {{-- Aksen Dekoratif Sudut untuk Lencana Diraih --}}
                <div x-show="badge.is_unlocked"
                     class="pointer-events-none absolute -top-6 -right-6 w-20 h-20 rounded-full bg-amber-300/20"></div>

                {{-- Bagian Atas: Ikon + Badge Status --}}
                <div class="space-y-3 relative">
                    <div class="flex items-start justify-between gap-2">
                        {{-- Ikon Lencana --}}
                        <div class="relative shrink-0">
                            <div :class="badge.is_unlocked
                                    ? 'bg-gradient-to-br from-[#e8f8f0] to-[#fff3b8] border-2 border-[#ffd03b] shadow-[0_3px_0_#d69300]'
                                    : 'bg-gray-200/90 border-2 border-gray-300'"
                                 class="w-12 h-12 sm:w-16 sm:h-16 rounded-2xl grid place-items-center text-2xl sm:text-4xl">
                                <span :class="badge.is_unlocked ? '' : 'grayscale opacity-55'"
                                      x-text="badge.icon"></span>
                            </div>

                            {{-- Ikon Gembok untuk Lencana Terkunci --}}
                            <span x-show="!badge.is_unlocked"
                                  data-testid="locked-padlock-icon"
                                  title="Lencana Terkunci"
                                  class="absolute -bottom-1.5 -right-1.5 w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-gray-700 text-white border-2 border-white grid place-items-center text-[11px] sm:text-xs shadow">
                                🔒
                            </span>

                            {{-- Ikon Bintang/Centang untuk Lencana Diraih --}}
                            <span x-show="badge.is_unlocked"
                                  title="Lencana Diraih"
                                  class="absolute -bottom-1.5 -right-1.5 w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-[#38c169] text-white border-2 border-white grid place-items-center text-[11px] sm:text-xs shadow">
                                ✓
                            </span>
                        </div>

                        {{-- Pill Status --}}
                        <span :class="badge.is_unlocked
                                ? 'bg-[#fff3b8] text-[#7a4b00] border border-[#ffd03b]'
                                : 'bg-gray-200 text-gray-600 border border-gray-300'"
                              class="text-[10px] sm:text-[11px] font-black px-2 sm:px-2.5 py-0.5 rounded-full uppercase tracking-wide shrink-0"
                              x-text="badge.status_label">
                        </span>
                    </div>

                    {{-- Nama & Kriteria Lencana --}}
                    <div>
                        <h3 class="font-display font-extrabold text-sm sm:text-base leading-snug break-words"
                            :class="badge.is_unlocked ? 'text-[#472b16]' : 'text-gray-700'"
                            x-text="badge.name">
                        </h3>
                        <p class="text-[11px] sm:text-xs font-bold mt-1 leading-relaxed break-words"
                           :class="badge.is_unlocked ? 'text-emerald-800' : 'text-gray-600'"
                           x-text="badge.criteria">
                        </p>
                    </div>
                </div>

                {{-- Bagian Bawah: Tanggal Diraih (Unlocked) ATAU Petunjuk Tugas & Progres (Locked) --}}
                <div class="pt-3 border-t"
                     :class="badge.is_unlocked ? 'border-emerald-200/80' : 'border-gray-300/80'">

                    {{-- KARTU DIRAIH: Tanggal Diraih --}}
                    <template x-if="badge.is_unlocked">
                        <div class="flex items-center justify-between gap-2 bg-[#e8f8f0] border border-emerald-200 rounded-xl px-2.5 py-2">
                            <span class="text-[10px] sm:text-[11px] font-extrabold text-emerald-800">🗓️ Diraih pada</span>
                            <span class="text-[10px] sm:text-xs font-black text-emerald-950"
                                  data-testid="achieved-date"
                                  x-text="badge.achieved_at_formatted || '-'"></span>
                        </div>
                    </template>

                    {{-- KARTU TERKUNCI: Petunjuk Tugas + Progres (mis. 32/50) --}}
                    <template x-if="!badge.is_unlocked">
                        <div class="space-y-2.5">
                            <div class="bg-[#fff8e7] border border-amber-200 rounded-xl p-2 sm:p-2.5">
                                <span class="block text-[9px] sm:text-[10px] font-black uppercase tracking-wide text-amber-800 mb-0.5">
                                    💡 Petunjuk Tugas
                                </span>
                                <p class="text-[10px] sm:text-[11px] font-bold text-[#5d4023] leading-snug"
                                   data-testid="achievement-hint"
                                   x-text="badge.hint"></p>
                            </div>

                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-[10px] sm:text-[11px] font-extrabold text-gray-600">
                                    <span>Progres</span>
                                    <span class="font-black text-[#472b16]"
                                          data-testid="achievement-progress-count"
                                          x-text="badge.progress_text"></span>
                                </div>
                                <div class="w-full h-2 bg-gray-200 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-[#38c169] to-[#ffd03b] transition-all duration-500"
                                         :style="`width: ${badge.progress_percent}%`"></div>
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
            if (this.activeFilter === 'unlocked') {
                return 'Belum Ada Lencana yang Diraih';
            }
            if (this.activeFilter === 'locked') {
                return 'Luar Biasa! Semua Lencana Sudah Diraih';
            }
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
