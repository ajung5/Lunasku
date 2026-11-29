@extends('layout')
@section('title',ucfirst($kind).' hutang')
@section('content')
<div class="heading"><div><h1>{{ ucfirst($kind) }} hutang</h1><p>{{ $kind === 'kategori' ? 'Tujuan penggunaan hutang.' : 'Bentuk fasilitas hutang.' }}</p></div></div>
@if(auth()->user()->role === 'admin')
<form class="panel inline" method="post" action="{{ route('admin.catalog.store',$kind) }}">@csrf<label>Nama {{ $kind }} baru<input name="name" maxlength="60" value="{{ old('name') }}" required></label><button class="btn primary">Tambah {{ $kind }}</button></form>
@endif
<div class="catalog spaced">@foreach($items as $item)<div class="panel"><span class="square" aria-hidden="true"><x-icon :name="$kind === 'kategori' ? 'tag' : 'types'" /></span><b>{{ $item->name }}</b></div>@endforeach</div>
@endsection
