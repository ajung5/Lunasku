@extends('layout')
@section('title', 'Verifikasi email')
@section('content')
    <div class="heading"><div><h1>Verifikasi email baru</h1><p>Konfirmasi perubahan alamat email akun Anda.</p></div></div>
    <section class="panel sheet profile-section">
        <h2><x-icon name="lock" /> Konfirmasi perubahan</h2>
        <p class="profile-muted">Alamat baru: <strong>{{ $email }}</strong></p>
        <p class="sub">Masukkan password saat ini untuk menyelesaikan verifikasi. Sesi lain akan dicabut.</p>
        <form method="post" action="{{ route('profile.email.verify') }}">@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Password saat ini<input name="current_password" type="password" autocomplete="current-password" maxlength="255" required></label>
            <div class="formfoot"><a class="btn" href="{{ route('profile.edit') }}">Batal</a><button class="btn primary" type="submit">Verifikasi dan simpan</button></div>
        </form>
    </section>
@endsection
