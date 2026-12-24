@extends('calculator.layout')
@section('title', 'Cotizador')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('css/proposals.css') }}">
    <script defer src="{{ asset('js/quote-services.js') }}"></script>
    <script defer src="{{ asset('js/proposals.js') }}"></script>
@endpush
@section('body')
    @include('calculator.config')
    <div class="heading bar quote-heading">
        <div>
            <span class="label">Cotizador · MXN</span>
            <h1>{{ $record ? ($record->state() === 'draft' ? 'Editar borrador' : 'Nueva versión').' · '.$record->folio() : 'Nueva cotización' }}</h1>
            <p>Elige un paquete y agrega servicios. Cada propuesta tiene su propio total en el mismo PDF.</p>
        </div>
        <details id="validity">
            <summary>Vigencia · <span>{{ $catalog['months'] }} {{ $catalog['months'] === 1 ? 'mes' : 'meses' }}</span></summary>
            <form method="post" action="{{ route('calculator.configure') }}" class="actions">
                @csrf @method('PUT')
                <input type="hidden" name="revision" value="{{ $catalog['revision'] }}">
                <label>Meses para nuevas emisiones
                    <input name="months" type="number" min="1" max="36" value="{{ $catalog['months'] }}" required>
                </label>
                <button>Guardar vigencia</button>
            </form>
        </details>
    </div>
    <p id="changes" class="notice" hidden role="status"></p>
    <div id="proposals"></div>
    <div class="bar quote-tools">
        <button id="another" class="soft">+ Agregar propuesta</button>
        <div class="actions">
            <button data-save="draft" disabled>Guardar borrador</button>
            <button data-save="issue" class="primary" disabled>Emitir cotización →</button>
        </div>
    </div>
    <p id="failure" class="notice error" hidden role="alert"></p>
    @include('calculator.history')
@endsection
