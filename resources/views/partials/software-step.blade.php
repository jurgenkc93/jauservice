@php
    $step = $catalog['softwareSteps'][$key];
    $message = 'Hola, JauService. '.$step['intent']."\n\nProblema que quiero resolver: \nQuién usará el sistema: \nFecha objetivo: ";
@endphp
<article class="package software-step" id="etapa-{{ $key }}" data-package="{{ $key }}" aria-labelledby="title-{{ $key }}">
    <div class="step-heading">
        <span class="step-number" aria-label="Etapa {{ $loop->iteration }}">{{ sprintf('%02d', $loop->iteration) }}</span>
        <h4 id="title-{{ $key }}">{{ $package['name'] }}</h4>
    </div>
    <div class="terms">
        @if (!empty($package['priceLabel']))
            <span class="step-price-label">{{ $package['priceLabel'] }}</span>
        @endif
        <div class="rate">
            <strong data-price>{{ $package['price'] }}</strong>
            @if (str_contains($package['price'], '$'))<span>MXN</span>@endif
        </div>
        @isset($package['term'])
            <div class="deadline">
                <svg aria-hidden="true"><use href="#clock"/></svg>
                <span>{{ match ($key) { 'brief' => 'Duración', 'diagnostico' => 'Entrega estimada', default => 'Plazo estimado' } }}</span>
                <b>{{ $package['term'] }}</b>
            </div>
        @endisset
    </div>
    <div class="step-copy">
        <p>{{ $package['result'] }}</p>
        @foreach ($package['limits'] as $limit)
            <strong>{{ $limit }}</strong>
        @endforeach
        @foreach ($package['scope'] as $point)
            <p>{{ $point }}</p>
        @endforeach
        @if (!empty($package['exclusions']))
            <p class="step-notes"><b>No incluye</b> {{ implode(' ', $package['exclusions']) }}</p>
        @endif
        @if (isset($step['next'], $family['packages'][$step['next']]))
            <a class="text-link" href="#etapa-{{ $step['next'] }}">{{ $family['packages'][$step['next']]['name'] }} <svg aria-hidden="true" class="down"><use href="#arrow"/></svg></a>
        @endif
    </div>
    @if ($editing)
        <div class="package-controls">
            <button data-edit-package aria-label="Editar {{ $package['name'] }}">Editar paquete</button>
            <button class="danger" data-delete-package aria-label="Eliminar {{ $package['name'] }}">Eliminar</button>
        </div>
    @elseif ($key === 'desarrollo')
        <a class="btn package-contact" href="#contacto">{{ $step['action'] }} <svg class="down" aria-hidden="true"><use href="#arrow"/></svg></a>
    @else
        <a class="btn package-contact" href="{{ $contactUrl($message) }}" target="_blank" rel="noopener noreferrer">{{ $step['action'] }} <svg aria-hidden="true"><use href="#out"/></svg></a>
    @endif
</article>
