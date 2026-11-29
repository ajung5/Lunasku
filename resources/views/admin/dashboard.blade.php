@extends('layout')
@section('title','Dashboard admin')
@section('content')
<div class="heading"><div><h1>Dashboard admin</h1><p>Kelola akun pengguna dan referensi pencatatan hutang.</p></div></div>
<section class="stats">
@foreach([['Pengguna terdaftar',$users,route('admin.users'),'Kelola pengguna'],['Kategori hutang',$categories,route('catalog','kategori'),'Kelola kategori'],['Jenis hutang',$types,route('catalog','jenis'),'Kelola jenis']] as [$label,$value,$url,$action])
<div class="card {{ $loop->first ? 'hero' : '' }}"><div class="cardtop">{{ $label }}</div><div class="metric">{{ $value }}</div><a style="color:inherit" href="{{ $url }}">{{ $action }} →</a></div>
@endforeach</section>
@endsection
