@extends('layout')
@section('title', 'Lupa password')
@section('content')
    <section class="panel authbox">
        @include('partials.brand')
        <h1>Lupa password?</h1>
        <p class="sub">Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat password baru.</p>
        <form method="post" action="{{ route('password.email') }}">@csrf
            <label>Email<input type="email" name="email" autocomplete="username" maxlength="254" value="{{ old('email') }}" required autofocus></label>
            @include('partials.captcha')
            <button type="submit" class="btn primary" @disabled(!$ready)>Kirim tautan reset</button>
        </form>
        <a class="textbtn spaced" href="{{ route('login') }}">Kembali ke halaman masuk</a>
    </section>
@endsection
