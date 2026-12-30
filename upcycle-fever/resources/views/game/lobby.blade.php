@extends('layouts.auth')
@section('title', 'Lobi Studio')
@section('panel')
    @php($player = auth()->user())
    <a class="player-name" href="{{ route('profile.show') }}">{{ $player->preferences['avatar'] ?? '🧑‍🌾' }} {{ $player->name }}</a>
    <div class="balance">
        <i class="sprite" data-icon="🪙"></i>{{ $player->coins }} Koin
        <i class="sprite" data-icon="🌱"></i>{{ $player->eco_points }} Eco
    </div>
    <a class="pixel-btn honey" href="{{ route('game.workbench') }}"><svg aria-hidden="true"><use href="#play"/></svg>Mulai Main</a>
    <nav class="lobby-links" aria-label="Jelajahi studio">
        <a href="{{ route('inventory.warehouse') }}">Gudang Pilah</a>
        <a href="{{ route('tool-shop.index') }}">Toko Perkakas</a>
        <a href="{{ route('materials.index') }}">Ensiklopedia</a>
        <a href="{{ route('blueprints.index') }}">Blueprint</a>
        <a href="{{ route('achievements.index') }}">Lencana</a>
        <a href="{{ route('leaderboard.index') }}">Peringkat</a>
        <a href="{{ route('profile.impact') }}">Eco-Impact</a>
        <a href="{{ route('profile.show') }}">Profil</a>
    </nav>
@endsection
