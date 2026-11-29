@extends('layout')
@section('title', $trash ? 'Tempat sampah' : 'Arsip hutang')
@section('content')
    <div class="heading">
        <div>
            <h1>@yield('title')</h1>
            <p>{{ $trash ? 'Pulihkan hutang atau hapus permanen dengan konfirmasi.' : 'Hutang lunas yang diarsipkan. Riwayat pembayaran tetap dihitung.' }}
            </p>
        </div><a class="btn" href="{{ route('debts.index') }}">Master hutang</a>
    </div>
    <div class="panel tablepanel">
        <div class="tablewrap">
            <table>
                <thead>
                    <tr><x-sort-heading column="name">Master hutang</x-sort-heading><x-sort-heading column="total">Total
                            cicilan</x-sort-heading><x-sort-heading
                            column="date">{{ $trash ? 'Dihapus' : 'Diarsipkan' }}</x-sort-heading>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $debt)
                        <tr>
                            <td><b>{{ $debt->name }}</b><span class="small">{{ $debt->creditor }} ·
                                    {{ $debt->installments_count }} cicilan</span></td>
                            <td class="num">@rupiah($debt->total)</td>
                            <td>{{ ($trash ? $debt->deleted_at : $debt->archived_at)?->translatedFormat('j F Y H:i') }}</td>
                            <td>
                                @if ($trash)
                                    <div class="lifecycle-actions">
                                        <form method="post" action="{{ route('debts.restore', $debt) }}">@csrf
                                            @method('PATCH')<button class="btn"><x-icon name="restore" />
                                                Pulihkan</button></form>
                                        <a class="btn lifecycle-danger"
                                            href="{{ route('debts.purge.confirm', $debt) }}"><x-icon name="trash" /> Hapus
                                            permanen</a>
                                    </div>
                                @else
                                    @include('debts.partials.actions', [
                                        'debt' => $debt,
                                        'paidCount' => $debt->installments_count,
                                        'totalCount' => $debt->installments_count,
                                    ])
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">
                                {{ $trash ? 'Tempat sampah kosong.' : 'Belum ada hutang yang diarsipkan.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['items' => $rows])
    </div>
@endsection
