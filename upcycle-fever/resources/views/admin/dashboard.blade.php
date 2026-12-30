@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
<div class="space-y-6">
    <header class="px-banner amber flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="px-banner-kicker">Panel Pengelola Studio</span>
            <h1>Dashboard Admin</h1>
            <p>Monitoring pemain terdaftar, aktivitas harian, dan statistik trial tamu.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('admin.content') }}" class="pixel-btn mint px-btn sm">
                Kelola Konten ›
            </a>
            <a href="{{ route('admin.players') }}" class="pixel-btn px-btn sm">
                <svg aria-hidden="true"><use href="#user"/></svg>Kelola Pemain ›
            </a>
        </div>
    </header>

    {{-- Stats grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['label' => 'Total Pemain', 'value' => $stats['total_players'], 'symbol' => 'user', 'box' => 'sky'],
            ['label' => 'Online Sekarang', 'value' => $stats['online_now'], 'sprite' => '🌱', 'box' => 'mint'],
            ['label' => 'Aktif Hari Ini', 'value' => $stats['active_today'], 'sprite' => '⏳', 'box' => ''],
            ['label' => 'Aktif 7 Hari', 'value' => $stats['active_7d'], 'sprite' => '⬆️', 'box' => 'plum'],
        ] as $stat)
        <div class="px-card interactive flex items-center gap-3.5">
            <div class="px-icon-box {{ $stat['box'] }}">
                @isset($stat['symbol'])
                    <svg class="w-7 h-7 fill-current" aria-hidden="true"><use href="#{{ $stat['symbol'] }}"/></svg>
                @else
                    <i class="sprite" data-icon="{{ $stat['sprite'] }}"></i>
                @endisset
            </div>
            <div>
                <div class="px-font text-4xl text-[#42252a] leading-none">{{ $stat['value'] }}</div>
                <div class="text-xs font-extrabold text-[#663c2d] mt-1">{{ $stat['label'] }}</div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Guest stats --}}
    <section class="px-panel space-y-4">
        <h2 class="px-font text-3xl text-[#42252a] pb-2 border-b-2 border-dashed border-[#d99555]">Statistik Trial Tamu</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
            <div class="px-well amber">
                <div class="px-font text-4xl text-[#9a5708] leading-none">{{ $stats['guest_started'] }}</div>
                <div class="text-xs font-extrabold text-[#663c2d] mt-1">Trial Dimulai</div>
            </div>
            <div class="px-well mint">
                <div class="px-font text-4xl text-[#1f6a47] leading-none">{{ $stats['guest_completed'] }}</div>
                <div class="text-xs font-extrabold text-[#193b21] mt-1">Trial Selesai</div>
            </div>
            <div class="px-well sky">
                <div class="px-font text-4xl text-[#174c75] leading-none">{{ $stats['guest_converted'] }}</div>
                <div class="text-xs font-extrabold text-[#153e5c] mt-1">Registrasi (Konversi)</div>
            </div>
        </div>
    </section>

    {{-- Kelola Konten Studio --}}
    <section class="px-panel space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b-2 border-dashed border-[#d99555]">
            <h2 class="px-font text-3xl text-[#42252a]">Kelola Konten Studio</h2>
            <a href="{{ route('admin.content') }}" class="px-font text-xl text-[#1f6a47] hover:underline">Buka Semua ›</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
            @foreach([
                ['tab' => 'categories',   'label' => 'Kategori Gudang', 'count' => $contentStats['categories'] ?? 0,   'sprite' => '📦', 'box' => 'sky'],
                ['tab' => 'materials',    'label' => 'Ensiklopedia',    'count' => $contentStats['materials'] ?? 0,    'sprite' => '📰', 'box' => 'mint'],
                ['tab' => 'recipes',      'label' => 'Blueprint',       'count' => $contentStats['recipes'] ?? 0,      'symbol' => 'book',   'box' => ''],
                ['tab' => 'tools',        'label' => 'Tool Shop',       'count' => $contentStats['tools'] ?? 0,        'sprite' => '✂️', 'box' => 'slate'],
                ['tab' => 'achievements', 'label' => 'Lencana',         'count' => $contentStats['achievements'] ?? 0, 'symbol' => 'trophy', 'box' => 'plum'],
            ] as $item)
            <a href="{{ route('admin.content', ['tab' => $item['tab']]) }}" class="px-card interactive flex flex-col items-center text-center gap-2">
                <div class="px-icon-box sm {{ $item['box'] }}">
                    @isset($item['symbol'])
                        <svg class="w-6 h-6 fill-current" aria-hidden="true"><use href="#{{ $item['symbol'] }}"/></svg>
                    @else
                        <i class="sprite" data-icon="{{ $item['sprite'] }}"></i>
                    @endisset
                </div>
                <div class="px-font text-3xl text-[#42252a] leading-none">{{ $item['count'] }}</div>
                <div class="text-xs font-extrabold text-[#663c2d]">{{ $item['label'] }}</div>
            </a>
            @endforeach
        </div>
    </section>

    <div class="flex flex-wrap justify-end gap-3">
        <a href="{{ route('materials.index') }}" class="pixel-btn px-btn sm">Katalog Bahan</a>
        <a href="{{ route('admin.content') }}" class="pixel-btn honey px-btn sm">Kelola Konten ›</a>
        <a href="{{ route('admin.players') }}" class="pixel-btn mint px-btn sm">Kelola Pemain ›</a>
    </div>
</div>
@endsection
