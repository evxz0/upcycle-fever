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
    <div class="bg-gradient-to-r from-[#17796f] via-[#1f937e] to-[#26a678] text-white rounded-3xl p-6 sm:p-8 shadow-lg border-b-4 border-[#0f544d] flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="inline-flex items-center gap-2 bg-emerald-950/40 text-amber-200 px-3.5 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider mb-3 border border-amber-300/30">
                <span>📘 F-07 • Katalog Cetak Biru SDG 12</span>
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl tracking-tight">Galeri Upcycling Blueprint</h1>
            <p class="text-emerald-50 mt-2 max-w-2xl text-sm leading-relaxed font-semibold">
                Pelajari kembali resep kerajinan ramah lingkungan, bahan limbah dasar, perkakas yang dibutuhkan, serta fakta unik pemanfaatan limbah.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            @auth
                <div class="bg-[#fff8e7] text-[#472b16] px-4 py-2.5 rounded-2xl border-2 border-amber-300 shadow font-extrabold text-sm">
                    🔓 Terbuka: <span x-text="unlockedCount"></span> / <span x-text="recipes.length"></span>
                </div>
            @else
                <div class="bg-[#fff8e7] text-[#472b16] px-4 py-2.5 rounded-2xl border-2 border-amber-300 shadow font-extrabold text-xs">
                    🌍 Akses Publik Edukasi
                </div>
            @endauth
            <a href="{{ route('game.workbench') }}" class="btn-tactile btn-gold px-4 py-2.5 rounded-2xl font-display font-extrabold text-sm flex items-center gap-2">
                <span>🛠️</span> Ke Meja Kerja
            </a>
        </div>
    </div>

    {{-- Toolbar Filter & Search --}}
    <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-sm border-2 border-emerald-100 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2 w-full sm:w-auto">
            @auth
                <button type="button"
                        @click="filter = 'unlocked'"
                        :class="filter === 'unlocked' ? 'bg-emerald-600 text-white shadow' : 'bg-emerald-50 text-emerald-900 hover:bg-emerald-100'"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">
                    ✅ Sudah Dibuka (<span x-text="unlockedCount"></span>)
                </button>
            @endauth
            <button type="button"
                    @click="filter = 'all'"
                    :class="filter === 'all' ? 'bg-emerald-600 text-white shadow' : 'bg-emerald-50 text-emerald-900 hover:bg-emerald-100'"
                    class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">
                📚 Semua Blueprint (<span x-text="recipes.length"></span>)
            </button>
        </div>

        <div class="w-full sm:w-72 relative">
            <input type="text"
                   x-model="search"
                   placeholder="Cari nama produk atau bahan..."
                   class="w-full border-2 border-emerald-200 rounded-xl pl-9 pr-4 py-2 text-xs font-bold focus:outline-none focus:border-emerald-500 bg-emerald-50/40">
            <span class="absolute left-3 top-2.5 text-sm opacity-60">🔍</span>
        </div>
    </div>

    {{-- Grid Kartu Blueprint --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <template x-for="recipe in filteredRecipes" :key="recipe.id">
            <div @click="openDetail(recipe)"
                 data-testid="blueprint-card"
                 class="bg-[#fffdf5] rounded-3xl p-5 border-3 transition cursor-pointer flex flex-col justify-between gap-4 hover:-translate-y-1"
                 :class="recipe.is_unlocked ? 'border-emerald-300 shadow-[0_6px_0_#6ee7b7]' : 'border-gray-300 opacity-85 shadow-[0_6px_0_#d1d5db]'">

                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-emerald-100 border-2 border-emerald-300 grid place-items-center text-3xl shrink-0"
                                 x-text="recipe.output_icon"></div>
                            <div>
                                <h3 class="font-display font-extrabold text-lg text-[#472b16] leading-tight" x-text="recipe.name"></h3>
                                <span class="text-[11px] font-bold text-emerald-700" x-text="recipe.tool ? `${recipe.tool.icon} ${recipe.tool.name}` : ''"></span>
                            </div>
                        </div>

                        <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full shrink-0"
                              :class="recipe.is_unlocked ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-gray-100 text-gray-600 border border-gray-300'"
                              x-text="recipe.is_unlocked ? '✅ Terbuka' : '🔒 Belum Dirakit'"></span>
                    </div>

                    <p class="text-xs font-semibold text-amber-950/75 leading-relaxed" x-text="recipe.description"></p>

                    {{-- Bahan Dasar --}}
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(ing, idx) in recipe.ingredients" :key="idx">
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold bg-amber-50 text-amber-900 border border-amber-200 px-2.5 py-1 rounded-xl">
                                <span x-text="ing.icon"></span>
                                <span x-text="`${ing.name} x${ing.quantity}`"></span>
                            </span>
                        </template>
                    </div>
                </div>

                <div class="pt-3 border-t border-amber-200/70 flex items-center justify-between text-xs font-extrabold">
                    <span class="text-teal-700" x-text="`🌱 +${recipe.eco_points} Eco • 🪙 +${recipe.coin_reward}`"></span>
                    <span class="text-emerald-700 hover:underline">Lihat Detail →</span>
                </div>
            </div>
        </template>
    </div>

    {{-- Empty State --}}
    <div x-show="filteredRecipes.length === 0" x-cloak class="bg-white rounded-3xl p-10 text-center border-2 border-dashed border-emerald-200 space-y-3">
        <div class="text-5xl">📘</div>
        <h3 class="font-display font-extrabold text-xl text-[#472b16]">Belum ada blueprint yang cocok</h3>
        <p class="text-xs font-semibold text-gray-500 max-w-md mx-auto">
            Coba rakit produk di Meja Kerja untuk membuka cetak biru pertamamu, atau ubah filter ke "Semua Blueprint".
        </p>
        <div class="pt-2 flex justify-center gap-2">
            <button type="button" @click="filter = 'all'; search = ''" class="btn-tactile btn-cyan px-4 py-2 rounded-xl text-xs font-extrabold">
                Tampilkan Semua Blueprint
            </button>
            <a href="{{ route('game.workbench') }}" class="btn-tactile btn-green px-4 py-2 rounded-xl text-xs font-extrabold">
                🛠️ Pergi ke Meja Kerja
            </a>
        </div>
    </div>

    {{-- Modal Rincian Blueprint (PBI-020 AC 2) --}}
    <div x-show="selectedBlueprint" x-cloak style="z-index: 9999;" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0d2d33]/80 backdrop-blur-sm p-4" data-testid="blueprint-detail-modal">
        <div @click.away="selectedBlueprint = null" class="bg-[#fff8e7] rounded-[28px] shadow-[0_10px_0_#1b6b52,0_24px_48px_rgba(0,0,0,0.45)] max-w-lg w-full p-6 space-y-4 border-4 border-emerald-500 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-100 border-2 border-emerald-400 grid place-items-center text-3xl shrink-0"
                         x-text="selectedBlueprint ? selectedBlueprint.output_icon : '📘'"></div>
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded-full">
                            📘 Detail Upcycling Blueprint
                        </span>
                        <h3 class="font-display font-extrabold text-xl text-[#472b16] mt-1" x-text="selectedBlueprint ? selectedBlueprint.name : ''"></h3>
                    </div>
                </div>
                <button type="button" @click="selectedBlueprint = null" class="text-gray-400 hover:text-gray-700 font-bold text-lg leading-none">✕</button>
            </div>

            <div class="space-y-3 text-left" x-show="selectedBlueprint">
                {{-- Bahan & Alat --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3 rounded-2xl bg-white border-2 border-amber-200">
                        <span class="text-[11px] font-extrabold uppercase text-amber-700 block mb-1.5">Bahan Limbah</span>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(mat, idx) in (selectedBlueprint ? selectedBlueprint.ingredients : [])" :key="idx">
                                <span class="inline-flex items-center gap-1 text-xs font-bold bg-amber-50 text-amber-900 border border-amber-300 px-2 py-0.5 rounded-xl">
                                    <span x-text="mat.icon"></span>
                                    <span x-text="`${mat.name} (x${mat.quantity})`"></span>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="p-3 rounded-2xl bg-white border-2 border-sky-200">
                        <span class="text-[11px] font-extrabold uppercase text-sky-700 block mb-1.5">Alat Kerja</span>
                        <div class="flex items-center gap-2 text-xs font-extrabold text-sky-950" x-show="selectedBlueprint && selectedBlueprint.tool">
                            <span class="text-xl" x-text="selectedBlueprint?.tool?.icon"></span>
                            <div>
                                <span class="block" x-text="selectedBlueprint?.tool?.name"></span>
                                <span class="text-[10px] text-sky-600 capitalize" x-text="`Aksi: ${selectedBlueprint?.tool?.action_type}`"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Panduan Langkah Daur Ulang --}}
                <div class="p-3.5 rounded-2xl bg-white border-2 border-emerald-200 space-y-1.5">
                    <span class="text-[11px] font-extrabold uppercase text-emerald-700 block">🛠️ Panduan Langkah Daur Ulang</span>
                    <p class="text-xs font-semibold text-gray-700 leading-relaxed" x-text="selectedBlueprint ? selectedBlueprint.description : ''"></p>
                    <ol class="list-decimal list-inside text-xs font-semibold text-emerald-900 space-y-0.5 pt-1">
                        <li>Siapkan bahan limbah yang tertera dari keranjang inventaris.</li>
                        <li>Pilih alat <strong x-text="selectedBlueprint?.tool?.name"></strong> di stasiun perkakas.</li>
                        <li>Tekan <strong>Rakit Produk</strong> untuk menghasilkan <strong x-text="selectedBlueprint?.name"></strong>.</li>
                    </ol>
                </div>

                {{-- Estimasi Nilai Guna --}}
                <div class="p-3 rounded-2xl bg-white border-2 border-teal-200">
                    <span class="text-[11px] font-extrabold uppercase text-teal-700 block">Estimasi Nilai Guna</span>
                    <span class="font-bold text-sm text-teal-900" x-text="selectedBlueprint ? selectedBlueprint.estimated_utility_value : ''"></span>
                </div>

                {{-- Fakta Unik SDG 12 --}}
                <div class="p-3.5 rounded-2xl bg-gradient-to-br from-emerald-50 to-teal-50 border-2 border-emerald-300">
                    <span class="text-[11px] font-extrabold uppercase text-emerald-800 block mb-1">💡 Fakta Unik Edukasi SDG 12</span>
                    <p class="text-xs text-emerald-950 leading-relaxed font-medium" x-text="selectedBlueprint ? selectedBlueprint.fun_fact : ''"></p>
                </div>
            </div>

            <button type="button"
                    @click="selectedBlueprint = null"
                    class="w-full btn-tactile btn-green py-3 rounded-2xl font-display font-extrabold text-base">
                Tutup Detail
            </button>
        </div>
    </div>

</div>
@endsection
