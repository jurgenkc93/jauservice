@php
    $usd = \App\Services\Creative\Budget::class;
@endphp
<div data-signal="{{ $snapshot['signal'] }}" @if($snapshot['live']) data-pending @endif>
    @if($snapshot['live'])<p role="status">{{ $snapshot['live'] }} solicitudes pendientes o en curso. La parrilla se actualizará automáticamente.</p>@endif
</div>
@foreach($batches as $batch)
    @php
        $counts = $batch->counts;
        $pending = $counts['total'] - $counts['finished'];
        $url = route('creative.show',[$brand,$item->uuid]);
        $actions = route('creative.batches.change',[$brand,$item->uuid]);
    @endphp
    <article class="batch-line" id="batch-{{ $batch->uuid }}" @if($pending) data-pending @endif>
        <div class="top">
            <strong>{{ $batch->jobs->first()?->kind==='text'?'Textos':'Imágenes' }} · {{ $batch->created_at }}</strong>
            <a href="{{ $url }}#batches" data-refresh-grid>Actualizar parrilla</a>
        </div>
        <progress max="{{ $counts['total'] }}" value="{{ $counts['finished'] }}" aria-label="Tareas terminadas"></progress>
        <p class="notice">
            @if($batch->notice)<a href="{{ $url }}#batch-{{ $batch->uuid }}">Lote finalizado</a> · @endif
            {{ $counts['finished'] }}/{{ $counts['total'] }} tareas terminadas · {{ $counts['images'] }} {{ $counts['images'] === 1 ? 'imagen obtenida' : 'imágenes obtenidas' }} · {{ $counts['texts'] }} {{ $counts['texts'] === 1 ? 'texto' : 'textos' }} ·
            {{ $counts['errors'] }} {{ $counts['errors'] === 1 ? 'error' : 'errores' }} · {{ $counts['cancelled'] }} {{ $counts['cancelled'] === 1 ? 'cancelada' : 'canceladas' }} · {{ $counts['uncertain'] }} por conciliar
        </p>
        <small>Estimado {{ $usd::usd($batch->estimate) }} · Reservado {{ $usd::usd($batch->reserved) }}
            @if($batch->jobs->whereNotNull('actual_usd_cents')->count()) · Cobros verificados {{ $usd::usd($batch->jobs->sum('actual_usd_cents')) }} @endif
        </small>
        @foreach($batch->jobs as $job)
            <div class="batch-row">
                <a href="{{ $url }}#{{ $job->slot }}" data-refresh-grid>{{ $job->slot }} · v{{ $job->version }}</a>
                <span>{{ $job->provider }} · {{ $job->model }} · intento {{ $job->attempt }}</span>
                <b>{{ \App\Services\Creative\BatchQueue::STATES[$job->state] }}</b>
                <small>{{ $job->actual_usd_cents !== null ? 'Verificado '.$usd::usd($job->actual_usd_cents) : ($job->released_at ? 'Liberado' : 'Reserva '.$usd::usd($job->reserved_usd_cents)) }}</small>
            </div>
            @if(in_array($job->state,['uncertain','done']) && $job->actual_usd_cents===null)
                @include('marketing.creative.reconcile')
            @endif
        @endforeach
        @if($batch->jobs->whereIn('state',['waiting','reserved'])->count())
            <form method="post" action="{{ $actions }}">@csrf
                <input type="hidden" name="uuid" value="{{ $batch->uuid }}">
                <button name="operation" value="cancel">Cancelar pendientes sin enviar</button>
            </form>
        @endif
        @if($batch->jobs->contains(fn($j)=>$j->state==='error' && $j->released_at && $j->attempt<3 && !\App\Services\Creative\BatchQueue::replacement($item->cards[$j->slot],$j->kind) && $item->cards[$j->slot]['version']===$j->version))
            <form method="post" action="{{ route('creative.batches.preview',[$brand,$item->uuid]) }}">@csrf
                <input type="hidden" name="kind" value="{{ $batch->jobs->first()->kind }}">
                <input type="hidden" name="retry" value="{{ $batch->uuid }}">
                <button name="mode" value="retry">Revisar reintento seguro</button>
            </form>
        @endif
    </article>
@endforeach
