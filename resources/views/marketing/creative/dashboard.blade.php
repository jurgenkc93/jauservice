<section class="paper tracking" aria-label="Seguimiento de la parrilla" aria-live="polite">
    <p hidden role="status" class="notice" id="live-notice">Hay novedades. Conservamos tu edición en pantalla. Copia los cambios antes de actualizar la parrilla. <a href="">Actualizar</a></p>
    <div class="top"><h3>Seguimiento</h3><a class="button primary" href="#batches">Generar selección</a></div>
    <div class="metrics">
        <span>Publicaciones <b>{{ count($feed) }}</b></span>
        <span>Variantes <b>{{ count($cards) }}</b></span>
        <span>Aprobadas <b>{{ $approved }}</b></span>
        <span>Reservado <b>{{ \App\Services\Creative\Budget::usd($snapshot['reserved']) }}</b></span>
    </div>
    <p>Imágenes actuales · @foreach(['Boceto'=>'Bocetos','Pendiente'=>'Pendientes','Generando'=>'Generando','Generada'=>'Generadas','Error'=>'Fallidas','Cancelada'=>'Canceladas','Resultado incierto'=>'Por conciliar','Foto autorizada'=>'Autorizadas'] as $key=>$label)
        {{ $label }} <b>{{ $snapshot['counts'][$key] ?? 0 }}</b>{{ !$loop->last?' · ':'' }}
    @endforeach</p>
    @if($snapshot['total'])
        <progress max="{{ $snapshot['total'] }}" value="{{ $snapshot['total']-$snapshot['live'] }}" aria-label="Solicitudes terminadas"></progress>
        <p>{{ $snapshot['total']-$snapshot['live'] }}/{{ $snapshot['total'] }} solicitudes terminadas entre imágenes y textos, incluidas versiones anteriores.</p>
    @endif
    <small>Boceto · composición local sin consumo. Pendiente · en cola hasta que se conecte el servicio. Generada · resultado real recibido. La aprobación editorial es independiente.</small>
    <div class="actions"><a href="#budget">Consultar presupuesto</a> <a href="#dispatch">Revisar configuración</a>
    @if($plan)<a href="{{ route('creative.index',[$brand,'campana'=>$plan->uuid,'nueva'=>1,'explorar'=>1]) }}#brief">Explorar una nueva dirección creativa</a>@endif</div>
</section>
