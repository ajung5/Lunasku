@if($items->hasPages())
<nav class="pager" aria-label="Halaman data">
@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">← Sebelumnya</a>@endif
<span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
@if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya →</a>@endif
</nav>
@endif
