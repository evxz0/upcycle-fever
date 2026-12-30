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
                            display: ['"Jersey 10"', '"Baloo 2"', 'monospace'],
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
            --eco-bark: #42252a;
            --eco-green: #38c169;
            --eco-green-dk: #218846;
            --eco-gold: #ffd03b;
            --eco-gold-dk: #d69300;
            --eco-orange: #ff9429;
            --eco-orange-dk: #cc6506;
            --eco-sky: #34b6e4;
            --eco-sky-dk: #1786b3;
            --f-display: 'Jersey 10', monospace;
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
            font-weight: 400;
        }

        /* Tactile pixel buttons kept compatible for existing partials */
        .btn-tactile {
            transition: transform 90ms steps(2), filter 90ms;
            user-select: none;
        }
        .btn-tactile:hover:not(:disabled) {
            transform: translateY(-2px);
            filter: brightness(1.05);
        }
        .btn-tactile:active:not(:disabled) {
            transform: translateY(2px);
        }
        .btn-gold {
            background: #ffcf42;
            color: #42252a;
            border: 3px solid #42252a;
            box-shadow: inset 0 3px #fff5a8, inset 0 -3px #d58718, 0 3px #42252a66;
        }
        .btn-green {
            background: #77cc55;
            color: #193b21;
            border: 3px solid #2b4a26;
            box-shadow: inset 0 3px #cbf58c, inset 0 -3px #3e8a38, 0 3px #2b151b88;
        }
    </style>

    @php
        $isFullGame = request()->routeIs('home', 'login', 'register', 'game.lobby', 'game.workbench', 'game.trial');
    @endphp
    <link rel="preload" href="{{ asset('title/jersey-10.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('title/screen.css') }}">
    @unless($isFullGame)
        <link rel="stylesheet" href="{{ asset('title/pages.css') }}">
    @endunless
    @stack('styles')
</head>
<body class="{{ $isFullGame ? 'h-dvh w-screen overflow-hidden m-0 p-0 select-none' : 'pixel-page-body' }}">

    @unless($isFullGame)
        @include('partials.title-icon')
        <nav x-data="{ mobileMenuOpen: false }" class="px-navbar">
            <div class="px-navbar-inner">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <a href="{{ route('home') }}" class="px-brand">
                        <span class="px-brand-badge"><i class="sprite" data-icon="🌱"></i></span>
                        <span>Upcycle Fever</span>
                    </a>

                    <div class="px-nav-links">
                        <a href="{{ route('game.workbench') }}" class="px-nav-link {{ request()->routeIs('game.workbench') ? 'active' : '' }}">
                            <i class="sprite" data-icon="🔨"></i><span>Studio</span>
                        </a>
                        <a href="{{ route('inventory.warehouse') }}" class="px-nav-link {{ request()->routeIs('inventory.warehouse') ? 'active' : '' }}">
                            <i class="sprite" data-icon="📦"></i><span>Gudang</span>
                        </a>
                        <a href="{{ route('materials.index') }}" class="px-nav-link {{ request()->routeIs('materials.*') ? 'active' : '' }}">
                            <i class="sprite" data-icon="📰"></i><span>Ensiklopedia</span>
                        </a>
                        <a href="{{ route('blueprints.index') }}" class="px-nav-link {{ request()->routeIs('blueprints.*') ? 'active' : '' }}">
                            <svg class="w-4 h-4 fill-current shrink-0" aria-hidden="true"><use href="#book"/></svg><span>Blueprint</span>
                        </a>
                        <a href="{{ route('tool-shop.index') }}" class="px-nav-link {{ request()->routeIs('tool-shop.*') ? 'active' : '' }}">
                            <i class="sprite" data-icon="✂️"></i><span>Tool Shop</span>
                        </a>
                        <a href="{{ route('leaderboard.index') }}" class="px-nav-link {{ request()->routeIs('leaderboard.*') ? 'active' : '' }}">
                            <svg class="w-4 h-4 fill-current shrink-0" aria-hidden="true"><use href="#trophy"/></svg><span>Peringkat</span>
                        </a>
                        @auth
                            <a href="{{ route('achievements.index') }}" class="px-nav-link {{ request()->routeIs('achievements.*') ? 'active' : '' }}">
                                <i class="sprite" data-icon="⬆️"></i><span>Lencana</span>
                            </a>
                        @endauth
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @auth
                        @if(!auth()->user()->isAdmin())
                            <div class="hidden xl:inline-flex px-nav-wallet">
                                <span data-navbar-coins class="inline-flex items-center gap-1"><i class="sprite" data-icon="🪙"></i>{{ auth()->user()->coins ?? 0 }}</span>
                                <span class="opacity-45">•</span>
                                <span class="inline-flex items-center gap-1 text-[#b8f77d]"><i class="sprite" data-icon="🌱"></i>{{ auth()->user()->eco_points ?? 0 }}</span>
                            </div>
                        @endif

                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="pixel-btn honey px-btn sm">
                                <svg aria-hidden="true"><use href="#user"/></svg>Admin
                            </a>
                        @else
                            <a href="{{ route('game.lobby') }}" class="hidden sm:inline-flex px-nav-link {{ request()->routeIs('game.lobby') ? 'active' : '' }}">
                                <span>Lobi</span>
                            </a>
                            <a href="{{ route('profile.show') }}" class="px-nav-avatar" title="Profil {{ auth()->user()->name }}">
                                {{ auth()->user()->preferences['avatar'] ?? '🧑‍🌾' }}
                            </a>
                        @endif

                        <form method="POST" action="{{ route('logout') }}" class="inline shrink-0">
                            @csrf
                            <button type="submit" class="pixel-btn px-btn sm">Keluar</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="pixel-btn px-btn sm">
                            <svg aria-hidden="true"><use href="#user"/></svg>Masuk
                        </a>
                        <a href="{{ route('register') }}" class="pixel-btn honey px-btn sm">Daftar</a>
                    @endauth

                    <button type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            class="lg:hidden pixel-btn square px-btn sm"
                            aria-label="Buka menu navigasi">
                        <svg aria-hidden="true" x-show="!mobileMenuOpen"><use href="#bars"/></svg>
                        <span x-show="mobileMenuOpen" x-cloak class="text-2xl leading-none">×</span>
                    </button>
                </div>
            </div>

            <div x-show="mobileMenuOpen" x-cloak class="px-nav-drawer">
                <a href="{{ route('game.workbench') }}" class="px-nav-link {{ request()->routeIs('game.workbench') ? 'active' : '' }}"><i class="sprite" data-icon="🔨"></i>Studio</a>
                <a href="{{ route('inventory.warehouse') }}" class="px-nav-link {{ request()->routeIs('inventory.warehouse') ? 'active' : '' }}"><i class="sprite" data-icon="📦"></i>Gudang</a>
                <a href="{{ route('materials.index') }}" class="px-nav-link {{ request()->routeIs('materials.*') ? 'active' : '' }}"><i class="sprite" data-icon="📰"></i>Ensiklopedia</a>
                <a href="{{ route('blueprints.index') }}" class="px-nav-link {{ request()->routeIs('blueprints.*') ? 'active' : '' }}"><svg class="w-4 h-4 fill-current" aria-hidden="true"><use href="#book"/></svg>Blueprint</a>
                <a href="{{ route('tool-shop.index') }}" class="px-nav-link {{ request()->routeIs('tool-shop.*') ? 'active' : '' }}"><i class="sprite" data-icon="✂️"></i>Tool Shop</a>
                <a href="{{ route('leaderboard.index') }}" class="px-nav-link {{ request()->routeIs('leaderboard.*') ? 'active' : '' }}"><svg class="w-4 h-4 fill-current" aria-hidden="true"><use href="#trophy"/></svg>Peringkat</a>
                @auth
                    <a href="{{ route('achievements.index') }}" class="px-nav-link {{ request()->routeIs('achievements.*') ? 'active' : '' }}"><i class="sprite" data-icon="⬆️"></i>Lencana</a>
                    <a href="{{ route('game.lobby') }}" class="px-nav-link sm:hidden">Lobi</a>
                @endauth
            </div>
        </nav>
    @endunless

    <main class="{{ $isFullGame ? 'h-full w-full overflow-hidden' : 'max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8' }}">
        @if(!$isFullGame && session('success'))
            <div class="mb-5 px-well mint font-bold text-sm flex items-center gap-2 text-[#164726]">
                <span>✓</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
