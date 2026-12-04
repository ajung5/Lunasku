<a class="workspace-account {{ request()->routeIs('profile.*') ? 'is-current' : '' }} {{ ($mobile ?? false) ? 'workspace-mobile-account' : '' }}"
    href="{{ route('profile.edit') }}" title="Profil saya" aria-label="Profil saya"
    @if(request()->routeIs('profile.*')) aria-current="page" @endif>
    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
    <span class="account-copy"><b>{{ auth()->user()->name }}</b><small>{{ ucfirst(auth()->user()->role) }} · Profil saya</small></span>
    <span class="account-arrow" aria-hidden="true"><x-icon name="arrow-right" /></span>
</a>
