@extends('marketing.layout')
@section('title', $brand->name)
@section('body')
    <div class="bar heading">
        <div>
            <span class="label">Gestión de marca</span>
            <h1>{{ $brand->name }}</h1>
            <p>{{ $brand->project->content['name'] }} · Identidad v{{ $brand->versions()->value('number') }} · Revisión {{ $brand->revision }}</p>
        </div>
        <a class="button soft" href="{{ route('marketing.show',$brand) }}">← Volver a la marca</a>
    </div>
    @unless($editable)<p class="banner">Marca archivada · Solo consulta</p>@endunless
    <div class="editor-layout control">
        <aside>@include('marketing.panel-links')</aside>
        <section class="box stack tab-content">
            <h2>{{ \App\Http\Controllers\BrandControlController::PAGES[$panel] }}</h2>
            @include('marketing.control.'.$panel)
        </section>
    </div>
@endsection
