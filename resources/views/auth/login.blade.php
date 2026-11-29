@extends('layout')
@section('title', 'Masuk')
@section('content')
    <section class="panel authbox">@include('partials.brand')
        <h1>Masuk ke akun</h1>
        <p class="sub">Gunakan email dan password {{ config('app.name') }} Anda.</p>
        <form method="post" action="{{ route('login.store') }}">@csrf
            <label>Email<input type="email" name="email" autocomplete="username"
                    value="{{ old('email') }}" maxlength="254" required autofocus></label>
            <label>Password<input type="password" name="password" autocomplete="current-password"
                    required></label>
            <button class="btn primary">Masuk</button>
        </form>
        <p class="hint spaced">Untuk membuat akun atau mereset password, hubungi Admin.</p>
    </section>
@endsection
