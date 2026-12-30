@extends('layouts.app')
@section('title', 'Profil Pemain')

@section('content')
<div class="max-w-2xl mx-auto space-y-5" x-data="profilePage()">

    {{-- Header Profil --}}
    <header class="px-banner">
        <div class="flex flex-wrap items-center gap-4">
            <div class="px-icon-box lg" x-text="selectedAvatar || '{{ $user->preferences['avatar'] ?? '🧑‍🌾' }}'"></div>
            <div class="min-w-0 flex-1">
                <span class="px-banner-kicker">
                    {{ $user->role === 'admin' ? 'Admin Studio' : 'Profil Pemain' }}
                </span>
                <h1 class="truncate">{{ $user->name }}</h1>
                <p class="text-xs font-bold opacity-90 truncate">{{ $user->email }}</p>
                <div class="flex flex-wrap gap-2 mt-2">
                    <span class="px-badge gold inline-flex items-center gap-1">
                        <i class="sprite" data-icon="🪙" style="width:1em;height:1em"></i>{{ $user->coins ?? 0 }} Koin
                    </span>
                    <span class="px-badge green inline-flex items-center gap-1">
                        <i class="sprite" data-icon="🌱" style="width:1em;height:1em"></i>{{ $user->eco_points ?? 0 }} Eco
                    </span>
                </div>
            </div>
        </div>
    </header>

    {{-- Tautan Riwayat Eco-Impact --}}
    <a href="{{ route('profile.impact') }}" class="px-card unlocked interactive flex items-center gap-4">
        <div class="px-icon-box mint"><i class="sprite" data-icon="🌱"></i></div>
        <div class="flex-1 min-w-0">
            <strong class="px-font text-2xl text-[#193b21] block leading-none">Riwayat Eco-Impact</strong>
            <span class="text-xs font-bold text-[#2b6b3a]">Lihat skor, bahan terolah, dan estimasi emisi tiap stage.</span>
        </div>
        <span aria-hidden="true" class="px-font text-3xl text-[#1f6a47]">›</span>
    </a>

    {{-- Flash Messages --}}
    @if($errors->any())
    <div class="px-card danger space-y-1 text-sm font-bold text-[#7c2420]" role="alert">
        @foreach($errors->all() as $error)
            <p>• {{ $error }}</p>
        @endforeach
    </div>
    @endif

    {{-- Form Update Profil --}}
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        {{-- Informasi Dasar --}}
        <section class="px-panel space-y-3">
            <h2 class="px-font text-2xl text-[#42252a] pb-2 border-b-2 border-dashed border-[#d99555]">Informasi Dasar</h2>
            <div>
                <label class="block px-font text-xl text-[#42252a] mb-1">Username / Nama Tampilan</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}"
                       class="px-input"
                       placeholder="Nama tampilan kamu" required minlength="2" maxlength="50">
            </div>
        </section>

        {{-- Pilih Avatar --}}
        <section class="px-panel space-y-3">
            <h2 class="px-font text-2xl text-[#42252a] pb-2 border-b-2 border-dashed border-[#d99555]">Avatar Karakter</h2>
            <input type="hidden" name="avatar" x-model="selectedAvatar">

            <div class="grid grid-cols-4 sm:grid-cols-8 gap-2">
                @foreach(['🧑‍🌾','👨','👩','🧒','👵','🧔','👧','🧑‍🏫','👦','🦸','🧑‍🔬','🧑‍🎨','🧑‍💻','🧑‍🚀','🌿','♻️'] as $emoji)
                <button type="button"
                    @click="selectedAvatar = '{{ $emoji }}'"
                    :class="selectedAvatar === '{{ $emoji }}' ? 'gold' : ''"
                    class="px-chip-btn justify-center text-2xl py-2 px-0">
                    {{ $emoji }}
                </button>
                @endforeach
            </div>
            <p class="text-xs font-extrabold text-[#663c2d]">Avatar dipilih: <span class="text-lg align-middle" x-text="selectedAvatar"></span></p>
        </section>

        {{-- Pengaturan Suara & Grafis --}}
        <section class="px-panel space-y-4">
            <h2 class="px-font text-2xl text-[#42252a] pb-2 border-b-2 border-dashed border-[#d99555]">Pengaturan Game</h2>

            <div class="px-well flex items-center justify-between gap-3">
                <div>
                    <p class="px-font text-xl text-[#42252a] leading-none">Efek Suara</p>
                    <p class="text-xs font-bold text-[#663c2d] mt-0.5">Aktifkan atau matikan efek suara game</p>
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer px-font text-lg">
                    <input type="checkbox" name="sound_enabled" value="1"
                           class="w-5 h-5 accent-[#2f8048] cursor-pointer"
                           {{ (($user->preferences['sound_enabled'] ?? true) ? 'checked' : '') }}>
                    <span>Aktif</span>
                </label>
            </div>

            <div>
                <label class="block px-font text-xl text-[#42252a] mb-1">Kualitas Grafis</label>
                <select name="graphic_quality" class="px-input">
                    <option value="low"    {{ ($user->preferences['graphic_quality'] ?? 'medium') === 'low'    ? 'selected' : '' }}>Rendah (Low) — Hemat Baterai</option>
                    <option value="medium" {{ ($user->preferences['graphic_quality'] ?? 'medium') === 'medium' ? 'selected' : '' }}>Sedang (Medium) — Rekomendasi</option>
                    <option value="high"   {{ ($user->preferences['graphic_quality'] ?? 'medium') === 'high'   ? 'selected' : '' }}>Tinggi (High) — Kualitas Penuh</option>
                </select>
            </div>
        </section>

        {{-- Ganti Password (Opsional) --}}
        <section class="px-panel space-y-3">
            <h2 class="px-font text-2xl text-[#42252a] pb-2 border-b-2 border-dashed border-[#d99555]">
                Ganti Password <span class="text-lg text-[#8a6042]">(opsional)</span>
            </h2>

            <div class="space-y-3">
                <div>
                    <label class="block px-font text-xl text-[#42252a] mb-1">Password Saat Ini</label>
                    <input type="password" name="current_password" class="px-input" placeholder="Kosongkan jika tidak ingin ubah password">
                </div>
                <div>
                    <label class="block px-font text-xl text-[#42252a] mb-1">Password Baru</label>
                    <input type="password" name="password" class="px-input" placeholder="Minimal 8 karakter">
                </div>
                <div>
                    <label class="block px-font text-xl text-[#42252a] mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="px-input" placeholder="Ulangi password baru">
                </div>
            </div>
        </section>

        {{-- Tombol Simpan --}}
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="pixel-btn mint px-btn flex-1">Simpan Perubahan</button>
            <a href="{{ route('game.lobby') }}" class="pixel-btn px-btn">Kembali</a>
        </div>
    </form>
</div>

<script>
function profilePage() {
    return {
        selectedAvatar: '{{ $user->preferences['avatar'] ?? '🧑‍🌾' }}',
    }
}
</script>
@endsection
