@extends('layout')
@section('title', 'Reset password')
@section('content')
    <section class="panel authbox">
        @include('partials.brand')
        <h1>Atur password baru</h1>
        <p class="sub">Gunakan minimal 12 karakter dan maksimal 64 karakter / 72 byte.</p>
        <form method="post" action="{{ route('password.reset.store') }}">@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Email<input type="email" name="email" value="{{ old('email', is_string($email) ? $email : '') }}" autocomplete="username" required maxlength="254"></label>
            <label>Password baru<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="64" required></label>
            <label>Konfirmasi password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="64" required></label>
            <button class="btn primary" type="submit">Simpan password</button>
        </form>
        <a class="textbtn spaced" href="{{ route('password.request') }}">Minta tautan baru</a>
    </section>
@endsection
