@extends('layout')
@section('title', $kind === 'pemberi' ? 'Platform' : ucfirst($kind) . ' hutang')
@section('content')
    <div class="heading">
        <div>
            <h1>@yield('title')</h1>
            <p>{{ auth()->user()->role === 'admin' ? 'Kelola referensi umum.' : 'Tambahkan referensi pribadi untuk pencatatan hutang Anda.' }}
            </p>
        </div>
    </div>
    <form class="panel search-card" method="post"
        action="{{ route(auth()->user()->role === 'admin' ? 'admin.catalog.store' : 'catalog.store', $kind) }}">
        @csrf<label>{{ $kind === 'pemberi' ? 'Nama platform baru' : 'Nama baru' }}<input name="name" maxlength="60"
                value="{{ old('name') }}" required></label><button class="btn primary">Tambah</button></form>
    <section class="panel tablepanel spaced">
        <div class="tablewrap">
            <table>
                <thead>
                    <tr><x-sort-heading
                            column="name">{{ $kind === 'pemberi' ? 'Platform' : 'Nama' }}</x-sort-heading><x-sort-heading
                            column="scope">Cakupan</x-sort-heading></tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->user_id ? 'Pribadi' : 'Umum' }}</td>
                        </tr>
                    @empty<tr>
                            <td colspan="2" class="empty">Belum ada referensi. Tambahkan melalui
                                formulir di atas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>@include('partials.pager', ['items' => $items])
    </section>
@endsection
