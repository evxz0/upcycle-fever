<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Eco-Crafting Studio'){{ request()->routeIs('home') ? '' : ' — Upcycle Fever' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <script>
        if (window.tailwind) {
            tailwind.config = {
                darkMode: 'class',
                theme: {
                    extend: {
                        fontFamily: {
                            display: ['"Baloo 2"', 'cursive', 'sans-serif'],
                            body: ['"Nunito"', 'sans-serif'],
                        }
                    }
                }
            };
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        :root {
            --eco-teal: #1d8a8a;
            --eco-teal-dk: #126164;
            --eco-mint: #e8f8f0;
            --eco-cream: #fff8e7;
            --eco-paper: #fffdf5;
            --eco-wood-lt: #e5ae73;
            --eco-wood: #c78546;
            --eco-wood-dk: #8a5322;
            --eco-bark: #472b16;
            --eco-green: #38c169;
            --eco-green-dk: #218846;
            --eco-gold: #ffd03b;
            --eco-gold-dk: #d69300;
            --eco-orange: #ff9429;
            --eco-orange-dk: #cc6506;
            --eco-sky: #34b6e4;
            --eco-sky-dk: #1786b3;
            --f-display: 'Baloo 2', 'Trebuchet MS', system-ui, sans-serif;
            --f-body: 'Nunito', system-ui, sans-serif;
            color-scheme: light;
        }

        [x-cloak] { display: none !important; }

        body {
            font-family: var(--f-body);
            color: var(--eco-bark);
        }

        .font-display {
            font-family: var(--f-display);
        }

        /* Tactile 3D Casual Game Buttons */
        .btn-tactile {
            transition: transform 0.12s cubic-bezier(.34,1.56,.64,1), filter 0.15s ease;
            user-select: none;
        }
        .btn-tactile:hover:not(:disabled) {
            transform: translateY(-2px);
            filter: brightness(1.04);
        }
        .btn-tactile:active:not(:disabled) {
            transform: translateY(2px);
        }

        .btn-gold {
            background: linear-gradient(180deg, #ffe26a 0%, #ffc425 100%);
            color: #5a3408;
            border: 2px solid #fff3b8;
            box-shadow: 0 4px 0 #c98200, 0 6px 12px rgba(0,0,0,0.18);
        }
        .btn-green {
            background: linear-gradient(180deg, #52da81 0%, #2ca957 100%);
            color: #ffffff;
            border: 2px solid #a8f5c2;
            box-shadow: 0 4px 0 #1b7239, 0 6px 12px rgba(0,0,0,0.18);
            text-shadow: 0 1px 2px rgba(0,0,0,0.25);
        }
        .btn-orange {
            background: linear-gradient(180deg, #ffab4a 0%, #f07818 100%);
            color: #ffffff;
            border: 2px solid #ffd49e;
            box-shadow: 0 4px 0 #b54e00, 0 6px 12px rgba(0,0,0,0.18);
            text-shadow: 0 1px 2px rgba(0,0,0,0.25);
        }
        .btn-cyan {
            background: linear-gradient(180deg, #50d2ff 0%, #1ba0d8 100%);
            color: #ffffff;
            border: 2px solid #b4ecff;
            box-shadow: 0 4px 0 #0e6b96, 0 6px 12px rgba(0,0,0,0.18);
            text-shadow: 0 1px 2px rgba(0,0,0,0.25);
        }

        .bg-portal-pattern {
            background-color: #eefaf4;
            background-image:
                radial-gradient(circle at 18% 20%, rgba(56, 193, 105, 0.10) 0 8px, transparent 9px),
                radial-gradient(circle at 78% 65%, rgba(255, 208, 59, 0.14) 0 10px, transparent 11px),
                linear-gradient(180deg, #e4f8f0 0%, #fef9e7 100%);
            background-size: 64px 64px, 80px 80px, 100% 100%;
        }
    </style>
    @php
        $isFullGame = request()->routeIs('home', 'login', 'register', 'game.lobby', 'game.workbench', 'game.trial');
    @endphp
    @if($isFullGame)
        <link rel="preload" href="{{ asset('title/jersey-10.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="stylesheet" href="{{ asset('title/screen.css') }}">
    @endif
    @stack('styles')
</head>
<body class="{{ $isFullGame ? 'h-dvh w-screen overflow-hidden m-0 p-0 select-none' : 'bg-portal-pattern min-h-screen' }}">

    @unless($isFullGame)
        <nav x-data="{ mobileMenuOpen: false }" class="sticky top-0 z-40 bg-gradient-to-r from-[#17796f] via-[#1f937e] to-[#26a678] text-white px-4 sm:px-6 py-2.5 shadow-[0_4px_0_#0f544d,0_8px_20px_rgba(0,0,0,0.12)] border-b-2 border-[#6ee7b7]/40">
            <div class="max-w-7xl mx-auto flex items-center justify-between gap-2 xl:gap-3">
                <div class="flex items-center gap-2 xl:gap-3 min-w-0 flex-1">
                    <a href="{{ route('home') }}" class="font-display font-extrabold text-lg xl:text-xl tracking-wide flex items-center gap-2 whitespace-nowrap shrink-0 drop-shadow-[0_2px_0_rgba(0,0,0,0.25)] hover:scale-[1.02] transition">
                        <span class="w-8 h-8 xl:w-9 xl:h-9 rounded-xl bg-amber-300 border-2 border-white shadow-[0_3px_0_#b57400] grid place-items-center text-lg xl:text-xl shrink-0">🌿</span>
                        <span>Upcycle Fever</span>
                        <span class="hidden 2xl:inline-block text-[10px] font-body font-extrabold uppercase tracking-wider bg-emerald-950/40 text-amber-200 border border-amber-300/40 px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">SDG 12</span>
                    </a>

                    <div class="hidden lg:flex items-center gap-1 text-xs font-bold min-w-0 overflow-x-auto py-0.5">
                        <a href="{{ route('game.workbench') }}" class="px-2.5 py-1.5 rounded-full transition inline-flex items-center gap-1 whitespace-nowrap shrink-0 {{ request()->routeIs('game.workbench') ? 'bg-white text-emerald-900 shadow-[0_3px_0_rgba(0,0,0,0.18)]' : 'bg-white/15 hover:bg-white/25 text-white' }}">
                            <span>🛠️</span><span>Main Studio</span>
                        </a>
                        <a href="{{ route('inventory.warehouse') }}" class="px-2.5 py-1.5 rounded-full transition inline-flex items-center gap-1 whitespace-nowrap shrink-0 {{ request()->routeIs('inventory.warehouse') ? 'bg-white text-emerald-900 shadow-[0_3px_0_rgba(0,0,0,0.18)]' : 'bg-white/15 hover:bg-white/25 text-white' }}">
                            <span>♻️</span><span>Gudang Pilah</span>
                        </a>
                        <a href="{{ route('materials.index') }}" class="px-2.5 py-1.5 rounded-full transition inline-flex items-center gap-1 whitespace-nowrap shrink-0 {{ request()->routeIs('materials.*') ? 'bg-white text-emerald-900 shadow-[0_3px_0_rgba(0,0,0,0.18)]' : 'bg-white/15 hover:bg-white/25 text-white' }}">
                            <span>📖</span><span>Ensiklopedia</span>
                        </a>
                        <a href="{{ route('blueprints.index') }}" class="px-2.5 py-1.5 rounded-full transition inline-flex items-center gap-1 whitespace-nowrap shrink-0 {{ request()->routeIs('blueprints.*') ? 'bg-white text-emerald-900 shadow-[0_3px_0_rgba(0,0,0,0.18)]' : 'bg-white/15 hover:bg-white/25 text-white' }}">
                            <span>📘</span><span>Blueprint</span>
                        </a>
                        <a href="{{ route('tool-shop.index') }}" class="px-2.5 py-1.5 rounded-full transition inline-flex items-center gap-1 whitespace-nowrap shrink-0 {{ request()->routeIs('tool-shop.*') ? 'bg-white text-emerald-900 shadow-[0_3px_0_rgba(0,0,0,0.18)]' : 'bg-white/15 hover:bg-white/25 text-white' }}">
                            <span>🛒</span><span>Tool Shop</span>
                        </a>
                        <a href="{{ route('leaderboard.index') }}" class="px-2.5 py-1.5 rounded-full transition inline-flex items-center gap-1 whitespace-nowrap shrink-0 {{ request()->routeIs('leaderboard.*') ? 'bg-white text-emerald-900 shadow-[0_3px_0_rgba(0,0,0,0.18)]' : 'bg-white/15 hover:bg-white/25 text-white' }}">
                            <span>🏅</span><span>Peringkat</span>
                        </a>
                        @auth
                            <a href="{{ route('achievements.index') }}" class="px-2.5 py-1.5 rounded-full transition inline-flex items-center gap-1 whitespace-nowrap shrink-0 {{ request()->routeIs('achievements.*') ? 'bg-white text-emerald-900 shadow-[0_3px_0_rgba(0,0,0,0.18)]' : 'bg-white/15 hover:bg-white/25 text-white' }}">
                                <span>🏆</span><span>Lencana</span>
                            </a>
                        @endauth
                    </div>
                </div>

                <div class="flex items-center gap-1.5 xl:gap-2 text-xs font-bold shrink-0">
                    @auth
                        @if(!auth()->user()->isAdmin())
                            <div class="hidden xl:flex items-center gap-2 bg-[#fff8e7] text-[#472b16] px-3 py-1 rounded-full border-2 border-amber-300 shadow-[0_3px_0_rgba(0,0,0,0.18)] text-xs font-extrabold whitespace-nowrap shrink-0">
                                <span data-navbar-coins>🪙 {{ auth()->user()->coins ?? 0 }}</span>
                                <span class="text-amber-400">•</span>
                                <span class="text-emerald-700">🌱 {{ auth()->user()->eco_points ?? 0 }}</span>
                            </div>
                        @endif

                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="btn-tactile btn-gold px-3.5 py-1.5 rounded-full text-xs font-extrabold whitespace-nowrap shrink-0">
                                🛡️ Admin
                            </a>
                        @else
                            <a href="{{ route('game.lobby') }}" class="hidden sm:inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-xs font-extrabold whitespace-nowrap shrink-0">
                                <span>🏠</span><span>Lobi</span>
                            </a>
                            <a href="{{ route('profile.show') }}" class="w-8 h-8 rounded-full bg-[#fff8e7] border-2 border-amber-300 shadow-[0_2px_0_rgba(0,0,0,0.2)] grid place-items-center text-base hover:scale-105 transition shrink-0" title="Profil {{ auth()->user()->name }}">
                                {{ auth()->user()->preferences['avatar'] ?? '🧑‍🌾' }}
                            </a>
                        @endif

                        <form method="POST" action="{{ route('logout') }}" class="inline shrink-0">
                            @csrf
                            <button type="submit" class="bg-emerald-950/40 hover:bg-emerald-950/60 border border-white/20 px-3 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-xs font-extrabold transition whitespace-nowrap shrink-0">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="btn-tactile btn-gold px-4 py-1.5 rounded-full text-xs font-extrabold whitespace-nowrap shrink-0">
                            ✨ Daftar Gratis
                        </a>
                    @endauth

                    {{-- Tombol Menu Mobile/Tablet --}}
                    <button type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            class="lg:hidden w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 grid place-items-center text-base shrink-0"
                            aria-label="Buka menu navigasi">
                        <span x-show="!mobileMenuOpen">☰</span>
                        <span x-show="mobileMenuOpen" x-cloak>✕</span>
                    </button>
                </div>
            </div>

            {{-- Dropdown Menu Mobile/Tablet (< lg) --}}
            <div x-show="mobileMenuOpen" x-cloak class="lg:hidden max-w-7xl mx-auto pt-3 pb-1 mt-2.5 border-t border-white/20 flex flex-wrap gap-2 text-xs font-bold">
                <a href="{{ route('game.workbench') }}" class="px-3 py-1.5 rounded-full whitespace-nowrap {{ request()->routeIs('game.workbench') ? 'bg-white text-emerald-900' : 'bg-white/15 text-white' }}">🛠️ Main Studio</a>
                <a href="{{ route('inventory.warehouse') }}" class="px-3 py-1.5 rounded-full whitespace-nowrap {{ request()->routeIs('inventory.warehouse') ? 'bg-white text-emerald-900' : 'bg-white/15 text-white' }}">♻️ Gudang Pilah</a>
                <a href="{{ route('materials.index') }}" class="px-3 py-1.5 rounded-full whitespace-nowrap {{ request()->routeIs('materials.*') ? 'bg-white text-emerald-900' : 'bg-white/15 text-white' }}">📖 Ensiklopedia</a>
                <a href="{{ route('blueprints.index') }}" class="px-3 py-1.5 rounded-full whitespace-nowrap {{ request()->routeIs('blueprints.*') ? 'bg-white text-emerald-900' : 'bg-white/15 text-white' }}">📘 Blueprint</a>
                <a href="{{ route('tool-shop.index') }}" class="px-3 py-1.5 rounded-full whitespace-nowrap {{ request()->routeIs('tool-shop.*') ? 'bg-white text-emerald-900' : 'bg-white/15 text-white' }}">🛒 Tool Shop</a>
                <a href="{{ route('leaderboard.index') }}" class="px-3 py-1.5 rounded-full whitespace-nowrap {{ request()->routeIs('leaderboard.*') ? 'bg-white text-emerald-900' : 'bg-white/15 text-white' }}">🏅 Peringkat</a>
                @auth
                    <a href="{{ route('achievements.index') }}" class="px-3 py-1.5 rounded-full whitespace-nowrap {{ request()->routeIs('achievements.*') ? 'bg-white text-emerald-900' : 'bg-white/15 text-white' }}">🏆 Lencana</a>
                    <a href="{{ route('game.lobby') }}" class="sm:hidden px-3 py-1.5 rounded-full whitespace-nowrap {{ request()->routeIs('game.lobby') ? 'bg-white text-emerald-900' : 'bg-white/15 text-white' }}">🏠 Lobi</a>
                @endauth
            </div>
        </nav>
    @endunless

    <main class="{{ $isFullGame ? 'h-full w-full overflow-hidden' : 'max-w-6xl mx-auto px-4 py-6 sm:py-8' }}">
        @if(!$isFullGame && session('success'))
            <div class="mb-4 bg-emerald-100 border-2 border-emerald-400 text-emerald-900 font-bold px-4 py-2.5 rounded-2xl shadow-sm">
                ✅ {{ session('success') }}
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
