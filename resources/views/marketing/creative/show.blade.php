@extends('marketing.creative.base')
@section('studio')
@php
    $brief=$item->brief;
    $states=['review'=>'Por revisar','draft'=>'Borrador','approved'=>'Aprobada','error'=>'Error','queued'=>'En espera'];
    $approved=count(array_filter($cards,fn($card)=>$card['state']==='approved'));
@endphp
<div class="top"><div><span class="eyebrow">{{ $brief['channel']==='Ambos'?'Instagram + Facebook':$brief['channel'] }} · 1080 × 1350</span>
<h2 class="studio-title">{{ $brief['grid_name'] ?? 'Parrilla inicial' }}</h2></div><span class="pill">{{ $approved }} de {{ $brief['count'] }} aprobadas</span></div>
<p>Campaña · {{ $brief['name'] }}</p>
@if(!empty($brief['starts']))<p>Periodo · {{ $brief['starts'] }} al {{ $brief['ends'] }}</p>@endif
<p>{{ $brief['objective'] }}</p>
<details class="paper"><summary>Estrategia y ficha comercial · Dante Valerio</summary>
<p><b>Audiencia</b> · {{ $brief['audience'] }}</p><p><b>Oferta</b> · {{ $brief['offer'] }}</p>
<p><b>Indicador</b> · {{ $brief['indicator'] }}</p>
@foreach($cards as $key=>$proposal)
@if($proposal['selected'])<p>{{ $key }} · {{ $proposal['palabra'] }} · {{ $proposal['respuesta_sugerida'] }}</p>@endif
@endforeach
<small>Preguntas internas del Community Manager. Sin envío ni publicación.</small></details>
<p class="notice">{{ $brief['compare']==='providers'?'Mismo prompt para dos proveedores. Los bocetos coinciden hasta recibir imágenes.':'Compara A y B en cada columna y elige una por pieza.' }}
@if(collect($cards)->contains(fn($card)=>!$card['image'])) Los bocetos simulados no incluyen imágenes reales. @endif
@if(!$logo) Falta un logotipo oficial con uso local autorizado. @endif</p>
@include('marketing.creative.batches')
<div class="proposals pieces-{{ $brief['count'] }}" data-palette="{{ json_encode($palette) }}" data-logo="{{ $logo?route('marketing.download',[$brand,$logo->id,'preview'=>1]):'' }}" data-cta="{{ $brief['cta'] }}">
@foreach(['A','B'] as $letter)
@foreach($cards as $slot=>$card)
@continue(!str_ends_with($slot,$letter))
@php($review=$reviews[$slot])
<article class="proposal {{ $card['selected']?'picked':'' }}" id="{{ $slot }}" data-card="{{ json_encode($card,JSON_UNESCAPED_UNICODE) }}">
    <div class="top"><b>{{ substr($slot,1,2) }} · {{ $letter }} @if($card['selected']) ✓ Elegida @endif</b><span class="state {{ $card['state'] }}">{{ $states[$card['state']] }} · v{{ $card['version'] }}</span></div>
    <canvas width="1080" height="1350" aria-label="{{ $card['titular'] }}"></canvas>
    <div class="body">
    <h3>{{ $card['goal'] }}</h3>
    @if($date = $brief['dates'][(int) substr($slot,1,2)-1] ?? null)
        <p>Fecha prevista · {{ $date }}</p>
    @endif
    <small>{{ $card['provider'] }} · {{ $card['model'] }} · {{ $card['cost']===null?'Coste desconocido':($card['cost']?'Reserva '.number_format($card['cost']/100,2).' USD':'Sin gasto de imagen') }} · Destino {{ $card['target'] }}</small>
    @if(isset($card['copy_model']))
        <small>Texto · {{ $card['copy_model'] }} · {{ $card['copy_cost']===null?'Coste desconocido':'Reserva '.number_format($card['copy_cost']/100,2).' USD' }}</small>
        <details><summary>Estrategia propuesta</summary>
            @foreach($card['estrategia'] as $key=>$value)<p><b>{{ ucfirst($key) }}</b> · {{ $value }}</p>@endforeach
        </details>
    @endif
    <p>{{ $card['texto'] }}</p>
    @if($card['note'])<p class="warn">Cambios solicitados · {{ $card['note'] }}</p>@endif
    @if($card['state']==='error')<p class="warn">Solicitud fallida o cancelada. Conservamos la última propuesta. Verifica el gasto antes de repetir.</p>@endif
    <p class="analysis"><b>Analista</b> · {{ $review['reason'] }}</p>
    @foreach($review['errors'] as $error)<p class="warn">{{ $error }}</p>@endforeach
    @foreach($review['scope'] as $code=>$scope)
        <details><summary>Alcance · {{ $code }}</summary>@foreach(\Illuminate\Support\Arr::flatten($scope) as $fact)<p>{{ $fact }}</p>@endforeach</details>
    @endforeach
    <form method="post">
        @include('marketing.creative.stamp')
        @if($card['state']==='queued')
            @unless($batches->contains(fn ($b) => $b->jobs->where('slot',$slot)->where('state','sent')->isNotEmpty()))
                <button name="action" value="cancel">Cancelar reserva</button>
            @endunless
        @elseif(!$card['selected'])
            <button class="primary" name="action" value="select">Elegir variante {{ $letter }}</button>
        @else
            @if(!in_array($card['state'],['approved','error']) && !$review['errors'])
                <input type="hidden" name="fingerprint" value="{{ $review['fingerprint'] }}">
                <label><input type="checkbox" name="reviewed" value="1"> Verifiqué el arte, el texto y el alcance</label>
                <button class="primary" name="action" value="approve">Aprobar versión {{ $card['version'] }}</button>
            @endif
            <button name="action" value="regenerate">Regenerar boceto</button>
        @endif
    </form>
    @if($card['state']!=='queued')
    <details><summary>Editar o solicitar cambios</summary>
        <form method="post">@include('marketing.creative.stamp')
            @include('marketing.creative.copy',['piece'=>$card])
            <button name="action" value="edit">Guardar nueva versión</button>
        </form>
        <form method="post">@include('marketing.creative.stamp')
            <label>Instrucción de revisión<textarea name="note" maxlength="240" required></textarea></label>
            <button name="action" value="changes">Solicitar cambios</button>
        </form>
    </details>
    @endif
    <details><summary>Dirección creativa · Elías Vértice</summary><p>{{ $card['prompt'] }}</p></details>
    <div class="exports"><button type="button" data-png disabled>Descargar PNG</button><button type="button" data-txt>Texto y prompt</button></div>
    @if($card['state']!=='queued' && !\App\Services\Creative\BatchQueue::uncertain($item,$slot))
        @include('marketing.creative.order',['subset'=>[$slot=>$card]])
    @endif
    </div>
</article>
@endforeach
@endforeach
</div>
<section class="paper" id="dispatch">
    <h2>Procesamiento externo</h2>
    <p>El proveedor solo recibe el prompt confirmado. No incluyas contactos, secretos ni originales. La autorización de lectura de memoria es independiente.</p>
    @if(!config('creative.enabled'))
        <p class="notice">Proveedores reales apagados. Puedes revisar y descargar las composiciones y los textos sin gasto.</p>
    @endif
    @if(config('creative.enabled') || $item->token_hash)
        <form method="post" id="service">@include('marketing.creative.stamp',['slot'=>null])
        @if($item->token_hash)
            <p>Identidad creativa válida hasta {{ $item->expires_at }}. Al revocarla se cancelan los pendientes. Los envíos en curso requieren conciliación.</p>
            <button name="action" value="revoke">Revocar acceso creativo</button>
        @else
            <label><input type="checkbox" name="confirm" value="1" required> Autorizar a n8n durante 7 días solo para trabajos confirmados de esta parrilla</label>
            <button name="action" value="grant">Emitir acceso creativo</button>
        @endif
        </form>
        <div hidden id="issued"><label>Copia una sola vez a la credencial privada de n8n<input readonly autocomplete="off"></label><button type="button">Ocultar y continuar</button></div>
        @foreach($jobs as $job)
            <p>{{ $job->slot }} · {{ $job->provider }} · {{ $job->kind }} · {{ now()->gte($job->expires_at)?'Vencido · cancela para continuar':($job->state==='waiting'?'Listo para reclamar':'Reservado') }} · <code>{{ $job->uuid }}</code></p>
        @endforeach
        <p>Los trabajos manuales usan JS-MKT-001. Los lotes se consultan arriba.</p>
    @endif
</section>
@endsection
