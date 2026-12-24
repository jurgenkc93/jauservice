@if($canUpload)
    <details class="fold" @if($brand->assets->isEmpty()) open @endif>
        <summary>＋ Subir recurso</summary>
        <form data-save method="post" action="{{ route('marketing.upload', $brand) }}" enctype="multipart/form-data" class="stack">
            <label>Archivo original<input name="file" type="file" required accept="image/jpeg,image/png,image/webp,application/pdf"></label>
            <p>JPEG, PNG o WebP de hasta 8192 × 8192 px. Los manuales y referencias también admiten PDF. Máximo 10 MB. El logotipo principal más reciente identifica la marca.</p>
            @include('marketing.asset-fields', ['asset' => null])
            <button class="primary">Guardar original</button>
        </form>
    </details>
@endif
<div class="asset-grid">
    @forelse($brand->assets as $asset)
        @continue($sheet && !$asset->in_identity)
        @php
            $today = $brand->today();
            $present = $asset->available();
            $reason = !$present ? 'Original no disponible' : ($asset->obstacle($today) ?? (!$asset->in_identity ? 'Fuera de la identidad' : null));
        @endphp
        <div class="asset stack">
            @if(!$present)
                <p class="banner">Original no disponible</p>
            @elseif($asset->mime !== 'application/pdf')
                <img loading="lazy" src="{{ route('marketing.download', [$brand, $asset, 'preview' => 1]) }}" alt="{{ $asset->description ?: $asset::TYPES[$asset->type] }}">
            @else
                <div class="pdf">PDF</div>
            @endif
            <div>
                <strong>{{ $asset::TYPES[$asset->type] }}</strong>
                <small>{{ strtoupper($asset->format) }} · {{ number_format($asset->size / 1024, 1) }} KB @if($asset->width) · {{ $asset->width }} × {{ $asset->height }} px @endif</small>
                <small>{{ $asset::CLASSES[$asset->classification] }} · {{ $reason ?? 'Disponible' }}</small>
            </div>
            @unless($sheet)
                <div class="actions">
                    @foreach(['local'=>'Local','external'=>'Externo','training'=>'Entrenamiento'] as $key=>$name)
                        @if(!$reason && $brand->status!=='archived' && $asset->sha256 && $asset->permits($key,$controls,$today))
                            <span class="badge ok">{{ $name }} · Autorizado</span>
                        @else
                            <span class="badge">{{ $name }} · Bloqueado</span>
                        @endif
                    @endforeach
                </div>
                <details><summary>Identificación y derechos</summary>
                    <small>{{ $asset->uuid }}</small>
                    <small>SHA-256 · {{ $asset->sha256 ?: 'Pendiente de verificar' }}</small>
                    <small>{{ $asset->author }} · {{ $asset->license ?: 'Licencia sin registrar' }} · {{ $asset->rights_until ?: 'Sin fecha de vencimiento' }}</small>
                </details>
            @endunless
            @if($asset->description)<p>{{ $asset->description }}</p>@endif
            @if($asset->origin)<p><b>Procedencia</b> · {{ $asset->origin }}</p>@endif
            @if($asset->restrictions)<p><b>Restricciones</b> · {{ $asset->restrictions }}</p>@endif
            @if($present)<a href="{{ route('marketing.download', [$brand, $asset]) }}">Descargar original ↓</a>@endif
            @if($canUpload)
                <details>
                    <summary>Editar datos</summary>
                    <form method="post" data-save class="stack" action="{{ route('marketing.asset', [$brand, $asset]) }}">
                        @method('PUT')
                        @include('marketing.asset-fields')
                        <button>Guardar datos</button>
                    </form>
                </details>
                <form data-save method="post" data-confirm="¿Retirar este recurso de la ficha? El original seguirá almacenado de forma privada." action="{{ route('marketing.asset', [$brand, $asset]) }}">
                    @method('DELETE')
                    <button class="danger">Retirar recurso</button>
                </form>
            @endif
        </div>
    @empty
        <p>Aún no hay recursos gráficos. Aquí aparecerán los originales que se incorporen a esta marca.</p>
    @endforelse
</div>
