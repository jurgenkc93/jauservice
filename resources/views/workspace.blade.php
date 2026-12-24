<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><script>window.JauTelemetryConfig = {{ Illuminate\Support\Js::from(['enabled'=>(bool) config('audit.telemetry_enabled'), 'endpoint'=>url('/api/telemetry'), 'pageId'=>request()->attributes->get('request_id')]) }};</script><script src="{{ asset('js/telemetry.js') }}"></script><meta name="csrf-token" content="{{ csrf_token() }}"><script>window.JauSession = {{ Illuminate\Support\Js::from($collaboration) }};</script><meta name="viewport" content="width=device-width, initial-scale=1">@include('partials.social-meta')
<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}"><link rel="stylesheet" href="{{ asset('vendor/family-chart/family-chart.css') }}"><link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}"><link rel="stylesheet" href="{{ asset('css/workspace.css') }}"><script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script><script src="{{ asset('vendor/d3/d3.min.js') }}" defer></script><script src="{{ asset('vendor/family-chart/family-chart.min.js') }}" defer></script><script type="module" src="{{ asset('js/app.js') }}"></script><script>window.JauKinships = {{ Illuminate\Support\Js::from($kinshipTypes) }};</script><script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}" defer></script><script src="{{ asset('vendor/flatpickr/es.js') }}" defer></script><script src="{{ asset('js/family-dates.js') }}" defer></script><script src="{{ asset('js/family-registration.js') }}" defer></script><script src="{{ asset('vendor/jspdf/jspdf.umd.min.js') }}" defer></script><script src="{{ asset('js/business-ticket.js') }}" defer></script><script src="{{ asset('js/business-sales.js') }}" defer></script><script src="{{ asset('js/account-settings.js') }}" defer></script><script src="{{ asset('js/family-collaboration.js') }}" defer></script><script src="{{ asset('js/profile-photo.js') }}" defer></script><script src="{{ asset('js/business-closings.js') }}" defer></script><script src="{{ asset('js/business-persistence.js') }}" defer></script><script src="{{ asset('js/canvas-cropper.js') }}" defer></script><script src="{{ asset('js/business-image.js') }}" defer></script><script src="{{ asset('js/user-management.js') }}" defer></script><script src="{{ asset('js/workspace-api.js') }}" defer></script><script src="{{ asset('js/collaborators.js') }}" defer></script><script src="{{ asset('js/tasks.js') }}" defer></script><script src="{{ asset('js/workspace.js') }}" defer></script><link rel="stylesheet" href="{{ asset('css/tasks.css') }}"><link rel="stylesheet" href="{{ asset('css/task-comments.css') }}"><link rel="stylesheet" href="{{ asset('css/collaborators.css') }}"><link rel="stylesheet" href="{{ asset('css/task-drag.css') }}"><link rel="stylesheet" href="{{ asset('css/workspace-live.css') }}"></head>

<body class="ui-84 ui-85 ui-86 ui-87 {{ !empty($collaboration['workspace']) && !$collaboration['workspace']['isOwner'] ? 'workspace-shared' : '' }}"><aside class="sidebar"><a class="brand" href="{{ url('/') }}"><img class="brand-logo h-auto object-fit-contain" src="{{ asset('img/jauservice-logo.png') }}" alt="JauService: una casa con un árbol y raíces" width="160" height="148"></a><div class="workspace-label">TU ESPACIO PERSONAL</div><nav aria-label="Principal" @guest hidden @endguest>
@if($collaboration['user']['canViewFinance'] ?? false)
<a href="{{ url('/inicio') }}" data-page="inicio"><span>◫</span> Vista general</a>
@endif
@if(auth()->user()?->isFamilyUser())
<a href="{{ url('/familia') }}" data-page="familia"><span>♧</span> Mi familia</a>
@endif
@auth
<a href="{{ url('/tareas') }}" data-page="tareas" data-go="tareas"><span>☷</span> Seguimiento de tareas</a>
<a href="{{ url('/colaboradores') }}" data-page="colaboradores" data-go="colaboradores"><span>♧</span> Colaboradores</a>
@endauth
@if($collaboration['user']['canViewFinance'] ?? false)
<div class="nav-label">MIS FINANZAS <small>PRIVADO</small></div><a href="{{ url('/negocios') }}" data-page="negocios"><span>▦</span> Negocios y trabajos</a><a href="{{ url('/movimientos') }}" data-page="movimientos"><span>⇄</span> Movimientos</a>
@endif
@if(auth()->user()?->isAdmin())
<div class="nav-label">ADMINISTRACIÓN</div><a href="{{ url('/usuarios') }}" data-page="usuarios"><span>♙</span> Usuarios</a>
<a href="{{ route('portfolio.edit') }}" data-page="portafolio"><span>▤</span> Portafolio</a>
<a href="{{ route('examples.index') }}" data-page="ejemplos"><span>▧</span> Sitios de ejemplo</a>
@can('manage-quotes')
<a href="{{ route('jobs.index') }}" data-page="clientes"><span>◩</span> Clientes y trabajos</a>
<a href="{{ route('calculator.settings') }}" data-page="cotizador"><span>≡</span> Reglas del cotizador</a>
@endcan
@can('manage-catalog')
<a href="{{ route('catalog.index') }}" data-page="catalogos"><span>▥</span> Catálogos y paquetes</a>
@endcan
@endif
</nav><div class="sidebar-bottom"><div class="demo-icon">◈</div><strong>Un espacio para lo que importa</strong><p>Tu historia, tu familia y todo lo que construyes.</p><span class="demo-label">● DATOS DE TU CUENTA</span></div><a class="account" href="{{ url('/login') }}"><span class="avatar small">{{ mb_strtoupper(mb_substr($collaboration['user']['name'] ?? 'J',0,1)) }}</span><div><strong>{{ $collaboration['user']['name'] ?? 'Mi espacio' }}</strong><small>{{ $collaboration['user'] ? 'Cuenta personal' : 'Inicia sesión' }}</small></div><span>↗</span></a></aside>
<div class="shell"><header class="topbar"><div><span class="breadcrumb">Mi espacio</span><span class="slash">/</span><span id="breadcrumb">Vista general</span></div><div class="top-actions">@auth<label class="workspace-picker">Espacio<select id="workspace-owner" aria-label="Espacio de trabajo">@foreach($collaboration['workspace']['spaces'] as $space)<option value="{{ $space['id'] }}" @selected($space['id'] === $collaboration['workspace']['ownerId'])>{{ $space['name'] }}</option>@endforeach</select></label>@endauth<span class="public-badge">{{ $collaboration['user'] ? 'Cuenta privada' : 'Acceso a tu cuenta' }}</span><a href="{{ url('/login') }}" class="login-link">Iniciar sesión ↗</a></div></header><main id="app"></main><footer>Hecho para guardar tu historia y ordenar tus proyectos.<span>JauService · Familia y negocios</span></footer></div>
@auth
<script src="{{ asset('js/html-format.js') }}" defer></script>
<template id="task-html-format">@include('partials.html-format')</template>
@endauth
<dialog id="modal"><div class="modal-header"><div><span class="eyebrow">MI ESPACIO</span><h2 id="modal-title"></h2></div><button class="icon-button" onclick="document.querySelector('#modal').close()" aria-label="Cerrar">×</button></div><div id="modal-body"></div></dialog><div id="toast" role="status"></div></body></html>
