@php
    $shareTitle = 'JauService · Familia y proyectos';
    $shareDescription = 'Conserva tu historia familiar y organiza tus proyectos, negocios y finanzas en un espacio privado.';
    $shareUrl = rtrim(url('/'), '/').'/';
    $shareImage = asset('img/jauservice-logo.png');
@endphp
<title>{{ $shareTitle }}</title>
<meta name="description" content="{{ $shareDescription }}">
<meta name="application-name" content="JauService">
<meta name="theme-color" content="#0b5c97">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="referrer" content="{{ request()->is('invitaciones/*') ? 'no-referrer' : 'strict-origin-when-cross-origin' }}">
<link rel="icon" type="image/png" href="{{ $shareImage }}">
<link rel="apple-touch-icon" href="{{ $shareImage }}">
<link rel="canonical" href="{{ $shareUrl }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="JauService">
<meta property="og:locale" content="es_MX">
<meta property="og:title" content="{{ $shareTitle }}">
<meta property="og:description" content="{{ $shareDescription }}">
<meta property="og:url" content="{{ $shareUrl }}">
<meta property="og:image" content="{{ $shareImage }}">
@if(str_starts_with($shareImage, 'https://'))
<meta property="og:image:secure_url" content="{{ $shareImage }}">
@endif
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1312">
<meta property="og:image:height" content="1199">
<meta property="og:image:alt" content="JauService: una casa con un árbol y raíces">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{{ $shareTitle }}">
<meta name="twitter:description" content="{{ $shareDescription }}">
<meta name="twitter:image" content="{{ $shareImage }}">
<meta name="twitter:image:alt" content="JauService: una casa con un árbol y raíces">
