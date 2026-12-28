@extends('marketing.creative.base')
@section('studio')
<div class="top"><div><span class="eyebrow">Estudio de marca</span><h1>Parrilla comercial</h1></div><span class="pill">Simulación · sin gasto</span></div>
<section class="paper" id="historial">
    <div class="top"><h2>Parrillas guardadas ({{ $campaigns->total() }})</h2><a href="#brief">Crear parrilla</a></div>
    @forelse($campaigns as $campaign)
        <p><a href="{{ route('creative.show',[$brand,$campaign->uuid]) }}">{{ $campaign->brief['name'] }}</a> · {{ count($campaign->cards) }} propuestas · Creada el {{ $campaign->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }} CDMX</p>
    @empty
        <p>Aún no hay parrillas en esta página. @if($campaigns->total())<a href="{{ $campaigns->url(1) }}">Volver al inicio del historial</a>@else Crea la primera con el formulario de abajo.@endif</p>
    @endforelse
    {{ $campaigns->links() }}
</section>
<form class="paper" method="post" id="brief" action="{{ route('creative.store',$brand) }}">
    @csrf
    <div class="top"><h2>Nueva campaña</h2><div><button type="reset">Cargar ejemplo JauService</button> <button type="button" id="empty-brief">Empezar en blanco</button></div></div>
    <p>Adapta el ejemplo a tu marca. Escribe solo información pública y evita datos de clientes. Podrás revisar todo antes de autorizar un proveedor.</p>
    <div class="fields">
    @foreach(['name'=>['Campaña',$pilot['campana'],90],'objective'=>['Objetivo',$pilot['objetivo'],250],'audience'=>['Audiencia','Negocios locales que necesitan su primera página web',180],'offer'=>['Oferta','Página web para presentar el negocio y facilitar el contacto',180],'cta'=>['Llamada a la acción','Escríbenos',40]] as $field=>[$label,$default,$max])
        <label>{{ $label }}<input name="{{ $field }}" value="{{ old($field,$default) }}" maxlength="{{ $max }}" required></label>
    @endforeach
    @foreach(['channel'=>['Canal',['Ambos'=>'Instagram y Facebook','Instagram'=>'Instagram','Facebook'=>'Facebook']],'count'=>['Piezas',[3=>'3 piezas · 6 propuestas',2=>'2 piezas · 4 propuestas',1=>'1 pieza · 2 propuestas']],'compare'=>['Comparar',['concepts'=>'Conceptos A y B · un proveedor','providers'=>'Proveedores · mismo prompt']],'provider'=>['Proveedor previsto para A',['gemini'=>'Google Gemini','openai'=>'OpenAI']]] as $field=>[$label,$options])
        <label>{{ $label }}<select name="{{ $field }}">@foreach($options as $value=>$text)<option value="{{ $value }}" @selected(old($field)===(string)$value)>{{ $text }}</option>@endforeach</select></label>
    @endforeach
    </div>
    <h2>Contenido por pieza</h2>
    @foreach($pilot['piezas'] as $i=>$piece)
        <details data-piece="{{ $i }}"><summary>0{{ $i+1 }} · Editar textos y motivo visual</summary>
            <fieldset class="fields">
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
