@extends('layout')
@section('title', 'Dashboard admin')
@section('content')
    <div class="heading">
        <div>
            <h1>Dashboard admin</h1>
            <p>Kelola akun pengguna dan referensi pencatatan hutang.</p>
        </div>
    </div>
    <section class="stats">
        @foreach ([['Pengguna terdaftar', $users, route('admin.users'), 'Kelola pengguna', 'users'], ['Kategori hutang', $categories, route('catalog', 'kategori'), 'Kelola kategori', 'tag'], ['Jenis hutang', $types, route('catalog', 'jenis'), 'Kelola jenis', 'types']] as [$label, $value, $url, $action, $icon])
            <div class="card {{ $loop->first ? 'hero' : '' }}">
                <div class="cardtop"><span class="square"><x-icon
                            :name="$icon" /></span>{{ $label }}</div>
                <div class="metric">{{ $value }}</div><a style="color:inherit"
                    href="{{ $url }}">{{ $action }} <x-icon name="arrow-right" /></a>
            </div>
        @endforeach
    </section>
@endsection
