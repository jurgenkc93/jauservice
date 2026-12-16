@php
    $sections = array_filter($document['sections'], fn ($s) => $s['zone'] === $zone && ($editing || $s['items']));
    $hasContent = collect($sections)->contains(fn ($s) => count($s['items']) > 0);
@endphp
@if ($sections || $editing)
<div class="zone {{ $hasContent ? '' : 'only-edit' }}" data-zone="{{ $zone }}">
    @foreach ($sections as $index => $section)
        <section class="section {{ $section['items'] ? '' : 'only-edit' }}" data-section="{{ $index }}">
            <div class="section-head">
                <h2>{{ $section['title'] }}</h2>
                @if ($editing)
                    <div class="tools only-edit">
                        <button class="icon" data-action="up" aria-label="Subir sección" title="Subir sección" @disabled($loop->first)>↑</button>
                        <button class="icon" data-action="down" aria-label="Bajar sección" title="Bajar sección" @disabled($loop->last)>↓</button>
                        <button class="icon" data-action="section" aria-label="Editar sección" title="Editar sección">✎</button>
                    </div>
                @endif
            </div>
            <div class="entries {{ $section['style'] }}">
                @foreach ($section['items'] as $position => $item)
                    <article class="entry" data-item="{{ $position }}">
                        @if ($editing)
                            <div class="tools only-edit">
                                <button class="icon" data-action="up" aria-label="Subir elemento" title="Subir elemento" @disabled($loop->first)>↑</button>
                                <button class="icon" data-action="down" aria-label="Bajar elemento" title="Bajar elemento" @disabled($loop->last)>↓</button>
                                <button class="icon" data-action="item" aria-label="Editar elemento" title="Editar elemento">✎</button>
                            </div>
                        @endif
                        @if ($item['meta'] !== '')<div class="period">{{ $item['meta'] }}</div>@endif
                        @if ($item['title'] !== '')<h3>{{ $item['title'] }}</h3>@endif
                        @if ($item['subtitle'] !== '')<div class="detail">{{ $item['subtitle'] }}</div>@endif
                        @if ($item['image'])
                            <a class="picture" href="{{ route($imageRoute, $item['image']) }}" target="_blank" rel="noopener noreferrer">
                                <img loading="lazy" src="{{ route($imageRoute, $item['image']) }}" alt="{{ $item['alt'] ?: ($item['title'] ?: 'Ver imagen') }}">
                            </a>
                        @endif
                        @if ($item['html'] !== '')<div class="rich">{!! $item['html'] !!}</div>@endif
                        @if ($item['url'])
                            <a class="external" href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer">{{ $item['label'] ?: $item['url'] }} ↗</a>
                        @endif
                    </article>
                @endforeach
            </div>
            @if ($editing)
                <button class="add-item only-edit" data-action="add-item">+ Agregar elemento</button>
            @endif
        </section>
    @endforeach
    @if ($editing)
        <button class="only-edit add-section" data-action="add-section">+ Agregar sección</button>
    @endif
</div>
@endif
