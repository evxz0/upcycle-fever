@extends('layouts.app')
@section('title', 'Galeri Upcycling Blueprint')

@section('content')
@php
    $isLoggedIn = auth()->check();
    $blueprintItems = $recipes->map(function ($r) use ($unlockedRecipeIds, $isLoggedIn) {
        $isUnlocked = $isLoggedIn ? in_array($r->id, $unlockedRecipeIds) : true;
        return [
            'id'                      => $r->id,
            'name'                    => $r->name,
            'slug'                    => $r->slug,
            'output_icon'             => $r->output_icon,
            'description'             => $r->description,
            'estimated_utility_value' => $r->estimated_utility_value ?: 'Produk Upcycling Bernilai Guna Tinggi',
            'fun_fact'                => $r->fun_fact ?: 'Mendaur ulang limbah menjadi kerajinan membantu mengurangi sampah TPA dan mendukung SDG 12.',
            'eco_points'              => $r->eco_points,
            'coin_reward'             => $r->coin_reward,
            'is_unlocked'             => $isUnlocked,
            'tool'                    => $r->tool ? [
                'name'        => $r->tool->name,
                'icon'        => $r->tool->icon,
                'action_type' => $r->tool->action_type,
            ] : null,
            'ingredients'             => $r->ingredients->map(fn($ing) => [
                'name'     => $ing->name,
                'icon'     => $ing->icon,
                'category' => $ing->category,
                'quantity' => (int) ($ing->pivot->quantity ?? 1),
            ])->values()->toArray(),
        ];
    })->values();
@endphp

<div x-data="{
    recipes: @js($blueprintItems),
    isLoggedIn: @js($isLoggedIn),
    filter: '{{ $isLoggedIn ? 'unlocked' : 'all' }}',
    search: '',
    selectedBlueprint: null,
    sprites: new Set(['🪙','🌱','✂️','🔫','🖌️','🔪','🧴','🧵','📦','🥫','🍾','⭕','📰','🛍️','🪴','✏️','💡','☕','🪔','👜','🗄️','🏺','⏳','🔨','⬆️']),

    knownSprite(icon) {
        return this.sprites.has(icon);
    },

    get unlockedCount() {
        return this.recipes.filter(r => r.is_unlocked).length;
    },

    get filteredRecipes() {
        return this.recipes.filter(r => {
            const matchFilter = this.filter === 'all' || (this.filter === 'unlocked' && r.is_unlocked);
            const q = this.search.trim().toLowerCase();
            const matchSearch = !q
                || r.name.toLowerCase().includes(q)
                || (r.description && r.description.toLowerCase().includes(q))
                || r.ingredients.some(i => i.name.toLowerCase().includes(q));
            return matchFilter && matchSearch;
        });
    },

    openDetail(recipe) {
        this.selectedBlueprint = recipe;
    }
}" class="space-y-6">

    {{-- Banner Header --}}
    <header class="px-banner">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <span class="px-banner-kicker">
                    <svg class="w-4 h-4 fill-current shrink-0" aria-hidden="true"><use href="#book"/></svg>
                    <span>F-07 • Katalog Cetak Biru SDG 12</span>
                </span>
                <h1>Galeri Upcycling Blueprint</h1>
                <p class="max-w-2xl">
                    Pelajari kembali resep kerajinan ramah lingkungan, bahan limbah dasar, perkakas yang dibutuhkan, serta fakta unik pemanfaatan limbah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('admin.content', ['tab' => 'recipes']) }}" class="pixel-btn mint px-btn sm">
                        + Kelola Blueprint
                    </a>
                @endif
                @auth
                    <div class="px-well amber px-font text-2xl text-[#42252a]">
                        Terbuka: <span x-text="unlockedCount"></span>/<span x-text="recipes.length"></span>
                    </div>
                @else
                    <span class="px-badge gold" style="font-size: 18px; padding: 7px 12px;">Akses Publik Edukasi</span>
                @endauth
                <a href="{{ route('game.workbench') }}" class="pixel-btn honey px-btn sm">
                    <i class="sprite" data-icon="🔨"></i>Ke Meja Kerja
                </a>
            </div>
        </div>
    </header>

    {{-- Toolbar Filter & Search --}}
    <div class="px-panel tight flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2 w-full sm:w-auto">
            @auth
                <button type="button"
                        @click="filter = 'unlocked'"
                        :class="filter === 'unlocked' ? 'green' : ''"
                        class="px-chip-btn">
                    Sudah Dibuka (<span x-text="unlockedCount"></span>)
                </button>
            @endauth
            <button type="button"
                    @click="filter = 'all'"
                    :class="filter === 'all' ? 'green' : ''"
                    class="px-chip-btn">
                Semua Blueprint (<span x-text="recipes.length"></span>)
            </button>
        </div>

        <div class="w-full sm:w-72 relative">
            <input type="text"
                   x-model="search"
                   placeholder="Cari nama produk atau bahan..."
                   class="px-input pl-9">
            <span class="absolute left-3 top-2.5 text-sm opacity-70">🔍</span>
        </div>
    </div>

    {{-- Grid Kartu Blueprint --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <template x-for="recipe in filteredRecipes" :key="recipe.id">
            <div @click="openDetail(recipe)"
                 data-testid="blueprint-card"
                 class="px-card interactive cursor-pointer flex flex-col justify-between gap-4"
                 :class="recipe.is_unlocked ? 'unlocked' : 'locked'">

                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="px-icon-box" :class="recipe.is_unlocked ? 'mint' : 'locked'">
                                <i class="sprite" :data-icon="recipe.output_icon" x-show="knownSprite(recipe.output_icon)"></i>
                                <span x-show="!knownSprite(recipe.output_icon)" x-text="recipe.output_icon"></span>
                            </div>
                            <div class="min-w-0">
                                <h3 class="px-font text-2xl text-[#42252a] leading-tight break-words" x-text="recipe.name"></h3>
                                <span class="text-xs font-extrabold text-[#1f6a47] inline-flex items-center gap-1 mt-0.5" x-show="recipe.tool">
                                    <i class="sprite" :data-icon="recipe.tool?.icon" x-show="knownSprite(recipe.tool?.icon)"></i>
                                    <span x-show="!knownSprite(recipe.tool?.icon)" x-text="recipe.tool?.icon"></span>
                                    <span x-text="recipe.tool?.name"></span>
                                </span>
                            </div>
                        </div>

                        <span class="px-badge shrink-0"
                              :class="recipe.is_unlocked ? 'green' : 'gray'"
                              x-text="recipe.is_unlocked ? 'Terbuka' : 'Terkunci'"></span>
                    </div>

                    <p class="text-xs font-bold text-[#663c2d] leading-relaxed" x-text="recipe.description"></p>

                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(ing, idx) in recipe.ingredients" :key="idx">
                            <span class="px-badge amber" style="font-size: 15px;">
                                <i class="sprite" :data-icon="ing.icon" x-show="knownSprite(ing.icon)"></i>
                                <span x-show="!knownSprite(ing.icon)" x-text="ing.icon"></span>
                                <span x-text="`${ing.name} x${ing.quantity}`"></span>
                            </span>
                        </template>
                    </div>
                </div>

                <div class="px-divider pt-3 flex items-center justify-between text-xs font-extrabold">
                    <span class="px-font text-xl text-[#1f6a47] inline-flex items-center gap-2">
                        <span class="inline-flex items-center gap-0.5"><i class="sprite" data-icon="🌱"></i>+<span x-text="recipe.eco_points"></span></span>
                        <span class="inline-flex items-center gap-0.5 text-[#7a440d]"><i class="sprite" data-icon="🪙"></i>+<span x-text="recipe.coin_reward"></span></span>
                    </span>
                    <span class="px-font text-lg text-[#1f5c4e] hover:underline">Lihat Detail ›</span>
                </div>
            </div>
        </template>
    </div>

    {{-- Empty State --}}
    <div x-show="filteredRecipes.length === 0" x-cloak class="px-panel text-center py-10 space-y-3">
        <div class="text-4xl"><svg class="w-12 h-12 mx-auto fill-current" aria-hidden="true"><use href="#book"/></svg></div>
        <h3 class="px-font text-3xl text-[#42252a]">Belum ada blueprint yang cocok</h3>
        <p class="text-sm font-bold text-[#663c2d] max-w-md mx-auto">
            Coba rakit produk di Meja Kerja untuk membuka cetak biru pertamamu, atau ubah filter ke "Semua Blueprint".
        </p>
        <div class="pt-2 flex flex-wrap justify-center gap-2">
            <button type="button" @click="filter = 'all'; search = ''" class="px-chip-btn blue">
                Tampilkan Semua Blueprint
            </button>
            <a href="{{ route('game.workbench') }}" class="pixel-btn mint px-btn sm">
                <i class="sprite" data-icon="🔨"></i>Ke Meja Kerja
            </a>
        </div>
    </div>

    {{-- Modal Rincian Blueprint --}}
    <div x-show="selectedBlueprint" x-cloak style="z-index: 9999;" class="fixed inset-0 z-50 flex items-center justify-center px-modal-backdrop p-4" data-testid="blueprint-detail-modal">
        <div @click.away="selectedBlueprint = null" class="px-modal-card max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="px-icon-box mint">
                        <i class="sprite" :data-icon="selectedBlueprint?.output_icon" x-show="selectedBlueprint && knownSprite(selectedBlueprint.output_icon)"></i>
                        <span x-show="selectedBlueprint && !knownSprite(selectedBlueprint.output_icon)" x-text="selectedBlueprint?.output_icon"></span>
                    </div>
                    <div>
                        <span class="px-badge mint">Detail Upcycling Blueprint</span>
                        <h3 class="px-font text-3xl text-[#42252a] mt-1 leading-none" x-text="selectedBlueprint ? selectedBlueprint.name : ''"></h3>
                    </div>
                </div>
                <button type="button" @click="selectedBlueprint = null" class="pixel-btn square px-btn sm" aria-label="Tutup detail">×</button>
            </div>

            <div class="space-y-3 text-left" x-show="selectedBlueprint">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="px-well amber">
                        <span class="px-font text-lg text-[#7a440d] block mb-1.5">Bahan Limbah</span>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(mat, idx) in (selectedBlueprint ? selectedBlueprint.ingredients : [])" :key="idx">
                                <span class="px-badge" style="font-size: 15px;">
                                    <i class="sprite" :data-icon="mat.icon" x-show="knownSprite(mat.icon)"></i>
                                    <span x-show="!knownSprite(mat.icon)" x-text="mat.icon"></span>
                                    <span x-text="`${mat.name} (x${mat.quantity})`"></span>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="px-well sky">
                        <span class="px-font text-lg text-[#174c75] block mb-1.5">Alat Kerja</span>
                        <div class="flex items-center gap-2 text-xs font-extrabold text-[#153e5c]" x-show="selectedBlueprint && selectedBlueprint.tool">
                            <span class="text-2xl">
                                <i class="sprite" :data-icon="selectedBlueprint?.tool?.icon" x-show="knownSprite(selectedBlueprint?.tool?.icon)"></i>
                                <span x-show="!knownSprite(selectedBlueprint?.tool?.icon)" x-text="selectedBlueprint?.tool?.icon"></span>
                            </span>
                            <div>
                                <span class="px-font text-xl block leading-none" x-text="selectedBlueprint?.tool?.name"></span>
                                <span class="text-[11px] capitalize" x-text="`Aksi: ${selectedBlueprint?.tool?.action_type}`"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-well space-y-1.5">
                    <span class="px-font text-lg text-[#1f6a47] block">Panduan Langkah Daur Ulang</span>
                    <p class="text-xs font-bold text-[#42252a] leading-relaxed" x-text="selectedBlueprint ? selectedBlueprint.description : ''"></p>
                    <ol class="list-decimal list-inside text-xs font-bold text-[#1f5c4e] space-y-0.5 pt-1">
                        <li>Siapkan bahan limbah yang tertera dari keranjang inventaris.</li>
                        <li>Pilih alat <strong x-text="selectedBlueprint?.tool?.name"></strong> di stasiun perkakas.</li>
                        <li>Tekan <strong>Rakit Produk</strong> untuk menghasilkan <strong x-text="selectedBlueprint?.name"></strong>.</li>
                    </ol>
                </div>

                <div class="px-well teal">
                    <span class="px-font text-lg text-[#145448] block">Estimasi Nilai Guna</span>
                    <span class="font-bold text-sm text-[#104238]" x-text="selectedBlueprint ? selectedBlueprint.estimated_utility_value : ''"></span>
                </div>

                <div class="px-well mint">
                    <span class="px-font text-lg text-[#1b5e2d] block mb-1">Fakta Unik Edukasi SDG 12</span>
                    <p class="text-xs font-bold text-[#184725] leading-relaxed" x-text="selectedBlueprint ? selectedBlueprint.fun_fact : ''"></p>
                </div>
            </div>

            <button type="button" @click="selectedBlueprint = null" class="pixel-btn honey px-btn w-full">
                Tutup Detail
            </button>
        </div>
    </div>

</div>
@endsection
