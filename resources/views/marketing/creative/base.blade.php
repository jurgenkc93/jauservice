@extends('marketing.layout')
@section('title','Parrilla comercial')
@push('creative')
<link rel="stylesheet" href="{{ asset('css/creative.css') }}">
<script src="{{ asset('js/creative.js') }}" defer></script>
@endpush
@section('body')
<div class="studio">
    <nav><a href="{{ route('marketing.show',$brand) }}">{{ $brand->name }}</a> &nbsp; / &nbsp; <a href="{{ route('creative.index',$brand) }}">Parrilla comercial</a></nav>
    @if($errors->any())<p class="warn" role="alert">{{ $errors->first() }}</p>@endif
    @yield('studio')
</div>
@endsection
