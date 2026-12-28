@extends('marketing.layout')
@section('title', 'Marketing y Automatización')
@section('body')
    <div class="bar heading">
        <div>
            <div class="label">{{ $current ? 'Marketing del negocio' : 'Mi espacio' }}</div>
            <h1>{{ $current ? ($projects->first()?->content['name'] ?? 'Marketing') : 'Marketing y Automatización' }}</h1>
            <p>Administra la identidad, la comunicación y los recursos de tus marcas.</p>
        </div>
        @if($available->isNotEmpty())<button class="primary" id="new-brand">＋ Nueva marca</button>@endif
    </div>
    @if($current)<a href="{{ $businessUrl }}">← Volver al negocio</a>@endif
    <div class="brand-filter">
        <label>Buscar marca<input id="search" type="search" placeholder="Nombre comercial o corto"></label>
        @unless($current)
            <label>Negocio
                <select id="project-filter"><option value="">Todos los negocios</option>
                    @foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->content['name'] }}</option>@endforeach
                </select>
            </label>
        @endunless
        <label>Estado
            <select id="status-filter"><option value="">Todos los estados</option>
                @foreach(\App\Models\Brand::STATES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
        </label>
    </div>
    <div class="bar"><h2>Marcas</h2><p id="result-count" role="status"></p></div>
    <div class="brand-cards">
        @foreach($brands as $brand)
            <article class="brand-card box" data-project="{{ $brand->project_id }}"
                data-name="{{ $brand->name }} {{ $brand->profile['general']['short_name'] ?? '' }}" data-status="{{ $brand->status }}">
                <a class="stack" href="{{ route('marketing.show', $brand) }}">
                    @include('marketing.identity')
                    <span class="open-card">Abrir marca →</span>
                </a>
                @can('integrate', $brand)
                    <a class="button primary" href="{{ route('creative.index', $brand) }}">Ver parrillas de {{ $brand->name }}</a>
                @endcan
            </article>
        @endforeach
    </div>
    <div class="box empty" id="empty" @if($brands->isNotEmpty()) hidden @endif>
        @if($brands->isNotEmpty())
            <h2>Sin coincidencias</h2><p>Prueba otro nombre o cambia los filtros.</p>
        @elseif($available->isNotEmpty())
            <h2>Empieza con tu primera marca</h2>
            <p>Elige Nueva marca para asociarla a un negocio existente. Puedes completar la ficha por etapas.</p>
        @else
            <h2>Aún no tienes marcas disponibles</h2>
            <p>Solicita acceso al propietario de la marca. Para crear la tuya necesitas un negocio propio o permiso de creación.</p>
            @if(auth()->user()->canManageFinance() && !$current)<a href="{{ url('/negocios') }}">Ir a negocios →</a>@endif
        @endif
    </div>
    @if($available->isNotEmpty())
        <dialog id="creation" aria-labelledby="new-title">
            <form action="{{ route('marketing.store') }}" method="post" class="stack box" data-save>
                <div class="bar"><h2 id="new-title">Nueva marca</h2><button type="button" id="close-dialog" aria-label="Cerrar">×</button></div>
                <label>Negocio existente
                    <select required name="project_id">
                        @foreach($available as $project)
                            <option value="{{ $project->id }}">{{ $project->content['name'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="check"><input type="checkbox" name="copy_business" value="1"> Usar el nombre y la descripción del negocio como punto de partida</label>
                <label>Nombre comercial<input name="name" required maxlength="140" autocomplete="off"></label>
                <p>La marca empezará en borrador. El negocio conservará sus datos actuales.</p>
                <button class="primary">Crear marca</button>
            </form>
        </dialog>
    @endif
@endsection
