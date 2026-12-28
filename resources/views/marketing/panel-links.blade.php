@php
    $panels = array_filter(\App\Http\Controllers\BrandControlController::PAGES, fn ($key) => auth()->user()->can($key, $brand) || ($key === 'preferences' && auth()->user()->can('approve',$brand)), ARRAY_FILTER_USE_KEY);
@endphp
@if($panels)
    <nav class="brand-tabs control-links" aria-label="Gestión de marca">
        @can('integrate', $brand)
            <a href="{{ route('creative.index',$brand) }}">Parrilla comercial</a>
        @endcan
        @foreach($panels as $key=>$title)
            <a href="{{ route('marketing.control',[$brand,$key]) }}" @if(($panel ?? '') === $key) aria-current="page" @endif>{{ $title }}</a>
        @endforeach
    </nav>
@endif
