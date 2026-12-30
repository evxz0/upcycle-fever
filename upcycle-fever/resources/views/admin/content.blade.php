@extends('layouts.app')
@section('title', 'Kelola Konten Studio')

@section('content')
@php
    $knownSprites = ['🪙','🌱','✂️','🔫','🖌️','🔪','🧴','🧵','📦','🥫','🍾','⭕','📰','🛍️','🪴','✏️','💡','☕','🪔','👜','🗄️','🏺','⏳','🔨','⬆️'];
    $routes = [
        'categoriesStore'   => route('admin.categories.store'),
        'materialsStore'    => route('admin.materials.store'),
        'recipesStore'      => route('admin.recipes.store'),
        'toolsStore'        => route('admin.tools.store'),
        'achievementsStore' => route('admin.achievements.store'),
    ];
    $recipesJson = $recipes->map(function ($r) {
        return [
            'id' => $r->id,
            'name' => $r->name,
            'tool_id' => $r->tool_id,
            'output_icon' => $r->output_icon,
            'description' => $r->description ?? '',
            'estimated_utility_value' => $r->estimated_utility_value ?? '',
            'fun_fact' => $r->fun_fact ?? '',
            'eco_points' => (int) $r->eco_points,
            'coin_reward' => (int) $r->coin_reward,
            'is_locked_by_default' => (bool) $r->is_locked_by_default,
            'unlock_cost' => (int) $r->unlock_cost,
            'tier' => $r->tier ?: 'starter',
            'ingredients' => $r->ingredients->map(fn ($ing) => [
                'material_id' => (int) $ing->id,
                'quantity' => (int) ($ing->pivot->quantity ?? 1),
            ])->values()->all(),
        ];
    })->values();
    $toolsJson = $tools->map(function ($t) {
        $tiers = collect($t->upgrade_tiers ?? []);
        return [
            'id' => $t->id,
            'name' => $t->name,
            'icon' => $t->icon,
            'action_type' => $t->action_type,
            'description' => $t->description ?? '',
            'coin_cost' => (int) $t->coin_cost,
            'max_level' => (int) $t->max_level,
            'is_shop_item' => (bool) $t->is_shop_item,
            'effect_description' => $t->effect_description ?? '',
            'sort_order' => (int) $t->sort_order,
            'lv2_cost' => $tiers->firstWhere('level', 2)['cost'] ?? '',
            'lv3_cost' => $tiers->firstWhere('level', 3)['cost'] ?? '',
        ];
    })->values();
@endphp

<div x-data="adminContentPage()" class="space-y-5">
    <header class="px-banner amber flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="px-banner-kicker">Panel Pengelola Studio</span>
            <h1>Kelola Konten Studio</h1>
            <p>Tambah, edit, dan hapus Kategori Gudang, Ensiklopedia, Blueprint, Tool Shop, dan Lencana.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="pixel-btn px-btn sm">
            <svg aria-hidden="true"><use href="#back"/></svg>Dashboard
        </a>
    </header>

    @if($errors->any())
        <div class="px-card danger space-y-1" role="alert">
            <h2 class="px-font text-2xl text-[#7c2420]">Periksa kembali input berikut:</h2>
            <ul class="list-disc list-inside text-xs font-bold text-[#7c2420] space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tab Switcher (Ikon Pixel-Art sama dengan Navbar) --}}
    <div class="px-panel tight flex flex-wrap items-center gap-2">
        @foreach([
            ['id' => 'categories',   'label' => 'Kategori Gudang', 'sprite' => '📦', 'count' => $categories->count()],
            ['id' => 'materials',    'label' => 'Ensiklopedia',    'sprite' => '📰', 'count' => $materials->count()],
            ['id' => 'recipes',      'label' => 'Blueprint',       'symbol' => 'book',   'count' => $recipes->count()],
            ['id' => 'tools',        'label' => 'Tool Shop',       'sprite' => '✂️', 'count' => $tools->count()],
            ['id' => 'achievements', 'label' => 'Lencana',         'symbol' => 'trophy', 'count' => $achievements->count()],
        ] as $tab)
            <button type="button"
                    @click="switchTab('{{ $tab['id'] }}')"
                    :class="activeTab === '{{ $tab['id'] }}' ? 'green' : ''"
                    class="px-chip-btn">
                @isset($tab['symbol'])
                    <svg class="w-4 h-4 fill-current shrink-0" aria-hidden="true"><use href="#{{ $tab['symbol'] }}"/></svg>
                @else
                    <i class="sprite" data-icon="{{ $tab['sprite'] }}"></i>
                @endisset
                <span>{{ $tab['label'] }}</span>
                <span class="px-badge dark" style="font-size: 13px; padding: 1px 6px;">{{ $tab['count'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- ═══ TAB 1: KATEGORI GUDANG ═══ --}}
    <section x-show="activeTab === 'categories'" x-cloak class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="px-section-title">Kategori Gudang Pilah ({{ $categories->count() }})</span>
            <button type="button" @click="openCategoryModal()" class="pixel-btn honey px-btn sm">+ Tambah Kategori</button>
        </div>

        <div class="px-panel p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="px-table">
                    <thead>
                        <tr>
                            <th>Ikon</th>
                            <th>Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th>Urutan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $category)
                            <tr>
                                <td>
                                    <div class="px-icon-box sm sky">
                                        <i class="sprite" data-icon="{{ in_array($category->icon, $knownSprites, true) ? $category->icon : '📦' }}"></i>
                                    </div>
                                </td>
                                <td class="font-extrabold">{{ $category->name }}</td>
                                <td class="text-xs font-bold text-[#663c2d]">{{ $category->description ?: '-' }}</td>
                                <td><span class="px-badge amber">{{ $category->sort_order }}</span></td>
                                <td>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button"
                                                @click='openCategoryModal(@js($category))'
                                                class="px-chip-btn gold" style="font-size: 16px; padding: 4px 10px 5px;">Edit</button>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori {{ addslashes($category->name) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-chip-btn red" style="font-size: 16px; padding: 4px 10px 5px;">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center font-bold text-[#78513c]">Belum ada kategori.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ═══ TAB 2: ENSIKLOPEDIA (MATERIALS) ═══ --}}
    <section x-show="activeTab === 'materials'" x-cloak class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="px-section-title">Ensiklopedia Bahan ({{ $materials->count() }})</span>
            <button type="button" @click="openMaterialModal()" class="pixel-btn honey px-btn sm">+ Tambah Bahan</button>
        </div>

        <div class="px-panel p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="px-table">
                    <thead>
                        <tr>
                            <th>Ikon</th>
                            <th>Nama Bahan</th>
                            <th>Kategori</th>
                            <th>Tipe</th>
                            <th>Eco</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($materials as $material)
                            <tr>
                                <td>
                                    <div class="px-icon-box sm mint">
                                        <i class="sprite" data-icon="{{ in_array($material->icon, $knownSprites, true) ? $material->icon : '📦' }}"></i>
                                    </div>
                                </td>
                                <td>
                                    <div class="font-extrabold">{{ $material->name }}</div>
                                    <div class="text-[11px] font-bold text-[#78513c] max-w-xs truncate">{{ $material->description }}</div>
                                </td>
                                <td><span class="px-badge sky">{{ $material->category }}</span></td>
                                <td class="text-xs font-bold">{{ $material->type }}</td>
                                <td>
                                    <span class="px-badge mint">
                                        <i class="sprite" data-icon="🌱" style="width:1em;height:1em"></i>+{{ $material->eco_impact }}
                                    </span>
                                </td>
                                <td>
                                    <span class="px-badge {{ $material->is_active ? 'green' : 'gray' }}">
                                        {{ $material->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button"
                                                @click='openMaterialModal(@js($material))'
                                                class="px-chip-btn gold" style="font-size: 16px; padding: 4px 10px 5px;">Edit</button>
                                        <form method="POST" action="{{ route('admin.materials.destroy', $material) }}" onsubmit="return confirm('Hapus bahan {{ addslashes($material->name) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-chip-btn red" style="font-size: 16px; padding: 4px 10px 5px;">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-8 text-center font-bold text-[#78513c]">Belum ada bahan limbah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ═══ TAB 3: BLUEPRINT (RECIPES) ═══ --}}
    <section x-show="activeTab === 'recipes'" x-cloak class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="px-section-title">Blueprint &amp; Resep ({{ $recipes->count() }})</span>
            <button type="button" @click="openRecipeModal()" class="pixel-btn honey px-btn sm">+ Tambah Blueprint</button>
        </div>

        <div class="px-panel p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="px-table">
                    <thead>
                        <tr>
                            <th>Ikon</th>
                            <th>Nama Resep</th>
                            <th>Perkakas &amp; Bahan</th>
                            <th>Hadiah</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recipes as $idx => $recipe)
                            <tr>
                                <td>
                                    <div class="px-icon-box sm">
                                        <i class="sprite" data-icon="{{ in_array($recipe->output_icon, $knownSprites, true) ? $recipe->output_icon : '🪴' }}"></i>
                                    </div>
                                </td>
                                <td>
                                    <div class="font-extrabold">{{ $recipe->name }}</div>
                                    <div class="text-[11px] font-bold text-[#78513c] max-w-xs truncate">{{ $recipe->description }}</div>
                                </td>
                                <td class="text-xs font-bold">
                                    <div class="inline-flex items-center gap-1">
                                        <i class="sprite" data-icon="{{ in_array($recipe->tool?->icon, $knownSprites, true) ? $recipe->tool->icon : '🔨' }}" style="width:1.1em;height:1.1em"></i>
                                        <span>{{ $recipe->tool?->name ?: 'Bebas' }}</span>
                                    </div>
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @foreach($recipe->ingredients as $ing)
                                            <span class="px-badge amber" style="font-size: 13px;">
                                                <i class="sprite" data-icon="{{ in_array($ing->icon, $knownSprites, true) ? $ing->icon : '📦' }}" style="width:1em;height:1em"></i>
                                                {{ $ing->name }} ×{{ $ing->pivot->quantity }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-xs font-extrabold whitespace-nowrap">
                                    <span class="px-badge gold">
                                        <i class="sprite" data-icon="🪙" style="width:1em;height:1em"></i>{{ $recipe->coin_reward }}
                                    </span>
                                    <span class="px-badge mint">
                                        <i class="sprite" data-icon="🌱" style="width:1em;height:1em"></i>{{ $recipe->eco_points }}
                                    </span>
                                </td>
                                <td>
                                    @if($recipe->is_locked_by_default)
                                        <span class="px-badge plum">
                                            Terkunci · <i class="sprite" data-icon="🪙" style="width:1em;height:1em"></i>{{ $recipe->unlock_cost }}
                                        </span>
                                    @else
                                        <span class="px-badge green">Terbuka</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button"
                                                @click="openRecipeModal(recipesData[{{ $idx }}])"
                                                class="px-chip-btn gold" style="font-size: 16px; padding: 4px 10px 5px;">Edit</button>
                                        <form method="POST" action="{{ route('admin.recipes.destroy', $recipe) }}" onsubmit="return confirm('Hapus blueprint {{ addslashes($recipe->name) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-chip-btn red" style="font-size: 16px; padding: 4px 10px 5px;">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center font-bold text-[#78513c]">Belum ada blueprint.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ═══ TAB 4: TOOL SHOP (TOOLS) ═══ --}}
    <section x-show="activeTab === 'tools'" x-cloak class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="px-section-title">Perkakas Tool Shop ({{ $tools->count() }})</span>
            <button type="button" @click="openToolModal()" class="pixel-btn honey px-btn sm">+ Tambah Perkakas</button>
        </div>

        <div class="px-panel p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="px-table">
                    <thead>
                        <tr>
                            <th>Ikon</th>
                            <th>Nama Perkakas</th>
                            <th>Aksi</th>
                            <th>Max Lv</th>
                            <th>Biaya Dasar</th>
                            <th>Shop</th>
                            <th>Kelola</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tools as $idx => $tool)
                            <tr>
                                <td>
                                    <div class="px-icon-box sm slate">
                                        <i class="sprite" data-icon="{{ in_array($tool->icon, $knownSprites, true) ? $tool->icon : '🔨' }}"></i>
                                    </div>
                                </td>
                                <td>
                                    <div class="font-extrabold">{{ $tool->name }}</div>
                                    <div class="text-[11px] font-bold text-[#78513c] max-w-xs truncate">{{ $tool->description }}</div>
                                </td>
                                <td><span class="px-badge slate">{{ $tool->action_type }}</span></td>
                                <td><span class="px-badge amber">Lv {{ $tool->max_level }}</span></td>
                                <td>
                                    <span class="px-badge gold">
                                        <i class="sprite" data-icon="🪙" style="width:1em;height:1em"></i>{{ $tool->coin_cost }}
                                    </span>
                                </td>
                                <td>
                                    <span class="px-badge {{ $tool->is_shop_item ? 'green' : 'gray' }}">
                                        {{ $tool->is_shop_item ? 'Tampil' : 'Sembunyi' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button"
                                                @click="openToolModal(toolsData[{{ $idx }}])"
                                                class="px-chip-btn gold" style="font-size: 16px; padding: 4px 10px 5px;">Edit</button>
                                        <form method="POST" action="{{ route('admin.tools.destroy', $tool) }}" onsubmit="return confirm('Hapus perkakas {{ addslashes($tool->name) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-chip-btn red" style="font-size: 16px; padding: 4px 10px 5px;">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-8 text-center font-bold text-[#78513c]">Belum ada perkakas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ═══ TAB 5: LENCANA (ACHIEVEMENTS) ═══ --}}
    <section x-show="activeTab === 'achievements'" x-cloak class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="px-section-title">Daftar Lencana ({{ $achievements->count() }})</span>
            <button type="button" @click="openAchievementModal()" class="pixel-btn honey px-btn sm">+ Tambah Lencana</button>
        </div>

        <div class="px-panel p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="px-table">
                    <thead>
                        <tr>
                            <th>Ikon</th>
                            <th>Nama &amp; Kode</th>
                            <th>Kriteria</th>
                            <th>Target</th>
                            <th>Urutan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($achievements as $achievement)
                            <tr>
                                <td>
                                    <div class="px-icon-box sm plum">
                                        @if(in_array($achievement->icon, $knownSprites, true))
                                            <i class="sprite" data-icon="{{ $achievement->icon }}"></i>
                                        @else
                                            <svg class="w-6 h-6 fill-current" aria-hidden="true"><use href="#trophy"/></svg>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="font-extrabold">{{ $achievement->name }}</div>
                                    <div class="text-[11px] font-bold text-[#78513c]">{{ $achievement->code }}</div>
                                </td>
                                <td class="text-xs font-bold">
                                    <div><span class="px-badge sky">{{ $criteriaTypes[$achievement->criteria_type] ?? $achievement->criteria_type }}</span></div>
                                    <div class="text-[#663c2d] mt-1">{{ $achievement->criteria_label }}</div>
                                </td>
                                <td><span class="px-badge gold">{{ $achievement->target }}</span></td>
                                <td><span class="px-badge amber">{{ $achievement->sort_order }}</span></td>
                                <td>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button"
                                                @click='openAchievementModal(@js($achievement))'
                                                class="px-chip-btn gold" style="font-size: 16px; padding: 4px 10px 5px;">Edit</button>
                                        <form method="POST" action="{{ route('admin.achievements.destroy', $achievement) }}" onsubmit="return confirm('Hapus lencana {{ addslashes($achievement->name) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-chip-btn red" style="font-size: 16px; padding: 4px 10px 5px;">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center font-bold text-[#78513c]">Belum ada lencana.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ═══ MODAL: KATEGORI GUDANG ═══ --}}
    <div x-show="modal === 'category'" x-cloak @keydown.escape.window="modal = null" class="fixed inset-0 z-50 flex items-center justify-center px-modal-backdrop p-4">
        <div @click.away="modal = null" class="px-modal-card max-w-md w-full p-6 space-y-4 max-h-[92dvh] overflow-y-auto">
            <div class="flex items-center justify-between pb-2 border-b-2 border-dashed border-[#d99555]">
                <h3 class="px-font text-3xl text-[#42252a]" x-text="form.id ? 'Edit Kategori Gudang' : 'Tambah Kategori Gudang'"></h3>
                <button type="button" @click="modal = null" class="pixel-btn square px-btn sm" aria-label="Tutup">×</button>
            </div>
            <form method="POST" :action="form.id ? '/admin/categories/' + form.id : '{{ $routes['categoriesStore'] }}'" class="space-y-3">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block px-font text-xl mb-1">Nama Kategori</label>
                    <input type="text" name="name" x-model="form.name" required maxlength="80" class="px-input" placeholder="Contoh: Elektronik">
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Urutan</label>
                    <input type="number" name="sort_order" x-model="form.sort_order" min="0" max="999" class="px-input">
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Pilih Ikon Pixel</label>
                    <input type="hidden" name="icon" x-model="form.icon">
                    <div class="px-well grid grid-cols-5 gap-1.5">
                        <template x-for="sp in sprites" :key="sp">
                            <button type="button" @click="form.icon = sp"
                                    :class="form.icon === sp ? 'gold' : ''"
                                    class="px-chip-btn justify-center" style="padding: 5px;" :aria-label="sp">
                                <i class="sprite text-2xl" :data-icon="sp"></i>
                            </button>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Deskripsi</label>
                    <input type="text" name="description" x-model="form.description" maxlength="255" class="px-input" placeholder="Contoh: Kabel bekas, baterai">
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="pixel-btn px-btn sm">Batal</button>
                    <button type="submit" class="pixel-btn mint px-btn sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══ MODAL: ENSIKLOPEDIA (MATERIALS) ═══ --}}
    <div x-show="modal === 'material'" x-cloak @keydown.escape.window="modal = null" class="fixed inset-0 z-50 flex items-center justify-center px-modal-backdrop p-4">
        <div @click.away="modal = null" class="px-modal-card max-w-lg w-full p-6 space-y-4 max-h-[92dvh] overflow-y-auto">
            <div class="flex items-center justify-between pb-2 border-b-2 border-dashed border-[#d99555]">
                <h3 class="px-font text-3xl text-[#42252a]" x-text="form.id ? 'Edit Bahan Ensiklopedia' : 'Tambah Bahan Ensiklopedia'"></h3>
                <button type="button" @click="modal = null" class="pixel-btn square px-btn sm" aria-label="Tutup">×</button>
            </div>
            <form method="POST" :action="form.id ? '/admin/materials/' + form.id : '{{ $routes['materialsStore'] }}'" class="space-y-3">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block px-font text-xl mb-1">Nama Bahan</label>
                    <input type="text" name="name" x-model="form.name" required maxlength="100" class="px-input">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block px-font text-xl mb-1">Kategori</label>
                        <select name="category" x-model="form.category" required class="px-input">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block px-font text-xl mb-1">Tipe</label>
                        <input type="text" name="type" x-model="form.type" maxlength="50" class="px-input" placeholder="Anorganik">
                    </div>
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Eco-Impact</label>
                    <input type="number" name="eco_impact" x-model="form.eco_impact" min="1" max="1000" required class="px-input">
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Pilih Ikon Pixel</label>
                    <input type="hidden" name="icon" x-model="form.icon">
                    <div class="px-well grid grid-cols-5 sm:grid-cols-8 gap-1.5">
                        <template x-for="sp in sprites" :key="sp">
                            <button type="button" @click="form.icon = sp"
                                    :class="form.icon === sp ? 'gold' : ''"
                                    class="px-chip-btn justify-center" style="padding: 5px;" :aria-label="sp">
                                <i class="sprite text-2xl" :data-icon="sp"></i>
                            </button>
                        </template>
                    </div>
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Deskripsi</label>
                    <textarea name="description" x-model="form.description" rows="3" maxlength="1000" class="px-input"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 font-extrabold text-sm cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="w-4 h-4 accent-[#2b7a53]">
                    Aktif (tampil ke pemain)
                </label>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="pixel-btn px-btn sm">Batal</button>
                    <button type="submit" class="pixel-btn mint px-btn sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══ MODAL: BLUEPRINT (RECIPES) ═══ --}}
    <div x-show="modal === 'recipe'" x-cloak @keydown.escape.window="modal = null" class="fixed inset-0 z-50 flex items-center justify-center px-modal-backdrop p-4">
        <div @click.away="modal = null" class="px-modal-card max-w-2xl w-full p-6 space-y-4 max-h-[92dvh] overflow-y-auto">
            <div class="flex items-center justify-between pb-2 border-b-2 border-dashed border-[#d99555]">
                <h3 class="px-font text-3xl text-[#42252a]" x-text="form.id ? 'Edit Blueprint / Resep' : 'Tambah Blueprint / Resep'"></h3>
                <button type="button" @click="modal = null" class="pixel-btn square px-btn sm" aria-label="Tutup">×</button>
            </div>
            <form method="POST" :action="form.id ? '/admin/recipes/' + form.id : '{{ $routes['recipesStore'] }}'" class="space-y-3">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block px-font text-xl mb-1">Nama Resep / Produk</label>
                    <input type="text" name="name" x-model="form.name" required maxlength="120" class="px-input">
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Pilih Ikon Pixel</label>
                    <input type="hidden" name="output_icon" x-model="form.output_icon">
                    <div class="px-well grid grid-cols-5 sm:grid-cols-9 gap-1.5">
                        <template x-for="sp in sprites" :key="sp">
                            <button type="button" @click="form.output_icon = sp"
                                    :class="form.output_icon === sp ? 'gold' : ''"
                                    class="px-chip-btn justify-center" style="padding: 5px;" :aria-label="sp">
                                <i class="sprite text-2xl" :data-icon="sp"></i>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block px-font text-xl mb-1">Perkakas</label>
                        <select name="tool_id" x-model="form.tool_id" class="px-input">
                            <option value="">-- Tanpa Perkakas --</option>
                            @foreach($tools as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block px-font text-xl mb-1">Eco-Points</label>
                        <input type="number" name="eco_points" x-model="form.eco_points" min="1" max="10000" required class="px-input">
                    </div>
                    <div>
                        <label class="block px-font text-xl mb-1">Hadiah Koin</label>
                        <input type="number" name="coin_reward" x-model="form.coin_reward" min="1" max="100000" required class="px-input">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="block px-font text-xl mb-1">Tier</label>
                        <select name="tier" x-model="form.tier" class="px-input">
                            <option value="starter">Starter</option>
                            <option value="advanced">Advanced</option>
                        </select>
                    </div>
                    <div>
                        <label class="block px-font text-xl mb-1">Harga Buka (Koin)</label>
                        <input type="number" name="unlock_cost" x-model="form.unlock_cost" min="0" max="100000" class="px-input">
                    </div>
                    <label class="inline-flex items-center gap-2 font-extrabold text-sm pb-2 cursor-pointer">
                        <input type="checkbox" name="is_locked_by_default" value="1" x-model="form.is_locked_by_default" class="w-4 h-4 accent-[#2b7a53]">
                        Terkunci di Tool Shop
                    </label>
                </div>

                {{-- Bahan Resep --}}
                <div class="px-well space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="px-font text-xl text-[#42252a]">Komposisi Bahan</label>
                        <button type="button" @click="form.ingredients.push({ material_id: '', quantity: 1 })" class="px-chip-btn green" style="font-size: 15px; padding: 3px 9px;">+ Bahan</button>
                    </div>
                    <template x-for="(ing, i) in form.ingredients" :key="i">
                        <div class="flex items-center gap-2">
                            <select :name="'ingredients[' + i + '][material_id]'" x-model="ing.material_id" class="px-input flex-1">
                                <option value="">-- Pilih Bahan --</option>
                                @foreach($materials as $m)
                                    <option value="{{ $m->id }}">{{ $m->name }}</option>
                                @endforeach
                            </select>
                            <input type="number" :name="'ingredients[' + i + '][quantity]'" x-model="ing.quantity" min="1" max="20" class="px-input w-20 text-center">
                            <button type="button" @click="form.ingredients.splice(i, 1)" class="px-chip-btn red" style="font-size: 16px; padding: 5px 10px;" aria-label="Hapus bahan">×</button>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block px-font text-xl mb-1">Deskripsi</label>
                    <textarea name="description" x-model="form.description" rows="2" maxlength="1000" class="px-input"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block px-font text-xl mb-1">Estimasi Nilai Guna</label>
                        <input type="text" name="estimated_utility_value" x-model="form.estimated_utility_value" maxlength="255" class="px-input">
                    </div>
                    <div>
                        <label class="block px-font text-xl mb-1">Fakta Unik</label>
                        <input type="text" name="fun_fact" x-model="form.fun_fact" maxlength="1000" class="px-input">
                    </div>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="pixel-btn px-btn sm">Batal</button>
                    <button type="submit" class="pixel-btn mint px-btn sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══ MODAL: TOOL SHOP (TOOLS) ═══ --}}
    <div x-show="modal === 'tool'" x-cloak @keydown.escape.window="modal = null" class="fixed inset-0 z-50 flex items-center justify-center px-modal-backdrop p-4">
        <div @click.away="modal = null" class="px-modal-card max-w-lg w-full p-6 space-y-4 max-h-[92dvh] overflow-y-auto">
            <div class="flex items-center justify-between pb-2 border-b-2 border-dashed border-[#d99555]">
                <h3 class="px-font text-3xl text-[#42252a]" x-text="form.id ? 'Edit Perkakas' : 'Tambah Perkakas'"></h3>
                <button type="button" @click="modal = null" class="pixel-btn square px-btn sm" aria-label="Tutup">×</button>
            </div>
            <form method="POST" :action="form.id ? '/admin/tools/' + form.id : '{{ $routes['toolsStore'] }}'" class="space-y-3">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block px-font text-xl mb-1">Nama Perkakas</label>
                    <input type="text" name="name" x-model="form.name" required maxlength="100" class="px-input">
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Pilih Ikon Pixel</label>
                    <input type="hidden" name="icon" x-model="form.icon">
                    <div class="px-well grid grid-cols-5 sm:grid-cols-8 gap-1.5">
                        <template x-for="sp in sprites" :key="sp">
                            <button type="button" @click="form.icon = sp"
                                    :class="form.icon === sp ? 'gold' : ''"
                                    class="px-chip-btn justify-center" style="padding: 5px;" :aria-label="sp">
                                <i class="sprite text-2xl" :data-icon="sp"></i>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block px-font text-xl mb-1">Tipe Aksi</label>
                        <input type="text" name="action_type" x-model="form.action_type" required maxlength="50" class="px-input" placeholder="Potong / Rekat / Lukis">
                    </div>
                    <div>
                        <label class="block px-font text-xl mb-1">Urutan</label>
                        <input type="number" name="sort_order" x-model="form.sort_order" min="0" max="999" class="px-input">
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block px-font text-lg mb-1">Max Level</label>
                        <input type="number" name="max_level" x-model="form.max_level" min="1" max="5" required class="px-input">
                    </div>
                    <div>
                        <label class="block px-font text-lg mb-1">Biaya Dasar</label>
                        <input type="number" name="coin_cost" x-model="form.coin_cost" min="0" max="100000" class="px-input">
                    </div>
                    <div>
                        <label class="block px-font text-lg mb-1">Biaya Lv2</label>
                        <input type="number" name="lv2_cost" x-model="form.lv2_cost" min="0" max="100000" class="px-input">
                    </div>
                    <div>
                        <label class="block px-font text-lg mb-1">Biaya Lv3</label>
                        <input type="number" name="lv3_cost" x-model="form.lv3_cost" min="0" max="100000" class="px-input">
                    </div>
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Deskripsi</label>
                    <textarea name="description" x-model="form.description" rows="2" maxlength="1000" class="px-input"></textarea>
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Deskripsi Efek</label>
                    <input type="text" name="effect_description" x-model="form.effect_description" maxlength="1000" class="px-input">
                </div>
                <label class="inline-flex items-center gap-2 font-extrabold text-sm cursor-pointer">
                    <input type="checkbox" name="is_shop_item" value="1" x-model="form.is_shop_item" class="w-4 h-4 accent-[#2b7a53]">
                    Tampilkan di Tool Shop
                </label>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="pixel-btn px-btn sm">Batal</button>
                    <button type="submit" class="pixel-btn mint px-btn sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ═══ MODAL: LENCANA (ACHIEVEMENTS) ═══ --}}
    <div x-show="modal === 'achievement'" x-cloak @keydown.escape.window="modal = null" class="fixed inset-0 z-50 flex items-center justify-center px-modal-backdrop p-4">
        <div @click.away="modal = null" class="px-modal-card max-w-lg w-full p-6 space-y-4 max-h-[92dvh] overflow-y-auto">
            <div class="flex items-center justify-between pb-2 border-b-2 border-dashed border-[#d99555]">
                <h3 class="px-font text-3xl text-[#42252a]" x-text="form.id ? 'Edit Lencana' : 'Tambah Lencana'"></h3>
                <button type="button" @click="modal = null" class="pixel-btn square px-btn sm" aria-label="Tutup">×</button>
            </div>
            <form method="POST" :action="form.id ? '/admin/achievements/' + form.id : '{{ $routes['achievementsStore'] }}'" class="space-y-3">
                @csrf
                <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
                <div>
                    <label class="block px-font text-xl mb-1">Nama Lencana</label>
                    <input type="text" name="name" x-model="form.name" required maxlength="120" class="px-input">
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Pilih Ikon Pixel</label>
                    <input type="hidden" name="icon" x-model="form.icon">
                    <div class="px-well grid grid-cols-5 sm:grid-cols-8 gap-1.5">
                        <template x-for="sp in sprites" :key="sp">
                            <button type="button" @click="form.icon = sp"
                                    :class="form.icon === sp ? 'gold' : ''"
                                    class="px-chip-btn justify-center" style="padding: 5px;" :aria-label="sp">
                                <i class="sprite text-2xl" :data-icon="sp"></i>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block px-font text-xl mb-1">Kode (Opsional)</label>
                        <input type="text" name="code" x-model="form.code" maxlength="100" class="px-input" placeholder="auto-generate">
                    </div>
                    <div>
                        <label class="block px-font text-xl mb-1">Urutan</label>
                        <input type="number" name="sort_order" x-model="form.sort_order" min="0" max="999" class="px-input">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block px-font text-xl mb-1">Jenis Kriteria</label>
                        <select name="criteria_type" x-model="form.criteria_type" required class="px-input">
                            @foreach($criteriaTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block px-font text-xl mb-1">Target Angka</label>
                        <input type="number" name="target" x-model="form.target" min="1" max="1000000" required class="px-input">
                    </div>
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Label Kriteria</label>
                    <input type="text" name="criteria_label" x-model="form.criteria_label" required maxlength="255" class="px-input" placeholder="Contoh: Selesaikan 10 pesanan pelanggan">
                </div>
                <div>
                    <label class="block px-font text-xl mb-1">Petunjuk (Hint)</label>
                    <input type="text" name="hint" x-model="form.hint" required maxlength="255" class="px-input" placeholder="Contoh: Layani pelanggan di meja kerja">
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="pixel-btn px-btn sm">Batal</button>
                    <button type="submit" class="pixel-btn mint px-btn sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function adminContentPage() {
    const sprites = @js($knownSprites);
    const spriteOrDefault = (val, fallback) => sprites.includes(val) ? val : fallback;

    return {
        activeTab: @js($activeTab),
        sprites,
        modal: null,
        form: {},
        recipesData: @js($recipesJson),
        toolsData: @js($toolsJson),

        switchTab(tab) {
            this.activeTab = tab;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        },

        openCategoryModal(item = null) {
            this.form = item
                ? { id: item.id, name: item.name, icon: spriteOrDefault(item.icon, '📦'), description: item.description || '', sort_order: item.sort_order ?? 0 }
                : { id: null, name: '', icon: '📦', description: '', sort_order: 0 };
            this.modal = 'category';
        },

        openMaterialModal(item = null) {
            const firstCat = @js($categories->first()?->name ?? 'Plastik');
            this.form = item
                ? { id: item.id, name: item.name, category: item.category, type: item.type || 'Anorganik', icon: spriteOrDefault(item.icon, '📦'), eco_impact: item.eco_impact ?? 15, description: item.description || '', is_active: Boolean(item.is_active) }
                : { id: null, name: '', category: firstCat, type: 'Anorganik', icon: '🧴', eco_impact: 15, description: '', is_active: true };
            this.modal = 'material';
        },

        openRecipeModal(item = null) {
            this.form = item
                ? {
                    ...item,
                    output_icon: spriteOrDefault(item.output_icon, '🪴'),
                    ingredients: (item.ingredients && item.ingredients.length)
                        ? item.ingredients.map(i => ({ material_id: String(i.material_id), quantity: i.quantity }))
                        : [{ material_id: '', quantity: 1 }],
                }
                : {
                    id: null,
                    name: '',
                    tool_id: '',
                    output_icon: '🪴',
                    description: '',
                    estimated_utility_value: '',
                    fun_fact: '',
                    eco_points: 20,
                    coin_reward: 50,
                    is_locked_by_default: false,
                    unlock_cost: 0,
                    tier: 'starter',
                    ingredients: [{ material_id: '', quantity: 1 }],
                };
            this.modal = 'recipe';
        },

        openToolModal(item = null) {
            this.form = item
                ? { ...item, icon: spriteOrDefault(item.icon, '🔨') }
                : {
                    id: null,
                    name: '',
                    icon: '🔨',
                    action_type: 'Potong',
                    description: '',
                    coin_cost: 100,
                    max_level: 3,
                    is_shop_item: true,
                    effect_description: '',
                    sort_order: 0,
                    lv2_cost: 100,
                    lv3_cost: 200,
                };
            this.modal = 'tool';
        },

        openAchievementModal(item = null) {
            this.form = item
                ? { id: item.id, code: item.code || '', icon: spriteOrDefault(item.icon, '⬆️'), name: item.name, criteria_type: item.criteria_type, criteria_label: item.criteria_label, hint: item.hint, target: item.target ?? 1, sort_order: item.sort_order ?? 0 }
                : { id: null, code: '', icon: '⬆️', name: '', criteria_type: 'orders_completed', criteria_label: '', hint: '', target: 5, sort_order: 0 };
            this.modal = 'achievement';
        },
    };
}
</script>
@endsection
