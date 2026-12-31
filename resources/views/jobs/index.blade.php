<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Clientes y trabajos · JauService</title>
    <link rel="stylesheet" href="{{ asset('css/jobs.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <script defer src="{{ asset('vendor/jspdf/jspdf.umd.min.js') }}"></script>
    <script defer src="{{ asset('js/quote.js') }}"></script>
    <script defer src="{{ asset('js/jobs.js') }}"></script>
</head>
<body>
@include('partials.sidebar', ['activePage' => 'clientes'])
<header><div class="wrap bar">
    @include('jobs.brand')
    <a href="{{ url('/inicio') }}">← Mi espacio</a>
</div></header>
<main class="wrap">
    <div class="bar heading">
        <div><span class="label">Administración</span><h1>Clientes y trabajos</h1></div>
        <div class="actions"><button data-client="">Nuevo cliente</button><button class="primary" data-job=""><span aria-hidden="true">＋</span> Nuevo trabajo</button></div>
    </div>
    <div class="stats">
        <div><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 20v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M16 4q6 4 0 8m2 2q4 1 4 6"/></svg>
            <span>Clientes</span><strong>{{ $clients->count() }}</strong></div>
        <div><svg viewBox="0 0 24 24"><path d="M4 19V5m-2 0h11l-2 4 2 4H4m11-5h7l-2 4 2 4H11"/></svg>
            <span>Prospectos</span><strong>{{ $jobs->where('status','lead')->count() }}</strong></div>
        <div><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="3"/><path d="M8 7V4h8v3M2 12q10 4 20 0M12 13v3"/></svg>
            <span>En curso</span><strong>{{ $jobs->where('status','active')->count() }}</strong></div>
    </div>
    <section class="panel">
        <div class="bar filters">
            <nav><button data-tab="jobs" aria-pressed="true">Trabajos</button><button data-tab="clients" aria-pressed="false">Clientes</button></nav>
            <div class="actions">
                <input id="search" type="search" aria-label="Buscar cliente o trabajo" placeholder="Buscar…">
                <select id="filter" aria-label="Estado del trabajo"><option value="">Todos los estados</option>
                    @foreach($statuses as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                </select>
            </div>
        </div>
        <button id="by-client" hidden></button>
        <div id="records"></div>
        <div id="empty" class="empty" hidden>
            <svg viewBox="0 0 160 100" aria-hidden="true">
                <ellipse fill="#e9efff" stroke="none" cx="80" cy="89" rx="63" ry="7"/>
                <path fill="#b1c9ff" d="M35 80 30 30q0-5 6-5h27l8 8h47q6 0 6 7v42H35z"/>
                <g transform="rotate(10 90 42)"><rect x="62" y="10" width="54" height="69" rx="4" fill="#fff"/><path d="M72 24h15M72 32h32M72 40h27"/></g>
                <path d="M38 50h90l-6 34q-1 4-6 4H39q-6 0-5-6z" fill="#416aff"/>
                <circle cx="121" cy="70" r="16" fill="white"/><path d="M114 70h14m-7-7v14M20 40h-9m15-23-6-6m113 18 8-7"/>
            </svg>
            <h2></h2><p></p><button class="primary" id="start"></button>
        </div>
    </section>
    <p id="notice" role="status" hidden></p>
</main>

<dialog id="editor" closedby="any">
    <form id="record">
        <div class="bar strip"><h2 id="editor-title"></h2><button type="button" data-close aria-label="Cerrar">×</button></div>
        <div class="body">
            <fieldset id="project" class="grid">
                <label>Trabajo<input name="title" required maxlength="140" placeholder="Ej. Sitio web para restaurante"></label>
                <label>Estado<select name="status" data-search="Buscar estado">
                    @foreach($statuses as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                </select></label>
                <label class="wide">Cliente<select name="client_id" data-search="Buscar cliente por nombre, correo o teléfono"><option value="">＋ Registrar nuevo cliente</option>
                    @foreach($clients as $client)<option value="{{ $client->id }}">{{ implode(' · ', array_filter([$client->name, $client->email, $client->phone])) }}</option>@endforeach
                </select></label>
            </fieldset>
            <fieldset id="contact" class="grid">
                <label class="wide">Nombre o empresa<input name="name" required maxlength="140" autocomplete="off"></label>
                <label>Correo electrónico<input name="email" type="email" maxlength="254"></label>
                <label>Teléfono<input name="phone" type="tel" maxlength="40"></label>
            </fieldset>
            <fieldset id="pricing">
                <h3>Cotización <small>MXN</small></h3>
                <label>Origen de la cotización<select id="quote-mode" data-search="Buscar origen de la cotización">
                    <option value="existing">Ligar una cotización existente</option>
                    <option value="new">Generar una nueva cotización</option>
                    <option value="manual">Captura manual / prospecto sin cotización</option>
                </select></label>
                <div id="quote-link">
                    <div class="actions quote-actions">
                        <a class="button" href="{{ route('calculator.settings') }}" target="_blank" rel="noopener" id="new-quote">Generar cotización en una pestaña nueva ↗</a>
                        <button type="button" id="refresh-quotes">Actualizar cotizaciones</button>
                    </div>
                    <label>Cotización y propuesta<select id="linked-quote" data-search="Buscar cotización por folio, título o propuesta"><option value="">Selecciona una cotización emitida</option></select></label>
                    <p class="hint">Emite la cotización en la otra pestaña y vuelve aquí. Sus importes y descuentos se conservan; no se suman propuestas alternativas.</p>
                    <p id="linked-summary"></p>
                </div>
                <fieldset id="manual-pricing">
                <label>Paquete y modalidad<select id="package" data-search="Buscar paquete o modalidad">
                    <option value="">Sin paquete · Solo servicios o prospecto</option>
                    @foreach(collect($options)->groupBy('family', true) as $family => $packages)
                        <optgroup label="{{ $family }}">
                        @foreach($packages as $key => $package)
                            <option value="{{ $key }}">{{ $package['name'] }} · {{ $package['price'] }}</option>
                        @endforeach
                        </optgroup>
                    @endforeach
                </select></label>
                <div id="lines"></div>
                <div class="actions add">
                    <select id="service" aria-label="Añadir servicio" data-search="Buscar servicio del catálogo"></select>
                    <button type="button" id="custom">＋ Concepto libre</button>
                </div>
                <p class="hint">Puedes ajustar los importes. Para guardar un prospecto sin precio, deja la cotización vacía.</p>
                </fieldset>
                <label>Alcance y condiciones para el cliente<textarea name="terms" rows="4" maxlength="5000" placeholder="Entregables, plazos, forma de pago y exclusiones"></textarea></label>
                <label>Válida hasta (opcional)<input name="valid_until" type="date"></label>
                <label>Notas privadas<textarea rows="2" maxlength="3000" name="internal_notes" placeholder="Solo visibles en este panel"></textarea></label>
                <p id="warning" hidden>Si cambias el cliente o los datos de la cotización se desactivará la liga anterior.</p>
            </fieldset>
        </div>
        <div class="strip bottom">
            <p role="alert" hidden></p>
            <div class="bar"><output id="totals"></output>
                <div class="actions"><button type="button" class="danger" id="remove">Eliminar</button><button class="primary" type="submit">Guardar</button></div>
            </div>
        </div>
    </form>
</dialog>
<template id="line">
    <div class="line">
        <label>Concepto<input class="concept" required maxlength="300"><small></small></label>
        <label>Cobro<select class="period" data-search="Buscar cobro">@foreach($periods as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></label>
        <label>Importe MXN<input class="amount" inputmode="decimal" placeholder="0.00" pattern="[0-9]{1,9}([.,][0-9]{1,2})?" title="Importe en pesos con hasta dos decimales" maxlength="12" required></label>
        <label>Descuento<select class="discount-type" data-search="Buscar descuento"><option value="fixed">Importe MXN</option><option value="percent">Porcentaje</option></select><input class="discount-value" aria-label="Valor del descuento" inputmode="decimal" value="0" pattern="[0-9]{1,9}([.,][0-9]{1,2})?" required><small class="line-total"></small></label>
        <button type="button" aria-label="Quitar concepto">×</button>
    </div>
</template>
<dialog id="share" closedby="any">
    <div class="bar strip"><h2>Compartir cotización</h2><button data-close aria-label="Cerrar">×</button></div>
    <div class="body">
        <h3 id="share-title"></h3>
        <p>Cualquier persona con la liga podrá ver la cotización y descargar el PDF. Las notas privadas, el correo y el teléfono del cliente se quedan en el panel.</p>
        <a target="_blank" rel="noopener" id="preview">Revisar cotización ↗</a>
        <div id="shared" hidden>
            <label>Liga pública<input id="url" readonly></label>
            @if(in_array(request()->getHost(), ['localhost', '127.0.0.1', '[::1]']))
                <p>Esta liga funciona solo en este equipo. Genera la liga desde el sitio publicado para enviarla a un cliente.</p>
            @endif
            <div class="actions"><button id="copy" class="primary">Copiar liga</button><a class="button" target="_blank" rel="noreferrer" id="whatsapp">WhatsApp ↗</a><button id="revoke" class="danger">Desactivar liga</button></div>
        </div>
        <button id="publish" class="primary">Crear liga pública</button>
        <p role="status"></p>
    </div>
</dialog>
<script id="state" type="application/json">{!! Illuminate\Support\Js::encode([
    'base' => route('jobs.index'), 'clients' => $clients, 'options' => $options, 'statuses' => $statuses,
    'quotes' => $quotes, 'periods' => $periods,
    'jobs' => $jobs->map(fn ($job) => $job->toArray() + [
        'url' => $job->share_token ? route('quotes.public', $job->share_token) : null,
        'expired' => $job->expired(), 'preview' => route('jobs.preview', $job), 'quote' => $job->quote(),
    ]),
]) !!}</script>
</body>
</html>
