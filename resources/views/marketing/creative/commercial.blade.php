<details class="paper" id="commercial">
    <summary>Catálogo y promociones de {{ $brand->name }}</summary>
    @php($url = route('creative.commercial',$brand))
    @forelse($links as $link)
        <form method="post" action="{{ $url }}">@csrf
            <input type="hidden" name="brand_revision" value="{{ $brand->revision }}">
            <strong>{{ $link->label }} · {{ $link->currency }}</strong>
            @if($link->business_product_id || auth()->user()->can('manage-catalog'))
                <input type="hidden" name="source" value="{{ $link->catalog_id ? 'catalog-'.$link->catalog_id : 'product-'.$link->business_product_id }}">
                <label><input type="checkbox" name="confirm" value="1" required> Retirar acceso y sus promociones</label>
                <button name="operation" value="unlink">Desvincular</button>
            @endif
        </form>
    @empty
        <p>Sin productos vinculados. Las familias de servicios requieren permisos de administración del catálogo.</p>
    @endforelse
    @if(count($families) || count($inventory))
        <form method="post" action="{{ $url }}">@csrf
            <input type="hidden" name="brand_revision" value="{{ $brand->revision }}">
            <label>Fuente autorizada<select name="source">@foreach($inventory as $id=>$name)<option value="product-{{ $id }}">Producto · {{ $name }}</option>@endforeach @foreach($families as $family)<option value="catalog-{{ $family->id }}">Familia · {{ $family->label }}</option>@endforeach</select></label>
            <label>Moneda<select required name="currency"><option value="">Selecciona</option>@foreach(['MXN','USD','EUR','CAD','GBP','COP','ARS','CLP','PEN','BRL'] as $code)<option>{{ $code }}</option>@endforeach</select></label>
            <label><input type="checkbox" required name="confirm" value="1"> Confirmo que esta fuente y moneda corresponden a la marca.</label>
            <button name="operation" value="link">Autorizar catálogo</button>
        </form>
    @endif
    @if($catalog['products'])
        <h3>Promociones</h3>
        @foreach($catalog['promotions'] as $promo)
            <form method="post" action="{{ $url }}">@csrf
                <input type="hidden" name="brand_revision" value="{{ $brand->revision }}">
                <input type="hidden" name="promotion" value="{{ $promo->id }}">
                <b>{{ $catalog['products'][$promo->product]['name'] ?? 'Producto retirado' }}</b>
                <p>{{ $promo->terms }} · {{ $promo->starts_on }} al {{ $promo->ends_on }} · {{ $promo->approved_at?'Aprobada':'Pendiente' }}</p>
                <label><input type="checkbox" name="confirm" value="1" required> Confirmo la decisión comercial</label>
                @unless($promo->approved_at)<button name="operation" value="approve">Aprobar</button>@endunless
                <button name="operation" value="revoke">Retirar promoción</button>
            </form>
        @endforeach
        <form method="post" action="{{ $url }}">@csrf
            <input type="hidden" name="brand_revision" value="{{ $brand->revision }}">
            <label>Producto<select name="product">@foreach($catalog['products'] as $id=>$p)<option value="{{ $id }}">{{ $p['name'] }} · {{ $p['display'] }}</option>@endforeach</select></label>
            <label>Texto exacto con condiciones<input name="terms" maxlength="110" required></label>
            <div class="fields"><label>Inicio<input type="date" name="starts_on" required></label><label>Fin<input type="date" name="ends_on" required></label></div>
            <button name="operation" value="propose">Guardar para revisión</button>
        </form>
    @elseif(count($links))
        <p>Revisa los permisos de uso local y comercial, así como la visibilidad del catálogo.</p>
    @endif
</details>
