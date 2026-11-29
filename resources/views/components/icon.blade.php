@props(['name'])
@php
    $paths = [
        'dashboard' => 'M3 3h7v8H3z M14 3h7v5h-7z M3 15h7v6H3z M14 12h7v9h-7z',
        'users' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21a8 8 0 0 1 16 0',
        'wallet' => 'M3 6h16v14H3z M4 6l12-3v3 M15 11h6v5h-6z',
        'calendar' => 'M3 6h18v15H3z M7 3v6m10-6v6M3 11h18',
        'history' => 'M3 11a9 9 0 1 1 2 7 M3 5v6h6 M12 7v5l3 2',
        'tag' => 'M3 3h8l10 10-8 8L3 11z M7 7h.1',
        'types' => 'M3 5h18v5H3z M3 14h18v5H3z',
        'paid' => 'm5 12 4 4L19 6',
        'menu' => 'M3 6h18 M3 12h18 M3 18h18',
        'plus' => 'M12 5v14M5 12h14',
        'arrow-left' => 'm14 5-7 7 7 7',
        'arrow-right' => 'M4 12h15m-5-5 5 5-5 5',
    ];
@endphp
<svg class="ui-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
     width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <path d="{{ $paths[$name] }}"/>
</svg>
