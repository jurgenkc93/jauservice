<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.social-meta', ['description' => 'Conoce JauService. Explora tu árbol familiar, organiza tareas y lleva las cuentas de tus proyectos.'])
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('fonts/fraunces-latin-wght-normal.woff2') }}">
    <link rel="stylesheet" href="{{ asset('css/welcome.css') }}">
    <script src="{{ asset('js/welcome.js') }}" defer></script>
</head>
<body>
<svg class="symbols" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="brand" viewBox="0 0 44 44">
        <path d="M3 21 22 5l19 16M8 18v19h28V18M22 36V21m0 8-7-6m7 4 7-7" stroke-width="3.2"/>
        <g fill="currentColor" stroke="none"><circle cx="14" cy="22" r="2.8"/><circle cx="22" cy="17" r="3"/><circle cx="30" cy="20" r="2.8"/></g>
    </symbol>
    <symbol id="familia" viewBox="0 0 24 24">
        <circle cx="9" cy="7.5" r="3.5"/><path d="M2 20v-1a6 6 0 0 1 6-5h2a6 6 0 0 1 6 5v1M16 4a3.5 3.5 0 0 1 0 7m2 3a5 5 0 0 1 4 5v1"/>
    </symbol>
    <symbol id="tareas" viewBox="0 0 24 24">
        <path d="M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9M9 11l3.5 3.5 9-10"/>
    </symbol>
    <symbol id="negocios" viewBox="0 0 24 24">
        <path d="M4 11v9h16v-9M4 4h16l2 5a3.3 3.3 0 0 1-6.6 0 3.4 3.4 0 0 1-6.8 0A3.3 3.3 0 0 1 2 9zM9 20v-5h6v5"/>
    </symbol>
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M12 4v16m-7-7 7 7 7-7"/></symbol>
</svg>
@php
    $spaces = ['familia'=>'Familia', 'tareas'=>'Tareas', 'negocios'=>'Negocios'];
@endphp
<main>
    <section class="hero" id="inicio" aria-labelledby="headline">
        <div class="scene" aria-hidden="true">
            <picture>
                <source media="(max-width:600px), (max-aspect-ratio:4/5)" srcset="{{ asset('img/valle-movil.webp') }}">
                <img src="{{ asset('img/valle.webp') }}" alt="" fetchpriority="high" width="1672" height="941">
            </picture>
            <div class="stars"></div>
            <svg class="birds" viewBox="0 0 150 80">
                <path d="M3 39q12-1 17 8 7-12 20-12-14 5-20 17Q15 43 3 39"/>
                <path d="M55 17q11 0 17 7 5-10 17-11-10 5-16 15-9-8-18-11"/>
                <path d="M98 50q7-2 13 3 3-7 13-9-8 5-12 13-6-6-14-7"/>
                <path d="M54 65q6-1 10 4 4-6 10-5-6 2-10 8-4-5-10-7"/>
            </svg>
            <div class="lights"></div>
        </div>
        <header>
            <a class="brand" href="#inicio"><svg aria-hidden="true"><use href="#brand"/></svg>JauService</a>
            <nav aria-label="Principal">
                <a href="#inicio" aria-current="page">Inicio</a>
                <a href="#espacios">Espacios</a>
                <a href="#preguntas">Preguntas frecuentes</a>
            </nav>
            <div class="controls">
                <button id="night" aria-pressed="false" aria-label="Modo noche" title="Modo noche">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path class="off" d="M21 14a9 9 0 0 1-11-11 9.2 9.2 0 1 0 11 11Z"/>
                        <g class="on"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></g>
                    </svg><span>Modo noche</span>
                </button>
                <button id="menu" aria-expanded="false" aria-label="Menú" aria-controls="mobile-links"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18M3 12h18M3 17h18"/></svg></button>
            </div>
            <nav id="mobile-links" hidden aria-label="Navegación móvil">
                <a href="#inicio">Inicio</a><a href="#espacios">Espacios</a><a href="#preguntas">Preguntas frecuentes</a>
            </nav>
        </header>
        <div class="intro">
            <h1 id="headline">Tu mundo, <em>en armonía.</em></h1>
            <p>Conserva tu historia familiar, organiza tus tareas y lleva las cuentas de tu negocio en un solo lugar.</p>
            <a class="explore" href="#espacios">Explorar espacios <svg aria-hidden="true"><use href="#arrow"/></svg></a>
        </div>
        <div class="pins" role="group" aria-label="Explora el paisaje">
            @foreach ($spaces as $key => $space)
                <a class="pin pin-{{ $key }}" href="#espacios" data-space="{{ $key }}">
                    <svg aria-hidden="true"><use href="#{{ $key }}"/></svg>{{ $space }}
                </a>
            @endforeach
        </div>
        <button id="motion" title="Pausar animaciones" aria-label="Pausar animaciones" aria-pressed="false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path class="off" d="M8 5v14m8-14v14"/><path class="on" d="M7 4v16l12-8Z"/></svg>
        </button>
    </section>

    <section class="spaces wrap" id="espacios" aria-labelledby="spaces-title">
        <h2 id="spaces-title">Explora los <em>espacios</em></h2>
        <div class="selectors" role="group" aria-label="Elegir espacio" hidden>
            @foreach ($spaces as $key => $space)
                <button data-space="{{ $key }}" aria-controls="demo-{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                    <svg aria-hidden="true"><use href="#{{ $key }}"/></svg>{{ $space }}
                </button>
            @endforeach
        </div>
        <article id="demo-familia">
            <div>
                <h3>Cada rama cuenta una historia.</h3>
                <p>Construye tu árbol familiar y reúne fotos, recuerdos y fechas importantes en el perfil de cada persona.</p>
                <p class="hint">Elige un nombre para leer su recuerdo.</p>
            </div>
            <div class="sample family">
                <div class="branches">
                    <button aria-pressed="true" data-story="“La abuela nos enseñó a hacer pan en el horno de leña.”">Elena</button>
                    <button aria-pressed="false" data-story="“Cada primavera plantaba girasoles con mamá junto al río.”">Lucía</button>
                    <button aria-pressed="false" data-story="“Aprendí a andar en bicicleta con mi hermana en el camino de tierra.”">Mateo</button>
                </div>
                <blockquote aria-live="polite">“La abuela nos enseñó a hacer pan en el horno de leña.”</blockquote>
            </div>
        </article>
        <article id="demo-tareas">
            <div>
                <h3>Del primer paso al último.</h3>
                <p>Divide un proyecto en tareas más pequeñas, asigna fechas y consulta el avance en el tablero o en el calendario Gantt.</p>
                <p class="hint">Marca las tareas para ver el progreso.</p>
            </div>
            <div class="sample checklist">
                <strong>Reunión familiar</strong>
                <output aria-live="polite">1 de 3</output>
                <progress max="3" value="1" aria-label="Tareas terminadas"></progress>
                <label><input type="checkbox" checked>Elegir la fecha</label>
                <label><input type="checkbox">Enviar las invitaciones</label>
                <label><input type="checkbox">Preparar el álbum de fotos</label>
            </div>
        </article>
        <article id="demo-negocios">
            <div>
                <h3>Cuentas claras en cada proyecto.</h3>
                <p>Registra ventas y gastos por negocio o trabajo. Revisa cuánto ingresó, cuánto gastaste y qué saldo quedó.</p>
                <p class="hint">Ajusta los gastos para calcular el saldo.</p>
            </div>
            <div class="sample balance">
                <strong>Panadería del valle</strong>
                <p>Ingresos <b>$8,000</b></p>
                <label for="costs">Gastos <output id="expense" for="costs">$3,000</output></label>
                <input id="costs" type="range" min="0" max="10000" step="100" value="3000">
                <p>Saldo <output id="total" for="costs" aria-live="polite">$5,000</output></p>
            </div>
        </article>
        <small>Ejemplos interactivos con datos ficticios. Los cambios se descartan al recargar.</small>
    </section>

    <section class="faq wrap" id="preguntas" aria-labelledby="questions-title">
        <h2 id="questions-title">Preguntas <em>frecuentes</em></h2>
        <div>
            <details><summary>¿Quién puede ver mi árbol familiar?</summary><p>Solo quienes forman parte de tu árbol. Puedes invitar a otras personas y elegir si pueden consultar la información o también editarla.</p></details>
            <details><summary>¿Puedo compartir un solo proyecto?</summary><p>Sí. Elige el negocio o trabajo y agrega a tus colaboradores. Podrán consultar sus tareas y comentar sin acceder a los demás proyectos ni a tu árbol familiar.</p></details>
            <details><summary>¿Cómo puedo ver mis fechas de entrega?</summary><p>En Tareas, la vista Gantt muestra cada actividad entre su fecha de inicio y su fecha de fin. También puedes filtrar el tablero por proyecto y vencimiento.</p></details>
        </div>
    </section>
</main>
<footer class="wrap">
    <a class="brand" href="#inicio"><svg aria-hidden="true"><use href="#brand"/></svg>JauService</a>
    <a href="#inicio">Volver arriba <svg aria-hidden="true"><use href="#arrow"/></svg></a>
</footer>
</body>
</html>
