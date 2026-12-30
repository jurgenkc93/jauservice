@php($usd = \App\Services\Creative\Budget::class)
<div class="metrics">
    <span>Presupuesto mensual <b>{{ $usd::usd($ceiling) }}</b></span>
    <span>Consumo registrado <b>{{ $usd::usd($balance['spent']) }}</b></span>
    <span>Reservas pendientes <b>{{ $usd::usd($balance['reserved']) }}</b></span>
    <span>Disponible del proveedor <b>{{ $balance['unknown']?'Por conciliar':$usd::usd(max(0,$ceiling-$balance['spent']-$balance['reserved'])) }}</b></span>
</div>
@if($balance['unknown'])<p class="warn">{{ $balance['unknown'] }} solicitudes sin importe confirmado.</p>@endif
