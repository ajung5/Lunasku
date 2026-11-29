<div class="pager"><form method="get" class="inline">
@foreach(request()->except(['page','per_page']) as $key=>$value)
@if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
@endforeach
<label>Baris per halaman<select name="per_page">@foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected($items->perPage()===$size)>{{ $size }}</option>@endforeach</select></label><button class="btn">Terapkan</button></form>
<span>{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }}</span><nav class="head-actions" aria-label="Halaman data">
@if($items->previousPageUrl())<a class="btn" href="{{ $items->previousPageUrl() }}">← Sebelumnya</a>@endif
<span class="p-2">{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
@if($items->nextPageUrl())<a class="btn" href="{{ $items->nextPageUrl() }}">Berikutnya →</a>@endif
</nav></div>
