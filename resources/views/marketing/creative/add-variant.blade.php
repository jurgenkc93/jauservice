@php($next = \App\Services\Creative\Studio::nextVariant($groups[$piece]))
@if($next && $cards[$slot]['state'] !== 'queued' && !in_array($slot, $unsettled, true))
    <form method="post" class="add-variant">
        @include('marketing.creative.stamp')
        <button name="action" value="add_variant" aria-label="Crear variante {{ $next }} de {{ $piece }} a partir de {{ $slot }} sin gasto">
            ＋ {{ $compact ? 'Variante' : 'Crear variante' }} {{ $next }}
        </button>
        @unless($compact)
            <small>Nuevo boceto sin gasto. Conserva esta versión y la selección del feed.</small>
        @endunless
    </form>
@endif
