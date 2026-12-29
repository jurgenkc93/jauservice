<p>La versión registra la identidad creativa. La revisión también cambia al gestionar accesos, permisos y preferencias.</p>
<form method="get" class="stack">
    @foreach($campaignQuery as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <div class="grid">
        @foreach(['version'=>$selected,'compare'=>$compare] as $field=>$value)
            <label>{{ $field==='version' ? 'Ver versión' : 'Comparar con' }}
                <select name="{{ $field }}">
                    @foreach($versions as $version)
                        <option value="{{ $version->uuid }}" @selected($value->is($version))>v{{ $version->number }} · {{ $version->description }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
    </div>
    <button class="soft">Ver y comparar</button>
</form>
<div class="fold stack">
    <h3>v{{ $selected->number }} · {{ $selected->description }}</h3>
    <small>{{ $selected->created_at }} · {{ $selected->author?->name ?? 'Migración' }} · Esquema {{ $selected->schema_version }}</small>
    @foreach($references as $uuid=>$reason)
        <p class="{{ $reason ? 'banner' : '' }}">{{ $uuid }} · {{ $reason ?? 'Original disponible' }}</p>
    @endforeach
    <details>
        <summary>Ver identidad guardada</summary>
        @foreach($identity as $field=>$value)
            <div class="read-field"><small>{{ \App\Services\BrandHistory::label($field) }}</small>{{ $value }}</div>
        @endforeach
    </details>
    @can('restoreVersion',$brand)
        @unless($selected->is($versions->first()))
            <p>Se creará otra versión con la identidad y los segmentos seleccionados. Se conservan permisos, archivos y metadatos actuales. Solo se vincularán los originales disponibles y autorizados.</p>
            <form method="post" data-save data-confirm="¿Restaurar la identidad de esta versión?" action="{{ route('marketing.restore',[$brand,$selected->uuid]) }}">
                <button class="primary">Restaurar versión {{ $selected->number }}</button>
            </form>
        @endunless
    @endcan
</div>
@if(!$selected->is($compare))
    <h3>Diferencias · v{{ $selected->number }} → v{{ $compare->number }}</h3>
    @forelse($differences as $field=>[$before,$after])
        <div class="fold stack">
            <strong>{{ \App\Services\BrandHistory::label($field) }}</strong>
            <div class="grid">
                @foreach([$before,$after] as $value)
                    <div><small>v{{ $loop->first ? $selected->number : $compare->number }}</small>{{ is_array($value) || $value === null ? '—' : $value }}</div>
                @endforeach
            </div>
        </div>
    @empty
        <p>Las identidades son equivalentes.</p>
    @endforelse
@endif
<h3>Historial</h3>
@foreach($versions as $entry)
    <a class="fold" href="{{ route('marketing.control',[$brand,$panel,'version'=>$entry->uuid] + $campaignQuery) }}">v{{ $entry->number }} · {{ $entry->description }}
        <small>{{ $entry->created_at }} · {{ $entry->author?->name ?? 'Migración' }}</small></a>
@endforeach
