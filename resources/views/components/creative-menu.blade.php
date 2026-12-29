<button class="studio-toggle" type="button" popovertarget="studio-menu">Campañas y parrillas</button>
<section id="studio-menu" aria-label="Campañas y parrillas">
    <div class="studio-heading">
        <strong>{{ $brands->count() === 1 ? $brands->first()->name : 'Todas las marcas' }}</strong>
        <button type="button" popovertarget="studio-menu" popovertargetaction="hide" aria-label="Cerrar menú">×</button>
    </div>
    <details id="menu-campanas" open>
        <summary>Campañas <span>{{ $plans->total() }}</span></summary>
        @if($brands->count() === 1)
            <a class="studio-action" href="{{ route('creative.index', $brands->first()) }}">＋ Nueva campaña</a>
        @else
            <details class="studio-brands">
                <summary>＋ Nueva campaña</summary>
                @foreach($brands as $brand)
                    <a href="{{ route('creative.index', $brand) }}">{{ $brand->name }}</a>
                @endforeach
            </details>
        @endif
        <div class="studio-list">
            @forelse($plans as $row)
                <a href="{{ route('creative.index', [$row->brand_id, 'campana' => $row->uuid]) }}"
                    @if($row->is($plan)) aria-current="{{ $grid ? 'true' : 'page' }}" @endif>
                    {{ $row->strategy['name'] }}
                    <small>@if($brands->count() > 1){{ $brands[$row->brand_id]->name }} · @endif{{ $row->grids_count }} {{ $row->grids_count === 1 ? 'parrilla' : 'parrillas' }}</small>
                </a>
            @empty
                @unless($plans->total())<p>Aún no hay campañas.</p>@endunless
            @endforelse
        </div>
        @include('marketing.creative.menu-pages', ['pages' => $plans])
    </details>
    <details id="menu-parrillas" open>
        <summary>Parrillas <span>{{ $grids->total() }}</span></summary>
        @if($plan)
            <a class="studio-action" href="{{ route('creative.index', [$plan->brand_id, 'campana' => $plan->uuid]) }}#brief">＋ Añadir otra parrilla</a>
        @endif
        <div class="studio-list">
            @forelse($grids as $row)
                <a href="{{ route('creative.show', [$row->brand_id, $row->uuid]) }}" @if($row->is($grid)) aria-current="page" @endif>
                    {{ $row->brief['grid_name'] ?? 'Parrilla inicial' }}
                    @unless($plan)<small>@if($brands->count() > 1){{ $brands[$row->brand_id]->name }} · @endif{{ $row->brief['name'] }}</small>@endunless
                    <small>
                        {{ $row->brief['count'] * 2 }} propuestas ·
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
        @if($plan)
            <a class="studio-action" href="{{ route('creative.index', $plan->brand_id) }}">Ver todas las parrillas</a>
        @endif
    </details>
    @if($notices->isNotEmpty())
        <details>
            <summary>Avisos de lotes</summary>
            <div class="studio-list">
                @foreach($notices as $notice)
                    @php($counts = json_decode($notice->notice, true))
                    <a href="{{ route('creative.show', [$notice->brand_id, $notice->grid]) }}#batch-{{ $notice->uuid }}">
                        {{ $brands[$notice->brand_id]->name }} · {{ substr($notice->uuid, 0, 8) }}
                        <small>Al cierre · {{ $counts['finished'] }}/{{ $counts['total'] }} tareas · Imágenes {{ $counts['images'] }} · Textos {{ $counts['texts'] }} · Por conciliar {{ $counts['uncertain'] }}</small>
                    </a>
                @endforeach
            </div>
        </details>
    @endif
</section>
