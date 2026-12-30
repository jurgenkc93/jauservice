@extends('marketing.layout')
@section('body')
    @php
        $editingBrand = request()->routeIs('marketing.show');
        $readingSheet = request()->routeIs('marketing.sheet');
        $sections = \App\Services\BrandProfile::TABS;
        if (!auth()->user()->can('members', $brand)) unset($sections['members']);
        $campaignQuery ??= \App\View\Components\CreativeMenu::navigation($plan ?? null);
        $brandHome = route('marketing.show', [$brand] + $campaignQuery);
    @endphp
    <div class="bar heading brand-heading">
        <div>
            <span class="label">{{ $readingSheet ? 'Ficha empresarial' : 'Marketing y Automatización' }}</span>
            <h1>{{ $brand->name }}</h1>
            <p>{{ $brand->project->content['name'] }} · Identidad v{{ $data['identity_version'] ?? $brand->versions()->value('number') }} · Revisión {{ $brand->revision }}</p>
            @if($editingBrand || $readingSheet)<small>{{ $brand->uuid }}</small>@endif
        </div>
        <div class="actions private">
            @unless($editingBrand)
                <a class="button" href="{{ $brandHome }}">Volver a la marca</a>
            @endunless
            @if($readingSheet)
                <button class="primary" id="print">Imprimir ficha</button>
            @else
                <a class="button primary" href="{{ route('marketing.sheet', [$brand] + $campaignQuery) }}">Ver ficha empresarial</a>
                @if($editingBrand)
                    @can('archive', $brand)
                        <form action="{{ route('marketing.archive', $brand) }}" method="post" data-save data-confirm="¿Confirmas el cambio de estado de esta marca?">
                            <button>{{ $brand->status === 'archived' ? 'Volver a borrador' : 'Archivar marca' }}</button>
                        </form>
                    @endcan
                @endif
            @endif
        </div>
    </div>
    @if($brand->status === 'archived')<p class="banner">Marca archivada. Su contenido está disponible para consulta.</p>@endif
    <div class="brand-toolbar private">
        <button class="brand-toggle" type="button" popovertarget="brand-sidebar">Menú de marca</button>
        @include('marketing.panel-links')
    </div>
    <div class="editor-layout">
        <aside id="brand-sidebar" aria-label="Navegación de la marca">
            <div class="brand-drawer-heading private">
                <strong>{{ $brand->name }}</strong>
                <button type="button" popovertarget="brand-sidebar" popovertargetaction="hide" aria-label="Cerrar menú">×</button>
            </div>
            @can('integrate', $brand)
                <x-creative-menu :brand="$brand" :plan="$plan ?? null" :grid="$item ?? null" :campaign-grids="$campaignGrids ?? null" />
            @endcan
            <nav class="brand-tabs profile-links private" aria-label="Secciones de la marca">
                <span class="label">Perfil de marca</span>
                @foreach($sections as $key => $label)
                    @php($onSheet = $readingSheet && $key !== 'members')
                    <a href="{{ $editingBrand || $onSheet ? '' : $brandHome }}#{{ $key }}"
                       @if($editingBrand) data-tab="{{ $key }}" @elseif($onSheet) data-sheet-tab="{{ $key }}" @endif>
                        <span>{{ $loop->iteration }}</span>{{ $label }}
                    </a>
                @endforeach
            </nav>
            @yield('brand-preview')
        </aside>
        <div class="brand-content">
            @yield('brand-content')
        </div>
    </div>
@endsection
