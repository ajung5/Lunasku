@extends('layout')
@section('title', 'Master hutang')
@section('content')
    <div class="heading">
        <div>
            <h1>Master hutang</h1>
            <p>Pilih hutang untuk mencatat pembayaran atau membuka riwayatnya.</p>
        </div><a href="{{ route('debts.create') }}" class="btn primary"><x-icon name="plus" /> Tambah
            hutang</a>
    </div>
    <div class="panel tablepanel">
        <form class="panelhead form-inline" method="get">
            @foreach (request()->only(['sort', 'direction', 'per_page']) as $key => $value)
                @if (is_scalar($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <label>Cari master hutang<input name="q" maxlength="120" value="{{ request('q') }}"
                    placeholder="Nama, platform, atau ID"></label>
            <label>Status<select name="status">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                </select></label><button class="btn">Tampilkan</button>
        </form>
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <x-sort-heading column="name">Master hutang</x-sort-heading>
                        <x-sort-heading column="channel">Sumber</x-sort-heading><x-sort-heading column="balance">Sisa
                            hutang</x-sort-heading><x-sort-heading column="paid_count">Cicilan
                            lunas</x-sort-heading><x-sort-heading column="status">Status</x-sort-heading>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($debts as $d)
                        <tr>
                            <td><a href="{{ route('debts.show', $d) }}"><b>{{ $d->name }}</b></a><span
                                    class="small">{{ $d->creditor }}</span></td>
                            <td>{{ $d->channel }}</td>
                            <td class="num">@rupiah($d->balance)</td>
                            <td>{{ $d->installments_count - $d->remaining_count }} /
                                {{ $d->installments_count }}</td>
                            <td><span
                                    class="pill {{ $d->remaining_count ? '' : 'done' }}">{{ $d->remaining_count ? 'Aktif' : 'Lunas' }}</span>
                            </td>
                            <td>@include('debts.partials.actions', [
                                'debt' => $d,
                                'paidCount' => (int) $d->paid_count,
                                'totalCount' => (int) $d->installments_count,
                            ])</td>
                        </tr>
                    @empty<tr>
                            <td colspan="6" class="empty">Tidak ada master hutang yang sesuai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>@include('partials.pager', ['items' => $debts])
    </div>
@endsection
