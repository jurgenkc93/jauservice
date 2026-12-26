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
            <p>Lectura bloqueada. Verifica el estado activo de la marca y las políticas de procesamiento externo e indexación semántica.</p>
        @else
            <p>La identidad, la credencial o la concesión ya no están disponibles para esta lectura.</p>
        @endif
    </div>
@endsection
