<p>Los archivos retirados siguen siendo privados y ocupan espacio. La restauración conserva el original y exige volver a autorizar su uso para IA.</p>
@forelse($retired as $asset)
    <div class="fold stack">
        <h3>{{ $asset::TYPES[$asset->type] }} · {{ $asset->description ?: $asset->uuid }}</h3>
        <small>{{ strtoupper($asset->format) }} · {{ number_format($asset->size) }} bytes · Retirado el {{ $asset->deleted_at }}</small>
        @if($asset->available(true))
            <form data-save method="post" action="{{ route('marketing.recover',[$brand,$asset]) }}">
                <button class="soft">Restaurar original</button>
            </form>
        @else
            <p class="banner">Original no disponible o integridad no verificable.</p>
        @endif
    </div>
@empty
    <p>No hay originales retirados.</p>
@endforelse
