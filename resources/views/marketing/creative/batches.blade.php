<section class="paper batches" id="batches">
    <div class="top">
        <h2>Generación por lotes</h2>
        <span class="pill">{{ config('creative.enabled') && config('creative.batches') ? 'Requiere autorización' : 'Envíos automáticos apagados' }}</span>
    </div>
    <p>Revisa los prompts y el presupuesto antes de autorizar. Cada lote genera solo imágenes o solo textos.</p>
    @php
        $blocked = $batches->flatMap(fn($b) => $b->jobs->where('state','uncertain')->pluck('slot'))->merge($manualReview->pluck('slot'))->all();
    @endphp
    @foreach($manualReview as $job)
        <div class="warn" id="batch-{{ $job->batch }}">
            Piloto manual · {{ $job->provider }} · {{ $job->slot }} v{{ $job->version }} · Resultado incierto
            @include('marketing.creative.reconcile')
        </div>
    @endforeach
    @foreach(['image'=>'Imágenes', 'text'=>'Textos'] as $kind => $label)
        <details>
            <summary>{{ $label }} · preparar lote</summary>
            <form method="post" action="{{ route('creative.batches.preview', [$brand,$item->uuid]) }}">
                @csrf
                <input type="hidden" name="kind" value="{{ $kind }}">
                <div class="batch-slots">
                    @foreach($cards as $key=>$variant)
                        @php
                            $busy = $variant['state'] === 'queued' || in_array($key,$blocked);
                            $replace = \App\Services\Creative\BatchQueue::replacement($variant,$kind);
                        @endphp
                        <label><input name="slots[]" type="checkbox" value="{{ $key }}" @disabled($busy)>
                            {{ $key }} · v{{ $variant['version'] }}
                            <small>{{ in_array($key,$blocked) ? 'Por conciliar' : ($busy ? 'En curso' : ($replace ? 'Solo regeneración' : 'Disponible')) }}</small>
                        </label>
                    @endforeach
                </div>
                <div class="actions">
                    <button class="primary" name="mode" value="selected">Revisar selección</button>
                    <button name="mode" value="missing">Revisar todas las faltantes</button>
                    <button name="mode" value="replace">Regenerar una marcada</button>
                </div>
            </form>
        </details>
    @endforeach
    <div id="batch-progress" data-url="{{ route('creative.batches.progress', [$brand,$item->uuid]) }}" aria-live="polite">
        @include('marketing.creative.progress')
    </div>
    <p hidden id="progress-error" class="warn">No se pudo actualizar el avance. Vuelve a abrir la parrilla para comprobarlo.</p>
</section>
