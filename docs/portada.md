# Catálogo público

Laravel sirve `resources/views/welcome.blade.php` en `/`. La ilustración es `public/img/software.svg`. Los enlaces directos son `/#sitios` para Páginas Estáticas, `/#informacion` para Sitios Editables y `/#sistemas` para Software a la medida. La vista no lee datos de cuentas.

## Editor visual

Solo el superadmin ve **Administración → Catálogos y paquetes**. El permiso `manage-catalog` protege tanto la pantalla en `/administracion/catalogos` como cada operación de escritura. Los permisos de administrador o colaborador no dan acceso.

1. Crea un catálogo o usa **Editar catálogo** para ajustar textos, estilo, publicación, mantenimiento y extras. Los catálogos sin paquetes solo aparecen en el editor.
2. En cada catálogo, usa **Nuevo paquete** o **Editar paquete**. Elige precio o rango, modalidades o bajo cotización. Escribe un límite, entregable o exclusión por línea. Para vincular un plan, créalo primero en su catálogo.
3. **Guardar cambios** actualiza la portada de esta instalación. **Ver portada** abre la vista pública. Para retirar un servicio vinculado, primero desvincúlalo de sus paquetes. Eliminar un catálogo borra también sus paquetes y servicios tras la confirmación.

## Persistencia e importación

La portada y el editor leen la misma base de datos. `service_catalogs` guarda cada catálogo, `catalog_packages` sus paquetes y `catalog_services` sus servicios por grupo. Cada guardado valida y aumenta la revisión de `catalog_state` dentro de la misma transacción. Si otra ventana ya guardó cambios, recarga el editor antes de volver a guardar.

Para actualizar una instalación local, respalda la base y el archivo privado anterior. Durante la importación evita ediciones desde versiones anteriores del sitio. En SQLite ejecuta estos comandos desde la raíz del proyecto.

```sh
php artisan app:database-check --backup
php artisan migrate
php artisan db:seed --class=ServiceCatalogSeeder
```

En la primera carga, el seeder importa el contenido y la revisión de `storage/app/private/catalog/catalog.json` si existe. Respeta `CATALOG_STORAGE_PATH` para instalaciones que movieron ese directorio. Sin archivo previo, usa los datos de `config/catalog.php`. Si la importación falla, la transacción se revierte. Corrige el origen y vuelve a ejecutar el seeder.

Una vez inicializada la base, el seeder conserva las ediciones y eliminaciones, incluso si ya no quedan catálogos. El archivo anterior se conserva intacto y deja de actualizarse. Incluye las tablas en los respaldos de la base. Una reversión de la migración elimina esas tablas y el archivo anterior carecerá de las ediciones posteriores a la importación.

## Contenido inicial

`config/catalog.php` concentra las tres líneas, los precios en MXN, las condiciones, los plazos y los servicios adicionales. El catálogo suministrado tiene cinco paquetes de páginas estáticas, cuatro de sitios editables y herramientas simples y cuatro de software a la medida. Foro, tienda o aula se ofrece como un paquete bajo cotización.

- Cada ficha usa una clave única, `name`, `limits`, `result`, `scope` y, cuando corresponde, `exclusions`. El campo `icon` referencia un símbolo SVG de la portada.
- El campo `price` conserva el texto del precio. Express y Express Plus usan `modes` con los dos importes completos. Cada modalidad abre su propio enlace de WhatsApp. Los $300 de publicación opcional se aplican solo a las otras tres páginas estáticas.
- El campo `term` se omite cuando no hay plazo. Los plazos cortos se expresan en días hábiles o semanas. Para intervalos superiores a cuatro semanas, cada extremo se redondea a meses, hacia arriba solo si sobran más de dos semanas. Si coinciden, se muestra un solo valor.
- Las claves `setup` y `maintenance` enlazan la ficha con los servicios de su línea. El diagnóstico técnico no usa esos servicios. Los extras tienen un enlace de consulta independiente sin mensualidad.
- El campo `whatsapp` contiene el número de WhatsApp empresarial con el prefijo de México, solo dígitos. Los enlaces a `wa.me` se generan en Blade y funcionan sin JavaScript. El visitante puede editar el mensaje antes de enviarlo.

## Revisión local

Ejecuta `php vendor/bin/phpunit --filter "PublicHomeTest|CatalogEditorTest|ServiceCatalogSeederTest"`. Para las pruebas en navegador arranca `php tests/serve-browser-tests.php` y ejecuta `node tests/browser-welcome.cjs` y `node tests/browser-catalog.cjs` desde otra terminal. Las pruebas usan la aplicación aislada del puerto 18080 con su propia base y un directorio de importación aislado.

## Archivo de la portada anterior

Las dos ilustraciones de paisaje descritas a continuación corresponden al diseño anterior y ya no se cargan en la portada.

Se generaron con la herramienta integrada de generación de imágenes. Las dos versiones se convirtieron a WebP con calidad 90. El navegador elige el formato según la pantalla. Los textos, los controles y la animación se añaden en HTML, CSS y JavaScript.

## Paisaje horizontal

Archivo `public/img/valle.webp` de 1672 × 941 px.

Instrucción de generación

> Pintura digital panorámica horizontal 16:9, a sangre, para fondo de portada web de alta gama. Una ilustración editorial original, muy refinada, estilo gouache de cartel de viaje vintage con colores planos vivos, siluetas bien definidas, grano sutil de serigrafía, pinceladas y mucho detalle artesanal, perspectiva y profundidad atmosférica. Paisaje de ensueño, un valle verde y luminoso, tranquilo y acogedor. Composición muy importante: el 55% superior es cielo abierto azul menta muy pálido que se funde en marfil cálido en el horizonte. El centro superior y medio totalmente despejado y muy claro para sobreponer después el título. Nubes vaporosas color crema iluminadas por el sol exclusivamente en los bordes laterales. Un pequeño globo aerostático de franjas naranja coral y crema con su cesta, flotando a la IZQUIERDA al 14% del ancho y 34% de altura. El tercio inferior rebosa de detalles: capas de montañas lejanas azul turquesa difuminadas, suaves colinas de verdes salvia y lima bañadas por el sol, prados, pinos verde petróleo, cipreses, un serpenteante río turquesa con reflejos dorados nace en el centro del valle y se ensancha hacia abajo a la derecha, con un pequeño puente de piedra arqueado al centro. Casita de campo de paredes crema con tejado de teja naranja roja junto a un gran árbol a la izquierda del río, un pueblito con torre a la derecha, un camino color miel. Enmarcar las esquinas inferiores con vegetación frondosa oscura y flores silvestres naranjas y blancas. Luz cálida de tarde, sombras azul verdoso, sensación de aventura. Sin sol visible, sin textos, sin tipografía, sin logotipos, sin interfaz, sin marcos ni bordes.

## Adaptación vertical

Archivo `public/img/valle-movil.webp` de 941 × 1672 px. Se usó como referencia la ilustración horizontal.

Instrucción de edición

> Adapta esta ilustración para la versión móvil de la web. Imagen VERTICAL relación 9:16. Mantén el mismo estilo de pintura al gouache, el mismo cielo verde menta muy claro, los prados soleados, río turquesa, tejados anaranjados, flores en las esquinas, composición y los colores de esta ilustración. Recompón los elementos en lugar de estirarlos: coloca la casita pequeña a la izquierda a 18% de ancho y a 78% de la altura, el puente en la parte central inferior a 53% de ancho y a 85% de la altura, y el pueblito a la derecha, a 83% del ancho y a 73% de la altura. El paisaje ocupa SOLO el 38% inferior del lienzo. El 62% superior de la composición debe ser casi totalmente cielo verde menta claro muy despejado, con suaves nubes color crema únicamente en los extremos. El pequeño globo aerostático naranja de franjas crema está a la izquierda a 12% del ancho y a 55% de la altura. Deja el centro libre en el cielo para tipografía futura. Sin texto, sin símbolos, sin interfaz ni bordes.
