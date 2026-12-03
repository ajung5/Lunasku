<!doctype html>
<html lang="id" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <script src="{{ asset('assets/theme-init.js') }}?v={{ filemtime(public_path('assets/theme-init.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/theme.css') }}?v={{ filemtime(public_path('assets/theme.css')) }}">
    <script src="{{ asset('assets/theme.js') }}?v={{ filemtime(public_path('assets/theme.js')) }}" defer></script>
    @if (($mode ?? null) === 'turnstile' && ($ready ?? false))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=lunaskuTurnstileReady&render=explicit" defer></script>
    @endif
    <script src="{{ asset('assets/app.js') }}?v={{ filemtime(public_path('assets/app.js')) }}" defer></script>
</head>

<body>
    @php($workspace = auth()->check() && !auth()->user()->temporary_until)
    @if ($workspace)
        <aside>
            @include('partials.brand')
            <nav aria-label="Menu utama">@include('partials.nav')</nav>
            <div class="account"><span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <div>
                    <b>{{ auth()->user()->name }}</b><small>{{ ucfirst(auth()->user()->role) }}</small>
                </div>
            </div>
        </aside>
    @endif
    <div class="shell {{ $workspace ? '' : 'guest' }}">
        @if ($workspace)
            <header class="top">
                <details class="mobile-nav">
                    <summary><x-icon name="menu" /> Menu</summary>
                    <nav>@include('partials.nav')</nav>
                </details>
                <span class="breadcrumb">Ruang kerja {{ ucfirst(auth()->user()->role) }} /
                    <strong>@yield('title')</strong></span>
                <div class="top-actions">
                    @include('partials.theme-toggle')
                    @include('partials.logout')
                </div>
            </header>
        @else
            <div class="guest-theme">@include('partials.theme-toggle')</div>
        @endif
        <main>
            @if (session('status'))
                <div class="notice" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="errors" role="alert">
                    <ul>
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
        <footer class="sitefoot"><strong>{{ config('app.name') }}</strong>
            <span>
                <b>v{{ config('app.version') }}</b>
            </span>
        </footer>
    </div>
</body>

</html>
