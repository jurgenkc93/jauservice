@php
    $catalog = config('catalog');
    $editing = isset($revision);
    $trackLanding = request()->routeIs('public.home') && !$editing;
    $gtmId = 'GTM-TG6XCXHT';
    $number = $catalog['whatsapp'];
    $phone = '+'.substr($number, 0, 2).' '.substr($number, 2, 3).' '.substr($number, 5, 3).' '.substr($number, 8);
    $showProjectForm = $catalog['project_form_enabled'];
    $contactUrl = static fn (string $message) => 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    $general = 'Hola, JauService. Me gustaría platicar sobre mi proyecto.';
    $estimate = 'Precios en pesos mexicanos (MXN). Los plazos son estimados y empiezan cuando se confirma el alcance y se recibe el material.';
@endphp
<!doctype html>
<html lang="es-MX" @if ($showProjectForm && (session('projectSent') || $errors->project->any())) class="contact-return" @endif>
<head>
    <meta charset="utf-8">
    @if ($trackLanding)
        <!-- Google Tag Manager -->
        <script>
            (function(w,d,s,l,i){
                w[l]=w[l]||[];
                w[l].push({'gtm.start': new Date().getTime(), event:'gtm.js'});
                var f=d.getElementsByTagName(s)[0], j=d.createElement(s), dl=l!='dataLayer'?'&l='+l:'';
                j.async=true;
                j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;
                f.parentNode.insertBefore(j,f);
            })(window,document,'script','dataLayer','{{ $gtmId }}');
        </script>
        <!-- End Google Tag Manager -->
    @endif
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.social-meta', ['description' => 'Explora el catálogo de JauService. Páginas estáticas, sitios editables y software a la medida.'])
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('fonts/dm-sans-latin-wght-normal.woff2') }}">
    <link rel="stylesheet" href="{{ asset('css/welcome.css') }}">
    @if ($trackLanding)
        <script type="text/javascript">
            (function(c,l,a,r,i,t,y){
                c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
                t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
                y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
            })(window, document, "clarity", "script", "o2wje31jjl");
        </script>
    @endif
    <script src="{{ asset('js/welcome.js') }}" defer></script>
    @if ($editing)
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="stylesheet" href="{{ asset('css/catalog-editor.css') }}">
        <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
        <script src="{{ asset('js/catalog-editor.js') }}" defer></script>
    @endif
</head>
<body @if ($editing) class="editing" @endif>
@if ($trackLanding)
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}"
        height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->
@endif
@if ($editing)
    @include('partials.sidebar', ['activePage' => 'catalogos'])
@endif
<svg class="symbols" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="brand" viewBox="0 0 44 44">
        <path d="M3 21 22 5l19 16M8 18v19h28V18M22 36V21m0 8-7-6m7 4 7-7" stroke-width="3.2"/>
        <g fill="currentColor" stroke="none"><circle cx="14" cy="22" r="2.8"/><circle cx="22" cy="17" r="3"/><circle cx="30" cy="20" r="2.8"/></g>
    </symbol>
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></symbol>
    <symbol id="out" viewBox="0 0 24 24"><path d="M5 19 19 5M6 5h13v13"/></symbol>
    <symbol id="clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
    <symbol id="window" viewBox="0 0 108 84">
        <rect x="15" y="19" width="76" height="54" rx="6" fill="currentColor" opacity=".15"/>
        <rect x="9" y="11" width="76" height="54" rx="6" fill="white"/>
        <path d="M9 25h76M17 18h.5m5 0h.5m5 0h.5m-11 27h21m-21 7h14" stroke-width="2.5"/>
        <rect x="17" y="33" width="31" height="6" rx="2" fill="currentColor" stroke="none"/>
        <rect x="54" y="33" width="23" height="23" rx="3" fill="currentColor" opacity=".12"/>
    </symbol>
    <symbol id="art-express" viewBox="0 0 108 84">
        <use href="#window"/>
        <rect x="48" y="42" width="51" height="33" rx="6" fill="currentColor"/>
        <path d="m63 53-6 6 6 6m20-12 6 6-6 6m-7-15-6 18" stroke="white" stroke-width="2.5"/>
    </symbol>
    <symbol id="art-express-plus" viewBox="0 0 108 84">
        <use href="#window"/>
        <circle cx="76" cy="54" r="23" fill="currentColor"/>
        <g stroke="white"><circle cx="76" cy="54" r="15"/><ellipse cx="76" cy="54" rx="7" ry="15"/><path d="M61 54h30M63 47h26m-26 14h26"/></g>
    </symbol>
    <symbol id="art-landing" viewBox="0 0 108 84">
        <use href="#window"/>
        <path d="m69 27 6 18 19 6-19 6-6 19-6-19-18-6 18-6Z" fill="currentColor" stroke="white"/>
        <path d="M94 26v12m-6-6h12" stroke-width="3"/>
    </symbol>
    <symbol id="art-informativo" viewBox="0 0 108 84">
        <use href="#window"/>
        <rect x="45" y="32" width="54" height="44" rx="4" fill="currentColor"/>
        <path d="M54 42h35m-35 9h35m-35 9h24m-24 9h14" stroke="white" stroke-width="3"/>
    </symbol>
    <symbol id="art-catalogo" viewBox="0 0 108 84">
        <use href="#window"/>
        <path d="M52 42h42l4 34H48Z" fill="currentColor"/>
        <path d="M63 49V39a10 10 0 0 1 20 0v10" stroke-width="4"/>
        <path d="M63 47v4m20-4v4" stroke="white" stroke-width="4"/>
    </symbol>
    <symbol id="art-local" viewBox="0 0 32 32"><rect x="2" y="4" width="28" height="19" rx="3"/><path d="M16 23v5m-6 0h12M3 18h26"/></symbol>
    <symbol id="art-miniapp" viewBox="0 0 32 32"><rect x="4" y="4" width="24" height="24" rx="4"/><path d="m11 13-3 3 3 3m10-6 3 3-3 3m-3-9-4 12"/></symbol>
    <symbol id="art-modulo" viewBox="0 0 32 32"><path d="m16 2 13 7v14l-13 7-13-7V9Zm0 28V16L3 9m13 7 13-7M10 5.5l13 7"/></symbol>
    <symbol id="art-sistema" viewBox="0 0 32 32"><path d="M4 4h10v10H4zm14 0h10v10H18zM4 18h10v10H4zm14 0h10v10H18z"/></symbol>
    <symbol id="art-plataforma" viewBox="0 0 32 32"><use href="#icon-sistemas"/></symbol>
    <symbol id="icon-sitios" viewBox="0 0 32 32">
        <rect x="2" y="4" width="28" height="24" rx="3"/><path d="M2 11h28M6 7.5h.3m3 0h.3M7 16h8m-8 5h4m7-5 2 10 3-4 4-2Z"/>
    </symbol>
    <symbol id="icon-informacion" viewBox="0 0 32 32">
        <rect x="5" y="3" width="22" height="26" rx="3"/><path d="M10 10h7m-7 5h12m-12 5h4m3 2 2 2 4-5"/>
    </symbol>
    <symbol id="icon-sistemas" viewBox="0 0 32 32">
        <path d="M2 10 16 3l14 7-14 7ZM2 16l14 7 14-7M2 22l14 7 14-7"/>
    </symbol>
</svg>
<a class="skip" href="#paquetes">Ir a los paquetes</a>
@if ($editing)
<header>
    <div class="wrap editor-bar">
        <a href="{{ url('/inicio') }}">← Mi espacio</a>
        <strong>JauService</strong>
        <a class="talk" href="{{ route('public.home') }}" target="_blank" rel="noopener">Ver portada <svg aria-hidden="true"><use href="#out"/></svg></a>
    </div>
</header>
@else
<header>
    <div class="wrap top">
        <a class="brand" href="#inicio"><svg aria-hidden="true"><use href="#brand"/></svg>JauService</a>
        <nav aria-label="Principal">
            <a href="#inicio" aria-current="location">Inicio</a>
            <a href="#paquetes">Catálogo</a>
            <a href="#contacto">Contacto</a>
        </nav>
        <a class="talk" href="{{ $contactUrl($general) }}" target="_blank" rel="noopener noreferrer">Hablemos <svg aria-hidden="true"><use href="#out"/></svg></a>
    </div>
</header>
@endif
<main>
    @unless ($editing)
    <section id="inicio" class="wrap" aria-labelledby="headline">
        <div class="hero">
            <div>
                <p class="eyebrow"><i></i>Despacho de software</p>
                <h1 id="headline">¿Qué necesitas<br> que haga tu <em>sitio o sistema?</em></h1>
                <div class="actions">
                    <a class="btn primary" href="#paquetes" data-all>Explorar paquetes <svg class="down" aria-hidden="true"><use href="#arrow"/></svg></a>
                    <a class="btn" href="{{ route('calculator.index') }}">Cotizar proyecto <svg aria-hidden="true"><use href="#arrow"/></svg></a>
                    <a class="text-link" href="#contacto">Cuéntame tu proyecto <svg class="down" aria-hidden="true"><use href="#arrow"/></svg></a>
                </div>
            </div>
            <img src="{{ asset('img/software.svg') }}" width="620" height="500" fetchpriority="high" alt="">
        </div>
        <div class="paths">
            @foreach ($families as $id => $family)
                <a href="#{{ $id }}" data-family="{{ $id }}" class="path {{ $family['theme'] ?? $id }}" style="--index:{{ min(2, $loop->index) }}">
                    <svg class="icon" aria-hidden="true"><use href="#icon-{{ $family['theme'] ?? $id }}"/></svg>
                    <span class="eyebrow">{{ sprintf('%02d', $loop->iteration) }} &nbsp;/&nbsp; {{ $family['label'] }}</span>
                    <strong>{{ $family['goal'] }}</strong>
                    <svg class="jump" aria-hidden="true"><use href="#out"/></svg>
                </a>
            @endforeach
        </div>
    </section>

    @endunless
    <section class="wrap block" id="paquetes" aria-labelledby="catalog-title">
        @if ($editing)
            <div class="editor-heading">
                <div>
                    <p class="eyebrow"><i></i>Administración · Superadmin</p>
                    <h1 id="catalog-title">Catálogos y paquetes</h1>
                </div>
                <button class="btn primary" data-new-family>＋ Nuevo catálogo</button>
            </div>
            <p class="note">Edita un paquete para mostrarlo u ocultarlo. Solo aparecen en la portada los catálogos con paquetes visibles.</p>
            <p id="catalog-status" role="status" hidden></p>
        @else
        <h2 id="catalog-title">Catálogo de servicios</h2>
        @endif
        @if ($families)
        <nav class="filters" aria-label="Filtrar paquetes">
            <a href="#paquetes" data-all aria-current="true">Ver todo</a>
            @foreach ($families as $id => $family)
                <a href="#{{ $id }}" data-family="{{ $id }}">{{ $family['label'] }}</a>
            @endforeach
        </nav>
        @unless ($editing)<p class="note">{{ $estimate }}</p>@endunless
        @endif
        @forelse ($families as $id => $family)
            <section id="{{ $id }}" class="family {{ $family['theme'] ?? $id }}" aria-labelledby="{{ $id }}-title">
                <div class="family-title">
                    <div>
                        <span class="eyebrow"><svg aria-hidden="true"><use href="#icon-{{ $family['theme'] ?? $id }}"/></svg> {{ sprintf('%02d', $loop->iteration) }} &nbsp;/&nbsp; {{ $family['purpose'] }}</span>
                        <h3 id="{{ $id }}-title">{{ $family['heading'] ?? $family['label'] }}</h3>
                    </div>
                    <a href="#paquetes" class="show-all" data-all hidden>Ver todas las líneas ↑</a>
                </div>
                <p class="lead">{{ $family['intro'] }}</p>
                @if ($editing)
                    <div class="catalog-actions">
                        <strong>{{ count(array_filter($family['packages'], fn ($item) => $item['visible'] ?? true)) }} de {{ count($family['packages']) }} en portada</strong>
                        <button data-edit-family>Editar catálogo</button>
                        <button class="danger" data-delete-family>Eliminar</button>
                        <button class="add" data-new-package>＋ Nuevo paquete</button>
                    </div>
                @endif
                <div class="cards">
                    @foreach ($family['packages'] as $key => $package)
                        @include($id === 'sistemas' && isset($catalog['softwareSteps'][$key]) && !isset($package['modes']) ? 'partials.software-step' : 'partials.package')
                    @endforeach
                </div>
                @if (array_filter($family['services']) || array_filter($family['notes']))
                <section class="addons" aria-labelledby="{{ $id }}-services">
                    <h4 id="{{ $id }}-services">Servicios adicionales</h4>
                    <p>Puedes pedir un extra sin contratar mantenimiento. Los servicios incluidos en tu paquete no se vuelven a cobrar.</p>
                    <div class="groups">
                        @foreach ($catalog['groups'] as $group => $title)
                            @continue(empty($family['services'][$group]) && empty($family['notes'][$group]))
                            <div>
                                <h5>{{ $group === 'setup' ? ($family['setupLabel'] ?? $title) : $title }}</h5>
                                @foreach ($family['services'][$group] as $service)
                                    <div class="service">
                                        <strong>{{ $service['name'] }}</strong>
                                        @isset($service['price'])<b>{{ $service['price'] }}</b>@endisset
                                        <p>{{ $service['detail'] }}</p>
                                        @if ($group === 'extras')
                                            <a href="{{ $contactUrl('Hola, JauService. Me interesa el servicio de '.$service['name'].' para '.$family['label'].' sin mensualidad.') }}" target="_blank" rel="noopener noreferrer" aria-label="Consultar {{ $service['name'] }} por WhatsApp">Consultar por WhatsApp <svg aria-hidden="true"><use href="#out"/></svg></a>
                                        @endif
                                    </div>
                                @endforeach
                                @isset($family['notes'][$group])
                                    <p class="conditions">{{ $family['notes'][$group] }}</p>
                                @endisset
                                @if ($id === 'informacion' && $group === 'extras' && isset($families['sistemas']))
                                    <a href="#sistemas" data-family="sistemas" class="text-link">Ver {{ $families['sistemas']['label'] }} <svg aria-hidden="true"><use href="#arrow"/></svg></a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <a class="text-link" href="{{ $contactUrl('Hola, JauService. Me interesan los servicios adicionales de '.$family['label'].'.') }}" target="_blank" rel="noopener noreferrer">Consultar servicios por WhatsApp <svg aria-hidden="true"><use href="#out"/></svg></a>
                </section>
                @endif
            </section>
        @empty
            <p class="lead">{{ $editing ? 'Crea tu primer catálogo para añadir paquetes.' : 'Escríbenos para consultar los servicios disponibles.' }}</p>
        @endforelse
    </section>

    @unless ($editing)
    <section class="wrap block contact{{ $showProjectForm ? '' : ' whatsapp-only' }}" id="contacto" aria-labelledby="contact-title">
        <div>
            <p class="eyebrow"><i></i>Contacto</p>
            <h2 id="contact-title">Cuéntame tu proyecto</h2>
            @if ($showProjectForm)
                <p class="lead">¿Qué problema quieres resolver? ¿Quién usará el sitio o sistema? Si tienes una fecha en mente, cuéntanos cuándo lo necesitas.</p>
            @endif
        </div>
        @if ($showProjectForm)
        <form id="formulario-proyecto" class="project-form" method="post" action="{{ route('public.contact') }}" aria-labelledby="contact-title" data-clarity-mask="true">
            @csrf
            <div>
                <label for="project-name">Tu nombre</label>
                <input id="project-name" name="name" autocomplete="name" required maxlength="100"
                       value="{{ $errors->project->any() ? old('name') : '' }}"
                       @error('name', 'project') aria-invalid="true" aria-describedby="project-name-error" @enderror>
                @error('name', 'project')<p class="field-error" id="project-name-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="project-email">Correo electrónico</label>
                <input id="project-email" type="email" name="email" autocomplete="email" required maxlength="254"
                       value="{{ $errors->project->any() ? old('email') : '' }}"
                       @error('email', 'project') aria-invalid="true" aria-describedby="project-email-error" @enderror>
                @error('email', 'project')<p class="field-error" id="project-email-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="project-message">¿Qué necesitas?</label>
                <textarea id="project-message" name="message" rows="5" required maxlength="3000"
                          placeholder="Por ejemplo, quiero que mis clientes puedan consultar el estado de sus pedidos."
                          @error('message', 'project') aria-invalid="true" aria-describedby="project-message-error" @enderror>{{ $errors->project->any() ? old('message') : '' }}</textarea>
                @error('message', 'project')<p class="field-error" id="project-message-error">{{ $message }}</p>@enderror
            </div>
            <button class="btn primary" type="submit"><span>Enviar mensaje</span> <svg aria-hidden="true"><use href="#arrow"/></svg></button>
            <div class="project-feedback">
                <p class="form-success" role="status" @unless(session('projectSent')) hidden @endunless>¡Mensaje enviado! Gracias por contarnos tu proyecto. Te responderemos por correo.</p>
                <p class="form-error" role="alert" @unless($errors->project->has('delivery')) hidden @endunless>{{ $errors->project->first('delivery') }}</p>
            </div>
        </form>
        <div class="business-contact">
            <p>¿Prefieres WhatsApp?</p>
            <a class="text-link" href="{{ $contactUrl($general) }}" target="_blank" rel="noopener noreferrer">
                {{ $phone }}
                <svg aria-hidden="true"><use href="#out"/></svg>
            </a>
        </div>
        @else
        <div class="whatsapp-contact">
            <p>WhatsApp</p>
            <strong>{{ $phone }}</strong>
            <a class="btn primary" href="{{ $contactUrl($general) }}" target="_blank" rel="noopener noreferrer" aria-label="Iniciar conversación en WhatsApp">
                Iniciar conversación <svg aria-hidden="true"><use href="#out"/></svg>
            </a>
        </div>
        @endif
    </section>
    @endunless
</main>
@if ($editing)
    @include('partials.catalog-editor')
@else
<footer class="wrap"><a class="brand" href="#inicio"><svg aria-hidden="true"><use href="#brand"/></svg>JauService</a><a href="#inicio">Volver arriba ↑</a></footer>
@endif
</body>
</html>
