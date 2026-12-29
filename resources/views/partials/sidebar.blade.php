@php
    $viewer = auth()->user();
    $canViewFinance = $collaboration['user']['canViewFinance'] ?? ($viewer &&
        ($viewer->canManageFinance() || \App\Support\WorkspaceAccess::owner(request()) !== $viewer->id));
    $roleLabel = match ($viewer?->accessRole()) {
        'superadmin' => 'Superadmin', 'admin' => 'Administrador', 'trusted' => 'Persona de confianza',
        'user' => 'Usuario', default => 'Inicia sesión',
    };
    $groups = [];
    if ($canViewFinance) {
        $groups['']['inicio'] = ['◫', 'Vista general', url('/inicio')];
    }
    if ($viewer?->isFamilyUser()) {
        $groups['']['familia'] = ['♧', 'Mi familia', url('/familia')];
    }
    if ($viewer) {
        $groups['']['tareas'] = ['☷', 'Seguimiento de tareas', url('/tareas')];
        $groups['']['colaboradores'] = ['♧', 'Colaboradores', url('/colaboradores')];
        $groups['']['marketing'] = ['◈', 'Marketing y Automatización', route('marketing.index')];
    }
    if ($canViewFinance) {
        $groups['MIS FINANZAS'] = [
            'negocios' => ['▦', 'Negocios y trabajos', url('/negocios')],
            'movimientos' => ['⇄', 'Movimientos', url('/movimientos')],
        ];
    }
    if ($viewer?->isAdmin()) {
        $groups['ADMINISTRACIÓN'] = [
            'usuarios' => ['♙', 'Usuarios', url('/usuarios')],
            'portafolio' => ['▤', 'Portafolio', route('portfolio.edit')],
            'ejemplos' => ['▧', 'Sitios de ejemplo', route('examples.index')],
        ];
        if ($viewer->can('manage-quotes')) {
            $groups['ADMINISTRACIÓN']['clientes'] = ['◩', 'Clientes y trabajos', route('jobs.index')];
            $groups['ADMINISTRACIÓN']['cotizador'] = ['≡', 'Cotizador', route('calculator.settings')];
        }
        if ($viewer->can('manage-catalog')) {
            $groups['ADMINISTRACIÓN']['catalogos'] = ['▥', 'Catálogos y paquetes', route('catalog.index')];
        }
    }
@endphp
@auth
    <script defer src="{{ asset('js/sidebar.js') }}"></script>
@endauth
<aside class="sidebar" @isset($activePage) data-module="{{ $activePage }}" @endisset>
    <a class="brand" href="{{ url('/') }}">
        <img class="brand-logo h-auto object-fit-contain" src="{{ asset('img/jauservice-logo.png') }}" alt="JauService: una casa con un árbol y raíces" width="160" height="148">
    </a>
    @yield('creative-menu')
    <div class="workspace-label">TU ESPACIO PERSONAL</div>
    <nav aria-label="Principal" @guest hidden @endguest>
        @foreach($groups as $label => $links)
            @if($label)
                <div class="nav-label">{{ $label }} @if($label === 'MIS FINANZAS')<small>PRIVADO</small>@endif</div>
            @endif
            @foreach($links as $page => [$icon, $title, $url])
                <a href="{{ $url }}" data-page="{{ $page }}"
                   @if(in_array($page, ['tareas','colaboradores'], true)) data-go="{{ $page }}" @endif
                   @if(($activePage ?? null) === $page) class="active" aria-current="page" @endif><span aria-hidden="true">{{ $icon }}</span> {{ $title }}</a>
            @endforeach
        @endforeach
    </nav>
    <div class="sidebar-bottom">
        <div class="demo-icon">◈</div>
        <strong>Un espacio para lo que importa</strong>
        <p>Tu historia, tu familia y todo lo que construyes.</p>
        <span class="demo-label">● DATOS DE TU CUENTA</span>
    </div>
    <a class="account" href="{{ url('/login') }}">
        <span class="avatar small">{{ mb_strtoupper(mb_substr($viewer?->name ?? 'J',0,1)) }}</span>
        <div><strong>{{ $viewer?->name ?? 'Mi espacio' }}</strong><small>{{ $roleLabel }}</small></div>
        <span>↗</span>
    </a>
</aside>
