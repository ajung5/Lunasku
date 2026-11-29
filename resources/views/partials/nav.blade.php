@php
    $menu = [['dashboard', 'Dashboard', 'dashboard']];
    if (auth()->user()->role === 'admin') {
        $menu[] = ['admin.users', 'Pengguna', 'users'];
    } else {
        $menu = array_merge($menu, [
            ['debts.index', 'Master hutang', 'wallet'],
            ['schedule', 'Jadwal cicilan', 'calendar'],
            ['history', 'Riwayat pembayaran', 'history'],
        ]);
    }
@endphp
<span class="navlabel">Ruang kerja</span>
@foreach ($menu as [$route, $label, $icon])
    <a class="navlink {{ request()->routeIs($route) || ($route === 'debts.index' && request()->routeIs('debts.*')) ? 'active' : '' }}"
        href="{{ route($route) }}"><x-icon :name="$icon" />{{ $label }}</a>
@endforeach
<span class="navlabel">Referensi</span>
@foreach (['kategori' => 'Kategori hutang', 'jenis' => 'Jenis hutang', 'pemberi' => 'Pemberi pinjaman'] as $kind => $label)
    <a class="navlink {{ request()->route('kind') === $kind ? 'active' : '' }}"
        href="{{ route('catalog', $kind) }}"><x-icon :name="$kind === 'kategori' ? 'tag' : 'types'" />{{ $label }}</a>
@endforeach
