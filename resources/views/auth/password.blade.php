@extends('layout')
@section('title', 'Ganti password')
@section('content')
    <section class="panel authbox">@include('partials.brand')<h1>Ganti password sementara</h1>
        <p class="sub">Buat password pribadi untuk melanjutkan ke dashboard.</p>
        <form method="post" action="{{ route('password.update') }}">@csrf
            <label>Password baru<input type="password" name="password" minlength="12" maxlength="64"
                    autocomplete="new-password" required><span class="hint">Minimal 12
                    karakter.</span></label>
            <label>Ulangi password baru<input type="password" name="password_confirmation"
                    autocomplete="new-password" required></label>
            <button class="btn primary">Simpan password</button>
        </form>
        <div class="spaced">@include('partials.logout')</div>
    </section>
@endsection
