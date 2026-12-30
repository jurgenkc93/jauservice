@extends('marketing.creative.base')
@section('studio')
@php
    $brief=$item->brief;
    $groups=\App\Services\Creative\Studio::variantsByPiece($cards);
    $states=['review'=>'Por revisar','draft'=>'Por revisar','approved'=>'Aprobada','error'=>'Por revisar','queued'=>'Por revisar'];
    $approved=count(array_filter($cards,fn($card)=>$card['state']==='approved'));
@endphp
<div class="top"><div><span class="eyebrow">{{ $brief['channel']==='Ambos'?'Instagram + Facebook':$brief['channel'] }} · 1080 × 1350</span>
<h2 class="studio-title">{{ $brief['grid_name'] ?? 'Parrilla inicial' }}</h2></div><span class="pill">{{ $approved }} de {{ $brief['count'] }} aprobadas</span></div>
<p>Campaña · @if($plan)<a class="parent-campaign" href="{{ route('creative.index',[$brand,'campana'=>$plan->uuid]) }}">{{ $plan->strategy['name'] }}</a>@else{{ $brief['name'] }}@endif</p>
<p>{{ $brief['count'] }} {{ $brief['count']==1?'publicación':'publicaciones' }} · {{ count($cards) }} {{ count($cards)===1?'propuesta':'propuestas' }}</p>
@if(!empty($brief['starts']))<p>Periodo · {{ $brief['starts'] }} al {{ $brief['ends'] }}</p>@endif
<p>{{ $brief['objective'] }}</p>
@include('marketing.creative.dashboard')
@include('marketing.creative.direction')
<details class="paper"><summary>Estrategia y ficha comercial · Dante Valerio</summary>
<p><b>Audiencia</b> · {{ $brief['audience'] }}</p><p><b>Oferta</b> · {{ $brief['offer'] }}</p>
<p><b>Indicador</b> · {{ $brief['indicator'] }}</p>
@foreach(['strategy'=>'Estrategia','distribution'=>'Distribución','instructions'=>'Indicaciones','notes'=>'Notas de parrilla'] as $field=>$label)
    @if(!empty($brief[$field]))<p><b>{{ $label }}</b> · {{ $brief[$field] }}</p>@endif
@endforeach
@if(!empty($brief['reference']))
    <p>Referencia conceptual · Mosaico editorial de doce publicaciones. Sin autoridad comercial.</p>
    @foreach($brief['reference_assets'] ?? [] as $id)
        @if($assets->has($id))
            <p>Referencia local · {{ $assets[$id]->description }}</p>
            <img loading="lazy" width="160" alt="{{ $assets[$id]->description }}" src="{{ route('marketing.download',[$brand,$assets[$id]->id,'preview'=>1]) }}">
        @endif
    @endforeach
@endif
@foreach($cards as $key=>$proposal)
@if($proposal['selected'])<p>{{ $key }} · {{ $proposal['palabra'] }} · {{ $proposal['respuesta_sugerida'] }}</p>@endif
@endforeach
<small>Preguntas internas del Community Manager. Sin envío ni publicación.</small></details>
<p class="notice">Puedes añadir variantes a una sola publicación, hasta cuatro en total por pieza. El feed conserva tu elección o muestra A.
@if($brief['compare']==='providers') A y B comparan dos proveedores con el mismo prompt. @endif

@if(!$logo) Falta un logotipo oficial con uso local autorizado. @endif</p>
@include('marketing.creative.board')
<section id="posts" data-panel="posts">
<div class="top"><h3>Publicaciones y variantes</h3><button type="button" data-all>Mostrar todas</button></div>
<div class="proposals pieces-{{ $brief['count'] }}" data-palette="{{ json_encode($palette) }}" data-logo="{{ $logo?route('marketing.download',[$brand,$logo->id,'preview'=>1]):'' }}" data-cta="{{ $brief['cta'] }}">
@foreach($feed as $piece=>$chosen)
<div class="piece-options variants-{{ count($groups[$piece]) }}" data-options="{{ $piece }}">
@foreach($groups[$piece] as $letter=>$slot)
@php($card=$cards[$slot])
@php($review=$reviews[$slot])
<article class="proposal {{ $card['selected']?'picked':'' }}" id="{{ $slot }}" data-card="{{ json_encode($card,JSON_UNESCAPED_UNICODE) }}">
    <div class="top"><b>{{ $piece }} · {{ $letter }} @if($card['selected']) ✓ Elegida @endif</b><span class="state {{ $card['state'] }}">{{ $states[$card['state']] }} · v{{ $card['version'] }}</span></div>
    <div class="art-view" data-view="final">
        @if($card['image'])<img hidden loading="lazy" alt="Imagen original sin composición" src="{{ $card['image'] }}">@endif
        <canvas width="1080" height="1350" aria-label="{{ $card['titular'] }}"></canvas>
    </div>
    <div class="body">
    <p><b>Imagen · {{ $snapshot['labels'][$slot]['image'] }}</b> · Texto · {{ $snapshot['labels'][$slot]['text'] }}</p>
    @include('marketing.creative.design')
    @if(isset($card['based_on']))
        <small>Alternativa de {{ $card['based_on'] }} · v{{ $card['source_version'] }}</small>
    @endif
    @include('marketing.creative.add-variant',['compact'=>false])
    <h3>{{ $card['goal'] }}</h3>
    @if($date = array_key_exists('date',$card) ? $card['date'] : ($brief['dates'][(int) substr($piece,1)-1] ?? null))
        <p>Fecha prevista · {{ $date }}</p>
    @endif
    <small>{{ $card['provider'] }} · {{ $card['model'] }} · {{ $card['cost']===null?'Coste desconocido':($card['cost']?'Estimación inicial '.number_format($card['cost']/100,2).' USD':'Sin gasto de imagen') }} · Destino {{ \App\Services\Creative\Generation::LABELS[$card['target']] }}</small>
    @if(isset($card['copy_model']))
        <small>Texto · {{ $card['copy_model'] }} · {{ $card['copy_cost']===null?'Coste desconocido':'Estimación inicial '.number_format($card['copy_cost']/100,2).' USD' }}</small>
        <details><summary>Estrategia propuesta</summary>
            @foreach($card['estrategia'] as $key=>$value)<p><b>{{ ucfirst($key) }}</b> · {{ $value }}</p>@endforeach
        </details>
    @endif
    @if(!empty($card['direccion']) && $controls['visual'])
        <form method="post">@include('marketing.creative.stamp')
            <input type="hidden" name="direction" value="{{ $card['direccion'] }}">
            <button name="action" value="changes">Revisar sugerencia de IA · {{ \App\Services\Creative\GridPlanner::DIRECTIONS[$card['direccion']] }}</button>
        </form>
    @endif
    <p><b>Hook</b> · {{ $card['titular'] }}</p>
    <p>{{ $card['texto'] }}</p>
    <p><b>CTA</b> · {{ $card['cta'] ?? $brief['cta'] }}</p>
    <small>{{ $catalog['products'][$card['product'] ?? '']['name'] ?? $card['subject'] ?? 'Sin producto' }} {{ $review['price'] }} {{ $review['terms'] }}</small>
    @if($card['note'])<p class="warn">Cambios solicitados · {{ $card['note'] }}</p>@endif
    @if($card['state']==='error')<p class="warn">Solicitud fallida o cancelada. Conservamos la última propuesta. Verifica el gasto antes de repetir.</p>@endif
    <p class="analysis"><b>Analista</b> · {{ $review['reason'] }}</p>
    @foreach($review['errors'] as $error)<p class="warn">{{ $error }}</p>@endforeach
    @foreach($review['scope'] as $code=>$scope)
        <details><summary>Alcance · {{ $code }}</summary>@foreach($scope as $label=>$fact) @if($label!=='Referencia')<p>{{ $label }} · {{ is_array($fact)?implode(' · ',$fact):$fact }}</p>@endif @endforeach</details>
    @endforeach
    <form method="post">
        @include('marketing.creative.stamp')
        @if($card['approval'] || (!$card['selected'] && $cards[$chosen]['approval']))
            <label><input type="checkbox" name="replace" value="1"> Confirmo retirar la aprobación si sustituyo esta versión.</label>
        @endif
        @if($card['state']==='queued')
            @unless($batches->contains(fn ($b) => $b->jobs->where('slot',$slot)->where('state','sent')->isNotEmpty()))
                <button name="action" value="cancel">Cancelar solicitud</button>
            @endunless
        @elseif(!$card['selected'])
            <button class="primary" name="action" value="select">Elegir variante {{ $letter }}</button>
        @else
            @if(!in_array($card['state'],['approved','error']) && !$review['errors'])
                <input type="hidden" name="fingerprint" value="{{ $review['fingerprint'] }}">
                @if(($card['original']['trace']['composition']['mode']??null)==='generative' || $card['composition']['mode']==='generative')
                    <label><input type="checkbox" required name="verified_art" value="1"> Verifiqué ortografía, logotipos, producto, oferta, precios, promoción y condiciones.</label>
                @endif
                <label><input type="checkbox" name="reviewed" value="1"> Verifiqué el arte, el texto y el alcance</label>
                <button class="primary" name="action" value="approve">Aprobar versión {{ $card['version'] }}</button>
            @endif
            <button name="action" value="regenerate">Regenerar boceto</button>
        @endif
    </form>
    @if($card['state']!=='queued')
    <details data-copy-editor><summary>Editar o solicitar cambios</summary>
        <form method="post">@include('marketing.creative.stamp')
            @include('marketing.creative.copy',['piece'=>$card])
            @include('marketing.creative.metadata')
            <button name="action" value="edit">Guardar nueva versión</button>
        </form>
        <form method="post">@include('marketing.creative.stamp')
            <label>Instrucción de revisión<textarea name="note" maxlength="240" required></textarea></label>
            <button name="action" value="changes">Solicitar cambios</button>
        </form>
    </details>
    @endif
    @if(isset($history[$slot]))
        <details><summary>Ver versión anterior e historial</summary>
        @foreach($history[$slot] as $version)
            <form method="post">@include('marketing.creative.stamp')
                <input type="hidden" name="restore" value="{{ $version->version }}">
                <button name="action" value="restore">Revisar v{{ $version->version }} · {{ $version->created_at }}</button>
            </form>
        @endforeach</details>
    @endif
    @if($card['note'] && $controls['feedback'])
        <form method="post">@include('marketing.creative.stamp')
            <button name="action" value="suggest">Proponer como preferencia</button>
        </form>
    @endif
    <details><summary>Dirección creativa · Elías Vértice</summary><p>{{ $card['prompt'] }}</p></details>
    <div class="exports"><button type="button" data-png disabled>Descargar publicación · PNG</button><button type="button" data-txt>Texto y prompt</button></div>
    @if($card['state']!=='queued' && !in_array($slot,$unsettled,true))
        @include('marketing.creative.order',['subset'=>[$slot=>$card]])
    @endif
    </div>
</article>
@endforeach
</div>
@endforeach
</div>
</section>
@include('marketing.creative.batches')
<section class="paper" id="dispatch">
    <h2>Configuración de generación</h2>
    @include('marketing.creative.settings')
    <h3 id="pilot">Generar imagen de prueba</h3>
    <p>Para la validación inicial, conecta esta parrilla y abre el diagnóstico en una variante. El diagnóstico requiere ejecución manual por el administrador. La conexión dedicada tiene prioridad sobre la de marca.</p>
    <p>El proveedor solo recibe el prompt confirmado. No incluyas contactos, secretos ni originales. La autorización de lectura de memoria es independiente.</p>
    @if(!config('creative.enabled'))
        <p class="notice">Proveedores reales apagados. Puedes revisar y descargar las composiciones y los textos sin gasto.</p>
    @endif
    @if(config('creative.enabled') || $item->token_hash)
        <form method="post" id="service">@include('marketing.creative.stamp',['slot'=>null])
        @if($item->token_hash)
            <p>Conexión dedicada hasta {{ $item->expires_at }}. Al revocarla se cancelan los pendientes. Los envíos en curso requieren conciliación.</p>
            @if($item->expires_at?->isFuture())
                <label><input type="checkbox" name="confirm" value="1"> Confirmo extender la conexión de esta parrilla</label>
                <button name="action" value="renew">Renovar por 7 días</button>
            @elseif(config('creative.enabled'))
                <label><input type="checkbox" name="confirm" value="1"> Confirmo sustituir la conexión vencida.</label>
                <button name="action" value="grant">Volver a conectar por 7 días</button>
            @endif
            <button name="action" value="revoke">Desconectar esta parrilla</button>
        @else
            <label><input type="checkbox" name="confirm" value="1" required> Autorizar a n8n durante 7 días solo para trabajos confirmados de esta parrilla</label>
            <button name="action" value="grant">Conectar servicio de generación</button>
        @endif
        </form>
        <div hidden id="issued"><label>Copia una sola vez a la credencial privada de n8n<input readonly autocomplete="off"></label><button type="button">Ocultar y continuar</button></div>
        <details><summary>Diagnóstico de solicitudes manuales</summary>
        @foreach($jobs as $job)
            <p>{{ $job->slot }} · {{ $job->provider }} · {{ $job->kind }} · {{ now()->gte($job->expires_at)?'Vencido · cancela para continuar':($job->state==='waiting'?'Pendiente de procesamiento manual':'Reservado') }} · <code>{{ $job->uuid }}</code></p>
        @endforeach
        <p>Los trabajos manuales usan JS-MKT-001. Los lotes se consultan arriba.</p></details>
    @endif
</section>
@endsection
