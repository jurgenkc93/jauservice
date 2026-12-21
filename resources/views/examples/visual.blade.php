<div class="visual">
    @if($cover)
        <img src="{{ $cover }}" alt="Portada de {{ $site->name }}">
    @else
        @include('examples.art')
    @endif
</div>
