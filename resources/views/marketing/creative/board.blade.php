@php
    $directions = \App\Services\Creative\GridPlanner::DIRECTIONS;
    $visible = collect(array_values($feed))->mapWithKeys(fn($key)=>[$key=>$cards[$key]]);
    $blocking = $visible->filter(fn($card,$key)=>count($reviews[$key]['errors']));
@endphp
@if($preview)
<section class="paper" id="proposal">
    <span class="eyebrow">Propuesta de cambio · sin gasto</span>
    <h2>{{ $preview['note'] }}</h2>
    @if(isset($preview['design_count']))
        <p>Crear {{ $preview['design_count'] }} composiciones de {{ array_key_first($preview['changes']) }} con el archivo original, sin cambiar la pieza ni su aprobación.</p>
    @else
    @foreach($preview['changes'] as $key=>$next)
        <details open><summary>{{ $key }} · v{{ $cards[$key]['version'] }} → v{{ $cards[$key]['version']+1 }}</summary>
            <div class="difference">
                @foreach([$cards[$key],$next] as $version)
                    <div><b>{{ $loop->first?'Actual':'Propuesta' }}</b>
                    <canvas width="360" height="450" data-thumb="{{ $key }}" data-change="{{ json_encode($version,JSON_UNESCAPED_UNICODE) }}"></canvas>
                    <p>{{ $version['titular'] }} · {{ $version['apoyo'] }}</p>
                    <p>{{ $version['texto'] }}</p>
                    <p>{{ $version['cta'] ?? $brief['cta'] }} · {{ $version['goal'] }} · {{ $version['date'] ?? 'Sin fecha' }}</p>
                    <small>{{ $version['prompt'] }}</small>
                    <p>{{ $version['show_price'] ?? false ? 'Con precio' : 'Sin precio' }} · {{ !empty($version['layout']['emphasis'])?'Destacado':'Normal' }} · {{ !empty($version['image']) || !empty($version['asset']) ? 'Con fondo':'Boceto' }}</p></div>
                @endforeach
            </div>
        </details>
    @endforeach
    @endif
    <form method="post">@include('marketing.creative.stamp',['slot'=>null])
        <input type="hidden" name="proposal" value="{{ $preview['token'] }}">
        @if(!isset($preview['design_count']) && collect(array_keys($preview['changes']))->contains(fn($key)=>$cards[$key]['approval']!==null))
            <label><input type="checkbox" name="replace" value="1" required> Sustituir la versión aprobada y devolverla a revisión</label>
        @endif
        <button class="primary" name="action" value="apply">{{ isset($preview['design_count'])?'Crear diseños sin gasto':'Aplicar '.count($preview['changes']).' cambios' }}</button>
        <button name="action" value="discard" formnovalidate>Descartar</button>
    </form>
</section>
@endif
<nav class="views" aria-label="Vistas de la parrilla">
    @foreach(['feed'=>'Feed','posts'=>'Publicaciones','compare'=>'Comparación','analysis'=>'Análisis'] as $tab=>$label)
        <button type="button" data-tab="{{ $tab }}">{{ $label }}</button>
    @endforeach
</nav>
<section data-panel="feed" id="feed">
    <details class="paper"><summary>Solicitar cambios en la parrilla</summary>
        <form method="post">@include('marketing.creative.stamp',['slot'=>null])
            <label>Instrucción<textarea name="note" required maxlength="240" placeholder="Dale mayor variedad cromática o utiliza una panadería"></textarea></label>
            <p>Sin selección se revisan todas las piezas del feed. Se omiten aprobadas, pendientes y cobros inciertos.</p>
            <div class="batch-slots">
                @foreach($feed as $key)
                    <label><input type="checkbox" name="targets[]" value="{{ $key }}" @disabled($cards[$key]['approval'] || $cards[$key]['state']==='queued')> {{ $key }}</label>
                @endforeach
            </div>
            <button class="primary" name="action" value="changes">Preparar propuesta</button>
        </form>
    </details>
    <div class="mosaic">
        @foreach($feed as $piece=>$key)
            <div class="tile" draggable="true" data-piece="{{ $piece }}" data-position="{{ $loop->index }}">
                <button type="button" class="art" data-open="{{ $key }}" aria-label="Ampliar {{ $key }} y editar">
                    <canvas width="360" height="450" data-thumb="{{ $key }}"></canvas>
                    <span class="badges"><span data-image="{{ $snapshot['labels'][$key]['image'] }}">{{ $snapshot['labels'][$key]['image'] }}</span><span data-review>{{ $states[$cards[$key]['state']] }}</span></span>
                </button>
                <div><b>{{ $loop->iteration }} · {{ substr($key,-1) }}</b>
                @if(count($groups[$piece])>1)
                    <button type="button" class="see-options" data-open="{{ $key }}">{{ count($groups[$piece]) }} variantes</button>
                @endif
                <span>Texto · {{ $snapshot['labels'][$key]['text'] }}</span></div>
                @include('marketing.creative.add-variant',['slot'=>$key,'compact'=>true])
                <div class="tile-actions">
                    <button type="button" data-shift="-1" aria-label="Adelantar {{ $piece }}" @disabled($loop->first)>←</button>
                    <button type="button" data-shift="1" aria-label="Retrasar {{ $piece }}" @disabled($loop->last)>→</button>
                </div>
            </div>
        @endforeach
    </div>
    <form method="post" id="reorder" hidden>@include('marketing.creative.stamp',['slot'=>null])
        <input name="action" value="move"><input name="piece"><input name="position">
    </form>
</section>
<section data-panel="compare" id="compare">
    <p>La estrategia, los textos y la oferta se conservan en estas direcciones. Estas vistas previas locales no solicitan imágenes.</p>
    <div class="directions">
    @foreach($directions as $code=>$label)
        <section class="paper"><h3>{{ $code }} · {{ $label }}</h3>
            <div class="mosaic">
                @foreach($feed as $key)
                    <canvas width="180" height="225" data-thumb="{{ $key }}" data-layout="{{ json_encode(\App\Services\Creative\GridPlanner::layout($code,$loop->index,!empty($cards[$key]['show_price']))) }}"></canvas>
                @endforeach
            </div>
            <form method="post">@include('marketing.creative.stamp',['slot'=>null])
                <input type="hidden" name="direction" value="{{ $code }}">
                <button name="action" value="changes">Revisar dirección {{ $code }}</button>
            </form>
        </section>
    @endforeach
    </div>
</section>
<section data-panel="analysis" id="analysis" class="paper">
    @if($d=$brief['diversity'] ?? null)
        <p>Plan inicial · {{ $d['grids'] }} parrillas consultadas · {{ $d['approved'] }} aprobaciones · {{ $d['feedback'] }} observaciones · {{ $d['exact'] }} prompts idénticos · {{ $d['similar'] }} escenas similares · {{ $d['reused'] }} situaciones reutilizadas.</p>
    @endif
    <span class="eyebrow">Analista · Variante del feed</span>
    <h2>{{ $blocking->count() }} publicaciones con bloqueos</h2>
    <div class="metrics">
        <div><b>{{ $visible->where('show_price',true)->count() }} / {{ count($feed) }}</b> Comerciales con precio previsto</div>
        <div><b>{{ $visible->pluck('layout.style')->filter()->unique()->count() }}</b> Composiciones</div>
        <div><b>{{ $visible->pluck('layout.tone')->filter(fn($v)=>$v!==null)->unique()->count() }}</b> Ambientes cromáticos</div>
        <div><b>{{ $visible->count()-$visible->pluck('scene')->unique()->count() }}</b> Escenas repetidas</div>
    </div>
    @foreach(array_chunk(array_values($feed),3) as $row)
        @if(count(array_filter($row,fn($k)=>!empty($cards[$k]['show_price'])))!==1)
            <p class="notice">Fila {{ $loop->iteration }} · Revisa el equilibrio de una pieza comercial y dos complementarias.</p>
        @endif
    @endforeach
    <h3>Distribución por producto</h3>
    @foreach($visible->groupBy(fn($card)=>$card['product'] ?? 'tema:'.($card['subject'] ?? '')) as $id=>$group)
        <p>{{ $catalog['products'][$id]['name'] ?? $group->first()['subject'] ?? 'Sin producto disponible' }} · {{ $group->count() }}</p>
    @endforeach
    <h3>Continuidad de la parrilla</h3>
    <p>Comprobación local de posición, dirección, composición y catálogo. Revisa personalmente rostros, perspectiva, producto, márgenes y ortografía de cada imagen.</p>
    @foreach($supervision as $key=>$notes)
        @foreach($notes as $note)<p class="notice"><a href="#{{ $key }}">{{ $key }}</a> · {{ $note }}</p>@endforeach
    @endforeach
    <h3>Identidad y legibilidad</h3>
    <p>{{ $logo?'Logo oficial autorizado':'Revisar logo oficial' }} · {{ count($brand->profile['visual']['colors'] ?? [])?'Paleta de marca':'Paleta neutra provisional' }}</p>
    <div id="legibility">Revisa el contraste y la lectura de textos antes de aprobar.</div>
    @foreach($blocking as $key=>$card)
        <div class="warn"><button type="button" data-open="{{ $key }}">{{ $key }}</button> {{ implode(' ', $reviews[$key]['errors']) }}</div>
    @endforeach
</section>
