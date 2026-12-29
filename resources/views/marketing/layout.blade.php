<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · JauService</title>
    <link rel="stylesheet" href="{{ asset('css/jobs.css') }}">
    <link rel="stylesheet" href="{{ asset('css/marketing.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <script src="{{ asset('js/marketing.js') }}" defer></script>
    @stack('creative')
</head>
<body data-revision="{{ $brand->revision ?? '' }}">
@section('creative-menu')
    @if(request()->routeIs('marketing.*', 'creative.*'))
        <x-creative-menu :brands="$brands ?? collect([request()->route('brand')])" :plan="$plan ?? null" :grid="$item ?? null" />
    @endif
@endsection
@include('partials.sidebar', ['activePage' => 'marketing'])
<header>
    <div class="wrap bar">
        <a href="{{ url('/inicio') }}">@include('jobs.brand')</a>
        <div class="actions">
            <a href="{{ route('marketing.index') }}">Todas las marcas</a>
            @can('integrations', \App\Models\Brand::class)
                <a href="{{ route('integrations.index') }}">Integraciones</a>
            @endcan
            <a class="button soft" href="{{ url('/inicio') }}">Mi espacio</a>
        </div>
    </div>
</header>
<main class="wrap">
    @yield('body')
</main>
</body>
</html>
