@extends('layouts.app')
@section('title', 'Upcycle Fever — Bengkel Daur Ulang')

@section('content')
<div class="title-screen">
    @include('partials.title-icon')
    <div class="breeze" aria-hidden="true">
        <i></i><i></i><i></i><i></i><i></i>
    </div>

    <header class="title-toolbar">
        <div>
            <button class="pixel-btn" type="button" aria-haspopup="dialog" onclick="document.getElementById('explore').showModal()">
                <svg aria-hidden="true"><use href="#bars"/></svg>Menu
            </button>
            <button class="pixel-btn square" type="button" hidden id="fullscreen" aria-label="Layar penuh" title="Layar penuh" aria-pressed="false">
                <svg aria-hidden="true"><use href="#expand"/></svg>
            </button>
        </div>
        <div>
            @auth
                <a class="pixel-btn" href="{{ route('profile.show') }}">
                    <svg aria-hidden="true"><use href="#user"/></svg>Profil
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="pixel-btn" type="submit">Keluar</button>
                </form>
            @else
                <a class="pixel-btn" href="{{ route('login') }}">
                    <svg aria-hidden="true"><use href="#user"/></svg>Masuk
                </a>
                <a class="pixel-btn mint" href="{{ route('register') }}">Daftar</a>
            @endauth
        </div>
    </header>

    <div class="title-content">
        <h1><img src="{{ asset('title/logo.png') }}" alt="Upcycle Fever" width="204" height="104" fetchpriority="high"></h1>
        <nav aria-label="Menu utama" class="title-actions">
            @if(auth()->user()?->isAdmin())
                <a class="pixel-btn honey" href="{{ route('admin.dashboard') }}">
                    <svg aria-hidden="true"><use href="#user"/></svg>Panel Admin
                </a>
            @else
                <a class="pixel-btn honey" href="{{ route(auth()->check() ? 'game.workbench' : 'guest.start') }}"
                   @guest title="Main sebagai tamu" @endguest>
                    <svg aria-hidden="true"><use href="#play"/></svg>{{ auth()->check() ? 'Main Studio' : 'Mulai Main' }}
                </a>
            @endif
            <button type="button" class="pixel-btn" aria-haspopup="dialog" onclick="document.getElementById('guide').showModal()">
                <svg aria-hidden="true"><use href="#book"/></svg>Cara Main
            </button>
            <a class="pixel-btn" href="{{ route('leaderboard.index') }}">
                <svg aria-hidden="true"><use href="#trophy"/></svg>Papan Peringkat
            </a>
        </nav>
    </div>

    <dialog id="explore" aria-labelledby="explore-title">
        <form method="dialog"><button class="pixel-btn square" aria-label="Tutup menu">×</button></form>
        <h2 id="explore-title">Jelajahi Studio</h2>
        <nav aria-label="Jelajahi Studio">
            @auth
                <a href="{{ route('game.lobby') }}">Lobi Studio</a>
                <a href="{{ route('profile.impact') }}">Riwayat Eco-Impact</a>
                <a href="{{ route('achievements.index') }}">Lencana</a>
            @endauth
            <a href="{{ route('game.workbench') }}">Meja Kerja</a>
            <a href="{{ route('inventory.warehouse') }}">Gudang Pilah</a>
            <a href="{{ route('materials.index') }}">Ensiklopedia Bahan</a>
            <a href="{{ route('blueprints.index') }}">Galeri Blueprint</a>
            <a href="{{ route('tool-shop.index') }}">Toko Perkakas</a>
        </nav>
    </dialog>

    <dialog id="guide" aria-labelledby="guide-title">
        <form method="dialog"><button class="pixel-btn square" aria-label="Tutup panduan">×</button></form>
        <h2 id="guide-title">Cara Main</h2>
        <ol>
            @guest
                <li><h3>1. Bantu Budi</h3><p>Budi ingin pot gantung. Ambil botol plastik dan kain perca dari keranjang bahan.</p></li>
                <li><h3>2. Rakit pot</h3><p>Pilih Gunting Serbaguna, lalu tekan Rakit Produk. Pot yang sudah jadi akan muncul di piring saji.</p></li>
                <li><h3>3. Serahkan pesanan</h3><p>Klik piring saji untuk memberikan pot kepada Budi dan menerima koin pertamamu.</p></li>
            @else
                <li><h3>1. Cek pesanan</h3><p>Lihat barang yang diminta pelanggan. Buka buku resep untuk mencari bahan dan perkakasnya.</p></li>
                <li><h3>2. Rakit barang</h3><p>Ambil bahan dari keranjang dan pilih perkakas yang cocok. Tekan Rakit Produk untuk membuat pesanan.</p></li>
                <li><h3>3. Layani pelanggan</h3><p>Tekan Sajikan di piring saji sebelum pelanggan pergi. Makin cepat kamu melayani, makin besar bonusnya.</p></li>
            @endguest
        </ol>
        @guest
            <p class="guest-note">Tamu bisa mencoba satu babak. <a href="{{ route('register') }}">Daftar</a> untuk menyimpan progres dan laporan Eco-Impact.</p>
        @endguest
        <form method="dialog"><button class="pixel-btn honey">Mengerti!</button></form>
    </dialog>
</div>
<script>
    const fullscreen = document.getElementById('fullscreen');
    if (document.fullscreenEnabled) {
        fullscreen.hidden = false;
        fullscreen.addEventListener('click', async () => {
            try {
                if (document.fullscreenElement) await document.exitFullscreen();
                else await document.documentElement.requestFullscreen();
            } catch {
                fullscreen.hidden = true;
            }
        });
        document.addEventListener('fullscreenchange', () => {
            const active = Boolean(document.fullscreenElement);
            fullscreen.setAttribute('aria-pressed', String(active));
            fullscreen.title = active ? 'Keluar layar penuh' : 'Layar penuh';
            fullscreen.querySelector('use').setAttribute('href', active ? '#shrink' : '#expand');
        });
    }
</script>
@endsection
