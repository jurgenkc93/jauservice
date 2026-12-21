@foreach($site->sections as $index => $section)
    @php($hasForm = $site->options['form_index'] === $index)
    <section id="s{{ $index + 1 }}" class="{{ $loop->first ? 'hero' : 'block' }} {{ $hasForm ? 'request' : '' }}">
        <div class="wrap">
            @if($loop->first)
                <div class="intro">
                    <p class="eyebrow">{{ $site->industry }} · {{ $section['title'] }}</p>
                    <h1>{{ $site->description }}</h1>
                    <p class="copy">{{ $section['content'] }}</p>
                    @unless($hasForm)
                        <a class="cta" href="#s{{ $site->options['form_index'] + 1 }}">{{ $site->sections[$site->options['form_index']]['title'] }} <small>Simulado ↘</small></a>
                    @endunless
                </div>
                @include('examples.visual')
            @else
                <div class="section-title">
                    <span class="number">0{{ $index + 1 }}</span>
                    <h2>{{ $section['title'] }}</h2>
                </div>
                <div class="points">
                    @foreach(preg_split('/\R/u', $section['content'], -1, PREG_SPLIT_NO_EMPTY) as $line)
                        <p>{{ $line }}</p>
                    @endforeach
                </div>
            @endif
            @if($hasForm)
                <form data-example-contact autocomplete="off" method="dialog">
                    <p><strong>Formulario simulado</strong> · Usa datos ficticios. Nada se envía ni se guarda.</p>
                    @foreach($site->options['fields'] as $field)
                        <label>{{ $site::FIELDS[$field] }}
                            @if($field === 'message')
                                <textarea rows="4" maxlength="600" required></textarea>
                            @else
                                <input type="{{ $field === 'email' ? 'email' : 'text' }}" maxlength="100" required>
                            @endif
                        </label>
                    @endforeach
                    <button class="cta" type="submit">Simular envío →</button>
                    <p role="status" hidden>Solicitud simulada con éxito. No se enviaron ni guardaron datos.</p>
                </form>
                @include('examples.links')
            @endif
        </div>
    </section>
@endforeach
