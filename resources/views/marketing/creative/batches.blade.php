<section class="paper batches" id="batches">
    <div class="top">
        <h2>Generar selección</h2>
        <span class="pill">{{ config('creative.enabled') && config('creative.batches') ? 'Requiere autorización' : 'Envíos automáticos apagados' }}</span>
    </div>
    <p>Revisa los prompts y el presupuesto antes de autorizar. Cada lote genera solo imágenes o solo textos.</p>
    @foreach($manualReview as $job)
        <div class="warn" id="batch-{{ $job->batch }}">
            Piloto manual · {{ $job->provider }} · {{ $job->slot }} v{{ $job->version }} · {{ $job->state==='done'?'Resultado recibido · Verificar consumo':'Resultado incierto' }}
            @include('marketing.creative.reconcile')
        </div>
    @endforeach
    @foreach(['image'=>'Imágenes', 'text'=>'Textos'] as $kind => $label)
        <details>
            <summary>{{ $label }} · Generar selección</summary>
            <form method="post" action="{{ route('creative.batches.preview', [$brand,$item->uuid]) }}">
                @csrf
                <input type="hidden" name="kind" value="{{ $kind }}">
                <div class="batch-slots">
                    @foreach($cards as $key=>$variant)
                        @php
                            $local = ($kind==='image'?$variant['target']:($variant['text_target']??'gemini'))==='local';
                            $busy = $local || $variant['state'] === 'queued' || in_array($key,$unsettled);
                            $replace = \App\Services\Creative\BatchQueue::replacement($variant,$kind);
                        @endphp
                        <label><input name="slots[]" type="checkbox" value="{{ $key }}" @disabled($busy)>
                            {{ $key }} · v{{ $variant['version'] }}
                            <small>{{ in_array($key,$unsettled) ? 'Por conciliar' : ($busy ? ($local?'Solo bocetos':'En curso') : ($replace ? 'Solo regeneración' : 'Disponible')) }}</small>
                        </label>
                    @endforeach
                </div>
                <div class="actions">
                    <button class="primary" name="mode" value="selected">Generar selección</button>
                    <button name="mode" value="missing">Revisar todas las faltantes</button>
                    <button name="mode" value="replace">Regenerar una marcada</button>
                    <button name="mode" value="regenerate">Regenerar selección sin aprobar</button>
                </div>
            </form>
        </details>
    @endforeach
    <div id="batch-progress" data-url="{{ route('creative.batches.progress', [$brand,$item->uuid]) }}" aria-live="polite">
        @include('marketing.creative.progress')
    </div>
    <p hidden id="progress-error" class="warn">No se pudo actualizar el avance. Vuelve a abrir la parrilla para comprobarlo.</p>
</section>
