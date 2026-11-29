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
        </div><span class="pill {{ $balance ? '' : 'done' }}">{{ $balance ? 'Aktif' : 'Lunas' }}</span>
    </div>
    <div class="panel">
        <div class="detailstats">
            <div><span class="small">Sisa hutang</span><b>@rupiah($balance)</b></div>
            <div><span class="small">Total tagihan</span><b>@rupiah($debt->total)</b></div>
            <div><span class="small">Cicilan lunas</span><b>{{ $paidCount }} /
                    {{ $totalCount }}</b></div>
            <div><span class="small">Pembayaran
                    terakhir</span><b>{{ $latest?->paid_on->translatedFormat('j F Y') ?? 'Belum ada' }}</b>
            </div>
            <div><span class="small">Periode cicilan terakhir
                    dibayar</span><b>{{ $latest?->installment->due_on->translatedFormat('F Y') ?? '—' }}</b>
            </div>
        </div>
    </div>
    <div class="tabs"><a href="{{ route('debts.show', $debt) }}"
            class="{{ !$paidTab ? 'sel' : '' }}">Belum lunas ({{ $totalCount - $paidCount }})</a><a
            href="{{ route('debts.show', [$debt, 'tab' => 'riwayat']) }}"
            class="{{ $paidTab ? 'sel' : '' }}">Riwayat pembayaran ({{ $paidCount }})</a></div>
    <div class="panel tablepanel">
        <div class="tablewrap">
            <table class="ledger">
                <thead>
                    <tr><x-sort-heading column="number">Cicilan</x-sort-heading><x-sort-heading
                            column="due_on">Jatuh tempo / periode</x-sort-heading><x-sort-heading
                            column="amount">Nominal</x-sort-heading>
                        @if ($paidTab)
                        <x-sort-heading column="paid_on">Pembayaran</x-sort-heading>@else<th
                                scope="col">Catat pembayaran</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php($i = $paidTab ? $row->installment : $row)
                        <tr>
                            <td><b>Ke-{{ $i->number }}</b><span
                                    class="small mono">CIC-{{ $i->id }}</span></td>
                            <td>{{ $i->due_on->translatedFormat('j F Y') }}</td>
                            <td class="num">@rupiah($i->amount)</td>
                            <td>
                                @if ($paidTab)
                                    {{ $row->paid_on->translatedFormat('j F Y') }}<span
                                        class="small mono">BYR-{{ $row->id }}</span>
                                @else<details>
                                        <summary>Catat bayar</summary>
                                        <form method="post"
                                            action="{{ route('payments.store', [$debt, $i]) }}">@csrf
                                            <label>Tanggal bayar aktual<input type="date"
                                                    name="paid_on" required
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
