@extends('layout')
@section('title', 'Masuk')
@section('content')
    <section class="login-grid">
        <div class="login-story" aria-labelledby="login-story-title">
            @include('partials.brand')
            <div class="story-body">
                <p class="story-eyebrow">PERSONAL FINANCE / DEBT TRACKER</p>
                <h1 id="login-story-title">Kelola hutang.<br><span>Raih kebebasan.</span></h1>
                <p>Ketahui posisi keuangan Anda, rencanakan cicilan, dan pantau setiap langkah menuju lunas.</p>
                <div class="story-features">
                    <div><x-icon name="wallet" /> <span><b>Saldo terpantau</b><small>Ketahui sisa hutang Anda</small></span></div>
                    <div><x-icon name="calendar" /> <span><b>Jadwal terencana</b><small>Pengingat sebelum jatuh tempo</small></span></div>
                    <div><x-icon name="paid" /> <span><b>Progres tercatat</b><small>Riwayat pembayaran pribadi</small></span></div>
                </div>
            </div>
            <span class="story-footer">LunasKU · Personal financial workspace</span>
        </div>
        <div class="login-form-panel panel">
            <div class="login-form-inner">
                <div class="login-mobile-brand">@include('partials.brand')</div>
                <p class="login-eyebrow">AKSES AKUN</p>
                <h2>Selamat datang.</h2>
                <p class="sub">Masuk untuk mengelola hutang dan cicilan Anda.</p>
                <form method="post" action="{{ route('login.store') }}">@csrf
                    <label>Email<input type="email" name="email" autocomplete="username" value="{{ old('email') }}" maxlength="254" placeholder="nama@email.com" required autofocus></label>
                    <label>Password<input type="password" name="password" autocomplete="current-password" placeholder="Masukkan password" required></label>
                    <div class="forgot-link"><a href="{{ route('password.request') }}">Lupa password?</a></div>
                    @include('partials.captcha')
                    <button type="submit" class="btn primary login-submit" @disabled(!$ready)>Masuk <x-icon name="arrow-right" /></button>
                </form>
                <p class="hint spaced">Belum memiliki akun? Hubungi Admin untuk pendaftaran.</p>
            </div>
        </div>
    </section>
@endsection
