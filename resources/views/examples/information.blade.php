@foreach($site->informationPages() as $item)
    @continue(!$unsaved && $item['path'] !== $current)
    <article data-info-page="{{ $item['path'] }}" @if($item['path'] !== $current) hidden @endif>
        <section class="info-page">
            <div class="wrap">
                <div class="intro">
                    <p class="eyebrow">{{ $site->industry }} · {{ $item['title'] }}</p>
                    <h1>{{ $loop->first ? $site->description : $item['title'] }}</h1>
                    @if(!empty($item['blocks'][0]['title']))
                        <h2>{{ $item['blocks'][0]['title'] }}</h2>
                    @endif
                    <p class="copy">{{ $item['blocks'][0]['content'] }}</p>
                    @if($loop->index === $contactIndex)
                        @include('examples.links')
                    @else
                        @php($contactPage = $site->sections[$contactIndex])
                        <a class="cta" href="{{ $pageUrl($contactPage['path']) }}" @if($unsaved) data-page-path="{{ $contactPage['path'] }}" @endif>{{ $contactPage['title'] }} →</a>
                    @endif
                </div>
                @include('examples.visual')
            </div>
        </section>
        @foreach(array_slice($item['blocks'], 1) as $block)
            <section class="detail info-section">
                <div class="wrap">
                    <div>
                        <span class="number">0{{ $loop->iteration + 1 }}</span>
                        @if(!empty($block['title']))<h2>{{ $block['title'] }}</h2>@endif
                    </div>
                    <p class="copy">{{ $block['content'] }}</p>
                </div>
            </section>
        @endforeach
    </article>
@endforeach
