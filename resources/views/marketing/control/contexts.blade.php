<p>Esta vista simula la entrega de datos autorizados. No se conecta con ningún proveedor. Las instrucciones de la marca se tratan como texto y no modifican los permisos.</p>
<form method="get" class="stack">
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
@foreach(['local'=>'Local','external'=>'Externo'] as $key=>$name)
    <div class="bar fold"><strong>{{ $name }} · {{ \App\Services\BrandAiContext::PURPOSES[$purpose] }}</strong>
        @if(array_filter(\App\Services\BrandAiContext::required($purpose,$key),fn ($flag)=>!$controls[$flag]))
            <span class="badge">Bloqueado</span>
        @else
            <span class="badge ok">Permitido</span>
        @endif
    </div>
@endforeach
@if($missing)
    <p class="banner">Falta autorización para {{ implode(', ',array_map(fn ($key)=>mb_strtolower(\App\Models\BrandAiPolicy::FLAGS[$key]),$missing)) }}.</p>
@else
    <h3>Vista previa · {{ $destination==='local' ? 'Local' : 'Externo' }}</h3>
    <pre>{{ json_encode($preview, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre>
@endif
