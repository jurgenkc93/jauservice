@php
    $colors = $brand->profile['visual']['colors'] ?? [];
    $first = collect($colors)->firstWhere('group', 'primary')['hex'] ?? ($colors[0]['hex'] ?? '#214FEB');
@endphp
<div class="identity-sample" style="--accent: {{ $first }}">
    <div class="brand-mark">
        @if($brand->logo)
            <img src="{{ route('marketing.download', [$brand, $brand->logo, 'preview' => 1]) }}" alt="Logotipo principal" loading="lazy">
        @else
            <span aria-hidden="true">{{ mb_strtoupper(mb_substr($brand->name, 0, 1)) }}</span>
        @endif
    </div>
    <div>
        <span class="pill {{ $brand->status === 'active' ? 'accepted' : ($brand->status === 'draft' ? 'lead' : '') }}">{{ $brand::STATES[$brand->status] }}</span>
        <h2 class="identity-name">{{ $brand->name }}</h2>
        <p>{{ $brand->project->content['name'] }}</p>
    </div>
</div>
<div class="swatches" aria-label="Paleta de la marca">
    @forelse($colors as $color)
        <i style="background-color:{{ $color['hex'] }}" title="{{ $color['name'] ?? '' }} {{ $color['hex'] }}"></i>
    @empty
        <small>Sin paleta definida</small>
    @endforelse
</div>
@php($progress = \App\Services\BrandProfile::completion($brand))
<div class="progress-row" title="Nombre, resumen, propuesta de valor, colores, tipografías, tono, mensajes, público, logotipo y lineamientos">
    <progress max="100" value="{{ $progress }}"></progress>
    <small>Ficha al {{ $progress }}%</small>
</div>
