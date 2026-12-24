<div class="grid">
    <div class="fold"><small>{{ $report['count'] }} {{ $report['count'] === 1 ? 'original' : 'originales' }} en total</small><h3>{{ number_format($report['bytes']) }} bytes</h3></div>
    <div class="fold"><small>{{ $report['retired'] }} en papelera</small><h3>{{ number_format($report['retired_bytes']) }} bytes</h3></div>
</div>
<p>El total incluye la papelera. Los tamaños proceden del registro de cada original. No hay cuotas ni borrado automático.</p>
<h3>Distribución por formato</h3>
@forelse($report['formats'] as $format=>$stats)
    <div class="bar"><strong>{{ strtoupper($format) }} · {{ $stats['count'] }}</strong><span>{{ number_format($stats['bytes']) }} bytes</span></div>
@empty
    <p>Sin recursos almacenados.</p>
@endforelse
@foreach($report['files'] as $file)
    <div class="fold">
        <strong>{{ $file::TYPES[$file->type] }} · {{ $file->description ?: $file->uuid }}</strong>
        <small>{{ strtoupper($file->format) }} · {{ number_format($file->size) }} bytes · {{ $file->trashed() ? 'Papelera' : 'Activo' }}</small>
        <small>{{ $file->uuid }}</small>
    </div>
@endforeach
