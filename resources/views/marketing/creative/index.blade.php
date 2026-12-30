@extends('marketing.creative.base')
@section('title', $plan->strategy['name'] ?? 'Nueva campaña')
@section('studio')
@php
    $strategy = $plan?->strategy ?? $draft ?? [];
    $editing = $plan && request()->boolean('editar');
    $adding = $plan && !$editing;
    $building = $editing || !$plan || request()->boolean('nueva') || $errors->any();
@endphp
@if($plan)
<section class="paper campaign-overview">
    <span class="eyebrow">Campaña</span>
    <h2>{{ $strategy['name'] }}</h2>
    <p>{{ $strategy['objective'] }}</p>
    @unless($building)
        <form method="get">
            <input type="hidden" name="campana" value="{{ $plan->uuid }}">
            <button name="editar" value="1">Editar estrategia para futuras parrillas</button>
        </form>
    @endunless
    <details><summary>Estrategia compartida</summary>
        @foreach(\App\Services\Creative\GridPlanner::STRATEGY as $key=>$label)
            <p><b>{{ $label }}</b> · {{ $strategy[$key] ?? 'Por revisar' }}</p>
        @endforeach
    </details>
</section>
@endif
@if($building)
<form class="paper planner" method="post" id="brief" action="{{ route('creative.store',$brand) }}">
    @csrf
    <input type="hidden" name="brand_revision" value="{{ $brand->revision }}">
    <span class="eyebrow">{{ $brand->name }} · Estudio creativo</span>
    <h2 class="studio-title">{{ $editing ? 'Editar estrategia' : ($plan ? 'Añadir parrilla' : ($draft ? 'Revisa la estrategia' : 'Nueva campaña')) }}</h2>
    <p>Planificación local sin gasto. Los resultados son borradores y requieren revisión.</p>
    @if($plan)
        <input type="hidden" name="campana" value="{{ $plan->uuid }}">
        <input type="hidden" name="strategy_revision" value="{{ $strategy['revision'] ?? 1 }}">
    @endif
    @unless($adding)
        <label>Nombre de la campaña<input name="name" required maxlength="90" value="{{ old('name',$strategy['name'] ?? '') }}"></label>
        <label>Objetivo comercial<textarea name="objective" required maxlength="250" placeholder="¿Qué quieres lograr durante este periodo?">{{ old('objective',$strategy['objective'] ?? '') }}</textarea></label>
    @endunless
    @if($plan || $draft)
        <div class="fields">
            @unless($editing)
            <label>Publicaciones<input type="number" name="count" list="sizes" min="1" max="{{ config('creative.grid_capacity') }}" value="{{ old('count',12) }}" required></label>
            <datalist id="sizes">@foreach([3,6,9,12,15] as $size)<option value="{{ $size }}">@endforeach</datalist>
            @endunless
            <label>Dirección creativa<select name="direction">
                @foreach(['auto'=>'Automática']+\App\Services\Creative\GridPlanner::DIRECTIONS as $key=>$label)
                    <option value="{{ $key }}" @selected(old('direction',$editing ? ($strategy['direction'] ?? 'auto') : 'auto')===$key)>{{ $label }}</option>
                @endforeach
            </select></label>
        </div>
        @unless($editing)<div class="sizes">@foreach([3,6,9,12,15] as $size)<button type="button" data-size="{{ $size }}">{{ $size }}</button>@endforeach</div>@endunless
    @endif
    @if($adding)<details><summary>Fechas y configuración avanzada</summary>@endif
    <div class="fields">
        <label>Inicio<input type="date" name="starts" required value="{{ old('starts',$strategy['starts'] ?? ($plan ? $brand->today() : '')) }}"></label>
        <label>Fin<input type="date" name="ends" required value="{{ old('ends',$strategy['ends'] ?? ($plan ? \Carbon\Carbon::parse($brand->today())->addDays(29)->toDateString() : '')) }}"></label>
    </div>
    @unless($adding)
        <label>Indicaciones adicionales · Opcional<textarea name="instructions" maxlength="500" placeholder="Por ejemplo, usa fondos claros y una dirección demostrativa">{{ old('instructions',$strategy['instructions'] ?? '') }}</textarea></label>
        <details @if($draft || $editing) open @endif><summary>{{ $draft ? 'Estrategia propuesta' : 'Configuración avanzada' }}</summary>
        @foreach(\App\Services\Creative\GridPlanner::STRATEGY as $key=>$label)
            <label>{{ $label }}<input name="{{ $key }}" maxlength="{{ $key==='cta'?40:500 }}" placeholder="Automático" value="{{ old($key,$strategy[$key] ?? '') }}"></label>
        @endforeach
        @if($catalog['products'])
            <label>Productos protagonistas<select name="products[]" multiple size="5">
                @foreach($catalog['products'] as $id=>$product)
                    <option value="{{ $id }}" @selected(in_array($id,old('products',$strategy['products'] ?? []),true))>{{ $product['family'] }} · {{ $product['name'] }} · {{ $product['display'] ?? 'Por cotizar' }}</option>
                @endforeach
            </select></label>
            @if($draft || $editing)<input type="hidden" name="choose_products" value="1">@endif
        @else
            <p class="notice">Sin catálogo autorizado disponible. Puedes planificar, pero las piezas con precio necesitarán una fuente verificada.</p>
        @endif
    @endunless
    <label>Canal<select name="channel">
        @foreach([''=>'Automático','Ambos'=>'Instagram y Facebook','Instagram'=>'Instagram','Facebook'=>'Facebook'] as $key=>$label)
            <option value="{{ $key }}" @selected(old('channel',$strategy['channel'] ?? '')===$key)>{{ $label }}</option>
        @endforeach
    </select></label>
    @if($adding || $draft)
        <label>Nombre de la parrilla<input name="grid_name" maxlength="90" placeholder="Automático por fecha" value="{{ old('grid_name') }}"></label>
        <label>Variantes individuales<select name="compare"><option value="concepts">Dos conceptos</option><option value="providers">Comparar proveedores</option></select></label>
        <label>Proveedor previsto<select name="provider"><option value="gemini">Gemini</option><option value="openai">OpenAI</option></select></label>
    @endif
    </details>
    @if($editing)
        <input type="hidden" name="update_strategy" value="1">
        <label><input type="checkbox" name="accept" required value="1"> Conservar las parrillas actuales y aplicar la estrategia a las próximas.</label>
        <button class="primary">Guardar estrategia</button>
    @elseif($adding || $draft)
        <label>Indicaciones para la parrilla · Opcional<textarea name="notes" maxlength="500">{{ old('notes') }}</textarea></label>
        <button class="primary" name="accept" value="1">{{ $plan ? 'Preparar parrilla' : 'Aceptar estrategia y preparar parrilla' }}</button>
    @else
        <button class="primary">Preparar estrategia</button>
    @endif
</form>
@else
<p class="notice">Abre una parrilla en el menú de marca o elige «Añadir otra parrilla» para reutilizar esta estrategia.</p>
@endif
@if(!$draft)
    @include('marketing.creative.commercial')
@endif
@endsection
