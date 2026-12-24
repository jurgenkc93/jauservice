@php
    $owner = $brand->project->user_id == auth()->id();
    $abilities = \App\Models\BrandMember::PERMISSIONS;
    if (!$owner) {
        $mine = $members->firstWhere('user_id', auth()->id())->permissions ?? [];
        $abilities = array_intersect_key($abilities, array_flip(array_intersect($mine, ['update', 'assets'])));
    }
@endphp
<p>Todos los colaboradores pueden consultar esta marca y descargar sus archivos. Estos permisos no abren las finanzas ni los árboles familiares del negocio.</p>
@if($brand->status !== 'archived')
    <form class="stack fold" data-save method="post" action="{{ route('marketing.invite', $brand) }}">
        <label>Correo de una cuenta existente<input type="email" required name="email" autocomplete="off" maxlength="254"></label>
        @include('marketing.permissions', ['granted' => []])
        <button class="primary">Agregar colaborador</button>
    </form>
@endif
@forelse($members as $member)
    @php($manageable = auth()->user()->can('grant', [$brand, (int) $member->user_id, []]))
    <div class="stack fold">
        <strong>{{ $member->user?->name ?? 'Cuenta retirada' }}</strong>
        @if($manageable && $brand->status !== 'archived')
            <form data-save class="stack" action="{{ route('marketing.member', [$brand, $member]) }}" method="post">
                @method('PUT')
                @include('marketing.permissions', ['granted' => $member->permissions])
                <button>Guardar permisos</button>
            </form>
        @else
            <p>Consulta @foreach($member->permissions as $permission) · {{ \App\Models\BrandMember::PERMISSIONS[$permission] }} @endforeach</p>
        @endif
        @if($manageable)
            <form data-save data-confirm="¿Retirar el acceso de esta cuenta a la marca?" action="{{ route('marketing.member', [$brand, $member]) }}" method="post">
                @method('DELETE')
                <button class="danger">Retirar acceso</button>
            </form>
        @endif
    </div>
@empty
    <p>Solo el propietario tiene acceso a esta marca.</p>
@endforelse
