@php
    $money = fn($cents) => '$'.number_format($cents/100, 2);
    $income = $ticket['type'] === 'income';
@endphp
<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $ticket['title'] }} · {{ $ticket['folio'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/movement-ticket.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <script defer src="{{ asset('vendor/jspdf/jspdf.umd.min.js') }}"></script>
    <script defer src="{{ asset('js/business-ticket.js') }}"></script>
</head>
<body class="{{ $income ? 'income' : 'expense' }}">
@include('partials.sidebar', ['activePage' => 'movimientos'])
<main>
    <nav aria-label="Acciones del ticket">
        <a id="back" href="{{ url($back) }}">← {{ $label }}</a>
        <button id="download" type="button">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/></svg>
            Descargar PDF
        </button>
    </nav>
    <article>
        <header>
            <div class="bar">
                <span class="kind">{{ $income ? '↙ Entrada' : '↗ Salida' }}</span>
                <span class="folio">{{ $ticket['folio'] }}</span>
            </div>
            <h1>{{ $ticket['title'] }}</h1>
            <p>{{ $ticket['businessName'] }}</p>
        </header>
        <dl>
            <dt>Fecha</dt><dd><time datetime="{{ $ticket['date'] }}">{{ implode('/',array_reverse(explode('-',$ticket['date']))) }}</time></dd>
            <dt>Concepto</dt><dd>{{ $ticket['concept'] }}</dd>
            <dt>Categoría</dt><dd>{{ $ticket['category'] }}</dd>
            <dt>Método de pago</dt><dd>{{ $ticket['method'] }}</dd>
        </dl>
        @if($ticket['items'])
            <section>
                <h2>Productos</h2>
                @foreach($ticket['items'] as $item)
                    <div class="bar item">
                        <div>{{ $item['name'] }}<small>{{ $item['quantity'] }} × {{ $money($item['unitCents']) }}</small></div>
                        <strong>{{ $money($item['totalCents']) }}</strong>
                    </div>
                @endforeach
            </section>
        @endif
        <footer class="bar"><strong>Total MXN</strong><b>{{ $money($ticket['totalCents']) }}</b></footer>
    </article>
    <div class="actions">
        <button id="print" type="button">Imprimir</button>
        <button id="share" type="button" hidden>Compartir PDF</button>
        <a href="{{ url('/movimientos') }}">Ver movimientos</a>
    </div>
    <p role="status"></p>
</main>
<script type="application/json" id="movement-ticket-data">{!! Illuminate\Support\Js::encode($ticket) !!}</script>
</body>
</html>
