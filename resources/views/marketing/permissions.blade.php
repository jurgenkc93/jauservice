<div class="grid permissions">
    <label class="check"><input type="checkbox" disabled checked>Consultar marca</label>
    @foreach($abilities as $key => $label)
        <label class="check"><input name="permissions[]" type="checkbox" value="{{ $key }}" @checked(in_array($key, $granted, true))>{{ $label }}</label>
    @endforeach
</div>
