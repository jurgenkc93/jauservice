@extends('calculator.layout')
@section('title', 'Cotiza tu proyecto')
@push('scripts')
    <script defer src="{{ asset('js/calculator.js') }}"></script>
@endpush
@section('body')
    @php
        $origin = !$record ? [] : ($record->state() === 'draft'
            ? ['draft' => $record->id, 'revision' => $record->revision] : ['from' => $record->id]);
        $config = ['catalog' => $catalog, 'selection' => $record?->selection, 'origin' => $origin,
            'calculate' => route('calculator.calculate'), 'save' => route('calculator.save')];
    @endphp
    <script type="application/json" id="config">{!! Illuminate\Support\Js::encode($config) !!}</script>
    <div class="heading">
        <span class="label">Cotizador de proyectos</span>
        <h1>{{ !$record ? 'Cotiza tu proyecto' : (isset($origin['draft']) ? 'Edita tu borrador' : 'Genera una nueva versión') }}</h1>
        @if($record)<p>Partimos de {{ $record->folio() }} y aplicamos el catálogo vigente. Revisa los importes antes de emitir.</p>@endif
    </div>
    <nav class="steps" aria-label="Pasos del cotizador">
        @foreach(['Categoría', 'Paquete', 'Adicionales', 'Resumen'] as $step => $name)
            <button data-step="{{ $step }}" disabled><b>{{ $step + 1 }}</b>{{ $name }}</button>
        @endforeach
    </nav>
    <noscript>Activa JavaScript para calcular tu cotización.</noscript>
    <div class="builder">
        <section class="box">
            <p id="changes" role="status" class="notice" hidden></p>
            <h2 id="question" tabindex="-1"></h2>
            <div id="options" class="stack"></div>
            <p id="failure" class="notice error" role="alert" hidden></p>
            <div class="bar controls">
                <button id="back">← Atrás</button>
                <div class="actions">
                    <button id="draft" hidden>Guardar borrador</button>
                    <button class="primary" id="next" disabled>Continuar →</button>
                </div>
            </div>
        </section>
        <aside class="bill" aria-live="polite" aria-atomic="true">
            <div class="bar"><strong>Tu inversión</strong><span>MXN</span></div>
            <div id="totals"></div>
            <small>Vigencia de {{ $catalog['months'] }} {{ $catalog['months'] === 1 ? 'mes calendario' : 'meses calendario' }} desde la emisión.</small>
        </aside>
    </div>
    <section id="historial" class="box">
        <h2>Mis cotizaciones</h2>
        @guest<p>Disponibles durante esta sesión del navegador. Descarga el PDF para conservar una copia.</p>@endguest
        @forelse($quotes as $quote)
            <a class="bar history" href="{{ route('calculator.show', $quote) }}">
                <span>{{ $quote->folio() }} · {{ $quote->snapshot['title'] }}
                    <small>{{ $quote->snapshot['kind'] }} · {{ $quote->issued_on ?? 'Sin emitir' }}</small>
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
@endsection
