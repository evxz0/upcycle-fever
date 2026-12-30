@extends('layouts.app')
@section('title', 'Gudang & Pemilahan Sampah (Trash Sorting)')

@section('content')
<div x-data="warehouseSorting()" class="space-y-6">

    {{-- Header Gudang & Trash Sorting --}}
    <header class="px-banner">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <span class="px-banner-kicker">
                    <i class="sprite" data-icon="📦"></i>
                    <span>Fitur F-03: Trash Sorting &amp; Manajemen Inventaris</span>
                </span>
                <h1>Gudang Studio &amp; Pemilahan Sampah</h1>
                <p class="max-w-xl">
                    Pilah dan kelompokkan bahan sampah mentah ke dalam kategori yang tepat (Plastik, Kardus/Kertas, Kaleng, dan Kain Perca) agar persediaan studio teratur dan siap dirakit!
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('admin.content', ['tab' => 'categories']) }}" class="pixel-btn mint px-btn sm">
                        + Kelola Kategori
                    </a>
                @endif
                <button type="button" @click="showSortingModal = true" class="pixel-btn honey px-btn sm">
                    + Sortir Pasokan Baru
                </button>
                <a href="{{ route('game.workbench') }}" class="pixel-btn px-btn sm">
                    <i class="sprite" data-icon="🔨"></i>Ke Meja Kerja
                </a>
            </div>
        </div>
    </header>

    {{-- Notification Toast --}}
    <div x-show="toastMessage" x-cloak x-transition class="px-toast" :class="toastType">
        <span x-text="toastMessage"></span>
        <button type="button" @click="toastMessage = ''" class="text-2xl leading-none cursor-pointer">×</button>
    </div>

    {{-- Filter Tab Kategori Sampah --}}
    <div class="px-panel tight flex flex-wrap items-center gap-2">
        <button type="button"
                @click="activeCategory = 'Semua'"
                :class="activeCategory === 'Semua' ? 'green' : ''"
                class="px-chip-btn">
            Semua Kategori
        </button>

        <template x-for="(cat, idx) in categories" :key="cat.id">
            <button type="button"
                    @click="activeCategory = cat.name"
                    :class="activeCategory === cat.name ? categoryTheme(idx).chip : ''"
                    class="px-chip-btn">
                <i class="sprite" :data-icon="cat.icon" x-show="knownSprite(cat.icon)"></i>
                <span x-show="!knownSprite(cat.icon)" x-text="cat.icon"></span>
                <span x-text="cat.name"></span>
            </button>
        </template>
    </div>

    {{-- Kategori Terpisah Rak Gudang (Dinamis dari Admin) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
        <template x-for="(cat, idx) in categories" :key="cat.id">
            <section x-show="activeCategory === 'Semua' || activeCategory === cat.name" class="px-card flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2 pb-3 border-b-2 border-dashed border-[#d99555]">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="px-icon-box sm" :class="categoryTheme(idx).box">
                                <i class="sprite" :data-icon="cat.icon" x-show="knownSprite(cat.icon)"></i>
                                <span x-show="!knownSprite(cat.icon)" x-text="cat.icon"></span>
                            </div>
                            <div class="min-w-0">
                                <h3 class="px-font text-2xl leading-none" :style="`color:${categoryTheme(idx).title}`" x-text="cat.name"></h3>
                                <span class="text-[11px] font-bold text-[#663c2d]" x-text="cat.description || 'Bahan daur ulang'"></span>
                            </div>
                        </div>
                        <span class="px-badge shrink-0" :class="categoryTheme(idx).badge" x-text="categoryTotal(cat.name) + ' item'"></span>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="item in getCategoryItems(cat.name)" :key="item.id">
                            <div class="px-well flex items-center justify-between gap-2" :class="categoryTheme(idx).well">
                                <div class="flex items-center gap-2 min-w-0">
                                    <i class="sprite text-2xl" :data-icon="item.icon" x-show="knownSprite(item.icon)"></i>
                                    <span class="text-2xl" x-show="!knownSprite(item.icon)" x-text="item.icon"></span>
                                    <div class="min-w-0">
                                        <h4 class="font-extrabold text-xs text-[#42252a] leading-tight" x-text="item.name"></h4>
                                        <span class="text-[11px] font-bold text-[#1f6a47] inline-flex items-center gap-0.5">
                                            <i class="sprite" data-icon="🌱" style="width:1em;height:1em"></i>+<span x-text="item.eco_impact"></span> Eco
                                        </span>
                                    </div>
                                </div>
                                <span class="px-badge shrink-0" :class="item.quantity > 0 ? 'gold' : 'gray'" x-text="`x${item.quantity}`"></span>
                            </div>
                        </template>
                        <div x-show="getCategoryItems(cat.name).length === 0" class="px-well text-center text-xs font-bold text-[#78513c]">
                            Belum ada stok kategori ini.
                        </div>
                    </div>
                </div>
                <button type="button" @click="openSortModalForCategory(cat.name)" class="px-chip-btn w-full justify-center" :class="categoryTheme(idx).chip">
                    <span x-text="'+ Sortir ' + cat.name"></span>
                </button>
            </section>
        </template>
    </div>

    {{-- MODAL SORTIR DAN TAMBAH PASOKAN SAMPAH --}}
    <div x-show="showSortingModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-modal-backdrop p-4">
        <div @click.away="showSortingModal = false" class="px-modal-card max-w-lg w-full p-6 space-y-5">
            <div class="flex items-start justify-between gap-3 pb-3 border-b-2 border-dashed border-[#d99555]">
                <div>
                    <h3 class="px-font text-3xl text-[#42252a] leading-none">Pemilahan Sampah (Trash Sorting)</h3>
                    <p class="text-xs font-bold text-[#663c2d] mt-1">Pilih bahan sampah mentah dan kelompokkan ke tong kategori yang tepat.</p>
                </div>
                <button type="button" @click="showSortingModal = false" class="pixel-btn square px-btn sm" aria-label="Tutup">×</button>
            </div>

            <form @submit.prevent="submitSorting()" class="space-y-4">
                <div>
                    <label class="block px-font text-xl text-[#42252a] mb-1">Pilih Pasokan Sampah Mentah</label>
                    <select x-model="selectedMaterialId" required class="px-input">
                        <option value="">-- Pilih Sampah Mentah --</option>
                        <template x-for="m in allMaterials" :key="m.id">
                            <option :value="m.id" x-text="`${m.icon} ${m.name} (Katalog: ${m.category})`"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block px-font text-xl text-[#42252a] mb-1.5">Masukkan ke Tong Kategori</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <template x-for="(cat, idx) in categories" :key="cat.id">
                            <label class="px-chip-btn justify-center" :class="targetCategory === cat.name ? categoryTheme(idx).chip : ''">
                                <input type="radio" name="sortCat" :value="cat.name" x-model="targetCategory" class="sr-only">
                                <i class="sprite" :data-icon="cat.icon" x-show="knownSprite(cat.icon)"></i>
                                <span x-show="!knownSprite(cat.icon)" x-text="cat.icon"></span>
                                <span x-text="cat.name"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block px-font text-xl text-[#42252a] mb-1">Jumlah Pasokan</label>
                    <div class="flex items-center gap-3">
                        <input type="number" min="1" max="20" x-model.number="quantity" class="px-input w-28 text-center font-extrabold">
                        <span class="text-xs font-bold text-[#663c2d]">unit pasokan bahan</span>
                    </div>
                </div>

                <div class="pt-2 flex gap-3">
                    <button type="submit" :disabled="isSubmitting" class="pixel-btn mint px-btn flex-1">
                        <span x-show="!isSubmitting">Konfirmasi &amp; Simpan</span>
                        <span x-show="isSubmitting">Memproses...</span>
                    </button>
                    <button type="button" @click="showSortingModal = false" class="pixel-btn px-btn">Batal</button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
const WAREHOUSE_SPRITES = new Set(['🪙','🌱','✂️','🔫','🖌️','🔪','🧴','🧵','📦','🥫','🍾','⭕','📰','🛍️','🪴','✏️','💡','☕','🪔','👜','🗄️','🏺','⏳','🔨','⬆️']);

const WAREHOUSE_THEMES = [
    { chip: 'blue',  box: 'sky',   badge: 'sky',   well: 'sky',   title: '#174c75' },
    { chip: 'gold',  box: '',      badge: 'amber', well: 'amber', title: '#7a440d' },
    { chip: 'slate', box: 'slate', badge: 'slate', well: '',      title: '#36414b' },
    { chip: 'plum',  box: 'plum',  badge: 'plum',  well: '',      title: '#4e2273' },
    { chip: 'green', box: 'mint',  badge: 'mint',  well: 'mint',  title: '#1f542a' },
];

function warehouseSorting() {
    const initialCategories = @js($categories);
    return {
        activeCategory: 'Semua',
        showSortingModal: false,
        selectedMaterialId: '',
        targetCategory: initialCategories.length ? initialCategories[0].name : 'Plastik',
        quantity: 2,
        isSubmitting: false,
        toastMessage: '',
        toastType: 'info',
        categories: initialCategories,
        allMaterials: @js($allMaterials),
        inventoryItems: @js($inventory).map(item => ({
            id: item.material_id || item.id,
            name: item.material ? item.material.name : item.name,
            category: item.material ? item.material.category : item.category,
            icon: item.material ? item.material.icon : item.icon,
            eco_impact: item.material ? item.material.eco_impact : 10,
            quantity: item.quantity !== undefined ? item.quantity : 0
        })),

        categoryTheme(idx) {
            return WAREHOUSE_THEMES[idx % WAREHOUSE_THEMES.length];
        },

        knownSprite(icon) {
            return WAREHOUSE_SPRITES.has(icon);
        },

        getCategoryItems(categoryName) {
            return this.inventoryItems.filter(item => {
                if (categoryName === 'Plastik') return item.category === 'Plastik';
                if (categoryName === 'Kertas/Karton') return item.category === 'Kertas/Karton' || item.category === 'Kardus';
                if (categoryName === 'Logam') return item.category === 'Logam' || item.category === 'Kaleng';
                if (categoryName === 'Tekstil') return item.category === 'Tekstil' || item.category === 'Kain Perca';
                return item.category === categoryName;
            });
        },

        categoryTotal(categoryName) {
            return this.getCategoryItems(categoryName).reduce((sum, item) => sum + (item.quantity || 0), 0);
        },

        openSortModalForCategory(category) {
            this.targetCategory = category;
            this.showSortingModal = true;
        },

        showNotification(msg, type = 'info') {
            this.toastMessage = msg;
            this.toastType = type;
            setTimeout(() => {
                if (this.toastMessage === msg) this.toastMessage = '';
            }, 4000);
        },

        async submitSorting() {
            if (!this.selectedMaterialId) {
                this.showNotification('Silakan pilih bahan sampah mentah!', 'error');
                return;
            }

            this.isSubmitting = true;
            try {
                const res = await fetch('{{ route('inventory.sort') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({
                        material_id: this.selectedMaterialId,
                        category: this.targetCategory,
                        quantity: this.quantity
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    this.showNotification(data.message, 'success');

                    const existing = this.inventoryItems.find(i => i.id === data.material.id);
                    if (existing) {
                        existing.quantity += data.quantity;
                    } else {
                        this.inventoryItems.push({
                            id: data.material.id,
                            name: data.material.name,
                            category: data.material.category,
                            icon: data.material.icon,
                            eco_impact: data.material.eco_impact,
                            quantity: data.quantity
                        });
                    }

                    this.showSortingModal = false;
                    this.selectedMaterialId = '';
                } else {
                    this.showNotification(data.message || 'Gagal menyortir bahan sampah!', 'error');
                }
            } catch (e) {
                this.showNotification('Terjadi kendala jaringan saat menyortir.', 'error');
            } finally {
                this.isSubmitting = false;
            }
        }
    }
}
</script>
@endsection
