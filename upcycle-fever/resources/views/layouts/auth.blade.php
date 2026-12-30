@extends('layouts.app')

@section('content')
<div class="title-screen account-screen">
    @include('partials.title-icon')
    <div class="breeze" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
    <header class="title-toolbar">
        <a class="pixel-btn" href="{{ route('home') }}"><svg aria-hidden="true"><use href="#back"/></svg>Beranda</a>
        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="pixel-btn">Keluar</button>
            </form>
        @endauth
    </header>
    <div class="account-scroll">
        <div class="account-content">
            <a href="{{ route('home') }}"><img class="account-logo" src="{{ asset('title/logo.png') }}" alt="Upcycle Fever" width="204" height="104"></a>
            <section class="parchment account-card">
                <h1>@yield('title')</h1>
                @if($errors->any())
                    <ul role="alert">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                @yield('panel')
            </section>
        </div>
    </div>
</div>
@endsection
