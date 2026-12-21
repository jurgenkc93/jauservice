@extends('examples.layout')
@section('title', 'Sitios de ejemplo')
@section('content')
<div class="bar heading">
    <div>
        <div class="label">Administración</div>
        <h1>{{ $trash ? 'Papelera de ejemplos' : 'Sitios de ejemplo' }}</h1>
    </div>
    <div class="actions">
        @if($trash)
            <a href="{{ route('examples.index') }}">← Todos los ejemplos</a>
        @else
            <a class="button" href="{{ route('examples.index', ['trash' => 1]) }}">Papelera</a>
            <a class="button primary" href="{{ route('examples.create') }}">+ Nueva demo</a>
        @endif
    </div>
</div>
@if(session('message'))<p class="notice" role="status">{{ session('message') }}</p>@endif
@if($errors->any())<p class="notice" role="alert">{{ $errors->first() }}</p>@endif
<div class="panel">
    <form class="filters bar" action="{{ route('examples.index') }}">
        @if($trash)<input type="hidden" name="trash" value="1">@endif
        <div class="actions">
            <select name="package" aria-label="Paquete">
                <option value="">Todos los paquetes</option>
                @foreach(\App\Models\ExampleSite::PACKAGES as $key => $name)
                    <option value="{{ $key }}" @selected(request('package') === $key)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Estado">
                <option value="">Todos los estados</option>
                @foreach(\App\Models\ExampleSite::STATUSES as $key => $name)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $name }}</option>
                @endforeach
            </select>
            <button class="soft">Filtrar</button>
        </div>
        <small>{{ $sites->total() }} {{ $sites->total() === 1 ? 'demo' : 'demos' }}</small>
    </form>
    <div class="row captions"><span>Nombre y giro</span><span>Paquete</span><span>Estado</span><span>Última edición</span><span>Acciones</span></div>
    @forelse($sites as $site)
        <article class="row">
            <div class="identity">
                <span class="sample" style="--base:{{ $site->primary_color }};--accent:{{ $site->accent_color }}" aria-hidden="true"></span>
                <div><h3>{{ $site->name }}</h3><p>{{ $site->industry }}</p></div>
            </div>
            <small>{{ $site::PACKAGES[$site->package] }}</small>
            <div>
                <span class="pill {{ ['visible'=>'accepted','draft'=>'lead','archived'=>''][$site->status] }}">{{ $site::STATUSES[$site->status] }}</span>
                @if(!$trash && $site->status === 'visible')
                    <a href="{{ route('examples.show', $site->slug) }}" target="_blank" rel="noopener">Abrir ↗</a>
                @endif
            </div>
            <small><span class="mobile-label">Última edición · </span>{{ $site->updated_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</small>
            <div class="actions">
                @if($trash)
                    <form action="{{ route('examples.restore', $site) }}" method="post">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $site->revision }}">
                        <button>Recuperar como borrador</button>
                    </form>
                @else
                    <button data-preview="{{ route('examples.preview', $site) }}" class="soft">Vista previa</button>
                    <a class="button" href="{{ route('examples.edit', $site) }}">Editar</a>
                    <form action="{{ route('examples.destroy', $site) }}" method="post" data-delete="{{ $site->name }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="confirm">
                        <input type="hidden" name="revision" value="{{ $site->revision }}">
                        <button class="danger">Eliminar</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <p class="empty">No hay demos para mostrar.</p>
    @endforelse
    @if($sites->hasPages())
        <nav class="bar filters">
            @if($sites->previousPageUrl())<a href="{{ $sites->previousPageUrl() }}">← Anterior</a>@endif
            <span>Página {{ $sites->currentPage() }} de {{ $sites->lastPage() }}</span>
            @if($sites->nextPageUrl())<a href="{{ $sites->nextPageUrl() }}">Siguiente →</a>@endif
        </nav>
    @endif
</div>
@endsection
