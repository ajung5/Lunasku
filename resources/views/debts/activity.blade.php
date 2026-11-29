@extends('layout')
@section('title',$paid?'Riwayat pembayaran':'Jadwal cicilan')
@section('content')
<div class="heading"><div><h1>@yield('title')</h1><p>{{ $paid?'Pembayaran terbaru ditampilkan terlebih dahulu.':'Cicilan belum lunas diurutkan berdasarkan jatuh tempo.' }}</p></div></div>
<div class="panel tablepanel"><div class="tablewrap"><table><thead><tr><th>Master hutang</th><th>Cicilan</th><th>Jatuh tempo</th><th>Nominal</th>@if($paid)<th>Tanggal bayar</th>@endif</tr></thead><tbody>
@forelse($rows as $r)
@php($i = $paid ? $r->installment : $r)
<tr><td><a href="{{ route('debts.show',[$i->debt,'tab'=>$paid?'riwayat':'aktif']) }}">{{ $i->debt->name }}</a></td><td>Ke-{{ $i->number }}<span class="small mono">CIC-{{ $i->id }}</span></td><td>{{ $i->due_on->translatedFormat('j F Y') }}</td><td class="num">@rupiah($i->amount)</td>@if($paid)<td>{{ $r->paid_on->translatedFormat('j F Y') }}<span class="small mono">BYR-{{ $r->id }}</span></td>@endif</tr>
@empty<tr><td colspan="{{ $paid?5:4 }}" class="empty">{{ $paid?'Belum ada pembayaran.':'Belum ada cicilan yang perlu dibayar.' }}</td></tr>@endforelse
</tbody></table></div>@include('partials.pager',['items'=>$rows])</div>
@endsection
