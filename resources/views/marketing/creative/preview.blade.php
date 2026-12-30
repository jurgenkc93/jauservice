@extends('marketing.creative.base')
@section('title','Autorizar lote')
@section('studio')
@php
    $single = count($preview['lines']) === 1;
    $back = route('creative.show', [$brand,$item->uuid]).'#'.($single ? array_key_first($preview['lines']) : 'batches');
@endphp
<a href="{{ $back }}">← Volver a la parrilla</a>
<section class="paper batches">
    <span class="eyebrow">{{ $brand->name }} · {{ $plan->strategy['name'] }}</span>
    <h2 class="studio-title">{{ $item->brief['grid_name'] ?? 'Parrilla inicial' }}</h2>
    <h2>{{ $preview['kind']==='image' ? 'Solo imágenes' : 'Solo textos' }} · máximo {{ count($preview['lines']) }} {{ $single ? 'llamada' : 'llamadas' }}</h2>
    <p>Importes en centavos de USD. La reserva es una estimación, no un cobro confirmado. Revisa cada prompt y retira cualquier dato privado.</p>
    @foreach($preview['lines'] as $key=>$line)
        <div class="batch-line">
            <strong>{{ $key }} · v{{ $line['version'] }} → v{{ $line['version']+1 }} · intento {{ $line['attempt'] }}</strong>
            <span>{{ $line['provider'] }} · {{ $line['model'] }} · {{ $line['cents'] ?? 'Sin tarifa' }}</span>
            <p>{{ $line['prompt'] }}</p>
        </div>
    @endforeach
    <div class="notice">
        <b>Reserva total estimada · {{ $preview['total'] ?? 'Sin calcular' }}</b>
        @foreach(collect($preview['lines'])->groupBy(fn ($line,$key) => substr($key,0,-1)) as $piece=>$variants)
            <p>{{ $piece }} · {{ $variants->contains(fn ($variant) => $variant['cents'] === null) ? 'Sin tarifa completa' : $variants->sum('cents').' centavos USD' }}</p>
        @endforeach
        @foreach($preview['budgets'] as $provider=>$budget)
            <p>{{ $provider }} · {{ $preview['month'] }} · Comprometido {{ $budget['used'] }} de {{ $budget['limit'] }} · Lote {{ $budget['amount'] }}</p>
        @endforeach
    </div>
    @foreach($preview['issues'] as $issue)<p class="warn">{{ $issue }}</p>@endforeach
    @unless($preview['issues'])
        <form action="{{ route('creative.batches.change', [$brand,$item->uuid]) }}" method="post">
            @csrf
            <input type="hidden" name="operation" value="confirm">
            @foreach(['uuid','mode','kind','until','signature','retry'] as $field)
                @isset($preview[$field])<input type="hidden" name="{{ $field }}" value="{{ $preview[$field] }}">@endisset
            @endforeach
            @foreach(array_keys($preview['lines']) as $key)<input type="hidden" name="slots[]" value="{{ $key }}">@endforeach
            <input type="hidden" name="budget" value="{{ $preview['total'] }}">
            @if($preview['mode']==='replace')
                <label><input type="checkbox" required name="replace" value="1"> Confirmo regenerar {{ array_key_first($preview['lines']) }}, sustituir el resultado y retirar su aprobación anterior.</label>
            @endif
            <label><input type="checkbox" required name="consent" value="1"> Autorizo los destinos, prompts y un máximo de {{ $preview['total'] }} centavos USD. Revisaré las versiones antes de aprobarlas.</label>
            <button class="primary">{{ $single ? 'Autorizar solo '.array_key_first($preview['lines']) : 'Autorizar lote' }}</button> <small>Vista previa válida 15 minutos. Sin publicación automática.</small>
        </form>
    @endunless
</section>
@endsection
