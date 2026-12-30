@if(session('generation_notice'))<p role="status" class="notice">{{ session('generation_notice') }}</p>@endif
<section id="budget" class="paper">
    <details @if(session('generation_notice')) open @endif>
        <summary>Preferencias y presupuesto de {{ $brand->name }} · {{ \App\Services\Creative\Budget::month($brand) }}</summary>
        @foreach(['openai'=>'OpenAI','gemini'=>'Gemini'] as $provider=>$label)
            @php
                $ledger = \App\Services\Creative\Budget::balance($brand,$provider);
                $limit = min(\App\Services\Creative\Budget::limit($brand,$provider), $generation['caps'][$provider] ?? PHP_INT_MAX);
            @endphp
            <h3>{{ $label }}</h3>
            @include('marketing.creative.balance',['balance'=>$ledger,'ceiling'=>$limit])
        @endforeach
        <form method="post" action="{{ route('creative.settings',$brand) }}">@csrf
            <input type="hidden" name="revision" value="{{ $generation['revision'] }}">
            @if($plan)<input type="hidden" name="plan" value="{{ $plan->uuid }}">@endif
            <h3>Nuevas campañas y parrillas</h3>
            @include('marketing.creative.providers',['imageField'=>'image','textField'=>'text','imageValue'=>$generation['image'],'textValue'=>$generation['text']])
            <label>Variantes por publicación<select name="variants">
                @foreach(range(1,4) as $value)<option @selected($generation['variants']==$value)>{{ $value }}</option>@endforeach
            </select></label>
            <p>Solo bocetos permite preparar contenido local sin envío. Los textos externos requieren Gemini. Cada gasto requiere autorización.</p>
            <h3>Límites adicionales en USD</h3>
            <small>Un campo vacío elimina ese límite adicional. Cero bloquea el gasto. Siempre se respeta el límite más bajo, incluidos los del servidor.</small>
            <div class="fields">
            @foreach(\App\Services\Creative\Generation::CAPS as $name=>$label)
                @continue(!$plan && $name==='campaign')
                @php($cap = $generation['caps'][$name==='campaign'?'campaign_'.$plan->id:$name] ?? null)
                <label>{{ $label }}<input name="caps[{{ $name }}]" type="number" min="0" step=".01" max="9999999.99" value="{{ $cap===null?'':number_format($cap/100,2,'.','') }}"></label>
            @endforeach
            </div>
            <label><input type="checkbox" name="confirm" required value="1"> Autorizo estas preferencias y límites para la marca.</label>
            <button name="operation" value="settings">Guardar preferencias</button>
        </form>
    </details>
</section>
<section class="paper" id="connection">
    <details>
        <summary>Servicio de la marca · {{ $generation['until']?->isFuture()?'Conectado hasta '.$generation['until']:($generation['service']?'Conexión vencida':'Sin conectar') }}</summary>
        <p>Una conexión para todas las parrillas de la marca sin conexión dedicada. Solo puede procesar solicitudes autorizadas. La renovación conserva la credencial y requiere confirmación.</p>
        <form method="post" id="brand-service" action="{{ route('creative.settings',$brand) }}">@csrf
            <input type="hidden" name="revision" value="{{ $generation['revision'] }}">
            <label><input type="checkbox" required name="confirm" value="1"> Confirmo el cambio de conexión de {{ $brand->name }}.</label>
            @if($generation['until']?->isFuture())
                <button name="operation" value="renew">Renovar por 30 días</button>
                <button name="operation" value="disconnect">Desconectar servicio</button>
            @elseif(config('creative.enabled'))
                <button name="operation" value="connect">Conectar servicio de generación por 30 días</button>
            @else
                <p>El administrador debe habilitar la generación real.</p>
            @endif
        </form>
        <div hidden id="brand-issued"><label>Administración · Copia una sola vez a la credencial privada de n8n<input readonly autocomplete="off"></label><button type="button">Ocultar y continuar</button></div>
    </details>
</section>
