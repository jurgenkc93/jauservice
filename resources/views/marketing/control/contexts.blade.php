<p>Esta vista simula la entrega de datos autorizados. No se conecta con ningún proveedor. Las instrucciones de la marca se tratan como texto y no modifican los permisos.</p>
<form method="get" class="stack">
    @foreach($campaignQuery as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <div class="grid">
        <label>Finalidad<select name="purpose">
            @foreach(\App\Services\BrandAiContext::PURPOSES as $key=>$name)
                <option value="{{ $key }}" @selected($purpose===$key)>{{ $name }}</option>
            @endforeach
        </select></label>
        <label>Destino<select name="destination">
            <option value="local" @selected($destination==='local')>Local</option>
            <option value="external" @selected($destination==='external')>Externo</option>
        </select></label>
    </div>
    <button class="soft">Ver contexto</button>
</form>
@if($purpose === 'visual')
    <p>Para consultar la identidad visual, activa <strong>Consulta de identidad visual</strong> y el procesamiento del destino elegido. Puedes dejar desactivada la generación de imágenes.</p>
@elseif($purpose === 'images' && !$controls['visual'])
    <p>La paleta, las tipografías y las reglas visuales se omiten porque la consulta de identidad visual está desactivada.</p>
@endif
@foreach(['local'=>'Local','external'=>'Externo'] as $key=>$name)
    <div class="bar fold"><strong>{{ $name }} · {{ \App\Services\BrandAiContext::PURPOSES[$purpose] }}</strong>
        @php($pending = array_filter(\App\Services\BrandAiContext::required($purpose,$key),fn ($flag)=>!$controls[$flag]))
        @if($pending)
            <span class="badge">Bloqueado</span>
            <small>Falta activar {{ implode(' y ', array_map(fn ($flag)=>\App\Models\BrandAiPolicy::FLAGS[$flag],$pending)) }}.</small>
        @else
            <span class="badge ok">Permitido</span>
        @endif
    </div>
@endforeach
@if($missing)
    <p class="banner">Falta autorización para {{ implode(', ',array_map(fn ($key)=>mb_strtolower(\App\Models\BrandAiPolicy::FLAGS[$key]),$missing)) }}.</p>
    @can('policies', $brand)
        <a class="button" href="{{ route('marketing.control', [$brand, 'policies'] + $campaignQuery) }}">Abrir políticas de IA</a>
    @endcan
@else
    <h3>Vista previa · {{ $destination==='local' ? 'Local' : 'Externo' }}</h3>
    <pre>{{ json_encode($preview, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre>
@endif
