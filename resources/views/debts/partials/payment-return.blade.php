@if(request()->routeIs('history'))
    <input type="hidden" name="return_to" value="history">
    @foreach(['sort', 'direction', 'per_page', 'page'] as $key)
        @if(is_scalar(request()->query($key)))
            <input type="hidden" name="history_{{ $key }}" value="{{ request()->query($key) }}">
        @endif
    @endforeach
@endif
