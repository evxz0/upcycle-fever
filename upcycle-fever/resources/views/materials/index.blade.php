@extends('layouts.app')
@section('title', 'Katalog Bahan Limbah')

@section('content')
<div x-data="{
    search: '{{ $search ?? '' }}',
    selectedCategory: '{{ $category ?? 'Semua' }}',
    materials: @js($materials),
    showCreateModal: false,
    newMaterial: {
        name: '',
        category: 'Plastik',
        type: 'Anorganik',
        description: '',
        icon: '🧴',
        eco_impact: 15
    },
    isSubmitting: false,
    message: '',
    sprites: new Set(['🪙','🌱','✂️','🔫','🖌️','🔪','🧴','🧵','📦','🥫','🍾','⭕','📰','🛍️','🪴','✏️','💡','☕','🪔','👜','🗄️','🏺','⏳','🔨','⬆️']),

    knownSprite(icon) {
        return this.sprites.has(icon);
    },

    badgeClass(cat) {
        if (cat === 'Plastik') return 'sky';
        if (cat === 'Kertas/Karton') return 'amber';
        if (cat === 'Logam') return 'slate';
        if (cat === 'Tekstil') return 'plum';
        if (cat === 'Kaca') return 'mint';
        return 'amber';
    },

    iconBoxClass(cat) {
        if (cat === 'Plastik') return 'sky';
        if (cat === 'Kertas/Karton') return '';
        if (cat === 'Logam') return 'slate';
        if (cat === 'Tekstil') return 'plum';
        if (cat === 'Kaca') return 'mint';
        return '';
    },

    get filteredMaterials() {
        return this.materials.filter(m => {
            const matchCategory = this.selectedCategory === 'Semua' || m.category === this.selectedCategory;
            const matchSearch = !this.search ||
                m.name.toLowerCase().includes(this.search.toLowerCase()) ||
                (m.description && m.description.toLowerCase().includes(this.search.toLowerCase())) ||
                m.category.toLowerCase().includes(this.search.toLowerCase());
            return matchCategory && matchSearch;
        });
    },

    async submitMaterial() {
        this.isSubmitting = true;
        try {
            const res = await fetch('{{ route('api.materials.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify(this.newMaterial)
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.materials.unshift(data.data);
                this.showCreateModal = false;
                this.message = 'Bahan limbah baru berhasil didaftarkan!';
                this.newMaterial = { name: '', category: 'Plastik', type: 'Anorganik', description: '', icon: '🧴', eco_impact: 15 };
                setTimeout(() => this.message = '', 4000);
            } else {
                alert(data.message || 'Gagal menyimpan bahan.');
            }
        } catch (e) {
            alert('Terjadi kesalahan jaringan.');
        } finally {
            this.isSubmitting = false;
        }
    }
}" class="space-y-6">

    {{-- Banner Header --}}
    <header class="px-banner">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <span class="px-banner-kicker">
                    <i class="sprite" data-icon="🌱"></i>
                    <span>SDG 12: Konsumsi &amp; Produksi Bertanggung Jawab</span>
                </span>
                <h1>Katalog Master Data Bahan Limbah</h1>
                <p class="max-w-2xl">
                    Eksplorasi ragam bahan sampah daur ulang, fakta dekomposisi lingkungan, serta nilai Eco-Impact untuk dijadikan produk bernilai tinggi di Meja Kerja.
                </p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                @if(auth()->check() && auth()->user()->isAdmin())
                    <button type="button" @click="showCreateModal = true" class="pixel-btn honey px-btn sm">
                        + Tambah Bahan
                    </button>
                    <a href="{{ route('admin.content', ['tab' => 'materials']) }}" class="pixel-btn mint px-btn sm">
                        Kelola Ensiklopedia
                    </a>
                @endif
                <a href="{{ route('game.workbench') }}" class="pixel-btn px-btn sm">
                    <i class="sprite" data-icon="🔨"></i>Buka Meja Kerja
                </a>
            </div>
        </div>
    </header>

    {{-- Notifikasi Sukses --}}
    <div x-show="message" x-cloak x-transition class="px-well mint text-sm font-extrabold text-[#193b21] flex items-center gap-2">
        <span>✓</span> <span x-text="message"></span>
    </div>

    {{-- Filter & Search Toolbar --}}
    <div class="px-panel tight flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2 w-full sm:w-auto">
            @foreach($categories as $cat)
                <button type="button"
                        @click="selectedCategory = '{{ $cat }}'"
                        :class="selectedCategory === '{{ $cat }}' ? 'green' : ''"
                        class="px-chip-btn">
                    {{ $cat }}
                </button>
            @endforeach
        </div>

        <div class="relative w-full sm:w-72">
            <input type="text"
                   x-model="search"
                   placeholder="Cari bahan sampah..."
                   class="px-input pl-9 pr-8">
            <span class="absolute left-3 top-2.5 text-sm opacity-70">🔍</span>
            <button type="button"
                    x-show="search"
                    @click="search = ''"
                    class="absolute right-2.5 top-1.5 text-xl px-font text-[#663c2d] hover:text-[#42252a]">
                ×
            </button>
        </div>
    </div>

    {{-- Grid Bahan Limbah --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <template x-for="item in filteredMaterials" :key="item.id">
            <article class="px-card interactive flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="px-icon-box" :class="iconBoxClass(item.category)">
                                <i class="sprite" :data-icon="item.icon" x-show="knownSprite(item.icon)"></i>
                                <span x-show="!knownSprite(item.icon)" x-text="item.icon || '📦'"></span>
                            </div>
                            <div class="min-w-0">
                                <h3 class="px-font text-2xl text-[#42252a] leading-tight break-words" x-text="item.name"></h3>
                                <span class="px-badge mt-1" :class="badgeClass(item.category)" x-text="item.category"></span>
                            </div>
                        </div>
                        <span class="px-badge green shrink-0 inline-flex items-center gap-1">
                            <i class="sprite" data-icon="🌱" style="width: 1em; height: 1em;"></i>
                            +<span x-text="item.eco_impact"></span> Eco
                        </span>
                    </div>

                    <div class="px-well">
                        <p class="text-xs font-bold text-[#5a3a2c] leading-relaxed" x-text="item.description || 'Tidak ada deskripsi.'"></p>
                    </div>
                </div>

                <div class="px-divider pt-3 flex items-center justify-between text-xs font-extrabold">
                    <span class="text-[#78513c]">
                        Tipe: <span class="text-[#42252a]" x-text="item.type"></span>
                    </span>
                    <a href="{{ route('game.workbench') }}" class="px-font text-lg text-[#1f6a47] hover:underline">
                        Bawa ke Meja Kerja ›
                    </a>
                </div>
            </article>
        </template>
    </div>

    {{-- Fallback jika hasil kosong --}}
    <div x-show="filteredMaterials.length === 0" x-cloak class="px-panel text-center py-10 space-y-2">
        <div class="text-4xl">🔍</div>
        <h3 class="px-font text-3xl text-[#42252a]">Bahan tidak ditemukan</h3>
        <p class="text-sm font-bold text-[#663c2d]">Coba kata kunci lain atau pilih kategori 'Semua'.</p>
    </div>

    {{-- Modal Tambah Bahan Limbah (Admin Only) --}}
    @if(auth()->check() && auth()->user()->isAdmin())
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-modal-backdrop p-4">
        <div @click.away="showCreateModal = false" class="px-modal-card max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between pb-2 px-divider border-t-0 border-b-2 border-dashed border-[#d99555]">
                <h3 class="px-font text-3xl text-[#42252a]">Tambah Data Sampah Baru</h3>
                <button type="button" @click="showCreateModal = false" class="pixel-btn square px-btn sm" aria-label="Tutup">×</button>
            </div>

            <form @submit.prevent="submitMaterial" class="space-y-3">
                <div>
                    <label class="block px-font text-xl text-[#42252a] mb-1">Nama Bahan Sampah</label>
                    <input type="text" x-model="newMaterial.name" required placeholder="Contoh: Sedotan Plastik Bekas" class="px-input">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block px-font text-xl text-[#42252a] mb-1">Kategori</label>
                        <select x-model="newMaterial.category" class="px-input">
                            @foreach(collect($categories)->reject(fn ($c) => $c === 'Semua') as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block px-font text-xl text-[#42252a] mb-1">Ikon (Emoji)</label>
                        <input type="text" x-model="newMaterial.icon" placeholder="🧴" maxlength="5" class="px-input text-center">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block px-font text-xl text-[#42252a] mb-1">Tipe Sampah</label>
                        <input type="text" x-model="newMaterial.type" placeholder="Anorganik" class="px-input">
                    </div>
                    <div>
                        <label class="block px-font text-xl text-[#42252a] mb-1">Poin Eco-Impact</label>
                        <input type="number" x-model.number="newMaterial.eco_impact" min="1" max="100" required class="px-input">
                    </div>
                </div>

                <div>
                    <label class="block px-font text-xl text-[#42252a] mb-1">Deskripsi Edukasi SDG 12</label>
                    <textarea x-model="newMaterial.description" rows="3" placeholder="Informasi dampak lingkungan dan potensi upcycle..." class="px-input"></textarea>
                </div>

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" @click="showCreateModal = false" class="pixel-btn px-btn sm">Batal</button>
                    <button type="submit" :disabled="isSubmitting" class="pixel-btn mint px-btn sm">
                        <span x-show="!isSubmitting">Simpan Bahan</span>
                        <span x-show="isSubmitting">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
