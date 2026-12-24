@php
    $origin = !$record ? [] : ($record->state() === 'draft'
        ? ['draft' => $record->id, 'revision' => $record->revision] : ['from' => $record->id]);
    $config = ['catalog' => $catalog, 'selection' => $record?->selection, 'origin' => $origin,
        'limit' => \App\Services\QuoteCalculator::MAX_PROPOSALS,
        'calculate' => route('calculator.calculate'), 'save' => route('calculator.save')];
@endphp
<script type="application/json" id="config">{!! Illuminate\Support\Js::encode($config) !!}</script>
