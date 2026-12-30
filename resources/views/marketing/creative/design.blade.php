@php
    $design=$card['composition'];
    $origin=$card['original']??null;
    $needsReview=($card['intent']['master']??0)!==$master['version'];
    $canWork=$card['state']!=='queued' && !in_array($slot,$unsettled,true);
    $canChange=$canWork && !$card['approval'];
    $free=count(\App\Services\Creative\Studio::VARIANTS)-count($groups[$piece]);
@endphp
<div class="visual-tools">
    @if($card['image'])
        <div class="art-tabs" role="group" aria-label="Revisar imagen">
            <button type="button" data-look="original">Ver original</button>
            <button type="button" data-look="final" aria-pressed="true">Ver diseño final</button>
            <button type="button" data-look="compare">Comparar</button>
            <button type="button" data-look="sketch">{{ !empty($card['sketch_original'])?'Ver boceto inicial':'Ver boceto reconstruido' }}</button>
        </div>
        <p><span data-resolution></span> · {{ $card['provider'] }} · {{ $card['model'] }}</p>
        @if(isset($card['receipt']) && empty($card['asset']))
            <small>{{ $card['receipt']['at']??'Fecha sin registrar' }} · Estimado {{ \App\Services\Creative\Budget::usd($card['receipt']['estimated']) }} · Real {{ $card['receipt']['actual']===null?'por conciliar':\App\Services\Creative\Budget::usd($card['receipt']['actual']) }}</small>
            <a class="button" href="{{ $card['image'] }}" download="{{ $slot }}-original.{{ explode('/',$card['mime']??'image/png')[1] }}">Descargar original</a>
        @endif
        <p data-design-warning></p>
    @endif
    <details><summary>Dirección individual y trazabilidad</summary>
        @if($intent=$card['intent']??null)
            <p>Brief v{{ $intent['master'] }} · Pieza v{{ $intent['version'] }} · {{ $intent['goal'] }} · {{ $intent['concept'] }}</p>
            <p>{{ $intent['contribution'] }} · {{ $intent['message'] }}</p>
            <p>Vecinas · {{ implode(' · ',$intent['adjacent'])?:'Pieza única' }}</p>
        @endif
        <p>{{ \App\Services\Creative\Composition::MODES[$design['mode']] }} · {{ \App\Services\Creative\Composition::STYLES[$design['preset']] }} · v{{ $design['version'] }}</p>
        @if($origin)
            <p><b>Prompt de la fotografía original</b></p><p>{{ $origin['prompt'] }}</p>
            @if($trace=$origin['trace']??null)
                <p>Identidad v{{ $trace['identity'] }} · Estrategia v{{ $trace['strategy'] }} · Brief v{{ $trace['master'] }} · Composición v{{ $trace['composition']['version']??1 }}</p>
            @endif
        @elseif($card['image'])<p>Archivo anterior sin trazabilidad completa del prompt.</p>@endif
        @if($card['legacy_art'])<p>Versión aprobada con el compositor anterior. Crea una variante para conservarla.</p>@endif
    </details>
    @if($canChange)
        @if($needsReview)
            <form method="post">@include('marketing.creative.stamp')
                <button name="action" value="sync_design">Adoptar dirección actual · Conservar foto</button>
            </form>
        @endif
        <details class="composition-editor">
            <summary>Cambiar composición y ajustar encuadre</summary>
            <small>Edición local sin gasto. Guarda una nueva versión. La imagen original se conserva.</small>
            <form method="post" data-design-form>
                @include('marketing.creative.stamp')
                <input type="hidden" name="design" value="{}">
                <label>Modalidad<select data-prop="mode">
                    @foreach($master['allowed_modes'] as $code)<option value="{{ $code }}" @selected($design['mode']===$code)>{{ \App\Services\Creative\Composition::MODES[$code] }}</option>@endforeach
                </select></label>
                <p data-mode-help></p>
                <label>Composición<select data-prop="preset">
                    @foreach(\App\Services\Creative\Composition::STYLES as $code=>$title)<option value="{{ $code }}" @selected($design['preset']===$code)>{{ $title }}</option>@endforeach
                </select></label>
                <div class="fields">
                    <label>Formato<select data-prop="format">
                        @foreach(['portrait'=>'4:5','square'=>'1:1','story'=>'9:16'] as $code=>$label)<option value="{{ $code }}" @selected($design['format']===$code)>{{ $label }}</option>@endforeach
                    </select></label>
                    <label>Tipografía<select data-prop="font">@foreach($master['fonts'] as $font)<option @selected($design['font']===$font)>{{ $font }}</option>@endforeach</select></label>
                </div>
                <label>Margen<input type="range" data-prop="margin" min="3" max="12" value="{{ $design['margin'] }}"></label>
                <details><summary>Ajustar encuadre</summary>
                    @foreach(['x'=>'Punto focal horizontal','y'=>'Punto focal vertical','scale'=>'Zoom'] as $key=>$label)
                        <label>{{ $label }}<input type="range" data-layer="crop" data-key="{{ $key }}" min="{{ $key==='scale'?1:0 }}" max="{{ $key==='scale'?2.5:100 }}" step="{{ $key==='scale'?0.05:1 }}" value="{{ $design['layers']['crop'][$key]??($key==='scale'?1:50) }}"></label>
                    @endforeach
                </details>
                <details><summary>Capas avanzadas</summary>
                    <label>Elemento<select data-layer-select>
                    @foreach(\App\Services\Creative\Composition::LAYERS as $id=>$label)
                        @continue($id==='crop' || ($id==='mockup' && $card['image']))
                        <option value="{{ $id }}" @selected($id==='logo')>{{ $label }}</option>
                    @endforeach
                    </select></label>
                    <div data-layer-controls></div>
                    <label>Color de paleta<select data-color>
                        <option value="">Automático</option>
                        @foreach($master['palette'] as $color)<option>{{ $color }}</option>@endforeach
                    </select></label>
                </details>
                <button class="primary" name="action" value="design">Guardar diseño sin gasto</button>
                <button type="reset">Descartar ajustes</button>
            </form>
        </details>
        <button type="button" data-edit-text>Editar textos</button>
        @if($controls['feedback'])
            <details><summary>Registrar rechazo de diseño</summary>
                <form method="post">@include('marketing.creative.stamp')
                    <label>Motivo<textarea name="reason" required maxlength="240"></textarea></label>
                    <button name="action" value="reject_design">Guardar observación local</button>
                </form>
            </details>
        @endif
    @endif
    @if($canWork && $free && $card['image'] && empty($card['asset']))
        <form method="post" class="design-variants">@include('marketing.creative.stamp')
            <label>Alternativas con esta fotografía<select name="count">@foreach(range(1,$free) as $n)<option>{{ $n }}</option>@endforeach</select></label>
            <button name="action" value="design_variants">Crear diseños sin gasto de IA</button>
        </form>
    @endif
</div>
