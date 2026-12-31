<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title') · JauService</title>
    <link rel="stylesheet" href="{{ asset('css/jobs.css') }}">
    <link rel="stylesheet" href="{{ asset('css/example-admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <script defer src="{{ asset('js/example-contact.js') }}"></script>
    <script defer src="{{ asset('js/example-sites.js') }}"></script>
</head>
<body>
@include('partials.sidebar', ['activePage' => 'ejemplos'])
<header><div class="wrap bar">
    @include('jobs.brand')
    <a href="{{ url('/inicio') }}">← Mi espacio</a>
</div></header>
<main class="wrap">
    @yield('content')
</main>
<dialog id="preview" closedby="any" aria-label="Vista previa privada">
    <div class="bar">
        <strong>Vista previa privada</strong>
        <div class="actions">
            <button type="button" data-size="1280" aria-pressed="true">Escritorio</button>
            <button type="button" data-size="390" aria-pressed="false">Móvil</button>
        </div>
        <button type="button" id="close-preview">Cerrar ×</button>
    </div>
    <div class="screen">
        <iframe title="Página de ejemplo" sandbox="allow-same-origin allow-forms"></iframe>
    </div>
</dialog>
</body>
</html>
