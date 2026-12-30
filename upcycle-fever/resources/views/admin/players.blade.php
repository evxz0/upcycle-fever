@extends('layouts.app')
@section('title', 'Daftar Pemain')
@section('content')
<div class="space-y-5">
    <header class="px-banner amber flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="px-banner-kicker">Manajemen Akun</span>
            <h1>Daftar Pemain</h1>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="pixel-btn px-btn sm">
            <svg aria-hidden="true"><use href="#back"/></svg>Dashboard
        </a>
    </header>

    <form method="GET" class="px-panel tight flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau email..." class="px-input flex-1">
        <select name="status" class="px-input sm:w-48">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <button type="submit" class="pixel-btn mint px-btn sm">Filter</button>
    </form>

    <div class="px-panel p-0 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="px-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Login Terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($players as $player)
                    <tr>
                        <td class="font-extrabold">{{ $player->name }}</td>
                        <td class="text-[#663c2d] font-bold">{{ $player->email }}</td>
                        <td>
                            <span class="px-badge {{ $player->is_active ? 'green' : 'red' }}">
                                {{ $player->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-[#78513c] text-xs font-bold">{{ $player->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.players.toggle', $player) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-chip-btn {{ $player->is_active ? 'red' : 'green' }}" style="font-size: 16px; padding: 4px 10px 5px;">
                                    {{ $player->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center font-bold text-[#78513c]">Tidak ada pemain ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="text-sm font-bold text-[#fff1c9]">{{ $players->withQueryString()->links() }}</div>
</div>
@endsection
