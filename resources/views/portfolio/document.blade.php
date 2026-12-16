@php
    $profile = $document['profile'];
    $name = $profile['title'] ?? '';
    $initials = collect(preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY))->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $imageRoute = $editing ? 'portfolio.draft-image' : 'portfolio.image';
@endphp
<header class="profile">
    @if (!empty($profile['image']))
        <img class="portrait" src="{{ route($imageRoute, $profile['image']) }}" alt="{{ $profile['alt'] ?: $name }}">
    @else
        <div class="portrait monogram" aria-hidden="true">{{ $initials ?: '✳' }}</div>
    @endif
    <div class="byline">
        <div class="row">
            <div class="eyebrow">{{ ($profile['meta'] ?? '') ?: 'Perfil profesional' }}</div>
            @if ($editing)
                <button class="button only-edit" data-action="profile">Editar perfil</button>
            @endif
        </div>
        <h1>{{ $name ?: 'Tu nombre' }}</h1>
        @if (!empty($profile['subtitle']))<div class="profession">{{ $profile['subtitle'] }}</div>@endif
        @if (!empty($profile['html']))<div class="rich">{!! $profile['html'] !!}</div>@endif
        @if (!empty($profile['url']))
            <a class="external" href="{{ $profile['url'] }}" rel="noopener noreferrer" target="_blank">{{ $profile['label'] ?: $profile['url'] }} ↗</a>
        @endif
        @if ($editing && !$name)
            <p class="only-edit hint">Empieza por tu perfil. Agrega tu foto, tu puesto y una breve presentación.</p>
        @endif
    </div>
</header>
<div class="columns">
    <div class="main-column">
        @include('portfolio.zone', ['zone' => 'main'])
    </div>
    <aside class="side-column">
        @include('portfolio.zone', ['zone' => 'skills'])
        @include('portfolio.zone', ['zone' => 'education'])
    </aside>
</div>
