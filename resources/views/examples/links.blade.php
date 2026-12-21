@if($site->contacts)
    <div class="links">
        @foreach($site->contacts as $channel => $label)
            <a class="cta" href="#simulacion-{{ $channel }}">
                {{ $label }}<small>{{ $site::CHANNELS[$channel] }} · Simulado</small>
            </a>
        @endforeach
        @foreach($site->contacts as $channel => $label)
            <p id="simulacion-{{ $channel }}" class="simulation">Simulación de {{ $site::CHANNELS[$channel] }}. No se envió ningún mensaje ni se inició una llamada.</p>
        @endforeach
    </div>
@endif
