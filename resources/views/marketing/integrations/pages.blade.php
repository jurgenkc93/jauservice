@if($pages->hasPages())
    <nav class="bar" aria-label="Paginación">
        @if($pages->previousPageUrl())<a href="{{ $pages->previousPageUrl() }}">← Anterior</a>@endif
        <span>{{ $pages->currentPage() }} / {{ $pages->lastPage() }}</span>
        @if($pages->nextPageUrl())<a href="{{ $pages->nextPageUrl() }}">Siguiente →</a>@endif
    </nav>
@endif
