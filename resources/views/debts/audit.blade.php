@extends('layout')
@section('title', 'Riwayat perubahan')
@section('content')
    @php
        $actions = ['debt_created' => 'Hutang dibuat', 'debt_updated' => 'Hutang diedit', 'schedule_updated' => 'Jadwal diperbarui', 'debt_deleted' => 'Masuk tempat sampah', 'debt_restored' => 'Hutang dipulihkan', 'debt_purged' => 'Dihapus permanen', 'debt_archived' => 'Diarsipkan', 'debt_unarchived' => 'Keluar dari arsip', 'payment_created' => 'Pembayaran dicatat', 'payment_corrected' => 'Tanggal bayar dikoreksi', 'payment_cancelled' => 'Pembayaran dibatalkan'];
    @endphp
    <div class="heading"><div><h1>Riwayat perubahan</h1><p>Audit trail pribadi. Catatan tetap tersedia setelah penghapusan permanen.</p></div><a class="btn" href="{{ route('debts.audit') }}">Semua riwayat</a></div>
    @if (request('debt'))<p class="hint">Filter: HTG-{{ request('debt') }}</p>@endif
    <div class="panel tablepanel"><div class="tablewrap"><table>
        <thead><tr><x-sort-heading column="date">Waktu</x-sort-heading><x-sort-heading column="name">Master hutang</x-sort-heading><x-sort-heading column="action">Tindakan</x-sort-heading><th scope="col">Rincian</th></tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr><td>{{ \Carbon\Carbon::parse($row->created_at)->translatedFormat('j F Y H:i:s') }}</td><td><b>{{ $row->debt_name }}</b><span class="small mono">HTG-{{ $row->debt_id }}</span></td><td>{{ $actions[$row->action] ?? $row->action }}</td>
                    <td><details class="lifecycle-audit"><summary>Lihat perubahan</summary>
                        @if ($row->reason)<p class="hint">Alasan: {{ $row->reason }}</p>@endif
                        @foreach (['Sebelum' => $row->before_state, 'Sesudah' => $row->after_state] as $label => $state)
                            @if ($state !== null)<b>{{ $label }}</b><pre>{{ json_encode(json_decode($state, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>@endif
                        @endforeach
                    </details></td></tr>
            @empty<tr><td colspan="4" class="empty">Belum ada riwayat perubahan.</td></tr>@endforelse
        </tbody>
    </table></div>@include('partials.pager', ['items' => $rows])</div>
@endsection
