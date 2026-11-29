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
        <label>Tanggal acuan<input name="date" type="date" value="{{ $anchor->toDateString() }}"></label>
        <label>Dari (custom)<input name="from" type="date" value="{{ $from->toDateString() }}"></label>
        <label>Sampai (custom)<input name="to" type="date" value="{{ $to->toDateString() }}"></label>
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
                    <div style="flex:1"><a href="{{ route('debts.show', $item->debt) }}">{{ $item->debt->name }}</a><span
                            class="small">Cicilan ke-{{ $item->number }} @if ($item->due_on->isBefore(today()))
                                · Terlambat
                            @endif
                        </span></div><span class="num">@rupiah($item->amount)</span>
                </div>
            @empty<p class="empty">Belum ada cicilan yang perlu dibayar.</p>
            @endforelse
        </div>
        <section class="panel debt-composition" data-debt-donut aria-labelledby="debt-composition-title">
            <h2 id="debt-composition-title">Komposisi sisa hutang</h2>
            <p class="sub">Distribusi saldo belum lunas berdasarkan kategori.</p>
            @php
                $segments = $breakdown->filter(fn ($row) => $row->balance > 0)->values();
                $chartTotal = $segments->sum('balance');
                $palette = ['#7c3aed', '#0d9488', '#f59e0b', '#64748b', '#2563eb', '#db2777', '#16a34a', '#ea580c'];
                $offset = 0;
                $segments = $segments->map(function ($row, $index) use ($chartTotal, $palette, &$offset) {
                    $percent = $row->balance / $chartTotal * 100;
                    $segment = [
                        'name' => $row->name,
                        'balance' => $row->balance,
                        'percent' => $percent,
                        'offset' => $offset,
                        'color' => $palette[$index] ?? ('hsl(' . (($index * 137) % 360) . ', 65%, 43%)'),
                        'label' => $percent < 0.01 ? '<0,01%' : number_format($percent, 2, ',', '.') . '%',
                    ];
                    $offset += $percent;
                    return $segment;
                });
                $categoryLabel = $segments->count() . ' kategori hutang';
            @endphp
            <div class="debt-donut-stage" data-donut-stage>
                <svg class="debt-donut-svg" viewBox="0 0 280 280" role="img"
                    aria-labelledby="debt-donut-svg-title">
                    <title id="debt-donut-svg-title">Komposisi sisa hutang berdasarkan kategori</title>
                    <circle cx="140" cy="140" r="108" fill="none" stroke="#e2e8f0" stroke-width="38" />
                    @foreach ($segments as $index => $segment)
                        @php
                            $dash = number_format($segment['percent'], 12, '.', '');
                            $gap = number_format(max(0, 100 - $segment['percent']), 12, '.', '');
                            $dashOffset = number_format(-$segment['offset'], 12, '.', '');
                        @endphp
                        <circle class="debt-donut-segment" data-donut-segment="{{ $index }}"
                            cx="140" cy="140" r="108" fill="none" pathLength="100"
                            stroke="{{ $segment['color'] }}" stroke-width="38"
                            stroke-dasharray="{{ $dash }} {{ $gap }}" stroke-dashoffset="{{ $dashOffset }}"
                            transform="rotate(-90 140 140)">
                            <title>{{ $segment['name'] }}: @rupiah($segment['balance']) ({{ $segment['label'] }})</title>
                        </circle>
                    @endforeach
                </svg>
                <div class="debt-donut-center" data-donut-center aria-live="polite" aria-atomic="true">
                    <span data-donut-name>Total sisa hutang</span>
                    <strong data-donut-amount>@rupiah($chartTotal)</strong>
                    <small data-donut-description>{{ $categoryLabel }}</small>
                </div>
            </div>
            @if ($segments->isEmpty())
                <p class="empty">Saldo hutang Anda Rp0.</p>
            @else
                <div class="debt-donut-legend" aria-label="Rincian kategori hutang">
                    <div class="debt-donut-head" aria-hidden="true">
                        <span>Kategori</span><span>Sisa hutang</span><span>Proporsi</span>
                    </div>
                    @foreach ($segments as $index => $segment)
                        <button type="button" class="debt-donut-row" data-donut-row="{{ $index }}"
                            data-category="{{ $segment['name'] }}" data-amount="{{ $segment['balance'] }}"
                            data-share="{{ $segment['label'] }}" aria-pressed="false">
                            <span class="debt-donut-category">
                                <span class="debt-donut-swatch" style="background-color: {{ $segment['color'] }}" aria-hidden="true"></span>
                                <span>{{ $segment['name'] }}</span>
                            </span>
                            <span class="debt-donut-value">@rupiah($segment['balance'])</span>
                            <span class="debt-donut-share">{{ $segment['label'] }}</span>
                        </button>
                    @endforeach
                    <div class="debt-donut-total">
                        <span>Total</span><strong>@rupiah($chartTotal)</strong><strong>100%</strong>
                    </div>
                </div>
                <button type="button" class="btn debt-donut-reset" data-donut-reset hidden>
                    Tampilkan semua kategori
                </button>
                <p class="hint">Arahkan kursor atau pilih kategori untuk melihat detail.</p>
            @endif
        </section>
    </section>
    <form class="panel search-card" method="get" action="{{ route('debts.index') }}"><label>Cari
            master hutang<input name="q" maxlength="120" placeholder="Nama hutang atau platform"></label><button
            class="btn">Cari</button><a href="{{ route('debts.index') }}">Semua master hutang
            <x-icon name="arrow-right" /></a></form>
@endsection
