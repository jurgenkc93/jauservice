@extends('marketing.layout')
@section('title', 'Integraciones')
@section('body')
    <div class="heading">
        <span class="label">Marketing y Automatización</span>
        <h1>Integraciones</h1>
        <p>Conecta una instancia de n8n con tus marcas. Cada conexión tiene su propia credencial y empieza sin acceso a marcas.</p>
    </div>
    @if($identities === null)
        <p class="banner">Falta instalar la migración de integraciones en este entorno.</p>
    @else
        <div class="integration-grid control">
            <section class="box stack">
                <h2>Mis conexiones</h2>
                @forelse($identities as $service)
                    <a class="fold" href="{{ route('integrations.show',$service->uuid) }}">
                        <strong>{{ $service->name }} →</strong>
                        <small>{{ $service::INSTANCES[$service->instance] }} · {{ !$service->active ? 'Desactivada' : ($service->valid() ? 'Credencial vigente' : 'Sin credencial vigente') }}</small>
                        <small>{{ $service->uuid }}</small>
                    </a>
                @empty
                    <p>Todavía no has registrado una instancia.</p>
                @endforelse
                @include('marketing.integrations.pages',['pages'=>$identities])
            </section>
            <form class="box stack" data-save method="post" action="{{ route('integrations.create') }}">
                @csrf
                <h2>Nueva identidad</h2>
                <label>Nombre<input name="name" required maxlength="100" autocomplete="off" placeholder="P. ej. Atención comercial"></label>
                <label>Instancia<select name="instance" required>
                    <option value="">Elige la instancia</option>
                    @foreach(\App\Models\IntegrationIdentity::INSTANCES as $code=>$label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select></label>
                <label>Vigencia de la credencial en días<input name="days" type="number" min="1" max="365" required value="30"></label>
                <p>Ambas instancias reciben datos fuera de Laravel. Usa una credencial distinta en cada una y guárdala solo en el gestor de credenciales de n8n.</p>
                <button class="primary">Crear y mostrar credencial</button>
            </form>
        </div>
        @include('marketing.integrations.secret')
    @endif
@endsection
