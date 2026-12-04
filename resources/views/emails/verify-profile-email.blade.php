@extends('emails.layout')
@section('title', 'Verifikasi email baru')
@section('preheader', 'Konfirmasi alamat email baru akun LunasKU.')
@section('body')
    <p style="margin:0;color:#6d28d9;font-size:11px;letter-spacing:1.4px;font-weight:bold;">KEAMANAN AKUN</p>
    <h1 style="margin:8px 0 15px;font-size:27px;line-height:1.25;color:#172033;">Verifikasi email baru.</h1>
    <p>Anda menerima email ini karena alamat tersebut diajukan sebagai alamat email baru untuk akun LunasKU.</p>
    <table role="presentation" cellspacing="0" cellpadding="0" align="center" style="margin:24px auto;"><tr><td bgcolor="#6d28d9" style="border-radius:8px;background:#6d28d9;"><a href="{{ $verifyUrl }}" style="display:inline-block;padding:14px 24px;color:#fff;font-weight:bold;text-decoration:none;">Verifikasi email</a></td></tr></table>
    <p style="text-align:center;color:#526174;font-size:13px;">Berlaku {{ $minutes }} menit · Satu kali perubahan</p>
    <p>Masuk menggunakan email lama terlebih dahulu jika diperlukan, lalu buka kembali tautan ini. Anda harus mengonfirmasi password saat ini di aplikasi.</p>
    <p>Jika tidak mengajukan perubahan, abaikan pesan ini. Jangan bagikan tautan.</p>
    <p style="font-size:12px;color:#526174;overflow-wrap:anywhere;">Jika tombol tidak berfungsi, buka <a href="{{ $verifyUrl }}" style="color:#6d28d9;">tautan verifikasi ini</a>.</p>
@endsection
