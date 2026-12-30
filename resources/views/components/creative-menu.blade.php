<section class="private" id="studio-menu" aria-label="Estudio de la marca">
    <details id="menu-campanas" open>
        <summary>Campañas <span>{{ $plans->total() }}</span></summary>
        <a class="studio-action" href="{{ route('creative.index', $brand) }}">＋ Nueva campaña</a>
        <div class="studio-list">
            @forelse($plans as $row)
                <a href="{{ route('creative.index', [$brand, 'campana' => $row->uuid]) }}"
                   @if($row->is($plan)) aria-current="{{ request()->routeIs('creative.index') ? 'page' : 'true' }}" @endif>
                    {{ $row->strategy['name'] }}
                    <small>{{ $row->grids_count }} {{ $row->grids_count === 1 ? 'parrilla' : 'parrillas' }}</small>
                </a>
            @empty
                @unless($plans->total())<p>Aún no hay campañas.</p>@endunless
            @endforelse
        </div>
        @include('marketing.creative.menu-pages', ['pages' => $plans])
    </details>
    @if($grids)
        <details id="menu-parrillas" open>
            <summary>{{ $plan ? 'Parrillas' : 'Todas las parrillas' }} <span>{{ $grids->total() }}</span></summary>
            @if($plan)
                <p class="studio-parent">{{ $plan->strategy['name'] }}</p>
                <a class="studio-action" href="{{ route('creative.index', [$brand, 'campana' => $plan->uuid, 'nueva' => 1]) }}#brief">＋ Añadir otra parrilla</a>
            @endif
            <div class="studio-list">
                @forelse($grids as $row)
                    <a href="{{ route('creative.show', [$brand, $row->uuid]) }}" @if($row->is($grid)) aria-current="page" @endif>
                        {{ $row->brief['grid_name'] ?? 'Parrilla inicial' }}
                        <small>Campaña · {{ $plan->strategy['name'] ?? $row->marketingCampaign->strategy['name'] ?? $row->brief['name'] }}</small>
                        <small>
                            @php $total = $row->brief['count'] * ($row->brief['variants'] ?? 2); @endphp
                            {{ $total }} {{ $total===1?'propuesta':'propuestas' }} ·
                            @if(!empty($row->brief['starts']))
                                {{ $row->brief['starts'] }} al {{ $row->brief['ends'] }}
                            @else
                                <time datetime="{{ $row->created_at->toIso8601String() }}" title="{{ $row->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }} CDMX">{{ $row->created_at->timezone('America/Mexico_City')->format('d/m/Y') }}</time>
                            @endif
                        </small>
                    </a>
                @empty
                    @unless($grids->total())<p>Aún no hay parrillas.</p>@endunless
                @endforelse
            </div>
            @include('marketing.creative.menu-pages', ['pages' => $grids])
        </details>
    @endif
    @if($plans->total())
        @php
            $listUrl = request()->routeIs('marketing.show', 'marketing.sheet', 'marketing.control')
                ? request()->fullUrlWithoutQuery(['campana', 'vista', 'lista', 'parrillas'])
                : route('marketing.show', $brand);
        @endphp
        @if($grids && !$plan)
            <a class="studio-all" href="{{ $listUrl }}#menu-campanas">← Volver a campañas</a>
        @else
            <a class="studio-all" href="{{ url()->query($listUrl, ['vista' => 'todas']) }}#menu-parrillas">Ver todas las parrillas</a>
        @endif
    @endif
    @if($notices->isNotEmpty())
        <details>
            <summary>Avisos de lotes</summary>
            <div class="studio-list">
                @foreach($notices as $notice)
                    @php($counts = json_decode($notice->notice, true))
                    <a href="{{ route('creative.show', [$brand, $notice->grid]) }}#batch-{{ $notice->uuid }}">
                        {{ $brand->name }} · {{ substr($notice->uuid, 0, 8) }}
                        <small>Al cierre · {{ $counts['finished'] }}/{{ $counts['total'] }} tareas · Imágenes {{ $counts['images'] }} · Textos {{ $counts['texts'] }} · Por conciliar {{ $counts['uncertain'] }}</small>
                    </a>
                @endforeach
            </div>
        </details>
    @endif
</section>
