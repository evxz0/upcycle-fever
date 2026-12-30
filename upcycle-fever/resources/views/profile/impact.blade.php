@extends('layouts.app')
@section('title', 'Riwayat Eco-Impact')

@section('content')
<div class="max-w-2xl mx-auto py-6 space-y-4">
    <a href="{{ route('profile.show') }}" class="text-sm font-extrabold hover:underline">← Profil Pemain</a>
    <h1 class="font-display font-extrabold text-3xl">Riwayat Eco-Impact</h1>
    @forelse($reports as $recap)
        <details @if($loop->first) open @endif class="bg-[#fff8e7] border-2 border-amber-300 shadow-md rounded-3xl overflow-hidden">
            <summary class="cursor-pointer font-bold py-3 px-5 text-sm hover:bg-amber-100">
                <span class="float-right text-teal-800">{{ $recap['total_score'] }} poin</span>
                Stage {{ $recap['stage_number'] }} · {{ $recap['date'] }}
            </summary>
            <article x-data="{ stageRecap: @js($recap) }">
                @include('game.partials.eco-impact-report')
            </article>
        </details>
    @empty
        <div class="rounded-3xl text-center bg-white p-8 shadow-md">
            <p class="text-4xl mb-3" aria-hidden="true">🌱</p>
            <p class="font-bold">Selesaikan satu stage untuk melihat laporan pertamamu.</p>
            <a href="{{ route('game.workbench') }}" class="inline-block mt-5 btn-tactile btn-green rounded-xl py-2 px-5 font-bold">Buka Studio</a>
        </div>
    @endforelse
    {{ $reports->links() }}
</div>
@endsection
