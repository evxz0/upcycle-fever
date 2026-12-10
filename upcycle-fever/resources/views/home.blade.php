@extends('layouts.app')
@section('title', 'Beranda — Eco-Crafting Studio')

@section('content')
<div class="py-4 sm:py-8 space-y-10">

    {{-- HERO GAME CARD BERTEMA STUDIO SDG 12 --}}
    <div class="relative rounded-[32px] bg-gradient-to-b from-[#1f9d8b] via-[#1b8078] to-[#135c5b] border-4 border-[#99f6e4] shadow-[0_10px_0_#0d4242,0_20px_40px_rgba(0,0,0,0.16)] p-6 sm:p-10 text-white overflow-hidden">
        {{-- Dekorasi Awan & Ikon Sirkular --}}
        <div class="absolute -top-8 -right-8 w-44 h-44 rounded-full bg-amber-300/20 blur-xl pointer-events-none"></div>
        <div class="absolute bottom-3 right-6 text-6xl opacity-20 pointer-events-none hidden md:block">♻️🪴🧴</div>

        <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7 space-y-4 text-center lg:text-left">
                <div class="inline-flex items-center gap-2 bg-[#fff8e7] text-[#472b16] px-4 py-1 rounded-full border-2 border-amber-300 shadow text-xs font-extrabold">
                    <span>🌍</span>
                    <span>Game Edukasi Simulasi • UN SDG 12 Target 12.5</span>
                </div>

                <h1 class="font-display font-extrabold text-4xl sm:text-6xl leading-[1.05] drop-shadow-[0_4px_0_rgba(0,0,0,0.28)]">
                    🌿 Upcycle Fever
                    <span class="block text-amber-300 text-2xl sm:text-3xl mt-1">Bengkel Kreasi Daur Ulang!</span>
                </h1>

                <p class="text-emerald-50 text-sm sm:text-base font-bold max-w-xl mx-auto lg:mx-0 leading-relaxed">
                    Kelola bengkel kerajinan ramah lingkungan! Pilah sampah plastik, kardus, kaleng, dan kain perca, lalu rakit pesanan warga sebelum kesabaran mereka habis!
                </p>

                <div class="pt-2 space-y-3">
                    {{-- Baris 1: Tombol Aksi Utama --}}
                    <div class="flex flex-wrap items-center gap-3 justify-center lg:justify-start">
                        @auth
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="btn-tactile btn-gold px-6 py-3 rounded-2xl font-display font-extrabold text-lg inline-flex items-center justify-center gap-2 whitespace-nowrap">
                                    <span>🛡️</span><span>Buka Dashboard Admin</span>
                                </a>
                            @else
                                <a href="{{ route('game.workbench') }}" class="btn-tactile btn-gold px-6 py-3 rounded-2xl font-display font-extrabold text-lg inline-flex items-center justify-center gap-2 whitespace-nowrap">
                                    <span>▶️</span><span>Mainkan Studio Sekarang!</span>
                                </a>
                                <a href="{{ route('game.lobby') }}" class="btn-tactile btn-cyan px-5 py-3 rounded-2xl font-display font-extrabold text-base inline-flex items-center justify-center gap-2 whitespace-nowrap">
                                    <span>🏠</span><span>Ke Lobi Studio</span>
                                </a>
                            @endif
                        @else
                            <a href="{{ route('guest.start') }}" class="btn-tactile btn-gold px-6 py-3 rounded-2xl font-display font-extrabold text-lg inline-flex items-center justify-center gap-2 whitespace-nowrap">
                                <span>🎮</span><span>Play as Guest</span>
                            </a>
                            <a href="{{ route('register') }}" class="btn-tactile btn-green px-6 py-3 rounded-2xl font-display font-extrabold text-lg inline-flex items-center justify-center gap-2 whitespace-nowrap">
                                <span>✨</span><span>Daftar & Main Penuh</span>
                            </a>
                        @endauth
                    </div>

                    {{-- Baris 2: Tautan Jelajah Sekunder --}}
                    <div class="flex flex-wrap items-center gap-2.5 justify-center lg:justify-start">
                        <a href="{{ route('leaderboard.index') }}" class="btn-tactile bg-white/15 hover:bg-white/25 text-white border-2 border-white/35 px-4 py-2 rounded-xl font-display font-extrabold text-sm inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <span>🏅</span><span>Papan Peringkat</span>
                        </a>
                        <a href="{{ route('blueprints.index') }}" class="btn-tactile bg-white/15 hover:bg-white/25 text-white border-2 border-white/35 px-4 py-2 rounded-xl font-display font-extrabold text-sm inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <span>📘</span><span>Galeri Blueprint</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Ilustrasi Mini Diorama Studio 2.5D --}}
            <div class="lg:col-span-5">
                <div class="bg-[#fff8e7] border-4 border-[#e5ae73] rounded-[28px] p-5 shadow-[0_8px_0_#8a5322] text-[#472b16] space-y-3">
                    <div class="flex items-center justify-between border-b-2 border-amber-200 pb-2">
                        <span class="font-display font-extrabold text-base text-emerald-800">🏡 Intip Meja Studiomu</span>
                        <span class="bg-amber-300 text-amber-950 text-xs font-extrabold px-2.5 py-0.5 rounded-full">⚡ Speed Bonus!</span>
                    </div>

                    <div class="bg-gradient-to-b from-sky-200 to-emerald-100 rounded-2xl p-4 border-2 border-amber-300 flex items-center justify-around">
                        <div class="text-center">
                            <div class="w-14 h-14 mx-auto rounded-full bg-white border-2 border-amber-400 grid place-items-center text-3xl shadow">👨‍🌾</div>
                            <span class="text-[11px] font-extrabold mt-1 block">Pelanggan</span>
                        </div>
                        <div class="text-2xl font-black text-emerald-700">➔</div>
                        <div class="bg-white rounded-2xl border-2 border-amber-400 px-3 py-2 text-center shadow">
                            <span class="text-3xl block">🪴</span>
                            <span class="text-[10px] font-extrabold text-emerald-700">Pot Gantung</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center text-xs font-extrabold">
                        <div class="bg-sky-100 border border-sky-300 rounded-xl p-2">🧴 Plastik</div>
                        <div class="bg-fuchsia-100 border border-fuchsia-300 rounded-xl p-2">🧵 Perca</div>
                        <div class="bg-amber-100 border border-amber-300 rounded-xl p-2">✂️ Rakit!</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3 PILAR GAMEPLAY SDG 12 --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="bg-[#fffdf5] rounded-3xl p-6 border-3 border-emerald-300 shadow-[0_6px_0_#6ee7b7]">
            <div class="w-14 h-14 rounded-2xl bg-emerald-100 border-2 border-emerald-300 grid place-items-center text-3xl mb-3">♻️</div>
            <h3 class="font-display font-extrabold text-xl text-[#472b16]">1. Pilah & Kelola Gudang</h3>
            <p class="text-sm font-semibold text-amber-950/70 mt-1">Kelompokkan botol PET, kardus, kaleng, dan kain perca ke keranjang kategori yang tepat.</p>
        </div>

        <div class="bg-[#fffdf5] rounded-3xl p-6 border-3 border-amber-300 shadow-[0_6px_0_#fcd34d]">
            <div class="w-14 h-14 rounded-2xl bg-amber-100 border-2 border-amber-300 grid place-items-center text-3xl mb-3">🛠️</div>
            <h3 class="font-display font-extrabold text-xl text-[#472b16]">2. Rakit & Upgrade Studio</h3>
            <p class="text-sm font-semibold text-amber-950/70 mt-1">Padukan bahan limbah dengan perkakas yang pas, sajikan cepat, dan tingkatkan level studiomu!</p>
        </div>

        <div class="bg-[#fffdf5] rounded-3xl p-6 border-3 border-sky-300 shadow-[0_6px_0_#7dd3fc]">
            <div class="w-14 h-14 rounded-2xl bg-sky-100 border-2 border-sky-300 grid place-items-center text-3xl mb-3">🌍</div>
            <h3 class="font-display font-extrabold text-xl text-[#472b16]">3. Aksi Nyata SDG 12.5</h3>
            <p class="text-sm font-semibold text-amber-950/70 mt-1">Pelajari dampak pengurangan limbah dan ekonomi sirkular lewat setiap produk yang kamu ciptakan.</p>
        </div>
    </div>

</div>
@endsection
