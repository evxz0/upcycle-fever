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
        <a href="{{ route('admin.players') }}" class="pixel-btn px-btn sm">
            <svg aria-hidden="true"><use href="#user"/></svg>Kelola Pemain ›
        </a>
    </header>

    {{-- Stats grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['label' => 'Total Pemain', 'value' => $stats['total_players'], 'icon' => '👥', 'box' => 'sky'],
            ['label' => 'Online Sekarang', 'value' => $stats['online_now'], 'icon' => '🟢', 'box' => 'mint'],
            ['label' => 'Aktif Hari Ini', 'value' => $stats['active_today'], 'icon' => '📅', 'box' => ''],
            ['label' => 'Aktif 7 Hari', 'value' => $stats['active_7d'], 'icon' => '📆', 'box' => 'plum'],
        ] as $stat)
        <div class="px-card interactive flex items-center gap-3.5">
            <div class="px-icon-box {{ $stat['box'] }}">{{ $stat['icon'] }}</div>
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

    <div class="flex flex-wrap justify-end gap-3">
        <a href="{{ route('materials.index') }}" class="pixel-btn px-btn sm">Katalog Bahan</a>
        <a href="{{ route('admin.players') }}" class="pixel-btn mint px-btn sm">Kelola Pemain ›</a>
    </div>
</div>
@endsection
