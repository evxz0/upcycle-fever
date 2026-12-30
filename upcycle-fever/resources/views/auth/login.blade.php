@extends('layouts.auth')
@section('title', 'Masuk ke Akun')
@section('panel')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </label>
        <label>Kata sandi
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <label class="remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ingat saya</label>
        <button class="pixel-btn honey" type="submit"><svg aria-hidden="true"><use href="#play"/></svg>Masuk</button>
    </form>
    <p>Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
    <a class="pixel-btn mint" href="{{ route('guest.start') }}">Main sebagai Tamu</a>
@endsection
