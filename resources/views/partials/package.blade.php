@php
    $message = 'Hola, JauService. Me interesa '.$package['name'].' de '.$family['label'].'.';
    if ($id === 'sistemas') $message .= "\n\nProblema que quiero resolver: \nQuién usará el sistema: \nFecha objetivo: ";
    $setup = $family['services']['setup'][$package['setup'] ?? ''] ?? null;
@endphp
<article class="package" data-package="{{ $key }}" aria-labelledby="title-{{ $key }}">
    <div class="result">
        <div class="package-title">
            <h4 id="title-{{ $key }}">{{ $package['name'] }}</h4>
            <svg class="art" aria-hidden="true"><use href="#{{ $package['icon'] ?? 'icon-'.($family['theme'] ?? $id) }}"/></svg>
        </div>
        <div class="limits">
            @foreach ($package['limits'] as $limit)
                <strong>{{ $limit }}</strong>
            @endforeach
        </div>
        <p>{{ $package['result'] }}</p>
    </div>
    <div class="terms">
        @include('partials.package-price')
        @isset($package['term'])
            <div class="deadline">
                <span><svg aria-hidden="true"><use href="#clock"/></svg> Plazo estimado</span>
                <b>{{ $package['term'] }}</b>
            </div>
        @endisset
    </div>
    <details>
        <summary>Ver alcance y condiciones</summary>
        <dl class="breakdown">
            @foreach (['scope' => 'Incluye', 'exclusions' => 'No incluye'] as $part => $caption)
                @if (!empty($package[$part]))
                    <div><dt>{{ $caption }}</dt><dd>
                        <ul>@foreach ($package[$part] as $item)<li>{{ $item }}</li>@endforeach</ul>
                    </dd></div>
                @endif
            @endforeach
            @if ($setup)
                <div><dt>{{ $family['setupLabel'] }}</dt><dd>
                    @isset($setup['price'])<strong>{{ $setup['price'] }}.</strong>@endisset
                    {{ $setup['detail'] }} {{ $family['notes']['setup'] ?? '' }}
                </dd></div>
            @endif
            @if (!empty($package['maintenance']))
                <div><dt>Mantenimiento opcional</dt><dd>
                    @foreach ($package['maintenance'] as $plan)
                        @php($service = $family['services']['maintenance'][$plan])
                        <p>
                            @if (count($package['maintenance']) > 1){{ $service['name'] }} · @endif
                            <strong>{{ $service['price'] }}.</strong> {{ $service['detail'] }}
                        </p>
                    @endforeach
                    {{ $family['notes']['maintenance'] ?? '' }}
                    <a href="#{{ $id }}-services">Ver servicios adicionales</a>
                </dd></div>
            @endif
        </dl>
    </details>
    @if ($editing)
        <div class="package-controls">
            <button data-edit-package aria-label="Editar {{ $package['name'] }}">Editar paquete</button>
            <button class="danger" data-delete-package aria-label="Eliminar {{ $package['name'] }}">Eliminar</button>
        </div>
    @elseif (!isset($package['modes']))
        <a class="btn package-contact" href="{{ $contactUrl($message) }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp sobre {{ $package['name'] }}">WhatsApp <svg aria-hidden="true"><use href="#out"/></svg></a>
    @endif
</article>
