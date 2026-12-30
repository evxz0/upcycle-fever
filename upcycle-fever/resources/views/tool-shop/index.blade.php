@extends('layouts.app')
@section('title', 'Tool Shop — Katalog Perkakas & Resep Studio')

@section('content')
<div x-data="toolShopCatalog(@js($catalog), @js($recipesCatalog))" x-init="init()" class="space-y-6">

    {{-- Header Banner: Kayu & Hijau Studio --}}
    <header class="px-banner">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <span class="px-banner-kicker">
                    <i class="sprite" data-icon="⬆️"></i>
                    <span>Sistem Ekonomi &amp; Pembaruan Fasilitas</span>
                </span>
                <h1><i class="sprite" data-icon="✂️"></i> Tool Shop</h1>
                <p class="max-w-xl">
                    Tingkatkan perkakas kerja agar crafting lebih cepat, dan buka cetak biru resep tingkat lanjut bernilai tinggi untuk stage berikutnya!
                </p>
            </div>

            {{-- Kotak Saldo Koin (Parchment) --}}
            <div class="px-panel tight w-full md:w-72 shrink-0 space-y-2.5" data-testid="tool-shop-wallet">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-font text-xl text-[#663c2d]">Saldo Koin</span>
                    <template x-if="isAuthenticated">
                        <span class="px-font text-3xl text-[#42252a] inline-flex items-center gap-1" data-testid="player-coins-balance">
                            <i class="sprite" data-icon="🪙"></i>
                            <span x-text="playerCoins">0</span>
                        </span>
                    </template>
                    <template x-if="!isAuthenticated">
                        <span class="px-badge amber">Mode Tamu</span>
                    </template>
                </div>

                <div class="px-divider pt-2 flex items-center justify-between text-xs font-bold text-[#663c2d]">
                    <span x-text="activeTab === 'tools' ? `${tools.length} perkakas tersedia` : `${recipesSummary.unlocked}/${recipes.length} resep terbuka`"></span>
                    <button type="button"
                            @click="refreshAll()"
                            :disabled="isLoading"
                            class="px-font text-lg text-[#1f6a47] hover:underline cursor-pointer disabled:opacity-50">
                        Segarkan ↻
                    </button>
                </div>

                @guest
                    <a href="{{ route('login') }}" class="pixel-btn honey px-btn sm w-full">
                        <svg aria-hidden="true"><use href="#user"/></svg>Masuk untuk Upgrade
                    </a>
                @endguest
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('admin.content', ['tab' => 'tools']) }}" class="pixel-btn mint px-btn sm w-full">
                        + Kelola Tool Shop
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- Toast Notifikasi Transaksi --}}
    <div x-show="toastMessage"
         x-cloak
         x-transition
         data-testid="tool-shop-toast"
         :class="toastType === 'success' ? 'success' : 'error'"
         class="px-toast">
        <span x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" class="text-2xl leading-none cursor-pointer hover:opacity-80">×</button>
    </div>

    {{-- Tab Bar: Perkakas Studio & Cetak Biru Resep --}}
    <div class="px-panel tight flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 flex-wrap" role="tablist" aria-label="Kategori Tool Shop">
            <button type="button"
                    role="tab"
                    data-testid="shop-tab-tools"
                    @click="activeTab = 'tools'"
                    :aria-selected="activeTab === 'tools'"
                    :class="activeTab === 'tools' ? 'green' : ''"
                    class="px-chip-btn">
                <i class="sprite" data-icon="✂️"></i>
                <span>Perkakas Studio</span>
                <span class="px-badge dark" x-text="tools.length">0</span>
            </button>

            <button type="button"
                    role="tab"
                    data-testid="shop-tab-recipes"
                    @click="activeTab = 'recipes'"
                    :aria-selected="activeTab === 'recipes'"
                    :class="activeTab === 'recipes' ? 'gold' : ''"
                    class="px-chip-btn">
                <svg class="w-4 h-4 fill-current shrink-0" aria-hidden="true"><use href="#book"/></svg>
                <span>Cetak Biru Resep</span>
                <span class="px-badge amber" x-text="`${recipesSummary.locked} terkunci`">0 terkunci</span>
            </button>
        </div>

        <a href="{{ route('game.workbench') }}" class="px-chip-btn teal">
            <i class="sprite" data-icon="🔨"></i>
            <span>Kembali ke Meja Studio</span>
        </a>
    </div>

    {{-- Loading Skeleton --}}
    <div x-show="isLoading" x-cloak data-testid="tool-shop-loading" class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <template x-for="n in 3" :key="n">
            <div class="px-card animate-pulse space-y-4 min-h-[340px]">
                <div class="flex items-center gap-3">
                    <div class="w-14 h-14 bg-[#e7d4a6] rounded"></div>
                    <div class="flex-1 space-y-2">
                        <div class="h-5 bg-[#e7d4a6] rounded w-3/4"></div>
                        <div class="h-4 bg-[#efe0ba] rounded w-1/2"></div>
                    </div>
                </div>
                <div class="h-16 bg-[#efe0ba] rounded"></div>
                <div class="h-10 bg-[#e7d4a6] rounded"></div>
                <div class="h-10 bg-[#e7d4a6] rounded"></div>
                <div class="h-12 bg-[#e7d4a6] rounded"></div>
            </div>
        </template>
    </div>

    {{-- Error State --}}
    <div x-show="!isLoading && errorMessage"
         x-cloak
         data-testid="tool-shop-error"
         class="px-card danger p-6 sm:p-8 text-center space-y-3">
        <div class="text-4xl">⚠️</div>
        <h2 class="px-font text-3xl text-[#7c2420]">Gagal Memuat Katalog Tool Shop</h2>
        <p class="text-sm font-bold text-[#8c312b] max-w-md mx-auto" x-text="errorMessage"></p>
        <button type="button" @click="refreshAll()" class="pixel-btn honey px-btn sm">Coba Lagi</button>
    </div>

    {{-- ═══ TAB 1: KATALOG PERKAKAS STUDIO ═══ --}}
    <div x-show="activeTab === 'tools' && !isLoading && !errorMessage && tools.length > 0"
         data-testid="tool-shop-grid"
         class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <template x-for="tool in tools" :key="tool.id">
            <article :data-testid="`tool-card-${tool.slug}`"
                     class="px-card interactive flex flex-col justify-between gap-4">

                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="px-icon-box">
                                <i class="sprite" :data-icon="tool.icon" x-show="knownSprite(tool.icon)"></i>
                                <span x-show="!knownSprite(tool.icon)" x-text="tool.icon"></span>
                            </div>
                            <div class="min-w-0">
                                <span class="px-badge sky mb-1" x-text="`Aksi: ${tool.action_type}`"></span>
                                <h2 class="px-font text-2xl text-[#42252a] leading-tight break-words"
                                    x-text="tool.name"></h2>
                            </div>
                        </div>

                        <span class="px-badge green shrink-0"
                              :data-testid="`tool-level-${tool.slug}`"
                              x-text="`LV${tool.current_level}/${tool.max_level}`"></span>
                    </div>

                    {{-- Progress Segmen Level --}}
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-extrabold text-[#663c2d]">
                            <span>Level Saat Ini</span>
                            <span class="text-[#1f6a47]"
                                  x-text="tool.is_max_level ? 'Maksimal!' : `Berikutnya: LV${tool.next_level}`"></span>
                        </div>
                        <div class="grid gap-1.5" :style="`grid-template-columns: repeat(${tool.max_level}, minmax(0, 1fr))`">
                            <template x-for="lv in tool.max_level" :key="lv">
                                <div class="h-3.5 border-2 border-[#2b151b] transition-all"
                                     :class="lv <= tool.current_level
                                         ? 'bg-[#7fd44a] shadow-[inset_0_2px_#d2fb75,inset_0_-2px_#318042]'
                                         : 'bg-[#d9cba8]'"></div>
                            </template>
                        </div>
                    </div>

                    {{-- Efek Peningkatan --}}
                    <div class="px-well amber space-y-2">
                        <span class="px-font text-lg text-[#7a440d] block">Efek Peningkatan Alat</span>
                        <p class="text-xs font-bold text-[#42252a] leading-relaxed"
                           :data-testid="`tool-effect-${tool.slug}`"
                           x-text="tool.effect_description"></p>
                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            <span class="px-badge"
                                  :data-testid="`tool-duration-${tool.slug}`"
                                  x-text="`Durasi: ${formatSeconds(tool.craft_duration_ms)}`"></span>
                            <span x-show="tool.speed_bonus_percent > 0"
                                  class="px-badge mint"
                                  x-text="`-${tool.speed_bonus_percent}% durasi`"></span>
                            <span x-show="!tool.is_max_level && tool.next_craft_duration_ms"
                                  class="px-badge sky"
                                  x-text="`LV${tool.next_level}: ${formatSeconds(tool.next_craft_duration_ms)}`"></span>
                        </div>
                    </div>

                    {{-- Tingkatan Level --}}
                    <div class="space-y-2">
                        <span class="px-font text-lg text-[#663c2d] block">Tingkatan Level</span>
                        <template x-for="tier in tool.tiers" :key="tier.level">
                            <div class="flex items-start justify-between gap-2 p-2 border-2 rounded text-xs"
                                 :class="{
                                     'bg-[#e5f7e2] border-[#3d8c4b] text-[#193b21] font-extrabold': tier.level === tool.current_level,
                                     'bg-[#fff3ca] border-[#d69335] text-[#42252a] font-bold': tier.level === tool.next_level,
                                     'bg-[#f5ebd0] border-[#ccb98c] text-[#6d5c4e] font-semibold': tier.level !== tool.current_level && tier.level !== tool.next_level
                                 }">
                                <div class="flex items-start gap-2 min-w-0">
                                    <span class="px-badge shrink-0"
                                          style="font-size: 14px; padding: 1px 6px 2px;"
                                          :class="{
                                              'green': tier.level <= tool.current_level,
                                              'gold': tier.level === tool.next_level,
                                              'gray': tier.level > tool.current_level && tier.level !== tool.next_level
                                          }"
                                          x-text="`LV${tier.level}`"></span>
                                    <span class="leading-snug" x-text="tier.effect"></span>
                                </div>
                                <span class="shrink-0 font-extrabold whitespace-nowrap inline-flex items-center gap-1"
                                      :class="tier.level <= tool.current_level ? 'text-[#1f6a47]' : 'text-[#7a440d]'">
                                    <template x-if="tier.level <= tool.current_level">
                                        <span x-text="tier.level === tool.current_level ? 'Aktif' : '✓'"></span>
                                    </template>
                                    <template x-if="tier.level > tool.current_level">
                                        <span class="inline-flex items-center gap-0.5"><i class="sprite" data-icon="🪙"></i><span x-text="tier.cost"></span></span>
                                    </template>
                                </span>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Footer Harga & Tombol --}}
                <div class="px-divider pt-3 space-y-2.5">
                    <template x-if="!tool.is_max_level">
                        <div class="px-well amber text-center"
                             :data-testid="`tool-upgrade-price-${tool.slug}`">
                            <span class="px-font text-base uppercase text-[#7a440d] block"
                                  x-text="`Biaya Upgrade ke LV${tool.next_level}`"></span>
                            <span class="px-font text-3xl text-[#42252a] inline-flex items-center gap-1 leading-none mt-0.5">
                                <i class="sprite" data-icon="🪙"></i>
                                <span x-text="tool.upgrade_cost"></span> Koin
                            </span>
                        </div>
                    </template>

                    <template x-if="tool.is_max_level">
                        <div class="px-well mint text-center"
                             :data-testid="`tool-upgrade-price-${tool.slug}`">
                            <span class="px-font text-2xl text-[#1b5e2d]">Level Maksimal Tercapai!</span>
                        </div>
                    </template>

                    <button type="button"
                            @click="upgradeTool(tool)"
                            :disabled="!isAuthenticated || tool.is_max_level || !tool.can_afford || upgradingToolId !== null"
                            :data-testid="`tool-upgrade-button-${tool.slug}`"
                            class="pixel-btn mint px-btn w-full">
                        <span x-show="upgradingToolId === tool.id" x-cloak>Memproses...</span>
                        <span x-show="upgradingToolId !== tool.id && tool.is_max_level" x-cloak>Maksimal (LV<span x-text="tool.max_level"></span>)</span>
                        <span x-show="upgradingToolId !== tool.id && !tool.is_max_level" class="inline-flex items-center gap-1">
                            <i class="sprite" data-icon="⬆️"></i>
                            <span>Tingkatkan</span>
                            <span>•</span>
                            <i class="sprite" data-icon="🪙"></i>
                            <span x-text="tool.upgrade_cost"></span>
                        </span>
                    </button>

                    <template x-if="!tool.is_max_level && isAuthenticated">
                        <p class="text-center text-xs font-extrabold"
                           :class="tool.can_afford ? 'text-[#1f6a47]' : 'text-[#8c4f14]'"
                           x-text="tool.can_afford ? 'Koinmu cukup untuk upgrade berikutnya!' : `Butuh ${tool.coins_needed} koin lagi`"></p>
                    </template>

                    <template x-if="!tool.is_max_level && !isAuthenticated">
                        <p class="text-center text-xs font-bold text-[#6e4c2b]">
                            Masuk ke akun pemain untuk meningkatkan alat kerja.
                        </p>
                    </template>
                </div>
            </article>
        </template>
    </div>

    {{-- ═══ TAB 2: KATALOG CETAK BIRU RESEP TINGKAT LANJUT ═══ --}}
    <div x-show="activeTab === 'recipes' && !isLoading && !errorMessage"
         x-cloak
         class="space-y-4">

        <div class="px-panel tight flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-0.5">
                <h2 class="px-font text-2xl text-[#42252a]">Koleksi Cetak Biru Resep</h2>
                <p class="text-xs font-bold text-[#663c2d]">
                    Resep yang masih terkunci <b>tidak akan muncul</b> pada pesanan pelanggan hingga kamu membukanya dengan koin.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-badge mint" data-testid="recipes-unlocked-count" x-text="`${recipesSummary.unlocked} Terbuka`"></span>
                <span class="px-badge amber" data-testid="recipes-locked-count" x-text="`${recipesSummary.locked} Terkunci`"></span>
            </div>
        </div>

        <div data-testid="tool-shop-recipes-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <template x-for="recipe in recipes" :key="recipe.id">
                <article :data-testid="`recipe-card-${recipe.slug}`"
                         :data-unlocked="recipe.is_unlocked ? 'true' : 'false'"
                         :class="recipe.is_unlocked ? 'unlocked' : ''"
                         class="px-card interactive flex flex-col justify-between gap-4">

                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="px-icon-box relative"
                                     :class="recipe.is_unlocked ? 'mint' : ''">
                                    <i class="sprite" :data-icon="recipe.output_icon" x-show="knownSprite(recipe.output_icon)" :class="recipe.is_unlocked ? '' : 'opacity-75'"></i>
                                    <span x-show="!knownSprite(recipe.output_icon)" :class="recipe.is_unlocked ? '' : 'opacity-75'" x-text="recipe.output_icon"></span>
                                    <span x-show="!recipe.is_unlocked"
                                          class="absolute -bottom-2 -right-2 px-badge dark"
                                          style="font-size: 12px; padding: 1px 4px;">🔒</span>
                                </div>
                                <div class="min-w-0">
                                    <span :class="recipe.is_starter ? 'sky' : 'plum'"
                                          class="px-badge mb-1"
                                          x-text="recipe.is_starter ? 'Resep Dasar' : 'Tingkat Lanjut'"></span>
                                    <h3 class="px-font text-2xl text-[#42252a] leading-tight break-words"
                                        x-text="recipe.name"></h3>
                                </div>
                            </div>

                            <span :class="recipe.is_unlocked ? 'green' : 'gold'"
                                  class="px-badge shrink-0"
                                  :data-testid="`recipe-status-${recipe.slug}`"
                                  x-text="recipe.is_unlocked ? 'Terbuka' : 'Terkunci'"></span>
                        </div>

                        <p class="text-xs font-bold text-[#663c2d] leading-relaxed" x-text="recipe.description"></p>

                        <div class="grid grid-cols-2 gap-2 text-center">
                            <div class="px-well amber">
                                <span class="px-font text-sm uppercase text-[#7a440d] block">Reward</span>
                                <span class="px-font text-2xl text-[#42252a] inline-flex items-center gap-1">
                                    <i class="sprite" data-icon="🪙"></i>+<span x-text="recipe.coin_reward"></span>
                                </span>
                            </div>
                            <div class="px-well mint">
                                <span class="px-font text-sm uppercase text-[#1f6a47] block">Eco-Impact</span>
                                <span class="px-font text-2xl text-[#193b21] inline-flex items-center gap-1">
                                    <i class="sprite" data-icon="🌱"></i>+<span x-text="recipe.eco_points"></span>
                                </span>
                            </div>
                        </div>

                        <div class="px-well space-y-1.5 text-xs font-bold text-[#42252a]">
                            <div class="flex items-center gap-1.5">
                                <span class="text-[#78513c]">Alat:</span>
                                <template x-if="recipe.tool">
                                    <span class="inline-flex items-center gap-1">
                                        <i class="sprite" :data-icon="recipe.tool.icon" x-show="knownSprite(recipe.tool.icon)"></i>
                                        <span x-show="!knownSprite(recipe.tool.icon)" x-text="recipe.tool.icon"></span>
                                        <span x-text="recipe.tool.name"></span>
                                    </span>
                                </template>
                                <span x-show="!recipe.tool">-</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[#78513c]">Bahan:</span>
                                <template x-for="ing in recipe.ingredients" :key="ing.id">
                                    <span class="px-badge amber" style="font-size: 15px;">
                                        <i class="sprite" :data-icon="ing.icon" x-show="knownSprite(ing.icon)"></i>
                                        <span x-show="!knownSprite(ing.icon)" x-text="ing.icon"></span>
                                        <span x-text="`${ing.quantity}x ${ing.name}`"></span>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="px-divider pt-3">
                        <template x-if="!recipe.is_unlocked">
                            <div class="space-y-2">
                                <div class="text-center text-xs font-extrabold text-[#663c2d]"
                                     :data-testid="`recipe-price-${recipe.slug}`">
                                    Harga Cetak Biru:
                                    <span class="px-font text-2xl text-[#42252a] inline-flex items-center gap-0.5 align-middle ml-1">
                                        <i class="sprite" data-icon="🪙"></i><span x-text="recipe.unlock_cost"></span> Koin
                                    </span>
                                </div>
                                <button type="button"
                                        @click="unlockRecipe(recipe)"
                                        :disabled="!isAuthenticated || !recipe.can_afford || unlockingRecipeId !== null"
                                        :data-testid="`recipe-unlock-button-${recipe.slug}`"
                                        class="pixel-btn honey px-btn sm w-full">
                                    <span x-show="unlockingRecipeId === recipe.id" x-cloak>Membuka...</span>
                                    <span x-show="unlockingRecipeId !== recipe.id" class="inline-flex items-center gap-1">
                                        <span>Buka Resep •</span>
                                        <i class="sprite" data-icon="🪙"></i>
                                        <span x-text="recipe.unlock_cost"></span>
                                    </span>
                                </button>
                                <p x-show="isAuthenticated"
                                   class="text-center text-xs font-extrabold"
                                   :class="recipe.can_afford ? 'text-[#1f6a47]' : 'text-[#8c4f14]'"
                                   x-text="recipe.can_afford ? 'Koinmu cukup untuk membuka resep ini!' : `Butuh ${recipe.coins_needed} koin lagi`"></p>
                                <p x-show="!isAuthenticated" class="text-center text-xs font-bold text-[#6e4c2b]">
                                    Masuk ke akun pemain untuk membuka resep.
                                </p>
                            </div>
                        </template>

                        <template x-if="recipe.is_unlocked">
                            <button type="button"
                                    disabled
                                    :data-testid="`recipe-unlock-button-${recipe.slug}`"
                                    class="px-chip-btn green w-full justify-center opacity-85 cursor-not-allowed">
                                Sudah Dibuka (Aktif di Stage)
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
         class="px-panel text-center py-10 space-y-2">
        <div class="text-4xl"><i class="sprite" data-icon="✂️"></i></div>
        <h2 class="px-font text-3xl text-[#42252a]">Belum Ada Perkakas di Tool Shop</h2>
        <p class="text-sm font-bold text-[#663c2d]">Katalog peningkatan alat kerja belum tersedia saat ini.</p>
    </div>

</div>

<script>
const PIXEL_SPRITES = new Set(['🪙','🌱','✂️','🔫','🖌️','🔪','🧴','🧵','📦','🥫','🍾','⭕','📰','🛍️','🪴','✏️','💡','☕','🪔','👜','🗄️','🏺','⏳','🔨','⬆️']);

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

        knownSprite(icon) {
            return PIXEL_SPRITES.has(icon);
        },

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
                el.innerHTML = `<i class="sprite" data-icon="🪙"></i>${coins}`;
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
