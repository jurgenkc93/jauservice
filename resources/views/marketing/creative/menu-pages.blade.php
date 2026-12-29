@if($pages->hasPages())
    <div class="studio-pages">
        @if($pages->previousPageUrl())
            <a href="{{ $pages->url(min($pages->currentPage() - 1, $pages->lastPage())) }}" aria-label="Página anterior">←</a>
        @endif
        <span>{{ $pages->currentPage() }} / {{ $pages->lastPage() }}</span>
        @if($pages->hasMorePages())
            <a href="{{ $pages->nextPageUrl() }}" aria-label="Página siguiente">→</a>
        @endif
    </div>
@endif
