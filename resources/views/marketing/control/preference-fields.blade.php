@php
    $type=\App\Models\BrandPreference::class;
@endphp
<div class="grid">
    <label>Nombre<input required name="name" maxlength="140" value="{{ $item?->name }}"></label>
    @foreach(['category'=>['Categoría',$type::CATEGORIES,'general'],'priority'=>['Prioridad',$type::PRIORITIES,'medium'],'origin'=>['Origen',$type::ORIGINS,'manual']] as $field=>[$label,$options,$default])
        <label>{{ $label }}<select name="{{ $field }}">
            @foreach($options as $key=>$title)
                <option value="{{ $key }}" @selected(($item?->{$field} ?? $default)===$key)>{{ $title }}</option>
            @endforeach
        </select></label>
    @endforeach
    <label>Descripción<textarea name="description" required maxlength="3000">{{ $item?->description }}</textarea></label>
    <label>Desde<input name="starts_on" type="date" value="{{ $item?->starts_on }}"></label>
    <label>Hasta, inclusive<input name="ends_on" type="date" value="{{ $item?->ends_on }}"></label>
    <label>Observaciones internas<textarea name="notes" maxlength="1500">{{ $item?->notes }}</textarea></label>
</div>
<button class="primary">Guardar propuesta</button>
