<div class="fields">
@foreach([$imageField=>'Imágenes', $textField=>'Textos'] as $name=>$title)
    <label>{{ $title }}<select name="{{ $name }}">
        @foreach(\App\Services\Creative\Generation::LABELS as $code=>$label)
            @continue($name===$textField && $code==='openai')
            <option value="{{ $code }}" @selected(($name===$imageField?$imageValue:$textValue)===$code)>{{ $label }}</option>
        @endforeach
    </select></label>
@endforeach
</div>
