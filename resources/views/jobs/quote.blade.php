@php
    $money = fn($cents) => '$'.number_format($cents / 100, 2);
    $date = fn($value) => implode('/', array_reverse(explode('-', $value)));
@endphp
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Cotización {{ $quote['folio'] }} · JauService</title>
    <link rel="stylesheet" href="{{ asset('css/jobs.css') }}">
    @if($private)
        <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    @endif
    <script defer src="{{ asset('vendor/jspdf/jspdf.umd.min.js') }}"></script>
    <script defer src="{{ asset('js/quote.js') }}"></script>
</head>
<body>
@if($private)
    @include('partials.sidebar', ['activePage' => 'clientes'])
@endif
<header><div class="wrap bar">
    @include('jobs.brand')
    <button class="primary" id="download">Descargar PDF ↓</button>
</div></header>
<main class="wrap">
    <section class="paper">
        <div class="bar">
            <span class="label">Cotización · {{ $quote['folio'] }}</span>
            @if($private)<a class="private" href="{{ route('jobs.index') }}">← Volver al panel</a>@endif
        </div>
        <h1>{{ $quote['title'] }}</h1>
        <div class="details">
            <div><small>Preparada para</small><strong>{{ $quote['recipient'] }}</strong></div>
            <div><small>Fecha de emisión</small>{{ $date($quote['date']) }}</div>
            @if($quote['until'])<div><small>Válida hasta</small>{{ $date($quote['until']) }}</div>@endif
        </div>
        <div class="bar label"><span>Concepto</span><span>Importe MXN</span></div>
        @foreach($quote['items'] as $item)
            <div class="concept-row"><span>{{ $item['name'] }}<small>{{ $quote['periods'][$item['period']] }}</small>
                @if($item['discount_cents'] ?? 0)<small>Antes {{ $money($item['original_cents']) }} · Descuento {{ $item['discount_label'] }}: −{{ $money($item['discount_cents']) }}</small>@endif
            </span><strong>{{ $money($item['cents']) }}</strong></div>
        @endforeach
        <div class="summary">
            @foreach($quote['periods'] as $key => $label)
                @if(in_array($key, array_column($quote['items'], 'period')))
                    @if($quote['discounts'][$key] ?? 0)<div class="bar"><span>Subtotal {{ $label }}</span><span>{{ $money($quote['subtotals'][$key]) }}</span></div><div class="bar"><span>Descuento</span><span>−{{ $money($quote['discounts'][$key]) }}</span></div>@endif
                    <div class="bar"><span>Total {{ $label }}</span><strong>{{ $money($quote['totals'][$key]) }} MXN</strong></div>
                @endif
            @endforeach
        </div>
        @if($quote['terms'])<h3>Alcance y condiciones</h3><p>{{ $quote['terms'] }}</p>@endif
        <footer class="bar"><strong>JauService</strong>
            <a target="_blank" rel="noreferrer" href="https://wa.me/{{ config('catalog.whatsapp') }}?text={{ rawurlencode('Hola, tengo una consulta sobre la cotización '.$quote['folio'].'.') }}">Consultar por WhatsApp ↗</a>
        </footer>
    </section>
</main>
<script id="document-data" type="application/json">{!! Illuminate\Support\Js::encode($quote + ['contact' => config('catalog.whatsapp')]) !!}</script>
</body>
</html>
