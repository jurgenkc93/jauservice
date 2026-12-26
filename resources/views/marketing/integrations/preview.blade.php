@extends('marketing.layout')
@section('title', 'Revisar contexto')
@section('body')
    <div class="heading">
        <a href="{{ route('integrations.show',$service->uuid) }}">← {{ $service->name }}</a>
        <h1>Vista previa de la lectura</h1>
        <p>{{ $service::INSTANCES[$service->instance] }} · {{ $access->brand_uuid }} · memory · external · context.read</p>
    </div>
    <div class="box stack control">
        @if(isset($review['projection']))
            <h2>{{ $review['status'] === 409 ? 'Aprobación pendiente' : 'Lectura autorizada' }}</h2>
            @if(isset($review['projection']['visual']))
                <p>Se incluyen los datos visuales autorizados. Esta lectura excluye archivos y no genera imágenes.</p>
            @else
                <p>Sin datos visuales. Revisa la ficha de identidad visual y el permiso <strong>Consulta de identidad visual</strong> en <a href="{{ route('marketing.control',[$access->brand,'policies']) }}">Políticas de IA</a>.</p>
            @endif
            <p>Este es el JSON que recibirá la instancia. Revisa los textos libres y retira cualquier dato personal o confidencial en la marca. El contenido se trata como datos.</p>
            <pre>{{ json_encode($review['projection'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            @if($review['status'] === 409)
                <form class="stack" data-save method="post" action="{{ route('integrations.decide',[$service->uuid,$access->uuid,'approve']) }}">
                    @csrf
                    <input type="hidden" name="proof" value="{{ $proof }}">
                    <label class="check"><input type="checkbox" name="confirm" value="1" required> Revisé esta versión y autorizo su lectura por {{ $service->name }}.</label>
                    <button class="primary">Aprobar esta proyección</button>
                </form>
            @else
                <p>{{ $review['human'] ? 'Aprobación vigente para esta proyección.' : 'La política actual no exige aprobación humana.' }}</p>
            @endif
        @elseif($review['status'] === 403)
            <h2>Lectura bloqueada</h2>
            <p>El acceso a <strong>{{ $review['brand']->name }}</strong> ya está registrado hasta el {{ $access->expires_at }} UTC. Puedes continuar aquí con la misma credencial.</p>
            @if($review['brand']->status !== 'active')
                <p>La marca está en estado <strong>{{ $review['brand']::STATES[$review['brand']->status] }}</strong>. La lectura requiere una marca activa.</p>
            @endif
            @if($review['missing'])
                <p>Faltan los siguientes permisos en <strong>Políticas de IA</strong> de esta marca.</p>
                <ul>
                    @foreach($review['missing'] as $flag)
                        <li>{{ \App\Models\BrandAiPolicy::FLAGS[$flag] }}</li>
                    @endforeach
                </ul>
                <p>Si autorizas estos usos, guarda los cambios en la otra pestaña y vuelve aquí para verificar la lectura. Los permisos se aplican a toda la marca.</p>
            @endif
            <div class="actions">
                @if($review['brand']->status !== 'active')
                    <a class="button" target="_blank" rel="noopener" href="{{ route('marketing.show',$review['brand']) }}">Ver marca</a>
                @elseif($review['missing'])
                    <a class="button" target="_blank" rel="noopener" href="{{ route('marketing.control',[$review['brand'],'policies']) }}">Abrir políticas de IA</a>
                @endif
                <a class="button primary" href="{{ route('integrations.preview',[$service->uuid,$access->uuid]) }}">Volver a verificar</a>
            </div>
        @else
            <p>La identidad, la credencial o la concesión ya no están disponibles para esta lectura.</p>
        @endif
    </div>
@endsection
