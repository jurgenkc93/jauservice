@extends('marketing.creative.base')
@section('title', $plan->strategy['name'] ?? 'Nueva campaña')
@section('studio')
@if($plan)
    <section class="paper campaign-overview">
        <span class="eyebrow">Campaña</span>
        <h2>{{ $plan->strategy['name'] }}</h2>
        <p>{{ $plan->strategy['objective'] }}</p>
        <p>Audiencia · {{ $plan->strategy['audience'] }}<br>Oferta · {{ $plan->strategy['offer'] }}<br>Llamada a la acción · {{ $plan->strategy['cta'] }}</p>
    </section>
@else
    <span class="eyebrow">Estudio de marca</span>
@endif
@if(!$plan || request()->boolean('nueva') || $errors->any())
<form class="paper" method="post" id="brief" action="{{ route('creative.store',$brand) }}">
    @csrf
    <div class="top"><h2>{{ $plan ? 'Añadir parrilla a '.$plan->strategy['name'] : 'Nueva campaña y primera parrilla' }}</h2><div><button type="reset">Cargar ejemplo JauService</button> <button type="button" id="empty-brief">Empezar en blanco</button></div></div>
    <span class="pill">Simulación · sin gasto</span>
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
@else
    <p class="notice">En el menú de marca, abre una parrilla de esta campaña o elige «Añadir otra parrilla» para reutilizar su estrategia.</p>
@endif
@endsection
