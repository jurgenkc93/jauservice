@if(config('creative.enabled') && $item->token_hash && $item->expires_at?->isFuture())
@if(config('creative.batches') && !\App\Services\Creative\BatchQueue::replacement($card,'image'))
    <form method="post" action="{{ route('creative.batches.preview',[$brand,$item->uuid]) }}">
        @csrf
        <input type="hidden" name="kind" value="image">
        <input type="hidden" name="mode" value="selected">
        <input type="hidden" name="slots[]" value="{{ $slot }}">
        <button>Revisar generación de {{ $slot }} · 1 imagen</button>
    </form>
@endif
<details><summary>Solicitud real para esta variante</summary>
@foreach(['image','text'] as $kind)
@php($quote=\App\Services\Creative\Dispatch::quote($subset,$kind,$item->brief))
<form method="post">
    @include('marketing.creative.stamp')
    <input type="hidden" name="digest" value="{{ $quote['digest'] }}">
    <input type="hidden" name="kind" value="{{ $kind }}">
    <b>{{ $kind==='image'?'Fondo':'Redacción' }} · {{ count($subset) }} solicitudes como máximo</b>
    @foreach($quote['lines'] as $key=>$line)
    <p>{{ $key }} · {{ $line['provider'] }} · {{ $line['model'] }} {{ $line['ready']?'':'· Sin configurar' }}</p>
    <small>{{ \App\Services\Creative\Dispatch::prompt($item->brief,$subset[$key],$kind) }}</small>
    @endforeach
    <input type="hidden" name="calls" value="{{ count($subset) }}">
    @if($quote['total']===null)
        <label><input type="checkbox" required name="unknown" value="1"> Acepto el coste desconocido y el límite de solicitudes</label>
    @endif
    @if($quote['known'])
        <label>Reserva para tarifas conocidas en centavos USD<input name="budget" required type="number" value="{{ $quote['known'] }}" min="{{ $quote['known'] }}"></label>
    @endif
    @if(\App\Services\Creative\BatchQueue::replacement($subset[$slot], $kind))
        <label><input type="checkbox" required name="replace" value="1"> Confirmo sustituir {{ $slot }} v{{ $subset[$slot]['version'] }} y retirar su aprobación</label>
    @endif
    <label><input type="checkbox" name="consent" value="1" required> Revisé los datos públicos y autorizo este gasto y destino</label>
    <button name="action" value="queue">Reservar {{ $kind==='image'?'imagen':'texto' }}</button>
</form>
@endforeach
</details>
@endif
