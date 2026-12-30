<h3>Generar con IA</h3>
<small>Una imagen nueva o una variante de texto requiere revisar el coste y autorizar el envío externo. El cambio de composición es local.</small>
@foreach(['image'=>'imagen','text'=>'texto'] as $kind=>$label)
    @php $target = $kind==='image'?$card['target']:($card['text_target']??'gemini'); @endphp
    @if($target==='local')
        <small>{{ ucfirst($label) }} · Solo bocetos. Cambia el proveedor en opciones avanzadas.</small>
    @else
        <form method="post" action="{{ route('creative.batches.preview',[$brand,$item->uuid]) }}">
            @csrf
            <input type="hidden" name="kind" value="{{ $kind }}">
            <input type="hidden" name="mode" value="{{ \App\Services\Creative\BatchQueue::replacement($card,$kind)?'replace':'selected' }}">
            <input type="hidden" name="slots[]" value="{{ $slot }}">
            <button title="Revisar generación de {{ $slot }}">{{ \App\Services\Creative\BatchQueue::replacement($card,$kind)?'Regenerar':'Generar' }} {{ $label }} · {{ \App\Services\Creative\Generation::LABELS[$target] }}</button>
        </form>
    @endif
@endforeach
@if(config('creative.enabled') && $item->token_hash && $item->expires_at?->isFuture())
<details><summary>Diagnóstico · Generar imagen de prueba</summary>
<p>Esta prueba queda pendiente de ejecución manual por el administrador.</p>
@foreach(['image','text'] as $kind)
@continue(($kind==='image'?$card['target']:($card['text_target']??'gemini'))==='local')
@php
    $diagnosticBrief = $item->brief + ['master' => $master];
    $candidate = \App\Services\Creative\ArtDirection::direct($diagnosticBrief, $item->cards, $item->order(), $slot, $item->cards[$slot]);
    $subset = [$slot => $candidate];
    $quote = \App\Services\Creative\Dispatch::quote($subset, $kind, $diagnosticBrief);
@endphp
<form method="post">
    @include('marketing.creative.stamp')
    <input type="hidden" name="digest" value="{{ $quote['digest'] }}">
    <input type="hidden" name="kind" value="{{ $kind }}">
    <b>{{ $kind==='image'?'Fondo':'Redacción' }} · {{ count($subset) }} solicitudes como máximo</b>
    @foreach($quote['lines'] as $key=>$line)
    <p>{{ $key }} · {{ $line['provider'] }} · {{ $line['model'] }} {{ $line['ready']?'':'· Sin configurar' }}</p>
    <small>{{ \App\Services\Creative\Dispatch::prompt($diagnosticBrief,$subset[$key],$kind) }}</small>
    @endforeach
    <input type="hidden" name="calls" value="{{ count($subset) }}">
    @if($quote['total']===null)
        <label><input type="checkbox" required name="unknown" value="1"> Acepto el coste desconocido y el límite de solicitudes</label>
    @endif
    @if($quote['known'])
        <label>Reserva estimada · {{ \App\Services\Creative\Budget::usd($quote['known']) }}<input name="budget" required type="hidden" value="{{ $quote['known'] }}" min="{{ $quote['known'] }}"></label>
    @endif
    @if(\App\Services\Creative\BatchQueue::replacement($subset[$slot], $kind))
        <label><input type="checkbox" required name="replace" value="1"> Confirmo sustituir {{ $slot }} v{{ $subset[$slot]['version'] }} y retirar su aprobación</label>
    @endif
    <label><input type="checkbox" name="consent" value="1" required> Revisé los datos públicos y autorizo este gasto y destino</label>
    <button name="action" value="queue">Generar {{ $kind==='image'?'imagen':'texto' }}</button>
</form>
@endforeach
</details>
@endif
