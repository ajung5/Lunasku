@php
    $menu = [['dashboard','Dashboard','◫']];
    if (auth()->user()->role === 'admin') {
        $menu[] = ['admin.users','Pengguna','♙'];
    } else {
        $menu = array_merge($menu,[['debts.index','Master hutang','▤'],['schedule','Jadwal cicilan','▦'],['history','Riwayat pembayaran','◷']]);
    }
@endphp
<span class="navlabel">Ruang kerja</span>
@foreach($menu as [$route,$label,$glyph])
<a class="navlink {{ request()->routeIs($route) || ($route === 'debts.index' && request()->routeIs('debts.*')) ? 'active' : '' }}" href="{{ route($route) }}"><span class="navglyph" aria-hidden="true">{{ $glyph }}</span>{{ $label }}</a>
@endforeach
<span class="navlabel">Referensi</span>
@foreach(['kategori'=>'Kategori hutang','jenis'=>'Jenis hutang'] as $kind=>$label)
<a class="navlink {{ request()->route('kind') === $kind ? 'active' : '' }}" href="{{ route('catalog',$kind) }}"><span class="navglyph" aria-hidden="true">◇</span>{{ $label }}</a>
@endforeach
