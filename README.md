# JauService

## Revisión de familiares (diciembre de 2026)

Actualización del formulario: se retiraron la persona de referencia y la selección manual de parentesco. Se capturan los progenitores y la pareja directamente; el árbol calcula hermanos, tíos y primos mediante los progenitores compartidos. Los antiguos parentescos declarados se conservan como datos, pero no generan líneas en la gráfica. Las líneas discontinuas se reservan para parejas. El catálogo permanece disponible en SQLite. La marca de fallecimiento es un rectángulo negro pequeño y vertical en la esquina superior derecha; las personas vivas no llevan marca.

El registro captura nombre(s), apellido paterno y apellido materno por separado. Ambos apellidos son opcionales; el segundo admite otros apellidos o apellidos compuestos. Los nombres anteriores se conservan completos sin intentar dividirlos. Sexo permite Femenino, Masculino e Intersexual.

Selecciona una **persona de referencia** de cualquier rama y el parentesco de la persona nueva respecto de ella. Padre, madre, hijo/a, hermano/a y pareja establecen los vínculos directos cuando hay información suficiente. Otros parentescos se dibujan con una línea discontinua y la etiqueta «declarado»: no se inventan progenitores ni ancestros. Para calcular tíos y primos automáticamente, registra los padres que los conectan. Los parentescos de las tarjetas se calculan respecto de la persona central actual.

El catálogo `kinship_types` reside en SQLite y se carga desde Laravel. Incluye consanguinidad, afinidad, adopción, parejas y vínculos sociales. Ordena la cercanía por generaciones; los vínculos sociales sin distancia comparable quedan al final. La pareja tiene prioridad de presentación 0, no un grado de consanguinidad. Se incluyen ascendientes y descendientes hasta 12 generaciones y primos de grado genealógico 1–10 con diferencias de hasta 6 generaciones. No existe un máximo genealógico universal: el catálogo se puede extender y «Otro vínculo familiar» cubre registros todavía sin clasificar. El cálculo del árbol no impone ese límite a los progenitores registrados.

La jerarquía de consanguinidad suma las generaciones hasta el ancestro común y de regreso: padres/hijos 1, hermanos/abuelos/nietos 2, tíos/sobrinos 3, primos hermanos 4. El grado genealógico de primo es distinto de esa distancia. Referencias consultadas: [Código Civil Federal, artículos 296–300](https://www.ordenjuridico.gob.mx/Publicaciones/pdf/L221.pdf) y [explicación de líneas y grados de la SCJN](https://sjf2.scjn.gob.mx/detalle/ejecutoria/27517). Los vínculos sociales y las prioridades de presentación son convenciones de esta aplicación.

Preparación en una instalación nueva, después de configurar `.env` y Composer:

```powershell
& C:/xampp/php/php.exe artisan migrate
& C:/xampp/php/php.exe artisan db:seed --class=KinshipTypeSeeder
```

Requiere PDO SQLite habilitado. En esta computadora ya se ejecutaron migraciones y catálogo. Para iniciar, ejecuta `./start-local.ps1` o el comando `artisan serve` de abajo. Las personas, historias y documentos siguen siendo locales al navegador; solo el catálogo pasó a base de datos.

El árbol usa `family-network.js` con D3 para incluir las ramas colaterales y maternas conectadas, conserva zoom, selección y filtros por generaciones, y no necesita compilación. La vista predeterminada muestra tres niveles e incluye tíos y primos dentro de esos niveles. «Todas las generaciones» amplía la vista a toda la familia conectada.

Validación: `php artisan test`, `node tests/prototype.cjs`, `node tests/family-demo.mjs`, `node tests/family-filters.mjs` y `node tests/family-network.mjs`.

Prototipo en Laravel 12 para explorar una historia familiar y organizar ingresos y gastos de negocios y trabajos propios.

## Abrir localmente

En esta computadora, desde la carpeta del proyecto:

```powershell
& C:/xampp/php/php.exe artisan serve --host=127.0.0.1 --port=8000
```

Abre http://127.0.0.1:8000. También puede servirse con Apache configurando el directorio `public` como raíz web.

Para una instalación nueva: PHP 8.2+ con PDO SQLite y Composer. Ejecuta `composer install`, copia `.env.example` a `.env` y ejecuta `php artisan key:generate`, las migraciones y el seeder del catálogo indicados arriba. No necesita Node.js ni npm para funcionar.

## Bootstrap, sin compilación

La interfaz carga Bootstrap 5.3.9 y sus archivos JavaScript desde `public/vendor/bootstrap`. Los estilos propios están en `public/css/workspace.css`, un CSS normal que puedes editar directamente. No se utiliza Tailwind, Vite, un manifest de compilación ni un servidor de frontend.

- `public/js/workspace.js`: pantallas y formularios de la demostración.
- `public/js/family-demo.js`: familia ficticia de ocho generaciones.
- `public/js/family-chart*.js`: adaptación de datos, cálculo de parentesco y árbol interactivo.
- `public/js/person-details.js` y `person-store.js`: historias, documentos y almacenamiento local.
- `public/vendor`: Bootstrap, D3, family-chart y el conversor WebP con WebAssembly. Se distribuyen como archivos locales; el navegador no descarga paquetes de un registro.

Después de editar CSS o JavaScript, recarga el navegador. `composer run dev` inicia únicamente Laravel. Las fuentes de Google son opcionales; hay fuentes alternativas locales.

## Pantallas

- `/`: resumen familiar y financiero.
- `/familia`: árbol interactivo con `family-chart`, búsqueda, estado de vida y fichas. Madre, padre y cónyuge son opcionales y se eligen mediante selectores que buscan por nombre y muestran el parentesco solo como referencia. El árbol dibuja vínculos entre personas, muestra hermanos del centro, permite zoom y desplazamiento, ajustar, cambiar la persona central y volver a “Yo”, que conserva su resaltado azul. Buscar o filtrar estado muestra las tarjetas de coincidencias; limpiar los filtros recupera el árbol. Los registros antiguos conservan sus datos.
- `/negocios`: proyectos y balance de cada uno; permite agregar proyectos.
- `/movimientos`: entradas y salidas por proyecto, categoría, fecha y medio de pago; búsqueda, filtros y exportación CSV.
- `/login`: propuesta visual del acceso; no autentica ni guarda credenciales.
- `/familia/{id}`: vista personal con correo opcional para futuras invitaciones, historias sin límite de cantidad y fecha opcional, fotografías y artículos/documentos. Las fichas emergentes enlazan a esta vista, al igual que los modales de historias, documentos e invitación.

Todos los datos iniciales son ficticios. Las personas, correos y movimientos se guardan en localStorage (`raices-demo-v1`). Las historias y archivos binarios se guardan en IndexedDB (`jauservice-memories`) para evitar el reducido límite de localStorage. Los datos son locales a este navegador y origen y no se comparten entre dispositivos. No hay endpoints de escritura, usuarios, permisos ni contabilidad fiscal. Todo es público en esta fase. Las fuentes de Google son opcionales; existen fuentes alternativas locales.

## Archivo de cada persona

- Correo electrónico opcional al registrar o en el detalle; la invitación muestra un borrador, sin enviar correos ni simular cuentas o enlaces de acceso. Enviar invitaciones se implementará junto con el login.
- Historias de texto sin límite de cantidad, con título y fecha opcional. El almacenamiento disponible del navegador sigue siendo el límite práctico.
- Hasta **33 imágenes por persona**, sumando todas sus historias. JPG, PNG y WebP estáticos, máximo 20 MB y 40 megapíxeles por imagen.
- Optimización con `@jsquash/webp` en un Web Worker, usando WebP **sin pérdida**, sin redimensionar y manteniendo la transparencia. Si el archivo WebP es más pesado que el original, se conserva el original. No es posible garantizar que cualquier imagen se haga más pequeña sin pérdida. No se convierten animaciones. Los metadatos de cámara no se copian al convertir.
- Hasta **5 documentos por persona** (PDF, DOC, DOCX o TXT), máximo 20 MB por archivo. Título, descripción y fecha opcional; descarga desde su detalle.
- Los límites se verifican dentro de una transacción IndexedDB para impedir sobrepasarlos con escrituras concurrentes. Si falla el guardado no se registra una historia parcial.
- Las rutas con identificadores inexistentes presentan un estado vacío y regreso a la familia.

## Validación

```powershell
& C:/xampp/php/php.exe artisan test
node --check public/js/workspace.js
node tests/prototype.cjs
node tests/image-lossless.mjs
node tests/family-demo.mjs
node tests/family-filters.mjs
```

## Árbol con family-chart

La integración usa `family-chart` 0.9 con su distribución para navegador y D3 locales, tarjetas HTML propias y Bootstrap. `public/js/family-chart-data.js` adapta los datos sin modificarlos: genera referencias recíprocas de padres, hijos y parejas. Los cónyuges y parejas se registran explícitamente; compartir hijos no se presenta como matrimonio. La biblioteca usa posiciones de pareja para distribuir a los progenitores, pero la etiqueta distingue parejas, exparejas, cónyuges y progenitores. El sexo original se conserva y los valores fuera de M/F usan la presentación neutral del renderizador.

El campo opcional Cónyuge al registrar permite vincular una persona nueva con otra existente. Las ramas sin conexión se exploran desde el selector Persona central. Los botones Ver detalle y la ficha emergente conservan las historias y los documentos existentes.

## Ejemplo de ocho generaciones

Hay 94 personas ficticias, desde Nicolás García (1815) hasta sus descendientes más recientes. La vista inicial está centrada en Jorge García (“Yo”) y limitada a tres generaciones: padres, Yo y hermanos, e hijos. “Ver familia completa” permite explorar las ocho generaciones. “Volver a Yo” y “Restablecer” recuperan el centro inicial, las tres generaciones y los filtros vacíos.

La búsqueda del árbol permite escribir un nombre o apellido, con coincidencias sin distinguir mayúsculas ni acentos. Las opciones muestran el parentesco como referencia, sin buscar en ese dato. Seleccionar una opción con el ratón o con flechas y Enter tiene el mismo comportamiento que pulsar una tarjeta: selecciona a esa persona y la centra, conservando el límite de generaciones. Las tarjetas tienen botones separados para abrir la ficha o el detalle.

Los filtros permiten elegir 3, 5, 7 o todas las generaciones; ascendientes, descendientes o ambas ramas; estado de vida y sexo. Estado y sexo filtran las opciones de búsqueda y atenúan las tarjetas que no coinciden para mantener las conexiones familiares. Azul identifica a Yo, violeta a la persona seleccionada y dorado al camino de parentesco. Las etiquetas complementan los colores. Quitar selección conserva la posición del árbol.

Jorge tiene a Mateo con Valeria López y a Emma con Mariana Torres. Ambos hijos comparten padre y tienen madres distintas. También hay hermanos, tíos, tíos abuelos, tíos segundos, sobrinos y primos de primer a cuarto grado y más lejanos.

El panel desplegable de parentesco permite elegir dos personas, muestra su vínculo calculado a partir de los progenitores y el camino de personas que las conecta, y abre la rama de su ancestro común. “Mostrar camino completo” y los ejemplos amplían la profundidad explícitamente para poder ver los vínculos lejanos. Las tarjetas y líneas de ese camino se marcan en dorado; la selección violeta y el fondo azul de Yo tienen prioridad. La terminología de primos expresa el grado genealógico, no el grado legal de consanguinidad.

Al actualizar desde la demo anterior se conservan los registros personalizados y los identificadores de las personas ficticias originales. Sus historias y documentos siguen vinculados. Las referencias familiares de los personajes ficticios se amplían para conectar las ocho generaciones.

Las pruebas JavaScript anteriores usan únicamente módulos locales y herramientas incluidas en Node, sin instalar paquetes. Node solo es opcional para esas pruebas: la aplicación se ejecuta con PHP. Las pruebas comprueban ocho generaciones, orden de nacimiento, todos los personajes en el diseño calculado por family-chart, ejemplos de parentesco y píxeles WebP sin pérdida.

Próxima fase: modelos y migraciones para personas, relaciones, proyectos y movimientos; autenticación con rol administrador y restricción del área financiera; edición y respaldos.
