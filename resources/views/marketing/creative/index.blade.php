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
        @if(!empty($strategy['subjects']))<p><b>Sin precio</b> · {{ str_replace("\n", ' · ', $strategy['subjects']) }}</p>@endif
        @foreach($strategy['products'] ?? [] as $id)
            <p>{{ $catalog['products'][$id]['name'] ?? 'Referencia por revisar' }} {{ $catalog['products'][$id]['display'] ?? '' }}</p>
        @endforeach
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
            <label>Variantes iniciales por publicación<select name="variants" required>
                @foreach(\App\Services\Creative\Studio::VARIANTS as $letter)
                    <option value="{{ $loop->iteration }}" @selected((int) old('variants',$generation['variants'])===$loop->iteration)>{{ $loop->iteration }} · {{ $loop->first ? 'A' : 'A–'.$letter }}</option>
                @endforeach
            </select></label>
            <datalist id="sizes">@foreach([3,6,9,12,15] as $size)<option value="{{ $size }}">@endforeach</datalist>
            @endunless
            <label>Dirección creativa<select name="direction">
                @foreach(['auto'=>'Automática']+\App\Services\Creative\GridPlanner::DIRECTIONS as $key=>$label)
                    <option value="{{ $key }}" @selected(old('direction',$editing ? ($strategy['direction'] ?? 'auto') : 'auto')===$key)>{{ $label }}</option>
                @endforeach
            </select></label>
        </div>
        @unless($editing)<div class="sizes">@foreach([3,6,9,12,15] as $size)<button type="button" data-size="{{ $size }}">{{ $size }}</button>@endforeach</div>
        <small>Empieza con una variante y añade otras solo a las publicaciones que quieras comparar.</small>
        <output class="grid-total" aria-live="polite" hidden></output>
        @endunless
    @endif
    @if($adding)<details><summary>Fechas y configuración avanzada</summary>@endif
    <div class="fields">
        <label>Inicio<input type="date" name="starts" required value="{{ old('starts',$strategy['starts'] ?? ($plan ? $brand->today() : '')) }}"></label>
        <label>Fin<input type="date" name="ends" required value="{{ old('ends',$strategy['ends'] ?? ($plan ? \Carbon\Carbon::parse($brand->today())->addDays(29)->toDateString() : '')) }}"></label>
    </div>
    @unless($adding)
        <label>Indicaciones adicionales · Opcional<textarea name="instructions" maxlength="500" placeholder="Por ejemplo, usa fondos claros y una dirección demostrativa">{{ old('instructions',$strategy['instructions'] ?? '') }}</textarea></label>
        @if($draft)
            <p class="notice">{{ $strategy['strategy'] }} · {{ $strategy['audience'] }} · {{ $strategy['cta'] }}</p>
        @endif
        <details @if($editing || $errors->any()) open @endif><summary>{{ $draft ? 'Estrategia propuesta y configuración avanzada' : 'Configuración avanzada' }}</summary>
        @foreach(\App\Services\Creative\GridPlanner::STRATEGY as $key=>$label)
            <label>{{ $label }}<input name="{{ $key }}" maxlength="{{ $key==='cta'?40:500 }}" placeholder="Automático" value="{{ old($key,$strategy[$key] ?? '') }}"></label>
        @endforeach
        <fieldset class="subjects">
            <legend>Productos o servicios protagonistas de {{ $brand->name }}</legend>
            @if($catalog['products'])
                <div class="top"><p>Elige las opciones autorizadas para esta campaña.</p>
                    <button type="button" data-clear-products>Quitar selección</button>
                </div>
                <div class="product-options">
                    @foreach($catalog['products'] as $id=>$product)
                        <label><input type="checkbox" name="products[]" value="{{ $id }}"
                            @checked(in_array($id,(array) old('products',old('choose_products') ? [] : ($strategy['products'] ?? [])),true))>
                            {{ $product['name'] }} · {{ $product['display'] ?? 'Por cotizar' }}
                            <small>{{ str_starts_with($id,'business/') ? $brand->project->content['name'] : $product['family'] }}</small>
                        </label>
                    @endforeach
                </div>
            @endif
            @if($draft || $editing)
                <input type="hidden" name="choose_products" value="1">
                @if(count($inventory) && $canUseInventory)
                    <details @if(old('inventory')) open @endif>
                        <summary>Usar inventario de {{ $brand->project->content['name'] }} ({{ count($inventory) }})</summary>
                        <div class="product-options">
                            @foreach($inventory as $id=>$name)
                                <label><input type="checkbox" name="inventory[]" value="{{ $id }}" @checked(in_array($id,(array) old('inventory',[])))> {{ $name }}</label>
                            @endforeach
                        </div>
                        <div data-stock-confirm>
                            <label>Moneda de los productos seleccionados<select name="inventory_currency">
                                <option value="">Selecciona la moneda</option>
                                @foreach(\App\Services\Creative\CommercialValidator::CURRENCIES as $currency)
                                    <option @selected(old('inventory_currency')===$currency)>{{ $currency }}</option>
                                @endforeach
                            </select></label>
                            <label><input type="checkbox" name="confirm_inventory" value="1"> Al guardar, autorizo estos productos y su moneda para {{ $brand->name }}.</label>
                        </div>
                    </details>
                @elseif(!$canUseInventory)
                    <small>El uso del inventario requiere permisos de uso local y comercial de esta marca.</small>
                @endif
            @endif
            <label>Otros productos o servicios sin precio · Opcional
                <textarea name="subjects" maxlength="500" placeholder="Escribe un nombre por línea">{{ old('subjects',$strategy['subjects'] ?? '') }}</textarea>
            </label>
            <small>Estos nombres orientan los textos y las escenas. Los precios y las promociones requieren una fuente autorizada.</small>
        </fieldset>
    @endunless
    <label>Canal<select name="channel">
        @foreach([''=>'Automático','Ambos'=>'Instagram y Facebook','Instagram'=>'Instagram','Facebook'=>'Facebook'] as $key=>$label)
            <option value="{{ $key }}" @selected(old('channel',$strategy['channel'] ?? '')===$key)>{{ $label }}</option>
        @endforeach
    </select></label>
    @if($adding || $draft)
        <label>Nombre de la parrilla<input name="grid_name" maxlength="90" placeholder="Automático por número y fecha" value="{{ old('grid_name') }}"></label>
        <label>Tipo de comparación<select name="compare"><option value="concepts">Conceptos creativos</option><option value="providers" @selected(old('compare')==='providers')>Comparar proveedores (2 variantes)</option></select></label>
        @include('marketing.creative.providers',['imageField'=>'provider','textField'=>'text_provider','imageValue'=>old('provider',$generation['image']),'textValue'=>old('text_provider',$generation['text'])])
    @endif
    </details>
    @if($editing)
        <input type="hidden" name="update_strategy" value="1">
        <label><input type="checkbox" name="accept" required value="1"> Conservar las parrillas actuales y aplicar la estrategia a las próximas.</label>
        <button class="primary">Guardar estrategia</button>
    @elseif($adding || $draft)
        <label><input type="checkbox" name="explore" value="1" @checked(request()->boolean('explorar'))> Explorar una nueva dirección creativa</label>
        <label>Indicaciones para la parrilla · Opcional<textarea name="notes" maxlength="500">{{ old('notes') }}</textarea></label>
        <button class="primary" name="accept" value="1">{{ $plan ? 'Preparar parrilla' : 'Aceptar estrategia y preparar parrilla' }}</button>
    @else
        <button class="primary">Preparar estrategia</button>
    @endif
</form>
@else
<section id="campaign-grids" class="paper">
    <div class="top">
        <h2>Parrillas de la campaña · {{ $campaignGrids->total() }}</h2>
        <a class="button primary" href="{{ route('creative.index',[$brand,'campana'=>$plan->uuid,'nueva'=>1]) }}#brief">＋ Crear parrilla</a>
    </div>
    @forelse($campaignGrids as $row)
        @php
            $info = $row->brief;
            $variants = $info['variants'] ?? 2;
            $total = (int) $row->proposal_count;
            $extra = $total - $info['count'] * $variants;
        @endphp
        <a class="grid-row" href="{{ route('creative.show',[$brand,$row->uuid]) }}">
            <span><strong>{{ $info['grid_name'] ?? 'Parrilla inicial' }}</strong>
                <small>{{ $info['channel']==='Ambos'?'Instagram y Facebook':$info['channel'] }} · {{ !empty($info['starts']) ? $info['starts'].' al '.$info['ends'] : 'Sin fechas' }}</small>
            </span>
            <span>{{ $info['count'] }} {{ $info['count']==1?'publicación':'publicaciones' }} @if($extra>0)· {{ $extra }} {{ $extra===1?'variante adicional':'variantes adicionales' }}@else× {{ $variants }} {{ $variants==1?'variante':'variantes' }}@endif
                <small>{{ $total }} {{ $total===1?'propuesta':'propuestas' }}</small>
            </span>
            <b>Abrir →</b>
        </a>
    @empty
        @if(!$campaignGrids->total())<p>Crea la primera parrilla con la estrategia de esta campaña.</p>@endif
    @endforelse
    @include('marketing.creative.menu-pages', ['pages'=>$campaignGrids])
</section>
@endif
@if(!$draft)
    @include('marketing.creative.settings')
    @include('marketing.creative.commercial')
@endif
@endsection
