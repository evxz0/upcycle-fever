@extends('layouts.auth')
@section('title', 'Buat Akun')
@section('panel')
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label>Nama pemain
            <input name="name" value="{{ old('name') }}" autocomplete="nickname" maxlength="255" required autofocus>
        </label>
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
        </label>
        <label>Kata sandi
            <input type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" minlength="8" required>
        </label>
        <label>Konfirmasi kata sandi
            <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
        </label>
        <button class="pixel-btn honey" type="submit"><svg aria-hidden="true"><use href="#user"/></svg>Daftar</button>
    </form>
    <p>Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
