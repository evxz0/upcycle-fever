@extends('layouts.app')
@section('title', 'Tool Shop — Katalog Perkakas & Resep Studio')

@section('content')
<div x-data="toolShopCatalog(@js($catalog), @js($recipesCatalog))" x-init="init()" class="py-2 sm:py-4 space-y-6">

    {{-- Header Banner: Judul Tool Shop & Saldo Koin Pemain --}}
    <div class="bg-gradient-to-r from-[#17796f] via-[#1f937e] to-[#28a974] border-4 border-[#a7f3d0] rounded-[28px] p-5 sm:p-7 shadow-[0_8px_0_#0f544d] text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 bg-emerald-950/35 border border-amber-300/40 text-amber-200 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider">
                    <span>⚙️</span>
                    <span>Sistem Ekonomi &amp; Pembaruan Fasilitas</span>
                </div>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl tracking-tight drop-shadow-[0_2px_0_rgba(0,0,0,0.22)]">
                    🛒 Tool Shop
                </h1>
                <p class="text-xs sm:text-sm font-bold text-emerald-50/95 max-w-xl leading-relaxed">
                    Tingkatkan perkakas kerja agar crafting lebih cepat, dan buka cetak biru resep tingkat lanjut bernilai tinggi untuk stage berikutnya!
                </p>
            </div>

            {{-- Kartu Saldo Koin & Ringkasan --}}
            <div class="bg-[#fff8e7] text-[#472b16] border-2 border-[#ffe26a] rounded-2xl p-4 shadow-[0_4px_0_rgba(0,0,0,0.18)] w-full md:w-72 shrink-0 space-y-2.5" data-testid="tool-shop-wallet">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold uppercase tracking-wide text-amber-800">Saldo Koin Studio</span>
                    <template x-if="isAuthenticated">
                        <span class="font-display font-extrabold text-2xl text-[#472b16]" data-testid="player-coins-balance">
                            🪙 <span x-text="playerCoins">0</span>
                        </span>
                    </template>
                    <template x-if="!isAuthenticated">
                        <span class="text-[11px] font-black bg-amber-200 text-amber-900 px-2.5 py-0.5 rounded-full">
                            Mode Tamu
                        </span>
                    </template>
                </div>

                <div class="flex items-center justify-between text-[11px] font-bold text-[#6e4c2b] pt-2 border-t border-amber-200/80">
                    <span x-text="activeTab === 'tools' ? `${tools.length} perkakas tersedia` : `${recipesSummary.unlocked}/${recipes.length} resep terbuka`"></span>
                    <button type="button"
                            @click="refreshAll()"
                            :disabled="isLoading"
                            class="text-emerald-700 hover:text-emerald-900 font-extrabold inline-flex items-center gap-1 cursor-pointer disabled:opacity-50">
                        <span>🔄</span><span>Segarkan</span>
                    </button>
                </div>

                @guest
                    <a href="{{ route('login') }}"
                       class="btn-tactile btn-gold w-full py-2 rounded-xl text-xs font-display font-extrabold text-center block">
                        🔑 Masuk untuk Simpan Upgrade
                    </a>
                @endguest
            </div>
        </div>
    </div>

    {{-- Toast Notifikasi Transaksi (Sukses / Gagal) --}}
    <div x-show="toastMessage"
         x-cloak
         x-transition
         data-testid="tool-shop-toast"
         :class="toastType === 'success'
             ? 'bg-emerald-600 border-emerald-300 text-white shadow-[0_6px_0_#0f544d]'
             : 'bg-rose-600 border-rose-300 text-white shadow-[0_6px_0_#9f1239]'"
         class="fixed bottom-5 right-5 z-50 max-w-sm rounded-2xl border-2 px-4 py-3 text-xs sm:text-sm font-extrabold flex items-center justify-between gap-3">
        <span x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" class="opacity-80 hover:opacity-100 font-black cursor-pointer">✕</button>
    </div>

    {{-- Tab Switcher: Perkakas Studio & Cetak Biru Resep (PBI-025, PBI-026, PBI-027) --}}
    <div class="bg-[#fffdf5] border-2 border-[#e5d7b8] rounded-2xl p-2.5 sm:p-3 shadow-[0_4px_0_#d8c7a3] flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 flex-wrap" role="tablist" aria-label="Kategori Tool Shop">
            <button type="button"
                    role="tab"
                    data-testid="shop-tab-tools"
                    @click="activeTab = 'tools'"
                    :aria-selected="activeTab === 'tools'"
                    :class="activeTab === 'tools'
                        ? 'btn-green text-white'
                        : 'bg-[#fff8e7] hover:bg-amber-100/80 text-[#472b16] border-2 border-[#e5d7b8]'"
                    class="btn-tactile px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold flex items-center gap-1.5 cursor-pointer">
                <span>🛠️</span>
                <span>Perkakas Studio</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black"
                      :class="activeTab === 'tools' ? 'bg-white/25 text-white' : 'bg-[#e8f8f0] text-emerald-800'"
                      x-text="tools.length">0</span>
            </button>

            <button type="button"
                    role="tab"
                    data-testid="shop-tab-recipes"
                    @click="activeTab = 'recipes'"
                    :aria-selected="activeTab === 'recipes'"
                    :class="activeTab === 'recipes'
                        ? 'btn-gold text-[#5a3408]'
                        : 'bg-[#fff8e7] hover:bg-amber-100/80 text-[#472b16] border-2 border-[#e5d7b8]'"
                    class="btn-tactile px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold flex items-center gap-1.5 cursor-pointer">
                <span>📘</span>
                <span>Cetak Biru Resep</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black"
                      :class="activeTab === 'recipes' ? 'bg-amber-900/15 text-[#5a3408]' : 'bg-amber-100 text-amber-900'"
                      x-text="`${recipesSummary.locked} terkunci`">0 terkunci</span>
            </button>
        </div>

        <a href="{{ route('game.workbench') }}"
           class="btn-tactile bg-[#e8f8f0] hover:bg-emerald-100 text-emerald-800 border-2 border-emerald-300 px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5 whitespace-nowrap">
            <span>🛠️</span>
            <span>Kembali ke Meja Studio</span>
        </a>
    </div>

    {{-- Loading Skeleton --}}
    <div x-show="isLoading" x-cloak data-testid="tool-shop-loading" class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <template x-for="n in 3" :key="n">
            <div class="bg-[#fffdf5] border-2 border-[#e5d7b8] rounded-[26px] p-5 shadow-[0_6px_0_#e2d5b7] animate-pulse space-y-4 min-h-[340px]">
                <div class="flex items-center gap-3">
                    <div class="w-16 h-16 rounded-2xl bg-[#efe5cd]"></div>
                    <div class="flex-1 space-y-2">
                        <div class="h-5 bg-[#efe5cd] rounded-lg w-3/4"></div>
                        <div class="h-4 bg-[#f3ead6] rounded-full w-1/2"></div>
                    </div>
                </div>
                <div class="h-14 bg-[#f3ead6] rounded-2xl"></div>
                <div class="space-y-2">
                    <div class="h-10 bg-[#efe5cd] rounded-xl"></div>
                    <div class="h-10 bg-[#efe5cd] rounded-xl"></div>
                </div>
                <div class="h-12 bg-[#efe5cd] rounded-2xl"></div>
            </div>
        </template>
    </div>

    {{-- Error State --}}
    <div x-show="!isLoading && errorMessage"
         x-cloak
         data-testid="tool-shop-error"
         class="bg-[#fff5f5] border-2 border-red-300 rounded-[26px] p-6 sm:p-8 text-center shadow-[0_6px_0_#fca5a5] space-y-3">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-red-100 border-2 border-red-200 grid place-items-center text-3xl">
            ⚠️
        </div>
        <h2 class="font-display font-extrabold text-xl text-red-900">Gagal Memuat Katalog Tool Shop</h2>
        <p class="text-xs sm:text-sm font-bold text-red-700/90 max-w-md mx-auto" x-text="errorMessage"></p>
        <button type="button"
                @click="refreshAll()"
                class="btn-tactile btn-gold px-5 py-2.5 rounded-xl font-display font-extrabold text-sm cursor-pointer">
            🔄 Coba Lagi
        </button>
    </div>

    {{-- ═══ TAB 1: KATALOG PERKAKAS STUDIO (PBI-025 & PBI-026) ═══ --}}
    <div x-show="activeTab === 'tools' && !isLoading && !errorMessage && tools.length > 0"
         data-testid="tool-shop-grid"
         class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <template x-for="tool in tools" :key="tool.id">
            <article :data-testid="`tool-card-${tool.slug}`"
                     class="bg-[#fffdf5] border-3 border-emerald-400 rounded-[28px] p-5 shadow-[0_8px_0_#34d399] flex flex-col justify-between gap-4 transition-transform duration-150 hover:-translate-y-0.5 relative overflow-hidden">

                <div class="pointer-events-none absolute -top-8 -right-8 w-24 h-24 rounded-full bg-amber-300/20"></div>

                <div class="space-y-4 relative">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#e8f8f0] to-[#fff3b8] border-2 border-[#ffd03b] shadow-[0_4px_0_#d69300] grid place-items-center text-4xl shrink-0">
                                <span x-text="tool.icon"></span>
                            </div>
                            <div class="min-w-0">
                                <span class="inline-block text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 border border-sky-200 mb-1"
                                      x-text="`Aksi: ${tool.action_type}`"></span>
                                <h2 class="font-display font-extrabold text-xl text-[#472b16] leading-tight break-words"
                                    x-text="tool.name"></h2>
                            </div>
                        </div>

                        <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-black bg-emerald-600 text-white border-2 border-emerald-300 shadow-sm"
                              :data-testid="`tool-level-${tool.slug}`"
                              x-text="`LV${tool.current_level}/${tool.max_level}`"></span>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-[11px] font-extrabold text-[#6e4c2b]">
                            <span>Level Saat Ini</span>
                            <span class="text-emerald-700"
                                  x-text="tool.is_max_level ? 'Maksimal!' : `Berikutnya: LV${tool.next_level}`"></span>
                        </div>
                        <div class="grid gap-1.5" :style="`grid-template-columns: repeat(${tool.max_level}, minmax(0, 1fr))`">
                            <template x-for="lv in tool.max_level" :key="lv">
                                <div class="h-2.5 rounded-full border transition-all"
                                     :class="lv <= tool.current_level
                                         ? 'bg-gradient-to-r from-[#38c169] to-[#ffd03b] border-emerald-600'
                                         : 'bg-[#efe5cd] border-[#d6c7a5]'"></div>
                            </template>
                        </div>
                    </div>

                    <div class="bg-[#fff8e7] border-2 border-amber-200 rounded-2xl p-3 space-y-2">
                        <span class="text-[10px] font-black uppercase tracking-wider text-amber-800 block">
                            ✨ Efek Peningkatan Alat
                        </span>
                        <p class="text-xs font-bold text-[#472b16] leading-relaxed"
                           :data-testid="`tool-effect-${tool.slug}`"
                           x-text="tool.effect_description"></p>
                        <div class="flex flex-wrap items-center gap-1.5 pt-1 text-[10px] font-black">
                            <span class="px-2 py-0.5 rounded-full bg-white border border-amber-300 text-[#472b16]"
                                  :data-testid="`tool-duration-${tool.slug}`"
                                  x-text="`⏱️ Durasi: ${formatSeconds(tool.craft_duration_ms)}`"></span>
                            <span x-show="tool.speed_bonus_percent > 0"
                                  class="px-2 py-0.5 rounded-full bg-emerald-100 border border-emerald-300 text-emerald-800"
                                  x-text="`⚡ -${tool.speed_bonus_percent}% durasi`"></span>
                            <span x-show="!tool.is_max_level && tool.next_craft_duration_ms"
                                  class="px-2 py-0.5 rounded-full bg-sky-100 border border-sky-300 text-sky-900"
                                  x-text="`➔ LV${tool.next_level}: ${formatSeconds(tool.next_craft_duration_ms)}`"></span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <span class="text-[10px] font-black uppercase tracking-wider text-[#7c5c3b] block">
                            📋 Tingkatan Level
                        </span>
                        <template x-for="tier in tool.tiers" :key="tier.level">
                            <div class="flex items-start justify-between gap-2 p-2.5 rounded-xl border text-xs transition"
                                 :class="{
                                     'bg-emerald-50 border-emerald-300 text-emerald-950 font-extrabold': tier.level === tool.current_level,
                                     'bg-amber-50/80 border-amber-300 text-[#472b16] font-bold': tier.level === tool.next_level,
                                     'bg-white/70 border-[#e5d7b8] text-gray-500 font-semibold': tier.level !== tool.current_level && tier.level !== tool.next_level
                                 }">
                                <div class="flex items-start gap-2 min-w-0">
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black shrink-0"
                                          :class="{
                                              'bg-emerald-600 text-white': tier.level <= tool.current_level,
                                              'bg-amber-400 text-amber-950': tier.level === tool.next_level,
                                              'bg-gray-200 text-gray-600': tier.level > tool.current_level && tier.level !== tool.next_level
                                          }"
                                          x-text="`LV${tier.level}`"></span>
                                    <span class="leading-snug" x-text="tier.effect"></span>
                                </div>
                                <span class="shrink-0 text-[10px] font-black whitespace-nowrap"
                                      :class="tier.level <= tool.current_level ? 'text-emerald-700' : 'text-amber-800'"
                                      x-text="tier.level <= tool.current_level ? (tier.level === tool.current_level ? 'Aktif' : '✓') : `🪙 ${tier.cost}`"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="pt-3 border-t-2 border-emerald-100 space-y-2.5 relative">
                    <template x-if="!tool.is_max_level">
                        <div class="rounded-2xl bg-gradient-to-r from-[#ffe899] to-[#ffd24d] border-2 border-[#f59e0b]/60 p-3 text-center shadow-sm"
                             :data-testid="`tool-upgrade-price-${tool.slug}`">
                            <span class="text-[10px] font-black uppercase tracking-wider text-amber-950/80 block"
                                  x-text="`Biaya Upgrade ke LV${tool.next_level}`"></span>
                            <span class="font-display font-extrabold text-2xl text-[#5a3408] block leading-tight mt-0.5">
                                🪙 <span x-text="tool.upgrade_cost"></span> Koin
                            </span>
                        </div>
                    </template>

                    <template x-if="tool.is_max_level">
                        <div class="rounded-2xl bg-emerald-100 border-2 border-emerald-300 p-3 text-center"
                             :data-testid="`tool-upgrade-price-${tool.slug}`">
                            <span class="font-display font-extrabold text-base text-emerald-800">
                                🏆 Sudah Mencapai Level Maksimal!
                            </span>
                        </div>
                    </template>

                    <button type="button"
                            @click="upgradeTool(tool)"
                            :disabled="!isAuthenticated || tool.is_max_level || !tool.can_afford || upgradingToolId !== null"
                            :data-testid="`tool-upgrade-button-${tool.slug}`"
                            :class="(!isAuthenticated || tool.is_max_level || !tool.can_afford || upgradingToolId !== null)
                                ? 'bg-[#e3dac7] text-[#8a7d68] border-2 border-[#d1c5ad] cursor-not-allowed shadow-none'
                                : 'btn-tactile btn-green cursor-pointer'"
                            class="w-full py-2.5 px-4 rounded-2xl font-display font-extrabold text-base flex items-center justify-center gap-2 transition">
                        <span x-show="upgradingToolId === tool.id" x-cloak>⏳ Memproses...</span>
                        <span x-show="upgradingToolId !== tool.id && tool.is_max_level" x-cloak>🏆 Maksimal (LV<span x-text="tool.max_level"></span>)</span>
                        <span x-show="upgradingToolId !== tool.id && !tool.is_max_level">
                            ⬆️ Tingkatkan · 🪙 <span x-text="tool.upgrade_cost"></span>
                        </span>
                    </button>

                    <template x-if="!tool.is_max_level && isAuthenticated">
                        <p class="text-center text-[11px] font-extrabold"
                           :class="tool.can_afford ? 'text-emerald-700' : 'text-amber-700'"
                           x-text="tool.can_afford ? '✅ Koinmu cukup untuk upgrade berikutnya!' : `⏳ Butuh ${tool.coins_needed} koin lagi`"></p>
                    </template>

                    <template x-if="!tool.is_max_level && !isAuthenticated">
                        <p class="text-center text-[11px] font-bold text-gray-500">
                            Masuk ke akun pemain untuk meningkatkan alat kerja.
                        </p>
                    </template>
                </div>
            </article>
        </template>
    </div>

    {{-- ═══ TAB 2: KATALOG CETAK BIRU RESEP TINGKAT LANJUT (PBI-027) ═══ --}}
    <div x-show="activeTab === 'recipes' && !isLoading && !errorMessage"
         x-cloak
         class="space-y-4">

        {{-- Ringkasan Resep Aktif Pemain --}}
        <div class="bg-[#fff8e7] border-2 border-amber-300 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-0.5">
                <h2 class="font-display font-extrabold text-lg text-[#472b16]">📘 Koleksi Cetak Biru Resep</h2>
                <p class="text-xs font-bold text-[#6e4c2b]">
                    Resep yang masih terkunci <b>tidak akan muncul</b> pada pesanan pelanggan hingga kamu membukanya dengan koin.
                </p>
            </div>
            <div class="flex items-center gap-2 text-xs font-black">
                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300"
                      data-testid="recipes-unlocked-count"
                      x-text="`✅ ${recipesSummary.unlocked} Terbuka`"></span>
                <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-300"
                      data-testid="recipes-locked-count"
                      x-text="`🔒 ${recipesSummary.locked} Terkunci`"></span>
            </div>
        </div>

        {{-- Grid Kartu Resep --}}
        <div data-testid="tool-shop-recipes-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <template x-for="recipe in recipes" :key="recipe.id">
                <article :data-testid="`recipe-card-${recipe.slug}`"
                         :data-unlocked="recipe.is_unlocked ? 'true' : 'false'"
                         :class="recipe.is_unlocked
                             ? 'border-emerald-400 shadow-[0_7px_0_#34d399] bg-[#fffdf5]'
                             : 'border-amber-400 shadow-[0_7px_0_#f59e0b] bg-[#fffaf0]'"
                         class="border-3 rounded-[26px] p-5 flex flex-col justify-between gap-4 relative overflow-hidden">

                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div :class="recipe.is_unlocked
                                         ? 'bg-emerald-100 border-emerald-300'
                                         : 'bg-amber-100 border-amber-300'"
                                     class="w-14 h-14 rounded-2xl border-2 grid place-items-center text-3xl shrink-0 relative">
                                    <span :class="recipe.is_unlocked ? '' : 'opacity-75'" x-text="recipe.output_icon"></span>
                                    <span x-show="!recipe.is_unlocked"
                                          class="absolute -bottom-1.5 -right-1.5 w-6 h-6 rounded-full bg-amber-600 text-white border-2 border-white grid place-items-center text-[10px]">🔒</span>
                                </div>
                                <div class="min-w-0">
                                    <span :class="recipe.is_starter
                                              ? 'bg-sky-100 text-sky-800 border-sky-200'
                                              : 'bg-purple-100 text-purple-800 border-purple-200'"
                                          class="inline-block text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full border mb-1"
                                          x-text="recipe.is_starter ? 'Resep Dasar' : 'Tingkat Lanjut'"></span>
                                    <h3 class="font-display font-extrabold text-lg text-[#472b16] leading-tight break-words"
                                        x-text="recipe.name"></h3>
                                </div>
                            </div>

                            <span :class="recipe.is_unlocked
                                      ? 'bg-emerald-600 text-white border-emerald-300'
                                      : 'bg-amber-500 text-white border-amber-200'"
                                  class="shrink-0 text-[10px] font-black px-2.5 py-1 rounded-full border uppercase"
                                  :data-testid="`recipe-status-${recipe.slug}`"
                                  x-text="recipe.is_unlocked ? 'Terbuka' : 'Terkunci'"></span>
                        </div>

                        <p class="text-xs font-bold text-[#6e4c2b] leading-relaxed" x-text="recipe.description"></p>

                        {{-- Nilai Imbalan Pesanan --}}
                        <div class="grid grid-cols-2 gap-2 text-center">
                            <div class="rounded-xl bg-amber-50 border border-amber-200 py-1.5 px-2">
                                <span class="text-[9px] font-black uppercase text-amber-800 block">Reward Pesanan</span>
                                <span class="font-display font-extrabold text-sm text-[#5a3408]" x-text="`🪙 +${recipe.coin_reward}`"></span>
                            </div>
                            <div class="rounded-xl bg-emerald-50 border border-emerald-200 py-1.5 px-2">
                                <span class="text-[9px] font-black uppercase text-emerald-800 block">Eco-Impact</span>
                                <span class="font-display font-extrabold text-sm text-emerald-800" x-text="`🌱 +${recipe.eco_points}`"></span>
                            </div>
                        </div>

                        {{-- Alat & Bahan --}}
                        <div class="bg-white/85 rounded-xl border border-[#e5d7b8] p-2.5 space-y-1.5 text-[11px] font-bold text-[#472b16]">
                            <div class="flex items-center gap-1.5">
                                <span class="text-gray-500">Alat:</span>
                                <span x-text="recipe.tool ? `${recipe.tool.icon} ${recipe.tool.name}` : '-'"></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-gray-500">Bahan:</span>
                                <template x-for="ing in recipe.ingredients" :key="ing.id">
                                    <span class="px-2 py-0.5 rounded-full bg-[#fff8e7] border border-amber-200 text-[10px]"
                                          x-text="`${ing.icon} ${ing.quantity}x ${ing.name}`"></span>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Footer Kartu: Harga & Tombol Buka Resep --}}
                    <div class="pt-3 border-t-2" :class="recipe.is_unlocked ? 'border-emerald-100' : 'border-amber-200'">
                        <template x-if="!recipe.is_unlocked">
                            <div class="space-y-2">
                                <div class="text-center text-xs font-extrabold text-amber-900"
                                     :data-testid="`recipe-price-${recipe.slug}`">
                                    Harga Cetak Biru: <span class="font-display text-base text-[#5a3408]">🪙 <span x-text="recipe.unlock_cost"></span> Koin</span>
                                </div>
                                <button type="button"
                                        @click="unlockRecipe(recipe)"
                                        :disabled="!isAuthenticated || !recipe.can_afford || unlockingRecipeId !== null"
                                        :data-testid="`recipe-unlock-button-${recipe.slug}`"
                                        :class="(!isAuthenticated || !recipe.can_afford || unlockingRecipeId !== null)
                                            ? 'bg-[#e3dac7] text-[#8a7d68] border-2 border-[#d1c5ad] cursor-not-allowed shadow-none'
                                            : 'btn-tactile btn-gold cursor-pointer'"
                                        class="w-full py-2.5 px-4 rounded-2xl font-display font-extrabold text-sm flex items-center justify-center gap-2 transition">
                                    <span x-show="unlockingRecipeId === recipe.id" x-cloak>⏳ Membuka...</span>
                                    <span x-show="unlockingRecipeId !== recipe.id">
                                        🔓 Buka Resep · 🪙 <span x-text="recipe.unlock_cost"></span>
                                    </span>
                                </button>
                                <p x-show="isAuthenticated"
                                   class="text-center text-[11px] font-extrabold"
                                   :class="recipe.can_afford ? 'text-emerald-700' : 'text-amber-700'"
                                   x-text="recipe.can_afford ? '✅ Koinmu cukup untuk membuka resep ini!' : `⏳ Butuh ${recipe.coins_needed} koin lagi`"></p>
                                <p x-show="!isAuthenticated" class="text-center text-[11px] font-bold text-gray-500">
                                    Masuk ke akun pemain untuk membuka resep.
                                </p>
                            </div>
                        </template>

                        <template x-if="recipe.is_unlocked">
                            <button type="button"
                                    disabled
                                    :data-testid="`recipe-unlock-button-${recipe.slug}`"
                                    class="w-full py-2.5 px-4 rounded-2xl bg-emerald-100 text-emerald-800 border-2 border-emerald-300 font-display font-extrabold text-sm cursor-not-allowed">
                                ✅ Sudah Dibuka (Aktif di Stage)
                            </button>
                        </template>
                    </div>
                </article>
            </template>
        </div>
    </div>

    {{-- Empty State Perkakas --}}
    <div x-show="activeTab === 'tools' && !isLoading && !errorMessage && tools.length === 0"
         x-cloak
         class="bg-[#fffdf5] border-2 border-dashed border-[#d4c39c] rounded-[26px] p-10 text-center space-y-2">
        <div class="text-4xl">🧰</div>
        <h2 class="font-display font-extrabold text-xl text-[#472b16]">Belum Ada Perkakas di Tool Shop</h2>
        <p class="text-xs sm:text-sm font-bold text-[#7c5c3b]">Katalog peningkatan alat kerja belum tersedia saat ini.</p>
    </div>

</div>

<script>
function toolShopCatalog(initialCatalog = null, initialRecipes = null) {
    return {
        activeTab: 'tools',
        tools: initialCatalog && Array.isArray(initialCatalog.data) ? initialCatalog.data : [],
        recipes: initialRecipes && Array.isArray(initialRecipes.data) ? initialRecipes.data : [],
        isAuthenticated: initialCatalog ? Boolean(initialCatalog.is_authenticated) : false,
        playerCoins: initialCatalog && initialCatalog.player_coins !== null ? Number(initialCatalog.player_coins) : 0,
        isLoading: false,
        upgradingToolId: null,
        unlockingRecipeId: null,
        errorMessage: '',
        toastMessage: '',
        toastType: 'success',
        toastTimer: null,

        get recipesSummary() {
            const unlocked = this.recipes.filter(r => r.is_unlocked).length;
            return {
                unlocked,
                locked: Math.max(0, this.recipes.length - unlocked),
            };
        },

        init() {
            if (this.tools.length === 0 || this.recipes.length === 0) {
                this.refreshAll();
            }
        },

        formatSeconds(ms) {
            if (!ms) return '-';
            return `${(Number(ms) / 1000).toFixed(1).replace('.', ',')} detik`;
        },

        showToast(message, type = 'success') {
            this.toastMessage = message;
            this.toastType = type;
            if (this.toastTimer) clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => {
                if (this.toastMessage === message) this.toastMessage = '';
            }, 4500);
        },

        syncNavbarCoins(coins) {
            const el = document.querySelector('[data-navbar-coins]');
            if (el && coins !== null && coins !== undefined) {
                el.textContent = `🪙 ${coins}`;
            }
        },

        async refreshAll() {
            this.isLoading = true;
            this.errorMessage = '';

            try {
                const [toolsRes, recipesRes] = await Promise.all([
                    fetch('{{ route('api.tool-shop.index') }}', {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    }),
                    fetch('{{ route('api.tool-shop.recipes') }}', {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    }),
                ]);

                if (!toolsRes.ok || !recipesRes.ok) {
                    throw new Error('Gagal memuat data katalog Tool Shop.');
                }

                const [toolsPayload, recipesPayload] = await Promise.all([
                    toolsRes.json(),
                    recipesRes.json(),
                ]);

                if (!toolsPayload.success || !recipesPayload.success) {
                    throw new Error('Format data katalog Tool Shop tidak valid.');
                }

                this.tools = toolsPayload.data;
                this.recipes = recipesPayload.data;
                this.isAuthenticated = Boolean(toolsPayload.is_authenticated);
                this.playerCoins = toolsPayload.player_coins !== null ? Number(toolsPayload.player_coins) : 0;
                if (this.isAuthenticated) {
                    this.syncNavbarCoins(this.playerCoins);
                }
            } catch (error) {
                this.errorMessage = error.message || 'Terjadi gangguan koneksi saat memuat katalog Tool Shop.';
            } finally {
                this.isLoading = false;
            }
        },

        async upgradeTool(tool) {
            if (!this.isAuthenticated || !tool || tool.is_max_level || !tool.can_afford || this.upgradingToolId !== null) {
                return;
            }

            this.upgradingToolId = tool.id;
            const csrf = document.querySelector('meta[name=csrf-token]')?.content || '';

            try {
                const response = await fetch('{{ route('api.tool-shop.upgrade') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ tool_id: tool.id }),
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok || !payload.success) {
                    this.showToast(payload.message || 'Upgrade alat kerja gagal diproses.', 'error');
                    return;
                }

                if (payload.catalog && Array.isArray(payload.catalog.data)) {
                    this.tools = payload.catalog.data;
                    this.playerCoins = Number(payload.catalog.player_coins ?? payload.player_coins ?? this.playerCoins);
                } else if (payload.player_coins !== undefined) {
                    this.playerCoins = Number(payload.player_coins);
                }

                // Perbarui status keterjangkauan resep di tab kedua setelah koin berkurang
                this.recipes = this.recipes.map(r => {
                    if (r.is_unlocked) return r;
                    const canAfford = this.playerCoins >= r.unlock_cost;
                    return {
                        ...r,
                        can_afford: canAfford,
                        coins_needed: canAfford ? 0 : (r.unlock_cost - this.playerCoins),
                    };
                });

                this.syncNavbarCoins(this.playerCoins);
                this.showToast(payload.message || `${tool.name} berhasil ditingkatkan!`, 'success');
            } catch (error) {
                this.showToast('Terjadi gangguan jaringan saat meningkatkan alat kerja.', 'error');
            } finally {
                this.upgradingToolId = null;
            }
        },

        async unlockRecipe(recipe) {
            if (!this.isAuthenticated || !recipe || recipe.is_unlocked || !recipe.can_afford || this.unlockingRecipeId !== null) {
                return;
            }

            this.unlockingRecipeId = recipe.id;
            const csrf = document.querySelector('meta[name=csrf-token]')?.content || '';

            try {
                const response = await fetch('{{ route('api.tool-shop.recipes.unlock') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ recipe_id: recipe.id }),
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok || !payload.success) {
                    this.showToast(payload.message || 'Pembukaan resep gagal diproses.', 'error');
                    return;
                }

                if (payload.recipes_catalog && Array.isArray(payload.recipes_catalog.data)) {
                    this.recipes = payload.recipes_catalog.data;
                }
                if (payload.tools_catalog && Array.isArray(payload.tools_catalog.data)) {
                    this.tools = payload.tools_catalog.data;
                }
                this.playerCoins = Number(payload.player_coins ?? this.playerCoins);

                this.syncNavbarCoins(this.playerCoins);
                this.showToast(payload.message || `Resep ${recipe.name} berhasil dibuka!`, 'success');
            } catch (error) {
                this.showToast('Terjadi gangguan jaringan saat membuka resep.', 'error');
            } finally {
                this.unlockingRecipeId = null;
            }
        },
    };
}
</script>
@endsection
