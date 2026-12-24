<!doctype html>
@php
    $withNavigation = $private && !$unsaved && request()->header('Sec-Fetch-Dest') !== 'iframe';
@endphp
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="format-detection" content="telephone=no,email=no">
    <meta http-equiv="Content-Security-Policy" content="form-action 'none'; connect-src 'none'; base-uri 'none'">
    @if($site->package === 'landing' && !$private)
        <script defer src="{{ asset('js/example-contact.js') }}"></script>
    @endif
    <title>{{ $site->name }} · {{ $site->industry }}</title>
    <link rel="stylesheet" href="{{ asset('css/example-site.css') }}">
    @if($withNavigation)
        <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    @endif
    @if(!in_array($site->package, ['express', 'express-plus'], true))
        <link rel="stylesheet" href="{{ asset('css/example-packages.css') }}">
    @endif
</head>
@php
    $landing = $site->package === 'landing';
    $design = $landing ? implode(' ', [$site->options['layout'], $site->options['font'], $site->options['button']]) : $site->illustration;
    $contactIndex = array_search('contacto', array_map(fn ($s) => mb_strtolower(trim($s['title'])), $site->sections), true);
    if ($contactIndex === false) $contactIndex = count($site->sections) - 1;
@endphp
<body class="{{ $design }} {{ $site->package }}" style="--base:{{ $site->primary_color }};--accent:{{ $site->accent_color }};--on-base:{{ $site->foreground($site->primary_color) }};--on-accent:{{ $site->foreground($site->accent_color) }}">
@if($withNavigation)
    @include('partials.sidebar', ['activePage' => 'ejemplos'])
@endif
<header>
    <div class="wrap">
        @if($site->package === 'informativo')
            <a class="brand" href="{{ $pageUrl($site->sections[0]['path']) }}" @if($unsaved) data-page-path="{{ $site->sections[0]['path'] }}" @endif><span aria-hidden="true"></span>{{ $site->name }}</a>
        @else
            <a class="brand" href="#s1"><span aria-hidden="true"></span>{{ $site->name }}</a>
        @endif
        <nav aria-label="Navegación">
            @if($site->package === 'catalogo')
                <a href="#productos">Ver catálogo ↓</a>
            @elseif($site->package === 'informativo')
                @foreach($site->sections as $item)
                    <a href="{{ $pageUrl($item['path']) }}" @if($unsaved) data-page-path="{{ $item['path'] }}" @endif
                       @if($item['path'] === $current) aria-current="page" @endif>{{ $item['title'] }}</a>
                @endforeach
            @else
                @foreach($site->sections as $section)
                    <a href="#s{{ $loop->iteration }}">{{ $section['title'] }}</a>
                @endforeach
            @endif
        </nav>
    </div>
</header>
<main>
@if($landing)
    @include('examples.landing')
@elseif($site->package === 'informativo')
    @include('examples.information')
@elseif($site->package === 'catalogo')
    @include('examples.catalog')
@else
@foreach($site->sections as $index => $section)
    <section id="s{{ $index + 1 }}" class="{{ $loop->first ? 'hero' : 'detail' }} {{ $contactIndex === $index ? 'contact' : '' }}">
        <div class="wrap">
            @if($loop->first)
                <div class="intro">
                    <p class="eyebrow">{{ $site->industry }}</p>
                    <h1>{{ $site->description }}</h1>
                    <h2>{{ $section['title'] }}</h2>
                    <p class="copy">{{ $section['content'] }}</p>
                    @if($contactIndex !== $index)
                        <a class="cta" href="#s{{ $contactIndex + 1 }}">{{ $site->sections[$contactIndex]['title'] }} <span>↘</span></a>
                    @endif
                </div>
                @include('examples.visual')
            @else
                <div>
                    <span class="number" aria-hidden="true">0{{ $index + 1 }}</span>
                    <h2>{{ $section['title'] }}</h2>
                </div>
                <div class="content">
                    @if($cover && $site->package === 'express-plus' && mb_strtolower($section['title']) === 'galería')
                        <img class="gallery" src="{{ $cover }}" alt="Galería de {{ $site->name }}">
                    @endif
                    @foreach(preg_split('/\R/u', $section['content'], -1, PREG_SPLIT_NO_EMPTY) as $line)
                        <p>{{ $line }}</p>
                    @endforeach
                </div>
            @endif
            @if($index === $contactIndex)
                @include('examples.links')
            @endif
        </div>
    </section>
@endforeach
@endif
</main>
<footer class="wrap"><strong>{{ $site->name }}</strong><small>Sitio de ejemplo · Contactos simulados</small></footer>
</body>
</html>
