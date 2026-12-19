@if (isset($package['modes']))
    <div class="modes" aria-label="Modalidades de {{ $package['name'] }}">
        @foreach ($package['modes'] as $mode => $price)
            <a class="rate" href="{{ $contactUrl($message.' Modalidad: '.$mode.'. Precio: '.$price.' MXN.') }}"
               target="_blank" rel="noopener noreferrer" aria-label="WhatsApp sobre {{ $package['name'] }} · {{ $mode }} · {{ $price }} MXN">
                <span>{{ $mode }}</span>
                <strong data-price>{{ $price }}</strong>
                <small>WhatsApp <svg aria-hidden="true"><use href="#out"/></svg></small>
            </a>
        @endforeach
    </div>
@else
    <div class="rate">
        <span>{{ $package['priceLabel'] ?? 'Precio' }}{{ isset($package['term']) ? ' · MXN' : '' }}</span>
        <strong data-price>{{ $package['price'] }}</strong>
    </div>
@endif
