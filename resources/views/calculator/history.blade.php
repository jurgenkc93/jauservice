<section id="historial" class="box">
    <h2>Mis cotizaciones</h2>
    @guest<p>Disponibles durante esta sesión del navegador. Descarga el PDF para conservar una copia.</p>@endguest
    @forelse($quotes as $quote)
        <a class="bar history" href="{{ route('calculator.show', $quote) }}">
            <span>{{ $quote->folio() }} · {{ $quote->snapshot['title'] }}
                <small>{{ $quote->snapshot['kind'] }} · {{ $quote->issued_on ?? 'Sin emitir' }}</small>
                @foreach($linkedJobs->get($quote->id, collect()) as $job)<small>Trabajo vinculado: {{ $job->title }}</small>@endforeach
            </span>
            <span>{{ $quote::STATES[$quote->state()] }} →</span>
        </a>
    @empty
        <p>Aquí aparecerán tus borradores y documentos emitidos.</p>
    @endforelse
    <div class="actions">
        @if($quotes->previousPageUrl())<a href="{{ $quotes->previousPageUrl() }}#historial">← Anteriores</a>@endif
        @if($quotes->nextPageUrl())<a href="{{ $quotes->nextPageUrl() }}#historial">Siguientes →</a>@endif
    </div>
</section>
