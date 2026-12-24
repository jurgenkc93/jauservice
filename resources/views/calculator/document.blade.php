@extends('calculator.layout')
@section('title', $quote->folio())
@push('scripts')
    <script defer src="{{ asset('vendor/jspdf/jspdf.umd.min.js') }}"></script>
    <script defer src="{{ asset('js/calculator-pdf.js') }}"></script>
@endpush
@section('body')
    @php($state = $quote->state())
    <section class="paper">
        <div class="bar">
            <span class="label" data-pdf="heading">JauService · {{ $snapshot['kind'] }}</span>
            <button class="primary private" id="download" data-folio="{{ $quote->folio() }}">Descargar PDF</button>
        </div>
        <h1 data-pdf="title">{{ $snapshot['title'] }}</h1>
        <strong data-pdf="heading">{{ $quote->folio() }} · {{ $quote::STATES[$state] }} · {{ $snapshot['family'] }}</strong>
        <p data-pdf="text">{{ $quote->issued_on ? 'Emisión '.$quote->issued_on.' · Vencimiento '.$quote->valid_until.' (inclusive, hora de Ciudad de México)' : 'Sin emitir. Los precios se revisarán antes de la emisión.' }}</p>
        @foreach($snapshot['lines'] as $line)
            <div class="item">
                <strong data-pdf="heading">{{ $line['name'] }} · {{ $line['text'] }}</strong>
                <small data-pdf="text">{{ $line['label'] }} · {{ $line['quantity'] }} × {{ $line['unit'] }}{{ $line['detail'] ? ' · '.$line['detail'] : '' }}</small>
            </div>
        @endforeach
        <div class="sums">
            @foreach($snapshot['totals'] as $row)
                <div data-pdf="total">{{ $row['label'] }} · {{ $row['text'] }} MXN</div>
            @endforeach
        </div>
        <h2 data-pdf="heading">Alcance y condiciones</h2>
        @foreach($snapshot['terms'] as $term)<p data-pdf="text">{{ $term }}</p>@endforeach
        <footer class="private">
            @if($state === 'issued' && $snapshot['estimate'])
                <p>Para aceptar una propuesta necesitamos confirmar el alcance y el importe final.</p>
                @if($snapshot['contact'])
                    <a class="button soft" href="https://wa.me/{{ $snapshot['contact'] }}">Consultar por WhatsApp</a>
                @endif
            @endif
            @if(in_array($state, ['draft','issued']))
                <form method="post" class="actions" action="{{ route('calculator.transition', $quote) }}">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $quote->revision }}">
                    @if($state === 'draft')
                        <a class="button primary" href="{{ route('calculator.index', ['draft' => $quote->id]) }}">Editar borrador</a>
                    @elseif(!$snapshot['estimate'])
                        <button class="primary" name="action" value="accept">Aceptar cotización</button>
                    @endif
                    <button name="action" value="cancel" class="danger">Cancelar versión</button>
                </form>
            @elseif($next)
                <a href="{{ route('calculator.show', $next) }}">Ver versión posterior · {{ $next->folio() }}</a>
            @elseif(in_array($state, ['expired','cancelled']))
                <p>Para continuar, genera una nueva versión con los precios y las condiciones actuales.</p>
                <a class="button primary" href="{{ route('calculator.index', ['from' => $quote->id]) }}">Generar nueva versión</a>
            @endif
        </footer>
    </section>
@endsection
