@extends('calculator.layout')
@section('title', $quote->folio())
@push('scripts')
    <link rel="stylesheet" href="{{ asset('css/proposals.css') }}">
    <script defer src="{{ asset('vendor/jspdf/jspdf.umd.min.js') }}"></script>
    <script defer src="{{ asset('js/calculator-pdf.js') }}"></script>
@endpush
@section('body')
    @php
        $state = $quote->state();
        $editor = isset($snapshot['proposals']) ? 'calculator.settings' : 'calculator.index';
        $options = $snapshot['proposals'] ?? [$snapshot];
        $multiple = count($options) > 1;
        $accepted = $quote->selection['acceptedProposal'] ?? null;
    @endphp
    <section class="paper">
        <div class="bar">
            <span class="label" data-pdf="heading">JauService · {{ $snapshot['kind'] }}</span>
            <button class="primary private" id="download" data-folio="{{ $quote->folio() }}">Descargar PDF</button>
        </div>
        <h1 data-pdf="title">{{ $snapshot['title'] }}</h1>
        <strong data-pdf="heading">{{ $quote->folio() }} · {{ $quote::STATES[$state] }}{{ isset($snapshot['family']) ? ' · '.$snapshot['family'] : '' }}</strong>
        <p data-pdf="text">{{ $quote->issued_on ? 'Emisión '.$quote->issued_on.' · Vencimiento '.$quote->valid_until.' (inclusive, hora de Ciudad de México)' : 'Sin emitir. Los precios se revisarán antes de la emisión.' }}</p>
        @if($multiple && $accepted)
            <p data-pdf="text">Se aceptó únicamente la propuesta {{ $accepted }} · {{ $options[$accepted - 1]['title'] }}</p>
        @elseif($multiple)
            <p data-pdf="text">Elige una de las propuestas. Los importes de las alternativas son independientes.</p>
        @endif
        @foreach($options as $option)
            <section class="quote-option">
                @if($multiple)
                    <h2 data-pdf="{{ $loop->first ? 'heading' : 'proposal' }}">Propuesta {{ $loop->iteration }} · {{ $option['title'] }}</h2>
                    <p data-pdf="text">{{ $option['family'] }} · {{ $option['kind'] }}{{ $accepted === $loop->iteration ? ' · Propuesta aceptada' : '' }}</p>
                @endif
                <table class="quote-lines" data-pdf="table">
                    <thead><tr><th>Concepto</th><th>Cant.</th><th>Unitario</th><th>Descuento</th><th>Importe</th></tr></thead>
                    <tbody>
                        @foreach($option['lines'] as $line)
                            <tr>
                                <td><strong>{{ $line['name'] }}</strong><small>{{ $line['label'] }}{{ $line['detail'] ? ' · '.$line['detail'] : '' }}</small></td>
                                <td data-label="Cantidad">{{ $line['quantity'] }}</td>
                                <td data-label="Unitario">{{ $line['unit'] }}</td>
                                <td data-label="Descuento">{{ $line['discount'] ?? '—' }}</td>
                                <td data-label="Importe"><strong>{{ $line['text'] }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="sums">
                    @foreach($option['totals'] as $row)
                        @isset($row['savings'])
                            <small data-pdf="text">Subtotal {{ $row['subtotal'] }} · Descuento {{ $row['savings'] }}</small>
                        @endisset
                        <div data-pdf="total">{{ $row['label'] }} · {{ $row['text'] }} MXN</div>
                    @endforeach
                </div>
                <h2 data-pdf="heading">Alcance y condiciones</h2>
                @foreach($option['terms'] as $term)<p data-pdf="text">{{ $term }}</p>@endforeach
            </section>
        @endforeach
        <footer class="private">
            @if($state === 'issued' && $snapshot['estimate'])
                <p>Las estimaciones requieren confirmar el alcance y el importe final antes de aceptarse.</p>
                @if($snapshot['contact'])
                    <a class="button soft" href="https://wa.me/{{ $snapshot['contact'] }}">Consultar por WhatsApp</a>
                @endif
            @endif
            @if(in_array($state, ['draft','issued']))
                <form method="post" class="actions" action="{{ route('calculator.transition', $quote) }}">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $quote->revision }}">
                    @if($state === 'draft')
                        <a class="button primary" href="{{ route($editor, ['draft' => $quote->id]) }}">Editar borrador</a>
                    @elseif(in_array(false, array_column($options, 'estimate'), true))
                        @if($multiple)
                            <label>Propuesta a aceptar
                                <select name="proposal" required>
                                    <option value="">Selecciona una propuesta formal</option>
                                    @foreach($options as $option)
                                        @unless($option['estimate'])
                                            <option value="{{ $loop->iteration }}">{{ $loop->iteration }} · {{ $option['title'] }}</option>
                                        @endunless
                                    @endforeach
                                </select>
                            </label>
                        @elseif(isset($snapshot['proposals']))
                            <input type="hidden" name="proposal" value="1">
                        @endif
                        <button class="primary" name="action" value="accept">{{ $multiple ? 'Aceptar propuesta' : 'Aceptar cotización' }}</button>
                    @endif
                    <button formnovalidate name="action" value="cancel" class="danger">Cancelar versión</button>
                </form>
            @elseif($next)
                <a href="{{ route('calculator.show', $next) }}">Ver versión posterior · {{ $next->folio() }}</a>
            @elseif(in_array($state, ['expired','cancelled']))
                <p>Para continuar, genera una nueva versión con los precios y las condiciones actuales.</p>
                <a class="button primary" href="{{ route($editor, ['from' => $quote->id]) }}">Generar nueva versión</a>
            @endif
        </footer>
    </section>
@endsection
