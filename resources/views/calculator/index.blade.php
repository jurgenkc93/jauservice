@extends('calculator.layout')
@section('title', 'Cotiza tu proyecto')
@push('scripts')
    <script defer src="{{ asset('js/quote-services.js') }}"></script>
    <script defer src="{{ asset('js/calculator.js') }}"></script>
@endpush
@section('body')
    @include('calculator.config')
    <div class="heading">
        <span class="label">Cotizador de proyectos</span>
        <h1>{{ !$record ? 'Cotiza tu proyecto' : ($record->state() === 'draft' ? 'Edita tu borrador' : 'Genera una nueva versión') }}</h1>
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
    @include('calculator.history')
@endsection
