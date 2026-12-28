@extends('layouts.app')
@section('title', 'Lobi Studio')

@section('content')
@php
    $u = auth()->user();
    $avatar = $u?->preferences['avatar'] ?? '🧑‍🌾';
@endphp
<div class="py-4 space-y-6">

    {{-- Banner Profil & Statistik Studio Pemain --}}
    <div class="bg-gradient-to-r from-[#f6b25b] via-[#eba044] to-[#dd8928] border-4 border-[#ffe5b4] rounded-[28px] p-6 shadow-[0_8px_0_#9c5b11] text-white flex flex-col md:flex-row items-center justify-between gap-5">
        <div class="flex items-center gap-4">
            <div class="w-20 h-20 rounded-full bg-[#fff8e7] border-4 border-white shadow-lg grid place-items-center text-4xl shrink-0">
                {{ $avatar }}
            </div>
            <div>
                <span class="bg-amber-950/30 text-amber-100 text-xs font-extrabold px-3 py-0.5 rounded-full">🌿 Kepala Studio Upcycle</span>
                <h1 class="font-display font-extrabold text-3xl drop-shadow-[0_2px_0_rgba(0,0,0,0.22)] mt-1">
                    Halo, {{ $u?->name ?? 'Eco-Crafter' }}!
                </h1>
                <p class="text-xs sm:text-sm font-bold text-amber-50">Siap menyulap limbah menjadi karya favorit warga hari ini?</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-center md:justify-end gap-3 shrink-0">
            <div class="bg-[#fff8e7] text-[#472b16] border-2 border-white rounded-2xl px-4 py-2 shadow text-center min-w-[95px] whitespace-nowrap">
                <span class="text-[10px] font-extrabold text-amber-800 uppercase block">Koin Studio</span>
                <span class="font-display font-extrabold text-xl">🪙 {{ $u?->coins ?? 0 }}</span>
            </div>
            <div class="bg-[#fff8e7] text-[#472b16] border-2 border-white rounded-2xl px-4 py-2 shadow text-center min-w-[95px] whitespace-nowrap">
                <span class="text-[10px] font-extrabold text-emerald-700 uppercase block">Eco-Impact</span>
                <span class="font-display font-extrabold text-xl text-emerald-700">🌱 {{ $u?->eco_points ?? 0 }}</span>
            </div>
            <a href="{{ route('tool-shop.index') }}" class="btn-tactile btn-cyan px-4 py-3 rounded-2xl font-display font-extrabold text-base inline-flex items-center gap-1.5 whitespace-nowrap">
                <span>🛒</span><span>Tool Shop</span>
            </a>
            <a href="{{ route('achievements.index') }}" class="btn-tactile btn-gold px-4 py-3 rounded-2xl font-display font-extrabold text-base inline-flex items-center gap-1.5 whitespace-nowrap">
                <span>🏆</span><span>Koleksi Lencana</span>
            </a>
            <a href="{{ route('game.workbench') }}" class="btn-tactile btn-green px-6 py-3 rounded-2xl font-display font-extrabold text-lg inline-flex items-center gap-2 whitespace-nowrap">
                <span>▶️</span><span>Mulai Bermain!</span>
            </a>
        </div>
    </div>

    {{-- 4 Pintu Stasiun Studio --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <a href="{{ route('game.workbench') }}" class="btn-tactile bg-[#fffdf5] rounded-[26px] p-6 border-3 border-emerald-400 shadow-[0_7px_0_#34d399] flex flex-col justify-between group">
            <div>
                <div class="w-16 h-16 rounded-2xl bg-emerald-100 border-2 border-emerald-300 grid place-items-center text-4xl mb-4 group-hover:scale-110 transition">🛠️</div>
                <span class="text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded-full">Gameplay Utama</span>
                <h3 class="font-display font-extrabold text-xl text-[#472b16] mt-2">Meja Studio & Pelanggan</h3>
                <p class="text-xs font-bold text-amber-950/65 mt-1 leading-relaxed">Layani pesanan dinamis warga, rakit bahan daur ulang, dan buka Upgrade Studio LV1–LV3!</p>
            </div>
            <span class="mt-5 inline-block font-display font-extrabold text-sm text-emerald-700">Buka Studio →</span>
        </a>

        <a href="{{ route('inventory.warehouse') }}" class="btn-tactile bg-[#fffdf5] rounded-[26px] p-6 border-3 border-sky-400 shadow-[0_7px_0_#38bdf8] flex flex-col justify-between group">
            <div>
                <div class="w-16 h-16 rounded-2xl bg-sky-100 border-2 border-sky-300 grid place-items-center text-4xl mb-4 group-hover:scale-110 transition">♻️</div>
                <span class="text-[10px] font-black uppercase tracking-wider bg-sky-100 text-sky-800 px-2.5 py-0.5 rounded-full">Trash Sorting</span>
                <h3 class="font-display font-extrabold text-xl text-[#472b16] mt-2">Gudang Pemilahan</h3>
                <p class="text-xs font-bold text-amber-950/65 mt-1 leading-relaxed">Sortir pasokan sampah plastik, kardus, kaleng, dan kain perca agar stok keranjang penuh.</p>
            </div>
            <span class="mt-5 inline-block font-display font-extrabold text-sm text-sky-700">Pilah Sampah →</span>
        </a>

        <a href="{{ route('materials.index') }}" class="btn-tactile bg-[#fffdf5] rounded-[26px] p-6 border-3 border-amber-400 shadow-[0_7px_0_#fbbf24] flex flex-col justify-between group">
            <div>
                <div class="w-16 h-16 rounded-2xl bg-amber-100 border-2 border-amber-300 grid place-items-center text-4xl mb-4 group-hover:scale-110 transition">📖</div>
                <span class="text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-900 px-2.5 py-0.5 rounded-full">Edukasi SDG 12</span>
                <h3 class="font-display font-extrabold text-xl text-[#472b16] mt-2">Katalog Bahan Limbah</h3>
                <p class="text-xs font-bold text-amber-950/65 mt-1 leading-relaxed">Pelajari fakta lingkungan, waktu urai limbah, dan nilai dampak ekologis tiap material.</p>
            </div>
            <span class="mt-5 inline-block font-display font-extrabold text-sm text-amber-700">Lihat Katalog →</span>
        </a>

        <a href="{{ route('profile.show') }}" class="btn-tactile bg-[#fffdf5] rounded-[26px] p-6 border-3 border-pink-400 shadow-[0_7px_0_#f472b6] flex flex-col justify-between group">
            <div>
                <div class="w-16 h-16 rounded-2xl bg-pink-100 border-2 border-pink-300 grid place-items-center text-4xl mb-4 group-hover:scale-110 transition">🎭</div>
                <span class="text-[10px] font-black uppercase tracking-wider bg-pink-100 text-pink-800 px-2.5 py-0.5 rounded-full">Kustomisasi</span>
                <h3 class="font-display font-extrabold text-xl text-[#472b16] mt-2">Profil & Pengaturan</h3>
                <p class="text-xs font-bold text-amber-950/65 mt-1 leading-relaxed">Pilih karakter avatar favoritmu serta sesuaikan pengaturan suara dan tampilan game.</p>
            </div>
            <span class="mt-5 inline-block font-display font-extrabold text-sm text-pink-700">Atur Profil →</span>
        </a>
    </div>

</div>
@endsection
