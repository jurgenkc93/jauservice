@extends('calculator.layout')
@section('title', 'Reglas del cotizador')
@section('body')
    <div class="heading">
        <span class="label">Administración</span>
        <h1>Reglas del cotizador</h1>
    </div>
    <form method="post" class="box actions" action="{{ route('calculator.configure') }}">
        @csrf @method('PUT')
        <input type="hidden" name="revision" value="{{ $catalog['revision'] }}">
        <label>Vigencia general en meses calendario
            <input required type="number" name="months" value="{{ $catalog['months'] }}" min="1" max="36">
        </label>
        <button>Guardar vigencia</button>
    </form>
    @if($package)
        @php($item = $catalog['packages'][$package])
        <form class="box actions" action="{{ route('calculator.settings') }}">
            <label>Paquete
                <select name="package">
                    @foreach($catalog['packages'] as $id => $p)
                        <option value="{{ $id }}" @selected($package === $id)>{{ $catalog['families'][$p['family']]['name'] }} · {{ $p['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <button>Ver reglas</button>
        </form>
        <form class="box stack" method="post" action="{{ route('calculator.configure') }}">
            @csrf @method('PUT')
            <input type="hidden" name="revision" value="{{ $catalog['revision'] }}">
            <input type="hidden" name="package" value="{{ $package }}">
            <h2>{{ $item['name'] }}</h2>
            <p>Se usan los precios y vínculos del catálogo. Los servicios incluidos se muestran sin cargo. Los obligatorios se suman automáticamente. Una exclusión funciona en ambos sentidos.</p>
            <label class="tick"><input type="checkbox" name="undefinedScope" value="1" @checked($item['undefinedScope'])> Alcance por definir, emitir solo estimaciones</label>
            @foreach($item['modes'] as $key => $mode)
                <label class="tick"><input type="checkbox" name="publication[]" value="{{ $key }}" @checked($mode['published'])> Publicación inicial incluida · {{ $mode['name'] ?: $item['name'] }}</label>
            @endforeach
            @foreach($item['services'] as $sid => $s)
                @php($prefix = 'services['.$loop->index.']')
                <section class="item stack">
                    <h3>{{ $s['name'] }} · {{ $s['price'] ?? 'Sin tarifa' }}</h3>
                    <p>{{ $s['detail'] }}</p>
                    <input type="hidden" name="{{ $prefix }}[id]" value="{{ $sid }}">
                    <div class="actions">
                        <label>Compatibilidad
                            <select name="{{ $prefix }}[state]">
                                @foreach(['optional'=>'Opcional', 'hidden'=>'Incompatible', 'included'=>'Incluido', 'required'=>'Obligatorio'] as $value => $label)
                                    @if(!$s['locked'] || $value === 'included')
                                        <option value="{{ $value }}" @selected($s['state'] === $value)>{{ $label }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </label>
                        <label>Periodicidad
                            <select name="{{ $prefix }}[period]">
                                <option value="auto">Del catálogo</option>
                                @foreach($periods as $key => $label)
                                    <option value="{{ $key }}" @selected($s['period'] === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        @if($s['group'] === 'extras' || $sid === 'informacion/maintenance/local')
                            <label class="tick"><input type="checkbox" name="{{ $prefix }}[multiple]" value="1" @checked($s['multiple'])> Varias unidades</label>
                        @endif
                        @if(!$s['publication'])
                            <label class="tick"><input type="checkbox" name="{{ $prefix }}[needsSite]" value="1" @checked($s['needsSite']) @disabled($s['hosting'])> Requiere sitio publicado o por publicar</label>
                        @endif
                    </div>
                    @if(count($item['services']) > 1)
                        @foreach(['requires'=>'Requiere', 'excludes'=>'Excluye'] as $field => $name)
                            <details>
                                <summary>{{ $name }} · {{ count($s[$field]) }}</summary>
                                @foreach($item['services'] as $other => $service)
                                    @if($other !== $sid)
                                        <label class="tick">
                                            <input type="checkbox" name="{{ $prefix }}[{{ $field }}][]" value="{{ $other }}" @checked(in_array($other, $s[$field]))>
                                            {{ $service['name'] }}
                                        </label>
                                    @endif
                                @endforeach
                            </details>
                        @endforeach
                    @endif
                </section>
            @endforeach
            <button class="primary">Guardar reglas de {{ $item['name'] }}</button>
        </form>
    @endif
@endsection
