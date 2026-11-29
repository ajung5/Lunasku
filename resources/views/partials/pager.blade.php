@php
    $current = $items->currentPage();
    $last = $items->lastPage();
    $start = max(1, min($current - 2, $last - 4));
    $end = min($last, $start + 4);
    $pages = array_values(array_unique(array_merge([1], range($start, $end), [$last])));

    $pageRange = sprintf(
        '%d–%d dari %d',
        $items->firstItem() ?? 0,
        $items->lastItem() ?? 0,
        $items->total(),
    );
@endphp
<div class="pager">
    <div class="pager-info">
        <form method="get" class="form-inline" data-page-size>
            @foreach (request()->except(['page', 'per_page']) as $key => $value)
                @if (is_scalar($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <label>Baris per halaman
                <select name="per_page" aria-label="Baris per halaman">
                    @foreach ([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected($items->perPage() === $size)>
                            {{ $size }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn" data-page-apply>Terapkan</button>
        </form>
        <span class="pager-range">{{ $pageRange }}</span>
    </div>
    <nav class="page-list" aria-label="Halaman data">
        @if ($items->onFirstPage())
            <span class="page-control is-disabled" aria-disabled="true"
                aria-label="Halaman sebelumnya">‹ <span class="page-word">Prev</span></span>
        @else
            <a class="page-control" href="{{ $items->previousPageUrl() }}" rel="prev"
                aria-label="Halaman sebelumnya">‹ <span class="page-word">Prev</span></a>
        @endif
        @foreach ($pages as $page)
            @if ($loop->index > 0 && $page - $pages[$loop->index - 1] > 1)
                <span class="page-gap" aria-hidden="true">…</span>
            @endif
            @if ($page === $current)
                <span class="page-control is-current" aria-current="page"
                    aria-label="Halaman {{ $page }}">{{ $page }}</span>
            @else
                <a class="page-control" href="{{ $items->url($page) }}"
                    aria-label="Halaman {{ $page }}">{{ $page }}</a>
            @endif
        @endforeach
        @if ($items->hasMorePages())
            <a class="page-control" href="{{ $items->nextPageUrl() }}" rel="next"
                aria-label="Halaman berikutnya"><span class="page-word">Next</span> ›</a>
        @else
            <span class="page-control is-disabled" aria-disabled="true"
                aria-label="Halaman berikutnya"><span class="page-word">Next</span> ›</span>
        @endif
    </nav>
</div>
