@extends('layout')
@section('title', 'Detail hutang')
@section('content')
    <a class="textbtn back" href="{{ route('debts.index') }}">
        <x-icon name="arrow-left" /> Master hutang</a>
    <div class="heading">
        <div>
            <h1>{{ $debt->name }}</h1>
            <p>{{ $debt->creditor }} · {{ $debt->channel }} · {{ $category }} · {{ $type }}
            </p><small class="mono">HTG-{{ $debt->id }}</small>
        </div>
        <div class="lifecycle-actions">
            <span
                class="pill {{ $balance ? '' : 'done' }}">{{ $debt->archived_at ? 'Diarsipkan' : ($balance ? 'Aktif' : 'Lunas') }}</span>
            @include('debts.partials.actions', [
                'debt' => $debt,
                'paidCount' => (int) $paidCount,
                'totalCount' => (int) $totalCount,
            ])
            <a class="btn" href="{{ route('debts.audit', ['debt' => $debt->id]) }}"><x-icon name="history" /> Audit</a>
        </div>
    </div>
    @php
        $financingCost = $debt->principal === null ? null : (int) $debt->total - (int) $debt->principal;
        $financingRate = $debt->principal > 0 ? ($financingCost / $debt->principal) * 100 : null;
    @endphp
    <section class="panel financing-detail">
        <div class="financing-hero">
            <span>Sisa hutang</span>
            <strong>@rupiah($balance)</strong>
            <progress max="{{ max(1, $totalCount) }}" value="{{ $paidCount }}"
                aria-label="Progres pelunasan"></progress>
            <div class="split"><span>{{ $paidCount }} dari {{ $totalCount }} cicilan lunas</span>
                <span>{{ $totalCount ? round(($paidCount / $totalCount) * 100) : 0 }}%</span>
            </div>
        </div>
        <div class="financing-grid">
            <div><span>Nilai transaksi /
                    plafond</span><b>{{ $debt->principal === null ? 'Belum diketahui' : 'Rp' . number_format($debt->principal, 0, ',', '.') }}</b>
            </div>
            <div><span>Total seluruh cicilan</span><b>@rupiah($debt->total)</b></div>
            <div><span>Cicilan per
                    bulan</span><b>{{ $debt->monthly_installment === null ? 'Lihat jadwal cicilan' : 'Rp' . number_format($debt->monthly_installment, 0, ',', '.') }}</b>
            </div>
            <div><span>Tenor</span><b>{{ $totalCount }} bulan</b></div>
            <div><span>Total bunga /
                    biaya</span><b>{{ $financingCost === null ? 'Belum diketahui' : 'Rp' . number_format($financingCost, 0, ',', '.') }}</b>
            </div>
            <div><span>Persentase bunga /
                    biaya</span><b>{{ $financingRate === null ? 'Belum diketahui' : number_format($financingRate, 2, ',', '.') . '%' }}</b>
            </div>
        </div>
        <div class="financing-payments">
            <h2>Informasi pembayaran</h2>
            <dl class="financing-breakdown">
                <div>
                    <dt>Total sudah dibayar</dt>
                    <dd>@rupiah($debt->total - $balance)</dd>
                </div>
                <div>
                    <dt>Pembayaran terakhir</dt>
                    <dd>{{ $latest?->paid_on->translatedFormat('j F Y') ?? 'Belum ada' }}</dd>
                </div>
                <div>
                    <dt>Periode cicilan terakhir dibayar</dt>
                    <dd>{{ $latest?->installment->due_on->translatedFormat('F Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Jatuh tempo berikutnya</dt>
                    <dd>{{ $nextDue?->due_on->translatedFormat('j F Y') ?? '—' }}</dd>
                </div>
            </dl>
        </div>
        @if ($debt->principal === null)
            <p class="hint">Data lama: plafond tidak tercatat. Jadwal dan pembayaran asli tetap dipertahankan.</p>
        @endif
    </section>
    <div class="tabs"><a href="{{ route('debts.show', $debt) }}" class="{{ !$paidTab ? 'sel' : '' }}">Belum lunas
            ({{ $totalCount - $paidCount }})</a><a href="{{ route('debts.show', [$debt, 'tab' => 'riwayat']) }}"
            class="{{ $paidTab ? 'sel' : '' }}">Riwayat pembayaran ({{ $paidCount }})</a></div>
    <div class="panel tablepanel">
        <div class="tablewrap">
            <table class="ledger">
                <thead>
                    <tr><x-sort-heading column="number">Cicilan</x-sort-heading><x-sort-heading column="due_on">Jatuh tempo
                            / periode</x-sort-heading><x-sort-heading column="amount">Nominal</x-sort-heading>
                        @if ($paidTab)
                        <x-sort-heading column="paid_on">Pembayaran</x-sort-heading>@else<th scope="col">Catat
                                pembayaran</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php($i = $paidTab ? $row->installment : $row)
                        <tr>
                            <td><b>Ke-{{ $i->number }}</b><span class="small mono">CIC-{{ $i->id }}</span></td>
                            <td>{{ $i->due_on->translatedFormat('j F Y') }}</td>
                            <td class="num">@rupiah($i->amount)</td>
                            <td>
                                @if ($paidTab)
                                    {{ $row->paid_on->translatedFormat('j F Y') }}<span
                                        class="small mono">BYR-{{ $row->id }}</span>
                                    @include('debts.partials.payment-actions', [
                                        'debt' => $debt,
                                        'item' => $i,
                                        'payment' => $row,
                                    ])
                                @else<details>
                                        <summary>Catat bayar</summary>
                                        <form method="post" action="{{ route('payments.store', [$debt, $i]) }}">@csrf
                                            <label>Tanggal bayar aktual<input type="date" name="paid_on" required
                                                    max="{{ today()->toDateString() }}"
                                                    value="{{ today()->toDateString() }}"></label><button
                                                class="btn primary">Simpan pembayaran</button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @empty<tr>
                            <td colspan="4" class="empty">
                                {{ $paidTab ? 'Belum ada pembayaran.' : 'Semua cicilan sudah lunas.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>@include('partials.pager', ['items' => $rows])
    </div>
@endsection
