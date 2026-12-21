<div id="s1" class="catalog-heading">
    <div class="wrap">
        <div>
            <p class="eyebrow">{{ $site->industry }}</p>
            <h1>{{ $site->description }}</h1>
            <p>Catálogo de muestra · Precios en MXN · Consultas simuladas</p>
        </div>
        @if($cover)
            <img src="{{ $cover }}" alt="Portada de {{ $site->name }}">
        @endif
    </div>
</div>
<div class="wrap" id="productos">
    @foreach($site->sections as $item)
        <article>
            @if(!empty($item['photo']))
                <img src="{{ $photoUrl($item['photo']) }}" alt="{{ $item['title'] }}" loading="lazy">
            @else
                <div class="no-photo" aria-hidden="true">{{ mb_substr($item['title'], 0, 1) }}</div>
            @endif
            <h2>{{ $item['title'] }}</h2>
            <p>{{ $item['content'] }}</p>
            @if(isset($item['price']))
                <strong>${{ number_format($item['price'], 2) }} MXN</strong>
            @endif
            <a class="cta" href="#consulta-{{ $loop->iteration }}" aria-label="Consulta simulada de {{ $item['title'] }}">
                {{ isset($item['price']) ? 'Consultar pieza' : 'Consultar precio' }} <small>Simulado</small>
            </a>
            <p id="consulta-{{ $loop->iteration }}" class="simulation">Consulta simulada sobre «{{ $item['title'] }}». No se envió ningún mensaje.</p>
        </article>
    @endforeach
</div>
@if($site->contacts)
    <div class="wrap">@include('examples.links')</div>
@endif
