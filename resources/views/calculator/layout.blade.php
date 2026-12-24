<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title') · JauService</title>
    <link rel="stylesheet" href="{{ asset('css/jobs.css') }}">
    <link rel="stylesheet" href="{{ asset('css/calculator.css') }}">
    @stack('scripts')
</head>
<body>
<header>
    <div class="wrap bar">
        <a href="{{ route('public.home') }}">@include('jobs.brand')</a>
        <div class="actions">
            <a href="{{ route('calculator.index') }}">Cotizador</a>
            <a href="{{ route('calculator.index') }}#historial">Mis cotizaciones</a>
            @can('manage-quotes')
                <a class="button soft" href="{{ route('calculator.settings') }}">Configurar reglas</a>
            @endcan
        </div>
    </div>
</header>
<main class="wrap">
    @if(session('message')) <p class="notice" role="status">{{ session('message') }}</p> @endif
    @if($errors->any()) <p class="notice error" role="alert">{{ $errors->first() }}</p> @endif
    @yield('body')
</main>
</body>
</html>
