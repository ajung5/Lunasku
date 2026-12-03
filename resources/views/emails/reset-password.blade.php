@extends('emails.layout')
@section('title', 'Reset password')
@section('preheader', 'Tautan pemulihan akses akun LunasKU.')
@section('body')
    <p style="margin:0;color:#6d28d9;font-size:11px;letter-spacing:1.4px;font-weight:bold;">KEAMANAN AKUN</p>
    <h1 style="margin:8px 0 15px;font-size:27px;line-height:1.25;color:#172033;">Atur password baru.</h1>
    <p>Halo,</p><p>Kami menerima permintaan untuk mengatur ulang password akun LunasKU Anda. Gunakan tombol berikut untuk melanjutkan.</p>
    <table role="presentation" cellspacing="0" cellpadding="0" align="center" style="margin:24px auto;"><tr><td bgcolor="#6d28d9" style="border-radius:8px;background:#6d28d9;mso-padding-alt:14px 24px;"><a href="{{ $resetUrl }}" style="display:inline-block;padding:14px 24px;color:#fff;font-weight:bold;text-decoration:none;">Atur password baru</a></td></tr></table>
    <p style="text-align:center;color:#526174;font-size:13px;">Berlaku {{ $minutes }} menit · Satu kali penggunaan</p>
    <div style="padding:16px;background:#f3f0ff;border:1px solid #ddd6fe;border-radius:8px;"><strong>Jaga keamanan akun Anda.</strong><br>Jika Anda tidak meminta reset, abaikan email ini. Jangan bagikan tautan kepada siapa pun. Password lama tetap berlaku hingga reset berhasil.</div>
    <p style="font-size:12px;color:#526174;">Jika tombol tidak berfungsi, salin tautan ini ke browser:<br><a href="{{ $resetUrl }}" style="color:#6d28d9;word-break:break-all;">{{ $resetUrl }}</a></p>
@endsection
