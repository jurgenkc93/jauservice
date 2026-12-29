@extends('marketing.brand-layout')
@section('title', $brand->name)
@php($campaignQuery = \App\View\Components\CreativeMenu::navigation())
@section('brand-content')
    <div class="control">
        <section class="box stack tab-content">
            <h2>{{ \App\Http\Controllers\BrandControlController::PAGES[$panel] }}</h2>
            @include('marketing.control.'.$panel)
        </section>
    </div>
@endsection
