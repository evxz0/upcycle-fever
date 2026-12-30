@extends('layouts.app')
@section('title', 'Riwayat Eco-Impact')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <header class="px-banner flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="px-banner-kicker"><i class="sprite" data-icon="🌱"></i> Laporan Dampak SDG 12</span>
            <h1>Riwayat Eco-Impact</h1>
        </div>
        <a href="{{ route('profile.show') }}" class="pixel-btn px-btn sm">
            <svg aria-hidden="true"><use href="#back"/></svg>Profil
        </a>
    </header>

    @forelse($reports as $recap)
        <details @if($loop->first) open @endif class="px-card p-0 overflow-hidden">
            <summary class="cursor-pointer px-font text-2xl py-3 px-5 bg-[#ffe9ad] hover:bg-[#ffdf85] border-b-2 border-[#d99555] flex items-center justify-between gap-3">
                <span>Stage {{ $recap['stage_number'] }} • {{ $recap['date'] }}</span>
                <span class="px-badge green">{{ $recap['total_score'] }} poin</span>
            </summary>
            <article x-data="{ stageRecap: @js($recap) }">
                @include('game.partials.eco-impact-report')
            </article>
        </details>
    @empty
        <div class="px-panel text-center py-10 space-y-3">
            <div class="text-5xl"><i class="sprite" data-icon="🌱"></i></div>
            <p class="px-font text-2xl text-[#42252a]">Selesaikan satu stage untuk melihat laporan pertamamu.</p>
            <a href="{{ route('game.workbench') }}" class="pixel-btn mint px-btn sm">
                <i class="sprite" data-icon="🔨"></i>Buka Studio
            </a>
        </div>
    @endforelse

    <div class="text-sm font-bold text-[#fff1c9]">
        {{ $reports->links() }}
    </div>
</div>
@endsection
