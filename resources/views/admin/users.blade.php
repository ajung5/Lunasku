@extends('layout')
@section('title', 'Pengguna')
@section('content')
    <div class="heading">
        <div>
            <h1>Pengguna</h1>
            <p>Buat akun User dan terbitkan password sementara.</p>
        </div>
    </div>
    <details class="panel sheet" @if (old('name') || old('email')) open @endif>
        <summary>Tambah pengguna</summary>
        <form method="post" action="{{ route('admin.users.store') }}">@csrf<div class="duo">
                <label>Nama<input name="name" required maxlength="100"
                        value="{{ old('name') }}"></label>
                <label>Email<input type="email" name="email" required maxlength="254"
                        value="{{ old('email') }}"></label>
            </div>
            <div><button class="btn primary">Buat akun User</button></div>
        </form>
    </details>
    <section class="panel tablepanel spaced">
        <div class="panelhead">
            <h2>Daftar pengguna</h2><span>{{ $users->total() }} akun</span>
        </div>
        <div class="tablewrap">
            <table class="ledger">
                <thead>
                    <tr><x-sort-heading column="name">Nama</x-sort-heading><x-sort-heading
                            column="email">Email</x-sort-heading><x-sort-heading
                            column="password_status">Status password</x-sort-heading>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        <tr>
                            <td>{{ $u->name }}</td>
                            <td>{{ $u->email }}</td>
                            <td>{{ !$u->temporary_until ? 'Aktif' : ($u->temporary_until->isPast() ? 'Sementara kedaluwarsa' : 'Menunggu ganti password') }}
                            </td>
                            <td>
                                <details>
                                    <summary>Reset password</summary>
                                    <form method="post" action="{{ route('admin.users.reset', $u) }}">
                                        @csrf<p class="hint">Ganti password {{ $u->email }} dan
                                            akhiri sesi lamanya?</p><button class="btn">Ya, reset
                                            password</button></form>
                                </details>
                            </td>
                        </tr>
                    @empty<tr>
                            <td colspan="4" class="empty">Tambahkan pengguna pertama untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>@include('partials.pager', ['items' => $users])
    </section>
@endsection
