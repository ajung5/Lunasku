@extends('layout')
@section('title', 'Password sementara')
@section('content')
    <div class="panel sheet stack">
        <h1>Password sementara</h1>
        <p>Sampaikan password ini kepada pemilik akun <strong>{{ $email }}</strong> melalui
            saluran pribadi. Salin sebelum meninggalkan halaman.</p>
        <div class="quote credential">{{ $secret }}</div>
        <p>Berlaku hingga {{ $expires }} WIB. Pengguna wajib menggantinya saat masuk.</p>
        <a class="btn" href="{{ route('admin.users') }}">Kembali ke pengguna</a>
    </div>
@endsection
