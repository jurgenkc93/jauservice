<details><summary>Opciones avanzadas de generación</summary>
@include('marketing.creative.providers',['imageField'=>'target','textField'=>'text_target','imageValue'=>$card['target'],'textValue'=>$card['text_target'] ?? 'gemini'])
</details>
<label>Objetivo<input name="goal" required maxlength="90" value="{{ $card['goal'] }}"></label>
<label>Fecha<input name="date" type="date" value="{{ $date }}"></label>
<label>CTA<input name="cta" required maxlength="40" value="{{ $card['cta'] ?? $brief['cta'] }}"></label>
<label>Escenario<input name="scene" required maxlength="350" value="{{ $card['scene'] }}"></label>
<label>Producto y modalidad<select name="product">
    <option value="">Sin producto</option>
    @foreach($catalog['products'] as $id=>$option)
        <option value="{{ $id }}" @selected(($card['product'] ?? '')===$id)>{{ $option['family'] }} · {{ $option['name'] }} · {{ $option['display'] ?? 'Por cotizar' }}</option>
    @endforeach
</select></label>
<label><input type="checkbox" name="show_price" value="1" @checked(!empty($card['show_price']))> Mostrar precio exacto</label>
<label>Promoción<select name="promotion"><option value="">Sin promoción</option>
    @foreach($catalog['promotions'] as $promo)
        @if($promo->approved_at)
            <option value="{{ $promo->id }}" @selected(($card['promotion'] ?? '')==$promo->id)>{{ $catalog['products'][$promo->product]['name'] ?? 'Retirado' }} · {{ $promo->terms }}</option>
        @endif
    @endforeach
</select></label>
<label>Fotografía o ilustración<select name="asset"><option value="">Boceto o fondo generado</option>
    @foreach($assets as $asset)
        @if($asset->classification!=='reference')
            <option value="{{ $asset->uuid }}" @selected(($card['asset'] ?? '')===$asset->uuid)>{{ $asset->description ?: $asset->uuid }}</option>
        @endif
    @endforeach
</select></label>
@if($card['approval'])
    <label><input type="checkbox" name="replace" value="1" required> Guardar como versión nueva y retirar la aprobación actual</label>
@endif
