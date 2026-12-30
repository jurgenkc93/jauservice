@extends('marketing.brand-layout')
@section('title','Parrilla comercial')
@push('creative')
<link rel="stylesheet" href="{{ asset('css/creative.css') }}">
<script src="{{ asset('js/composition.js') }}" defer></script>
<script src="{{ asset('js/creative.js') }}" defer></script>
@endpush
@section('brand-content')
<div class="studio">
    @if($errors->any())<p class="warn" role="alert">{{ $errors->first() }}</p>@endif
    @yield('studio')
</div>
@endsection
