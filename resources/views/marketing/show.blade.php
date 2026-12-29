@extends('marketing.brand-layout')
@section('title', $brand->name)
@section('brand-preview')
    @php
        $tabs = \App\Services\BrandProfile::TABS;
        $mayManage = auth()->user()->can('members', $brand);
        if (!$mayManage || $sheet) unset($tabs['members']);
        $canEdit = !$sheet && auth()->user()->can('update', $brand);
        $canUpload = !$sheet && auth()->user()->can('assets', $brand);
    @endphp
        <div class="box sample">
            <small class="label">Vista previa</small>
            @include('marketing.identity')
            <p id="sample-slogan">{{ $brand->profile['general']['slogan'] ?? '' }}</p>
            <div class="type-sample" @if(empty($data['visual']['fonts'])) hidden @endif>
                <span aria-hidden="true">Aa</span>
                <div><strong>{{ $data['visual']['fonts'][0]['family'] ?? '' }}</strong><small>Vista con fuentes locales</small></div>
            </div>
        </div>
@endsection
@section('brand-content')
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
@endsection
