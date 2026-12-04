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
    <a class="navlink {{ request()->routeIs($route) || ($route === 'debts.index' && request()->routeIs('debts.create', 'debts.show', 'debts.edit', 'debts.delete.confirm')) ? 'active' : '' }}"
        href="{{ route($route) }}"><x-icon :name="$icon" />{{ $label }}</a>
@endforeach
<span class="navlabel">Referensi</span>
@foreach (['kategori' => 'Kategori hutang', 'jenis' => 'Jenis hutang', 'pemberi' => 'Platform'] as $kind => $label)
    <a class="navlink {{ request()->route('kind') === $kind ? 'active' : '' }}"
        href="{{ route('catalog', $kind) }}"><x-icon :name="$kind === 'kategori' ? 'tag' : 'types'" />{{ $label }}</a>
@endforeach
<span class="navlabel">Akun</span>
<a class="navlink {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}"><x-icon name="users" />Profil saya</a>
@if (auth()->user()->role === 'user')
    <span class="navlabel">Pengelolaan data</span>
    @foreach (['debts.archive' => ['Arsip hutang', 'archive'], 'debts.trash' => ['Tempat sampah', 'trash'], 'debts.audit' => ['Riwayat perubahan', 'history']] as $route => [$label, $icon])
        <a class="navlink {{ request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}"><x-icon :name="$icon" />{{ $label }}</a>
    @endforeach
@endif
