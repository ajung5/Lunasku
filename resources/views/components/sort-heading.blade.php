@props(['column'])
@php
    [$sort, $direction] = request()->attributes->get('table_sort', [null, 'asc']);
    $active = $sort === $column;
    $next = $active && $direction === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $next, 'page' => null]);
@endphp
<th scope="col"
    aria-sort="{{ $active ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <a class="sort-link {{ $active ? 'is-active' : '' }}" href="{{ $url }}"
        aria-label="{{ trim($slot) }}: urutkan {{ $next === 'asc' ? 'menaik' : 'menurun' }}">
        {{ $slot }}
        <svg width="14" height="18" viewBox="0 0 14 18" fill="currentColor" aria-hidden="true">
            <path class="{{ $active && $direction === 'asc' ? 'sort-selected' : 'sort-muted' }}"
                d="M7 3 12 8H2Z" />
            <path class="{{ $active && $direction === 'desc' ? 'sort-selected' : 'sort-muted' }}"
                d="m7 15 5-5H2Z" />
        </svg>
    </a>
</th>
