@extends('emails.layout')
@section('title', 'Pengingat cicilan')
@section('preheader', 'Ada jadwal cicilan yang perlu Anda periksa.')
@section('body')
    @php($accent = $days === 1 ? '#b91c1c' : ($days === 3 ? '#92400e' : '#6d28d9'))
    <p style="margin:0;font-size:11px;letter-spacing:1.4px;font-weight:bold;color:{{ $accent }};">PENGINGAT JATUH TEMPO · H-{{ $days }}</p>
    <h1 style="margin:8px 0 15px;font-size:27px;line-height:1.25;">{{ $days === 1 ? 'Cicilan jatuh tempo besok.' : 'Cicilan jatuh tempo dalam '.$days.' hari.' }}</h1>
    <p>Jadwal berikut masih tercatat belum dibayar di LunasKU. Periksa kembali rencana pembayaran Anda.</p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f5f3ff;border:1px solid #ddd6fe;border-radius:10px;table-layout:fixed;"><tr><td style="padding:20px;">
        <p style="margin:0;color:#526174;font-size:12px;">Nominal cicilan</p><p style="margin:4px 0 18px;font-size:29px;font-weight:bold;color:#4c1d95;">Rp{{ number_format($amount,0,',','.') }}</p>
        <p style="margin:0 0 8px;">Hutang: <strong>{{ $debtName }}</strong></p>
        <p style="margin:0 0 8px;">Platform: <strong>{{ $platform }}</strong></p>
        <p style="margin:0 0 8px;">Cicilan: <strong>ke-{{ $number }}</strong></p>
        <p style="margin:0;">Jatuh tempo: <strong style="color:{{ $accent }};">{{ $dueDate }}</strong></p>
    </td></tr></table>
    <table role="presentation" cellspacing="0" cellpadding="0" align="center" style="margin:24px auto;"><tr><td bgcolor="#6d28d9" style="border-radius:8px;background:#6d28d9;mso-padding-alt:14px 24px;"><a href="{{ $scheduleUrl }}" style="display:inline-block;padding:14px 24px;color:#fff;font-weight:bold;text-decoration:none;">Lihat jadwal cicilan</a></td></tr></table>
    <p style="font-size:13px;color:#526174;">Jika pembayaran sudah dilakukan, catat transaksi pada aplikasi. Email ini bukan permintaan transfer dan tidak memuat rekening tujuan pembayaran.</p>
@endsection
