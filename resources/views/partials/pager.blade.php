@if($items->hasPages())
<nav class="pager" aria-label="Halaman data">
@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}"><x-icon name="arrow-left" /> Sebelumnya</a>@endif
<span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
@if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Berikutnya <x-icon name="arrow-right" /></a>@endif
</nav>
@endif
