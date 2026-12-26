@extends('marketing.layout')
@section('title', $service->name)
@section('body')
    <div class="heading">
        <a href="{{ route('integrations.index') }}">← Integraciones</a>
        <h1>{{ $service->name }}</h1>
        <p>{{ $service::INSTANCES[$service->instance] }} · Destino externo · {{ $service->uuid }}</p>
    </div>
    <div class="stack control">
        <div class="integration-grid">
            <section class="box stack">
                <h2>Credencial</h2>
                <div>
                    <span class="badge {{ $service->valid() ? 'ok' : '' }}">{{ !$service->active ? 'Identidad desactivada' : ($service->revoked_at ? 'Revocada' : ($service->valid() ? 'Vigente' : 'Vencida')) }}</span>
                    <small>Caducidad · {{ $service->expires_at }} UTC</small>
                    <small>Último uso · {{ $service->last_used_at ? $service->last_used_at.' UTC' : 'Sin uso registrado' }}</small>
                </div>
                @if($service->active)
                    <form class="stack" data-save method="post" action="{{ route('integrations.credential',[$service->uuid,'rotate']) }}" data-confirm="¿Emitir otra credencial e invalidar la anterior y sus aprobaciones?">
                        @csrf
                        <label>Nueva vigencia en días<input type="number" required min="1" max="365" name="days" value="30"></label>
                        <button>Rotar credencial</button>
                    </form>
                    <p>Rotar o revocar invalida la clave y sus aprobaciones. Las concesiones permanecen hasta su vencimiento. Desactivar es definitivo y revoca todos los accesos.</p>
                    <div class="actions">
                        @if(!$service->revoked_at)
                            <form data-save method="post" action="{{ route('integrations.credential',[$service->uuid,'revoke']) }}" data-confirm="¿Revocar la credencial de esta instancia?">
                                @csrf
                                <button class="danger">Revocar credencial</button>
                            </form>
                        @endif
                        <form data-save method="post" action="{{ route('integrations.credential',[$service->uuid,'disable']) }}" data-confirm="¿Desactivar definitivamente la identidad y revocar todas sus concesiones?">
                            @csrf
                            <button class="danger">Desactivar identidad</button>
                        </form>
                    </div>
                @endif
            </section>
            <section class="box stack">
                <h2>Dar acceso a una marca</h2>
                @if($grants->total())
                    <p>Si ya diste acceso, abre <strong>Vista previa</strong> en <a href="#accesos">Accesos por marca</a> para revisar los permisos o continuar la aprobación.</p>
                @endif
                <p>{{ $service::INSTANCES[$service->instance] }} podrá consultar identidad, tono, restricciones y preferencias aprobadas. El permiso comercial añade públicos y propuesta de valor. La consulta de identidad visual añade colores, tipografías y reglas visuales. Se excluyen archivos, precios y notas privadas.</p>
                <p>Se requiere procesamiento externo e indexación semántica. Si la marca exige aprobación, revisa el JSON antes de autorizarlo. En otro caso la lectura se habilita al conceder acceso si la política lo permite.</p>
                @if($service->valid() && $brands->isNotEmpty())
                    <form data-save class="stack" method="post" action="{{ route('integrations.grant',$service->uuid) }}">
                        @csrf
                        <label>Marca activa<select required name="brand_uuid">
                            <option value="">Elige una marca</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->uuid }}">{{ $brand->name }} · {{ $brand->uuid }}</option>
                            @endforeach
                        </select></label>
                        <label>Vigencia del acceso en días<input type="number" required min="1" max="365" name="days" value="30"></label>
                        <label class="check"><input type="checkbox" name="confirm" required value="1"> Autorizo la lectura externa de memoria para esta instancia.</label>
                        <button class="primary">Conceder y revisar</button>
                    </form>
                @elseif(!$service->valid())
                    <p>Necesitas una credencial vigente para conceder acceso.</p>
                @else
                    <p>No hay otras marcas activas de tu propiedad disponibles para vincular.</p>
                @endif
            </section>
        </div>
        <section class="box stack" id="accesos">
            <h2>Accesos por marca</h2>
            @forelse($grants as $access)
                <div class="fold bar">
                    <div>
                        <strong>{{ $access->brand->name }}</strong>
                        <small>{{ $access->brand_uuid }}</small>
                        <small>memory · external · context.read · {{ $access->revoked_at ? 'Revocado' : ($access->expires_at->isPast() ? 'Vencido' : 'Vence el '.$access->expires_at.' UTC') }}</small>
                    </div>
                    @if(!$access->revoked_at && $access->expires_at->isFuture())
                        <div class="actions">
                            <a class="button" href="{{ route('integrations.preview',[$service->uuid,$access->uuid]) }}">Vista previa</a>
                            <form data-save method="post" action="{{ route('integrations.decide',[$service->uuid,$access->uuid,'revoke']) }}" data-confirm="¿Retirar el acceso de esta instancia a la marca?">
                                @csrf
                                <input name="confirm" value="1" type="hidden">
                                <button class="danger">Revocar acceso</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <p>Sin concesiones. Esta instancia solo puede consultar su identidad.</p>
            @endforelse
            @include('marketing.integrations.pages',['pages'=>$grants])
        </section>
        <section class="box stack">
            <h2>Auditoría</h2>
            @foreach($events as $event)
                <div class="fold">
                    <div class="bar"><strong>{{ $event->operation }} · HTTP {{ $event->status }}</strong><small>{{ $event->created_at }} UTC · {{ $event->duration_ms }} ms</small></div>
                    <small>{{ $event->actor_id ? 'Titular' : 'Servicio' }} · Solicitud {{ $event->request_id }}</small>
                    @if($event->grant_uuid)<small>Concesión {{ $event->grant_uuid }}</small>@endif
                </div>
            @endforeach
            @include('marketing.integrations.pages',['pages'=>$events])
        </section>
    </div>
    @include('marketing.integrations.secret')
@endsection
