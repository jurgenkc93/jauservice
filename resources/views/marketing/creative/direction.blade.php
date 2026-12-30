<details class="paper direction" id="direction" @if($pendingMaster) open @endif>
    <summary>Dirección creativa · {{ $master['art'] }} · v{{ $master['version'] }} · {{ $master['approved']?'Aprobada':'Propuesta' }}</summary>
    <h3>{{ $master['concept'] }}</h3>
    <p>{{ $master['objective'] }}</p>
    <div class="swatches">@foreach($master['palette'] as $hex)<span>{{ $hex }}</span>@endforeach</div>
    <p>Tipografía · {{ implode(' · ',$master['fonts']) }}</p>
    @foreach(['photo'=>'Fotografía','lighting'=>'Iluminación','people'=>'Personas','products'=>'Producto','mockups'=>'Mockups','composition'=>'Composición','distribution'=>'Distribución','rhythm'=>'Ritmo','forbidden'=>'Restricciones','continuity'=>'Continuidad','acceptance'=>'Revisión'] as $k=>$label)
        <p><b>{{ $label }}</b> · {{ $master[$k] }}</p>
    @endforeach
    <p>Variaciones permitidas · {{ implode(', ',$master['variation']) }}. El mosaico y {{ count($master['references']['assets']) }} referencias de marca orientan el arte sin autorizar precios.</p>
    @php($outdated=collect($cards)->filter(fn($c)=>($c['intent']['master']??0)!==$master['version']))
    @if($outdated->count())
        <p class="warn">Revisión de dirección pendiente · {{ $outdated->keys()->join(', ') }}. Las versiones anteriores permanecen intactas.</p>
    @endif
    @if($pendingMaster)
        <div class="notice"><b>Propuesta v{{ $pendingMaster['next']['version'] }}</b>
            <p>{{ $pendingMaster['next']['concept'] }} · {{ $pendingMaster['next']['art'] }} · {{ $pendingMaster['next']['lighting'] }}</p>
            <p>Actualiza la dirección de la parrilla. Cada pieza conserva su versión hasta que la revises.</p>
        </div>
    @endif
    @if(!$master['approved'] || $pendingMaster)
        <form method="post">@include('marketing.creative.stamp',['slot'=>null])
            @if($pendingMaster)<input type="hidden" name="proposal" value="{{ $pendingMaster['token'] }}">@endif
            <button name="action" value="approve_master">Aprobar dirección {{ $pendingMaster?'propuesta':'actual' }}</button>
        </form>
    @endif
    <form method="post">@include('marketing.creative.stamp',['slot'=>null])
        <label>Ajustar dirección<textarea name="note" maxlength="220" required placeholder="Usa luz cálida y dirección aspiracional"></textarea></label>
        <button name="action" value="propose_master">Revisar propuesta sin gasto</button>
    </form>
    @foreach(array_reverse($brief['master_history']??[]) as $past)
        <p>v{{ $past['version'] }} · {{ $past['concept'] }} · {{ $past['art'] }} · {{ $past['lighting'] }}</p>
    @endforeach
</details>
