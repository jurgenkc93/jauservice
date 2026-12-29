@if($memory['installationPending'] ?? false)
    <p class="banner">La memoria simulada está pendiente de instalación. Falta aplicar la migración de memoria en este entorno.</p>
@else
@php
    $scope = $memory['scope'];
    $labels = ['identity' => 'Identidad', 'voice' => 'Tono y comunicación', 'visual' => 'Identidad visual',
        'guidelines' => 'Lineamientos', 'preference' => 'Preferencia', 'asset' => 'Metadatos de recurso'];
@endphp
<p class="banner">Simulación local · Solo se guardan referencias y huellas. Ningún contenido sale de JauService.</p>
<div class="grid">
    <div class="fold">
        <small>Procesamiento para tu cuenta</small>
        <h3>{{ $memory['failed'] ? 'Verificación pendiente' : ($memory['allowed'] ? 'Autorizado' : 'Bloqueado') }}</h3>
        <p>Local {{ $memory['controls']['local'] ? 'activo' : 'inactivo' }} · Indexación semántica {{ $memory['controls']['semantic'] ? 'activa' : 'inactiva' }}</p>
    </div>
    <div class="fold">
        <small>Revisión actual / procesada</small>
        <h3>{{ $brand->revision }} / {{ $scope?->revision ?? 'Sin procesar' }}</h3>
        <p>Última conciliación · {{ $scope?->reconciled_at ?? 'Sin registrar' }} {{ $scope?->reconciled_at ? config('app.timezone') : '' }}</p>
    </div>
</div>
@if($memory['failed'])
    <p class="form-error" role="alert">No se pudo completar la verificación. Uso bloqueado hasta una ejecución correcta. Revisa el almacenamiento y vuelve a intentarlo.</p>
@endif
@if(!$memory['permission'])
    <p>Para ver las fuentes se necesitan permisos de contextos de IA y sincronización, y una marca sin archivar.</p>
@elseif(!$memory['controls']['local'] || !$memory['controls']['semantic'])
    <p>La política vigente impide procesar la memoria. Las fuentes anteriores quedan fuera de uso.</p>
@endif
<a class="button soft" href="{{ route('marketing.control', [$brand, 'memory'] + $campaignQuery) }}">Actualizar vista previa</a>
@if($memory['allowed'])
    <div class="grid">
        <div class="fold"><small>Fuentes elegibles</small><h3>{{ $memory['eligible'] }}</h3></div>
        <div class="fold"><small>Cambios pendientes</small><h3>{{ $memory['pending'] }}</h3></div>
        <div class="fold"><small>Fuentes retiradas</small><h3>{{ $memory['retired'] }}</h3></div>
        <div class="fold"><small>Próximo vencimiento · último día de vigencia en la marca</small><h3>{{ $memory['expires'] ?? 'Sin fecha' }}</h3></div>
    </div>
    @if($last = $memory['last'])
        <p>Último intento · {{ $last->created_at }} {{ config('app.timezone') }} · {{ $last->added }} altas · {{ $last->modified }} cambios · {{ $last->removed }} bajas</p>
    @endif
    <h3>Vista previa de la sincronización</h3>
    @if($scope && !$memory['sameCheckpoint'])
        <p>El contexto cambió desde la última ejecución. Solo se actualizarán las fuentes con diferencias.</p>
    @endif
    <p>{{ $memory['counts']['added'] }} altas · {{ $memory['counts']['modified'] }} cambios · {{ $memory['counts']['removed'] }} bajas</p>
    @foreach($sources as $key => $state)
        @php($parts = explode(':', $key, 2))
        <div class="fold bar">
            <div><strong>{{ $labels[$parts[0]] ?? 'Fuente' }}</strong>
                @isset($parts[1])<small style="overflow-wrap:anywhere">{{ $parts[1] }}</small>@endisset
            </div>
            <span>{{ $state }}</span>
        </div>
    @endforeach
    @if($total > 12)
        <nav class="bar" aria-label="Páginas de fuentes">
            @if($page > 1)<a href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}">Anterior</a>@endif
            <span>Página {{ $page }} de {{ ceil($total / 12) }}</span>
            @if($page * 12 < $total)<a href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">Siguiente</a>@endif
        </nav>
    @endif
    <p>{{ $memory['controls']['human'] ? 'Las altas y modificaciones requieren tu aprobación.' : 'Los cambios futuros podrán sincronizarse automáticamente.' }} Ambas acciones se aplican a todas las páginas de tu cuenta en esta marca.</p>
    <div class="grid">
        @foreach(['sync' => 'Sincronizar', 'rebuild' => 'Reconstruir'] as $operation => $label)
            <form class="stack fold" data-save method="post" action="{{ route('marketing.memory', [$brand, $operation]) }}"
                  data-confirm="¿{{ $label }} la memoria simulada de esta marca con las fuentes vigentes?">
                @csrf
                <input type="hidden" name="brand_uuid" value="{{ $brand->uuid }}">
                <input type="hidden" name="token" value="{{ $memory['token'] }}">
                <p>{{ $operation === 'sync' ? 'Aplica solo las diferencias.' : 'Recrea el índice completo de este ámbito.' }}</p>
                <label class="check"><input type="checkbox" name="confirm" value="1" required> Confirmo las fuentes</label>
                <button class="{{ $operation === 'sync' ? 'primary' : 'secondary' }}">{{ $label }}</button>
            </form>
        @endforeach
    </div>
@endif
@endif
