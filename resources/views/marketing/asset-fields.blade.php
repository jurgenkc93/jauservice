<label>Tipo de recurso
    <select name="type" required>
        @foreach(\App\Models\BrandAsset::TYPES as $type => $name)
            <option value="{{ $type }}" @selected($asset?->type === $type)>{{ $name }}</option>
        @endforeach
    </select>
</label>
<label>Descripción<textarea rows="2" name="description" maxlength="1000">{{ $asset?->description }}</textarea></label>
<label>Procedencia<input name="origin" maxlength="500" value="{{ $asset?->origin }}"></label>
<label>Clasificación
    <select name="classification">
        @foreach(\App\Models\BrandAsset::CLASSES as $key=>$title)
            <option value="{{ $key }}" @selected(($asset?->classification ?? 'reference')===$key)>{{ $title }}</option>
        @endforeach
    </select>
</label>
<label>Autoría<input name="author" maxlength="255" value="{{ $asset?->author }}"></label>
<label>Licencia<textarea name="license" rows="2" maxlength="1500">{{ $asset?->license }}</textarea></label>
<label>Derechos vigentes hasta<input type="date" name="rights_until" value="{{ $asset?->rights_until }}"></label>
<label class="check"><input type="hidden" name="in_identity" value="0"><input name="in_identity" type="checkbox" value="1" @checked($asset?->in_identity ?? true)>Usar en la identidad vigente</label>
<small>Los permisos de procesamiento se revisan en Políticas de IA. Cambiar los metadatos requiere volver a autorizarlos.</small>
<label>Restricciones de uso<textarea rows="2" name="restrictions" maxlength="1500">{{ $asset?->restrictions }}</textarea></label>
