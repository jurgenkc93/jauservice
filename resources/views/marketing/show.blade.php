@extends('marketing.layout')
@section('title', $brand->name)
@section('body')
    @php
        $tabs = \App\Services\BrandProfile::TABS;
        $mayManage = auth()->user()->can('members', $brand);
        if (!$mayManage || $sheet) unset($tabs['members']);
        $canEdit = !$sheet && auth()->user()->can('update', $brand);
        $canUpload = !$sheet && auth()->user()->can('assets', $brand);
    @endphp
    <div class="bar heading">
        <div>
            <span class="label">{{ $sheet ? 'Ficha empresarial' : 'Marketing y Automatización' }}</span>
            <h1>{{ $brand->name }}</h1>
            <p>{{ $brand->project->content['name'] }} · Identidad v{{ $data['identity_version'] }} · Revisión {{ $brand->revision }}</p>
            <small>{{ $brand->uuid }}</small>
        </div>
        <div class="actions private">
            @if($sheet)
                <a class="button" href="{{ route('marketing.show', $brand) }}">Volver a la marca</a>
                <button class="primary" id="print">Imprimir ficha</button>
            @else
                <a class="button primary" href="{{ route('marketing.sheet', $brand) }}">Ver ficha empresarial</a>
                @can('archive', $brand)
                    <form action="{{ route('marketing.archive', $brand) }}" method="post" data-save data-confirm="¿Confirmas el cambio de estado de esta marca?">
                        <button>{{ $brand->status === 'archived' ? 'Volver a borrador' : 'Archivar marca' }}</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>
    @if($brand->status === 'archived')<p class="banner">Marca archivada. Su contenido está disponible para consulta.</p>@endif
    @unless($sheet)
        @include('marketing.panel-links')
    @endunless
    <div class="editor-layout">
        <aside class="stack">
            <div class="box sample">
                <small class="label">Vista previa</small>
                @include('marketing.identity')
                <p id="sample-slogan">{{ $brand->profile['general']['slogan'] ?? '' }}</p>
                <div class="type-sample" @if(empty($data['visual']['fonts'])) hidden @endif>
                    <span aria-hidden="true">Aa</span>
                    <div><strong>{{ $data['visual']['fonts'][0]['family'] ?? '' }}</strong><small>Vista con fuentes locales</small></div>
                </div>
            </div>
            @unless($sheet)
                <nav class="brand-tabs" aria-label="Secciones de la marca">
                    @foreach($tabs as $key => $label)
                        <a href="#{{ $key }}" data-tab="{{ $key }}"><span>{{ $loop->iteration }}</span>{{ $label }}</a>
                    @endforeach
                </nav>
            @endunless
        </aside>
        <div class="stack">
            @foreach($tabs as $section => $label)
                <section id="{{ $section }}" class="box stack tab-content" @if(!$sheet && !$loop->first) hidden @endif>
                    <h2>{{ $label }}</h2>
                    @if($section === 'assets')
                        @include('marketing.assets')
                    @elseif($section === 'members')
                        @include('marketing.members')
                    @else
                        @include('marketing.profile')
                    @endif
                </section>
            @endforeach
        </div>
    </div>
@endsection
