<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $editing ? 'Editar portafolio · JauService' : $document['profile']['title'].' · Portafolio' }}</title>
    <link rel="stylesheet" href="{{ asset('css/portfolio.css') }}">
    @if ($editing)
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
        <script src="{{ asset('js/html-format.js') }}" defer></script>
        <script src="{{ asset('js/portfolio.js') }}" defer></script>
    @endif
</head>
<body class="{{ $editing ? 'editor' : 'reader' }}">
    @if ($editing)
        @include('partials.sidebar', ['activePage' => 'portafolio'])
        <header class="admin-bar" id="admin" data-document="{{ json_encode($document) }}" data-revision="{{ $revision }}"
            data-published="{{ (int) $published }}" data-pending="{{ (int) $pending }}"
            data-save="{{ route('portfolio.save') }}" data-publish="{{ route('portfolio.publish') }}"
            data-unpublish="{{ route('portfolio.unpublish') }}" data-preview="{{ route('portfolio.preview') }}"
            data-public="{{ route('portfolio.show') }}">
            <div class="bar-inner">
                <div class="bar-title">
                    <a class="icon" href="{{ url('/inicio') }}" aria-label="Volver a JauService" title="Volver a JauService">←</a>
                    <div><strong>Portafolio</strong>
                        <small id="status">{{ $pending ? 'Cambios sin publicar' : ($published ? 'Publicado' : 'Borrador privado') }}</small>
                    </div>
                </div>
                <div class="actions">
                    <button class="button only-edit" data-action="add-section">+ Sección</button>
                    <button class="button" id="preview" data-action="toggle-preview" aria-pressed="false">Vista previa</button>
                    <button class="button primary" id="share" data-action="share">{{ $pending ? 'Publicar cambios' : ($published ? 'Compartir' : 'Publicar') }} ↗</button>
                </div>
            </div>
        </header>
        <div class="notice" id="notice" role="status" hidden></div>
        <div class="preview-note" hidden>Vista previa del borrador · Las secciones vacías se ocultan.</div>
    @else
        <header class="reader-bar">
            <span class="eyebrow">Portafolio profesional</span>
            <form method="post" action="{{ route('portfolio.lock') }}">@csrf
                <button class="button quiet">Cerrar acceso</button>
            </form>
        </header>
    @endif
    <main class="sheet" id="portfolio">
        @include('portfolio.document')
    </main>
    @if ($editing)
        @include('portfolio.dialog')
    @endif
</body>
</html>
