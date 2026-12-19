<?php

// Public prices in MXN. The four long delivery windows are displayed in rounded months.
return [
    'whatsapp' => '522721281028',
    'groups' => [
        'setup' => 'Entrega e instalación',
        'maintenance' => 'Mantenimiento opcional',
        'extras' => 'Extras por única vez',
    ],
    'families' => [
        'sitios' => [
            'setupLabel' => 'Publicación',
            'label' => 'Páginas Estáticas',
            'goal' => 'Mostrar lo que ofreces',
            'purpose' => 'Para mostrar lo que haces',
            'intro' => 'Presenta tus servicios, una campaña o un catálogo. Elige una plantilla, un diseño propio o un sitio con varias páginas.',
            'packages' => [
                'express' => [
                    'name' => 'Express',
                    'icon' => 'art-express',
                    'limits' => ['1 página', 'Hasta 3 secciones'],
                    'result' => 'Tu información en una plantilla ya definida, adaptada a celular y con botón de WhatsApp.',
                    'modes' => ['Solo archivos' => '$990', 'Con publicación inicial' => '$1,290'],
                    'term' => '1–2 días hábiles',
                    'scope' => [
                        'Tú entregas los textos y las imágenes finales.',
                        'Adaptamos el contenido a la plantilla y corregimos los errores de entrega.',
                    ],
                    'exclusions' => ['Cambios de diseño después de la entrega.'],
                    'setup' => 'modalidades',
                    'maintenance' => ['estatico'],
                ],
                'express-plus' => [
                    'name' => 'Express Plus',
                    'icon' => 'art-express-plus',
                    'limits' => ['1 página', 'Hasta 4 secciones', '1 ronda menor'],
                    'result' => 'Plantilla con los colores de tu marca, versión móvil y contacto por WhatsApp.',
                    'modes' => ['Solo archivos' => '$1,490', 'Con publicación inicial' => '$1,790'],
                    'term' => '1–3 días hábiles',
                    'scope' => ['Una ronda agrupada de cambios menores. Puedes ajustar un texto breve, una foto o un color dentro del diseño elegido.'],
                    'exclusions' => ['Rediseño o rondas adicionales.'],
                    'setup' => 'modalidades',
                    'maintenance' => ['estatico'],
                ],
                'landing' => [
                    'name' => 'Landing personalizada',
                    'icon' => 'art-landing',
                    'limits' => ['1 página', 'Hasta 7 secciones', '1 formulario de hasta 4 campos'],
                    'result' => 'Diseño propio para tu marca y un formulario de contacto que envía las consultas a tu correo.',
                    'price' => 'Desde $4,900',
                    'term' => '1–2 semanas',
                    'scope' => [
                        'Una propuesta visual con distribución y orden del contenido, estilo de títulos y botones, tipografía, colores de marca y adaptación a móvil.',
                        'Una ronda de cambios sobre la propuesta antes de programarla y una ronda menor sobre la página armada.',
                        'El formulario de contacto ya está incluido.',
                    ],
                    'exclusions' => ['Creación de marca o logotipo, producción de fotos, redacción desde cero y propuestas visuales adicionales.'],
                    'setup' => 'publicacion',
                    'maintenance' => ['estatico'],
                ],
                'informativo' => [
                    'name' => 'Sitio informativo',
                    'icon' => 'art-informativo',
                    'limits' => ['Hasta 3 páginas con URL propia', '1 ronda menor'],
                    'result' => 'Organiza tu información en páginas con navegación común y diseño coherente con tu marca.',
                    'price' => 'Desde $6,900',
                    'term' => '1–2 semanas',
                    'scope' => ['Contacto por WhatsApp o correo.', 'Una ronda agrupada de cambios menores.'],
                    'exclusions' => ['Panel de administración y formulario de contacto.'],
                    'setup' => 'publicacion',
                    'maintenance' => ['estatico'],
                ],
                'catalogo' => [
                    'name' => 'Catálogo estático',
                    'icon' => 'art-catalogo',
                    'limits' => ['Hasta 15 productos', '1 ronda menor'],
                    'result' => 'Listado para móvil con foto, nombre, descripción corta, precio opcional y botón de consulta por producto.',
                    'price' => '$7,500–$13,000',
                    'term' => '1–2 semanas',
                    'scope' => ['Primera carga con el material que entregues y una ronda de cambios menores.', 'Los cambios posteriores requieren volver a publicar.'],
                    'exclusions' => ['Panel, carrito, cobro e inventario.'],
                    'setup' => 'publicacion',
                    'maintenance' => ['estatico'],
                ],
            ],
            'services' => [
                'setup' => [
                    'modalidades' => [
                        'name' => 'Express y Express Plus',
                        'detail' => 'Solo archivos incluye un ZIP editable, imágenes y guía de publicación. Con publicación inicial incluye subir el sitio una vez a una dirección web estándar. El precio de la modalidad ya cubre esa publicación.',
                    ],
                    'publicacion' => [
                        'name' => 'Publicación estándar opcional',
                        'price' => '$300',
                        'detail' => 'Opcional para Landing personalizada, Sitio informativo y Catálogo estático. Se publica una vez en una dirección web estándar.',
                    ],
                ],
                'maintenance' => [
                    'estatico' => [
                        'name' => 'Cuidado del sitio',
                        'price' => '$590/mes',
                        'detail' => 'Revisión mensual de enlaces y contacto, más una solicitud de cambios menores en textos o imágenes de secciones existentes. No incluye nuevas secciones ni rediseño.',
                    ],
                ],
                'extras' => [
                    'dominio' => [
                        'name' => 'Conexión de dominio o subdominio existente',
                        'price' => '$600',
                        'detail' => 'No incluye compra, renovación ni migración de correo.',
                    ],
                    'formulario' => [
                        'name' => 'Formulario de hasta 4 campos',
                        'price' => '$700',
                        'detail' => 'Solo si el paquete no lo incluye. Envío a un correo y confirmación en pantalla. Sin historial, adjuntos ni cuotas del servicio de envío.',
                    ],
                    'cambios' => [
                        'name' => 'Otros cambios',
                        'price' => 'Bajo cotización',
                        'detail' => 'Sección extra, página adicional con URL propia, más fichas o actualización puntual del catálogo, ronda adicional, rediseño, nuevo idioma, redacción o edición de textos, optimización de imágenes, configuración de métricas y revisión de posicionamiento o accesibilidad.',
                    ],
                ],
            ],
            'notes' => ['setup' => 'La compra, renovación y conexión de un dominio propio quedan fuera de la publicación.'],
        ],
        'informacion' => [
            'setupLabel' => 'Instalación',
            'label' => 'Sitios Editables',
            'heading' => 'Sitios editables y herramientas simples',
            'goal' => 'Publicar o registrar información',
            'purpose' => 'Para publicar o registrar',
            'intro' => 'Actualiza contenido desde un panel, registra solicitudes en línea, trabaja en un equipo Windows o configura una plataforma existente.',
            'packages' => [
                'administrable' => [
                    'name' => 'Sitio administrable',
                    'icon' => 'art-informativo',
                    'limits' => ['1 tipo de contenido', 'Administrador y editor'],
                    'result' => 'Edita entradas de blog, fichas de directorio o productos de catálogo desde un panel con listado y vista de detalle.',
                    'price' => '$12,000–$23,000',
                    'term' => '2–3 semanas',
                    'scope' => ['Panel con roles de administrador y editor.', 'Carga inicial acordada, guía y una sesión de capacitación.'],
                    'exclusions' => ['Tienda y flujos de aprobación.'],
                    'setup' => 'administrable',
                    'maintenance' => ['administrable'],
                ],
                'miniapp' => [
                    'name' => 'Miniapp web',
                    'icon' => 'art-miniapp',
                    'limits' => ['1 flujo completo', 'Hasta 2 roles'],
                    'result' => 'Gestiona un proceso de principio a fin, por ejemplo registrar, revisar y marcar una solicitud.',
                    'price' => '$19,000–$36,000',
                    'term' => '1 mes', // 3–5 semanas
                    'scope' => ['Inicio de sesión y permisos para hasta dos roles.', 'Listado con filtros básicos y exportación CSV.'],
                    'exclusions' => ['Sincronización con otras plataformas y reportes personalizados.'],
                    'setup' => 'miniapp',
                    'maintenance' => ['miniapp'],
                ],
                'local' => [
                    'name' => 'Herramienta local',
                    'icon' => 'art-local',
                    'limits' => ['1 flujo', '1 equipo Windows', 'Instalación incluida'],
                    'result' => 'Trabaja en una computadora Windows con datos guardados localmente. No necesitas alojamiento.',
                    'price' => '$16,000–$34,000',
                    'term' => '2–4 semanas',
                    'scope' => ['Instalación inicial en ese equipo, exportación y prueba de respaldo y recuperación.'],
                    'exclusions' => ['Acceso remoto a la aplicación, sincronización e instalación en otros equipos.'],
                    'setup' => 'local',
                    'maintenance' => ['local'],
                ],
                'foro' => [
                    'name' => 'Foro, tienda o aula',
                    'icon' => 'art-catalogo',
                    'limits' => ['Plataforma existente'],
                    'result' => 'Pon en marcha un foro, una tienda o un aula con configuración visual y de roles, prueba del flujo principal y guía.',
                    'price' => 'Bajo cotización',
                    'scope' => [
                        'En un foro se prueba publicar y moderar. En una tienda se hace un pedido de prueba. En un aula se prueba la inscripción y la apertura de una lección.',
                    ],
                    'exclusions' => ['Carga de todo el catálogo o curso, migración de usuarios y desarrollo de funciones nuevas.'],
                    'setup' => 'foro',
                    'maintenance' => ['foro'],
                ],
            ],
            'services' => [
                'setup' => [
                    'administrable' => [
                        'name' => 'Sitio administrable',
                        'price' => '$1,500',
                        'detail' => 'Instalación inicial con HTTPS en un alojamiento compatible.',
                    ],
                    'miniapp' => [
                        'name' => 'Miniapp web',
                        'price' => '$3,500',
                        'detail' => 'Un entorno en un servidor virtual compatible con HTTPS, base de datos privada y verificación inicial.',
                    ],
                    'local' => [
                        'name' => 'Herramienta local',
                        'detail' => 'La instalación en un equipo ya está incluida. No requiere alojamiento.',
                    ],
                    'foro' => [
                        'name' => 'Foro, tienda o aula',
                        'detail' => 'La instalación se incluye como partida en la cotización.',
                    ],
                ],
                'maintenance' => [
                    'administrable' => [
                        'name' => 'Sitio administrable',
                        'price' => '$1,790/mes',
                        'detail' => 'Revisión mensual, actualizaciones, verificación de respaldo y una consulta breve.',
                    ],
                    'miniapp' => [
                        'name' => 'Miniapp web',
                        'price' => '$3,490/mes',
                        'detail' => 'Monitoreo básico, actualizaciones programadas, verificación de respaldos y una restauración de prueba trimestral.',
                    ],
                    'local' => [
                        'name' => 'Herramienta local',
                        'price' => '$900 por intervención',
                        'detail' => 'Atención remota de hasta una hora, sin mensualidad.',
                    ],
                    'foro' => [
                        'name' => 'Foro, tienda o aula',
                        'price' => 'Bajo cotización',
                        'detail' => 'El plan se define según el alcance.',
                    ],
                ],
                'extras' => [
                    'funciones' => [
                        'name' => 'Contenido, permisos y funciones',
                        'price' => 'Bajo cotización',
                        'detail' => 'Otro tipo de contenido, más roles, otro flujo, reportes personalizados, importación de datos o carga masiva de productos o lecciones.',
                    ],
                    'soporte' => [
                        'name' => 'Soporte e integraciones',
                        'price' => 'Bajo cotización',
                        'detail' => 'Capacitación adicional, actualización puntual o recuperación fuera del plan, equipo adicional, sincronización entre equipos e integraciones de pagos, envíos o avisos.',
                    ],
                ],
            ],
            'notes' => [
                'setup' => 'La instalación no incluye suscripción ni migración.',
                'extras' => 'Si tu proyecto requiere varios flujos o reglas propias, consulta Software a la medida.',
            ],
        ],
        'sistemas' => [
            'setupLabel' => 'Despliegue opcional',
            'label' => 'Software a la medida',
            'goal' => 'Operar un proceso a medida',
            'purpose' => 'Para operar procesos',
            'intro' => 'Define el proceso en un diagnóstico o desarrolla un módulo, un sistema inicial o una plataforma por fases.',
            'packages' => [
                'diagnostico' => [
                    'name' => 'Diagnóstico técnico',
                    'icon' => 'icon-informacion',
                    'limits' => ['1 proceso', 'Sin programación'],
                    'result' => 'Recibe un documento que define el problema y propone una primera entrega con criterios para aceptarla.',
                    'price' => '$4,500–$7,000',
                    'term' => '1 semana',
                    'scope' => ['Mapa del flujo, usuarios, datos, riesgos, primera entrega propuesta y criterios de aceptación.'],
                    'exclusions' => ['Programación, despliegue y mantenimiento. El diagnóstico se entrega como documento.'],
                ],
                'modulo' => [
                    'name' => 'Primer módulo',
                    'icon' => 'art-modulo',
                    'limits' => ['1 flujo completo'],
                    'result' => 'Digitaliza un flujo con los permisos pactados. Por ejemplo, solicitar, aprobar y consultar el estado.',
                    'price' => '$42,000–$84,000',
                    'term' => 'De 1 a 2 meses', // 5–9 semanas
                    'scope' => ['Flujo completo, pruebas de aceptación, código y guía técnica.'],
                    'setup' => 'despliegue',
                    'maintenance' => ['aplicacion', 'servidor'],
                ],
                'sistema' => [
                    'name' => 'Sistema inicial',
                    'icon' => 'art-sistema',
                    'limits' => ['Varios flujos', 'Hasta 1 integración si se acuerda'],
                    'result' => 'Conecta procesos relacionados con roles diferenciados e historial de acciones.',
                    'price' => '$84,000–$140,000',
                    'term' => 'De 2 a 4 meses', // 9–15 semanas
                    'scope' => ['Entregas por hitos, pruebas, código y guía.', 'Hasta una integración acotada cuando figure en el alcance.'],
                    'exclusions' => ['Una segunda integración se cotiza por separado.'],
                    'setup' => 'despliegue',
                    'maintenance' => ['aplicacion', 'servidor'],
                ],
                'plataforma' => [
                    'name' => 'Plataforma por fases',
                    'icon' => 'art-plataforma',
                    'limits' => ['Solo la primera fase'],
                    'result' => 'Inicia un sistema de varios módulos. El diagnóstico define qué módulos entran, qué se entrega en cada hito y las pruebas de aceptación.',
                    'price' => '$140,000–$224,000',
                    'priceLabel' => 'Primera fase',
                    'term' => 'De 4 a 6 meses para la primera fase', // 15–23 semanas
                    'scope' => ['Módulos de la primera fase, entregables por hito, pruebas de aceptación, código y guía de lo entregado.'],
                    'exclusions' => ['El precio y el plazo indicados no cubren las fases posteriores.'],
                    'setup' => 'despliegue',
                    'maintenance' => ['aplicacion', 'servidor'],
                ],
            ],
            'services' => [
                'setup' => [
                    'entrega' => [
                        'name' => 'Entrega técnica',
                        'detail' => 'El desarrollo incluye código, instrucciones y entrega técnica. El diagnóstico no incluye ni requiere despliegue o mantenimiento.',
                    ],
                    'despliegue' => [
                        'name' => 'Despliegue inicial estándar opcional',
                        'price' => '$6,500',
                        'detail' => 'Un entorno con HTTPS, accesos restringidos, base de datos privada, monitoreo inicial y configuración de respaldo externo con una prueba de restauración.',
                    ],
                ],
                'maintenance' => [
                    'aplicacion' => [
                        'name' => 'Aplicación en un entorno',
                        'price' => '$3,490/mes',
                        'detail' => 'Actualizaciones programadas, monitoreo básico y verificación de respaldos.',
                    ],
                    'servidor' => [
                        'name' => 'Aplicación y administración de un servidor virtual',
                        'price' => '$5,490/mes',
                        'detail' => 'Incluye el cuidado de la aplicación, parches del servidor y una restauración de prueba trimestral.',
                    ],
                ],
                'extras' => [
                    'desarrollo' => [
                        'name' => 'Ampliación del sistema',
                        'price' => 'Bajo cotización',
                        'detail' => 'Nuevo módulo o flujo, segunda integración, migración y depuración de datos, reportes nuevos y capacitación adicional.',
                    ],
                    'infraestructura' => [
                        'name' => 'Infraestructura y revisión',
                        'price' => 'Bajo cotización',
                        'detail' => 'Ambiente de pruebas separado, despliegue en infraestructura especial, auditoría de seguridad o accesibilidad, alta disponibilidad e intervención puntual sin mensualidad.',
                    ],
                ],
            ],
            'notes' => [
                'setup' => 'El servidor, el dominio y los demás servicios externos son gastos separados.',
                'maintenance' => 'Elige un solo plan. Atención en días hábiles, sin soporte 24/7.',
                'extras' => 'Las correcciones de errores respecto a los criterios acordados en la entrega no se cobran como funciones nuevas.',
            ],
        ],
    ],
];
