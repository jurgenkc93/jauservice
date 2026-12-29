@extends('marketing.creative.base')
@section('studio')
<div class="top"><div><span class="eyebrow">Estudio de marca</span><h1>Parrilla comercial</h1></div><span class="pill">Simulación · sin gasto</span></div>
<section class="paper">
    @if($plan)
        <div class="top"><h2>Campaña · {{ $plan->strategy['name'] }}</h2><a href="{{ route('creative.index',$brand) }}">Todas las campañas</a></div>
        <p>{{ $plan->strategy['objective'] }}</p>
        <p>Audiencia · {{ $plan->strategy['audience'] }}<br>Oferta · {{ $plan->strategy['offer'] }}<br>Llamada a la acción · {{ $plan->strategy['cta'] }}</p>
    @else
        <div class="top"><h2>Campañas ({{ $plans->total() }})</h2><a href="#brief">Nueva campaña</a></div>
        @forelse($plans as $row)
            <div class="top">
                <p><a href="{{ route('creative.index',[$brand,'campana'=>$row->uuid]) }}">{{ $row->strategy['name'] }}</a> · {{ $row->grids_count }} {{ $row->grids_count === 1 ? 'parrilla' : 'parrillas' }}</p>
                <a href="{{ route('creative.index',[$brand,'campana'=>$row->uuid]) }}#brief">Añadir parrilla</a>
            </div>
        @empty
            <p>Crea una campaña con su primera parrilla para comenzar.</p>
        @endforelse
        {{ $plans->links() }}
    @endif
</section>
<section class="paper" id="historial">
    <div class="top"><h2>Parrillas guardadas ({{ $campaigns->total() }})</h2>@if($plan)<a href="#brief">Añadir parrilla</a>@endif</div>
    @forelse($campaigns as $campaign)
        <p><a href="{{ route('creative.show',[$brand,$campaign->uuid]) }}">{{ $campaign->brief['name'] }} · {{ $campaign->brief['grid_name'] ?? 'Parrilla inicial' }}</a> · {{ count($campaign->cards) }} propuestas @if(!empty($campaign->brief['starts'])) · {{ $campaign->brief['starts'] }} al {{ $campaign->brief['ends'] }} @endif · Creada el {{ $campaign->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }} CDMX</p>
    @empty
        <p>Aún no hay parrillas en esta página. @if($campaigns->total())<a href="{{ $campaigns->url(1) }}">Volver al inicio del historial</a>@else Crea la primera con el formulario de abajo.@endif</p>
    @endforelse
    {{ $campaigns->links() }}
</section>
<form class="paper" method="post" id="brief" action="{{ route('creative.store',$brand) }}">
    @csrf
    <div class="top"><h2>{{ $plan ? 'Añadir parrilla a '.$plan->strategy['name'] : 'Nueva campaña y primera parrilla' }}</h2><div><button type="reset">Cargar ejemplo JauService</button> <button type="button" id="empty-brief">Empezar en blanco</button></div></div>
    <p>Adapta el ejemplo a tu marca. Escribe solo información pública y evita datos de clientes. Podrás revisar todo antes de autorizar un proveedor.</p>
    <div class="fields">
    @if($plan)
        <input type="hidden" name="campana" value="{{ $plan->uuid }}">
    @else
    @foreach(['name'=>['Campaña',$pilot['campana'],90],'objective'=>['Objetivo',$pilot['objetivo'],250],'audience'=>['Audiencia','Negocios locales que necesitan su primera página web',180],'offer'=>['Oferta','Página web para presentar el negocio y facilitar el contacto',180],'cta'=>['Llamada a la acción','Escríbenos',40]] as $field=>[$label,$default,$max])
        <label>{{ $label }}<input name="{{ $field }}" value="{{ old($field,$default) }}" maxlength="{{ $max }}" required></label>
    @endforeach
    @endif
    <label>Nombre de la parrilla<input name="grid_name" maxlength="90" required placeholder="Semana 2 de enero" value="{{ old('grid_name',$plan ? '' : 'Parrilla inicial') }}"></label>
    <label>Inicio del periodo<input type="date" name="starts" value="{{ old('starts') }}"></label>
    <label>Fin del periodo<input type="date" name="ends" value="{{ old('ends') }}"></label>
    @foreach(['channel'=>['Canal',['Ambos'=>'Instagram y Facebook','Instagram'=>'Instagram','Facebook'=>'Facebook']],'count'=>['Piezas',[3=>'3 piezas · 6 propuestas',2=>'2 piezas · 4 propuestas',1=>'1 pieza · 2 propuestas']],'compare'=>['Comparar',['concepts'=>'Conceptos A y B · un proveedor','providers'=>'Proveedores · mismo prompt']],'provider'=>['Proveedor previsto para A',['gemini'=>'Google Gemini','openai'=>'OpenAI']]] as $field=>[$label,$options])
        <label>{{ $label }}<select name="{{ $field }}">@foreach($options as $value=>$text)<option value="{{ $value }}" @selected(old($field)===(string)$value)>{{ $text }}</option>@endforeach</select></label>
    @endforeach
    </div>
    <h2>Contenido por pieza</h2>
    @foreach($pilot['piezas'] as $i=>$piece)
        <details data-piece="{{ $i }}"><summary>0{{ $i+1 }} · Editar textos y motivo visual</summary>
            <fieldset class="fields">
            <label>Fecha prevista (opcional, sin publicación automática)<input type="date" name="dates[{{ $i }}]" value="{{ old("dates.$i") }}"></label>
    <label>Objetivo de la pieza<input name="pieces[{{ $i }}][objetivo]" maxlength="90" required value="{{ old("pieces.$i.objetivo",$piece['objetivo']) }}"></label>
            <label>Motivo visual<textarea name="pieces[{{ $i }}][visual]" maxlength="350" required>{{ old("pieces.$i.visual",$piece['visual']) }}</textarea></label>
            @include('marketing.creative.copy')
            </fieldset>
        </details>
    @endforeach
    <p>{{ $pilot['regla'] }}</p>
    <button class="primary">Crear propuestas simuladas</button>
</form>
@endsection
