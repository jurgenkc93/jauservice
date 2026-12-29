@php
    $panels = array_filter(\App\Http\Controllers\BrandControlController::PAGES, fn ($key) => auth()->user()->can($key, $brand) || ($key === 'preferences' && auth()->user()->can('approve',$brand)), ARRAY_FILTER_USE_KEY);
@endphp
@if($panels)
    <nav class="brand-tabs control-links" aria-label="Gestión de marca">
        @foreach($panels as $key=>$title)
            <a href="{{ route('marketing.control',[$brand,$key] + $campaignQuery) }}" @if(($panel ?? '') === $key) aria-current="page" @endif>{{ $title }}</a>
        @endforeach
    </nav>
@endif
