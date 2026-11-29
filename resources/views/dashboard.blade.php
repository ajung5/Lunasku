@extends('layout')
@section('title', 'Dashboard pribadi')
@section('content')
    <div class="heading">
        <div>
            <h1>Dashboard pribadi</h1>
            <p>{{ now()->translatedFormat('l, j F Y') }}</p>
        </div><a class="btn primary" href="{{ route('debts.create') }}"><x-icon name="plus" /> Tambah
            hutang</a>
    </div>
    <form method="get" class="panel period-filter">
        <label>Periode pengeluaran<select name="period">
                @foreach (['harian' => 'Harian', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan', 'custom' => 'Tanggal custom'] as $key => $label)
                    <option value="{{ $key }}" @selected($period === $key)>{{ $label }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>Tanggal acuan<input name="date" type="date"
                value="{{ $anchor->toDateString() }}"></label>
        <label>Dari (custom)<input name="from" type="date"
                value="{{ $from->toDateString() }}"></label>
        <label>Sampai (custom)<input name="to" type="date"
                value="{{ $to->toDateString() }}"></label>
        <button class="btn primary">Terapkan</button>
    </form>
    <section class="panel expense-panel"><span>Pengeluaran pembayaran hutang</span><strong
            class="metric">@rupiah($expense)</strong><span>{{ $from->translatedFormat('j F Y') }} —
            {{ $to->translatedFormat('j F Y') }}</span></section>
    <section class="stats">
        <div class="card hero">
            <div class="cardtop"><span class="square"><x-icon name="wallet" /></span>Total sisa hutang
            </div>
            <div class="metric">@rupiah($balance)</div>
            <div class="cardfoot">{{ $activeCount }} master hutang aktif</div>
        </div>
        <div class="card">
            <div class="cardtop"><span class="square"><x-icon name="paid" /></span>Total terbayar
            </div>
            <div class="metric">@rupiah($paid)</div>
            <div class="cardfoot">Seluruh pembayaran tercatat</div>
        </div>
        <div class="card">
            <div class="cardtop"><span class="square"><x-icon name="calendar" /></span>Tagihan bulan ini
            </div>
            <div class="metric">@rupiah($monthly)</div>
            <div class="cardfoot">{{ today()->translatedFormat('F Y') }}</div>
        </div>
    </section>
    <section class="middle">
        <div class="panel">
            <div class="split">
                <h2>Jatuh tempo terdekat</h2><a href="{{ route('schedule') }}">Lihat semua <x-icon
                        name="arrow-right" /></a>
            </div>
            @forelse($upcoming as $item)
                <div class="ledger-line"><span
                        class="datebox"><b>{{ $item->due_on->day }}</b><small>{{ $item->due_on->translatedFormat('M') }}</small></span>
                    <div style="flex:1"><a
                            href="{{ route('debts.show', $item->debt) }}">{{ $item->debt->name }}</a><span
                            class="small">Cicilan ke-{{ $item->number }} @if ($item->due_on->isBefore(today()))
                                · Terlambat
                            @endif
                        </span></div><span class="num">@rupiah($item->amount)</span>
                </div>
            @empty<p class="empty">Belum ada cicilan yang perlu dibayar.</p>
            @endforelse
        </div>
        <div class="panel">
            <h2>Komposisi sisa hutang</h2>
            @forelse($breakdown as $row)
                <div class="split spaced"><span>{{ $row->name }}</span><b>@rupiah($row->balance)</b>
                </div><progress class="bar" value="{{ $row->balance }}" max="{{ $balance }}"
                    aria-label="{{ $row->name }}"></progress>
            @empty<p class="empty">Saldo hutang Anda Rp0.</p>
            @endforelse
        </div>
    </section>
    <form class="panel search-card" method="get" action="{{ route('debts.index') }}"><label>Cari
            master hutang<input name="q" maxlength="120"
                placeholder="Nama hutang atau pemberi pinjaman"></label><button
            class="btn">Cari</button><a href="{{ route('debts.index') }}">Semua master hutang
            <x-icon name="arrow-right" /></a></form>
@endsection
