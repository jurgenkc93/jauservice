# JauService

## Portafolio

En **Administración → Portafolio** (`/administracion/portafolio`), los administradores y superadministradores editan un único portafolio del sitio. Empieza en **Editar perfil** y añade elementos a las secciones. Puedes cambiar el nombre, la ubicación y la presentación de cada sección, ordenar los elementos con las flechas y moverlos a otra sección al editarlos. La vista previa oculta las secciones vacías.

El editor admite enlaces, imágenes y texto HTML con formato básico. Selecciona una o varias líneas y usa la barra para crear listas, títulos, negritas, saltos o separadores. **Ver resultado** muestra el HTML que se conservará. Los scripts y estilos se eliminan. Para añadir una imagen usa el selector de archivos JPG, PNG o WebP de hasta 5 MB y 4096 × 4096 px.

**Publicar** solicita una contraseña de al menos 8 caracteres. Comparte el enlace a `/portafolio` y la contraseña por separado. El visitante puede leer la publicación sin crear una cuenta. Los cambios posteriores se guardan en el borrador hasta que pulses **Publicar cambios** y confirmes. En **Compartir** puedes cambiar la contraseña o retirar la publicación. Ambas operaciones invalidan los accesos anteriores.

La migración crea `portfolios` sin contenido publicado. Respalda la base de datos y el directorio privado `storage/app/private/portfolio` (configurable con `PORTFOLIO_STORAGE_PATH`). Para probar, ejecuta `php artisan test --filter=PortfolioTest`. El recorrido `node tests/portfolio.cjs` usa el servidor desechable de `php tests/serve-browser-tests.php` y reemplaza su portafolio de prueba.

## Colaboradores de negocios y trabajos

La colaboración se gestiona por proyecto. En **Colaboradores** elige un negocio o trabajo y pulsa **Invitar colaborador**, o utiliza la sección de colaboradores dentro de **Ver negocio / trabajo**. Las cuentas existentes reciben acceso inmediato al proyecto elegido y sus tareas; otros proyectos y la familia conservan sus permisos independientes. Los roles se muestran como información y solo se editan desde Usuarios por Administrador o Superadmin. La migración convierte los accesos generales anteriores en permisos para los proyectos actuales, sin incluir proyectos futuros. Consulta [funcionamiento y permisos](docs/task-board.md).

## Entornos y arranque de producción

Local conserva su `.env` y SQLite y se inicia con `./start-local.ps1`. La imagen `Dockerfile` de producción toma las variables de Coolify y, antes de servir solicitudes, valida la clave y MySQL, aplica migraciones pendientes, carga solo el catálogo y reconstruye las cachés. No genera claves ni copia datos locales. Consulta [la configuración de Dockerfile, volúmenes y Auto Deploy](docs/deployment.md). El repositorio incluye CI para comprobar ambos motores y la imagen; activar el disparador de Coolify sigue siendo un ajuste del panel.

## Logs y recursos públicos

Los flujos del servidor tienen una bitácora JSON separada en `storage/logs/audit-YYYY-MM-DD.log`, con usuario, resultado, estado y `request_id`, sin copiar datos privados. El navegador reporta acciones y errores sin contenido de formularios. En Coolify se propone `audit_stderr`; configura la IP/CIDR real de `TRUSTED_PROXIES` para reconocer HTTPS. Consulta [logs, configuración y pruebas de CSS/JS/WASM](docs/logging-and-assets.md).

## SQLite local y MySQL en producción

La conexión se elige con `DB_CONNECTION` y las variables `DB_*`, sin editar código. El `.env` local conserva SQLite y sus datos; `.env.production.example` prepara MySQL para Coolify. Consulta [instalación, respaldo, volúmenes e importación](docs/coolify.md). Para iniciar localmente: `& C:/xampp/php/php.exe artisan serve`.

## Cuentas y colaboración en el árbol

`/login` permite crear una cuenta, iniciar sesión y cerrar sesión. La sesión conserva la duración de 4,320 minutos de inactividad (3 días). Cada cuenta comienza con un árbol propio y su perfil; no se incorporan familiares ficticios automáticamente. El propietario y los colaboradores pueden invitar mediante correo, vincular un perfil existente al usuario que acepta o incorporar un perfil nuevo. Los fallecidos siguen como registros históricos sin cuenta. Las invitaciones son de un solo uso, vencen en siete días y exigen iniciar sesión con el mismo correo. Se almacena el hash del token, no el enlace en claro.

El árbol, los datos de las personas y las miniaturas principales se guardan en la conexión activa de Laravel: SQLite local o MySQL en producción. Solo los miembros del árbol acceden a sus endpoints. La revisión del árbol evita sobrescribir cambios simultáneos y el cliente comprueba actualizaciones cada 30 segundos sin redibujar cuando nada cambió. «Actualizar árbol» sincroniza manualmente. «Editar datos y progenitores» permite a cada colaborador conectar sus familiares mediante madre y padre. El usuario puede cambiar entre su árbol propio y aquellos a los que fue invitado.

Las invitaciones se envían con el correo de Laravel. Consulta [Zoho Mail y el diagnóstico SMTP en Coolify](docs/coolify.md#correo-con-zoho-mail). En desarrollo, deja las variables `ZOHO_*` vacías y usa `MAIL_MAILER=log` para compartir el enlace manualmente. Si el envío falla, también podrás copiar el enlace. Para abrirlo desde otro dispositivo, usa una URL accesible desde ese dispositivo. Un enlace a `127.0.0.1` solo funciona en la computadora que sirve la aplicación.

La demostración pública anterior se conserva separada. «Importar familiares de este navegador» copia personas, vínculos, historias, imágenes y documentos disponibles, conserva los originales y muestra los elementos importados y pendientes. Repetir desde el mismo origen omite lo ya importado. Con sesión iniciada, historias y documentos se guardan mediante Laravel en la base activa y almacenamiento privado del servidor. Sin sesión, la demo conserva IndexedDB. Los negocios, movimientos, productos, ventas y cortes de cuentas autenticadas también se guardan mediante Laravel en la conexión activa y son privados del propietario; la demo sin sesión conserva sus datos locales. Un perfil familiar no requiere cuenta hasta que se le invita a colaborar.

## Foto principal y fallecimiento

En el detalle de la persona, «Elegir foto principal» abre un canvas con guía circular. Se puede arrastrar y acercar la imagen, y guardar una miniatura de 128 × 128 píxeles; las tarjetas usan esta miniatura en lugar de descargar la imagen original. Las fotografías de historias también tienen «Usar como foto principal». El original de la historia no se modifica. Las miniaturas del árbol compartido se guardan en el servidor.

La fecha de fallecimiento permanece visible y es opcional. Se habilita al marcar «Fallecido/a», admite solo año o fecha completa, y puede dejarse vacía. Los perfiles existentes también se pueden editar.

## Cortes de negocio

En «Ver negocio» se puede generar un corte por rango de fechas y fondo inicial. El corte conserva los identificadores de movimientos, ingresos, gastos y efectivo esperado. Pasa de **Abierto** a **Cerrado** al registrar efectivo contado, y después a **Revisado**. Se muestra la diferencia entre efectivo esperado y contado. Se bloquean los períodos superpuestos y nuevos movimientos o ventas dentro de un período ya incluido en un corte, incluso si aún está abierto; los ajustes se registran fuera de ese período. Los cortes se guardan en la base activa para usuarios autenticados; los negocios y sus saldos son privados de cada cuenta.

Verificación de esta revisión: `php artisan test`, `node tests/collaboration-ui.cjs`, `node tests/profile-photo.cjs`, `node tests/family-dates.cjs` y `node tests/business-sales.cjs`.

## Negocios, productos, ventas y tickets

Desde «Registrar movimiento», una entrada puede marcarse como venta con ticket. El formulario muestra productos, cantidades y precios unitarios editables, y calcula el importe automáticamente. Al guardar se crean la venta y el ingreso vinculados mediante `sale.movementId` y `movement.saleId`, respetando fecha, concepto y notas del movimiento. Las salidas y las entradas que no sean ventas siguen registrándose sin ticket. El precio ajustado se aplica solo a esa venta: no modifica el catálogo ni tickets anteriores. «Nueva venta» también permite ajustar precios por producto.

Cada tarjeta de negocio ofrece «Ver negocio» y «Registrar movimiento» con ese negocio preseleccionado. `/negocios/{id}` permite crear y editar productos con precio de venta en MXN, registrar ventas por cantidades enteras y consultar movimientos y ventas de todas las fechas del negocio.

Confirmar una venta guarda en una transacción Laravel tanto la venta como su movimiento de ingreso; si falla el guardado, no se guarda ninguno. La demostración sin sesión conserva su escritura local atómica. Los importes de productos se calculan en centavos y cada venta conserva una copia del nombre y precio originales. Editar el catálogo no modifica tickets anteriores. La descarga de un ticket no crea nuevos ingresos.

El ticket PDF incluye nombre del negocio, folio, fecha, productos, cantidades, precios unitarios, importes y total. No agrega impuestos ni otros cargos. Se genera con jsPDF 4.2.1 local, admite varias páginas y se puede volver a descargar desde las ventas o movimientos. «Compartir» abre el selector del dispositivo cuando soporta compartir archivos; en otros navegadores descarga el PDF para enviarlo manualmente.

Con sesión iniciada, negocios, productos, ventas, movimientos y cortes se recuperan desde la base de datos al acceder desde otro navegador. La importación explícita conserva los datos locales anteriores y evita duplicados al repetirse. Consulta [la integración de negocios](docs/businesses.md). No se implementa control de inventario. `node tests/business-sales.cjs` sigue verificando la demo y genera tickets en `tmp/pdfs/`. `BusinessPersistenceTest` y `tests/browser-business-persistence.cjs` verifican el guardado real.

## Revisión de familiares (diciembre de 2026)

Fechas de familiares: «Fallecido/a» se guarda independientemente de `death`; admite fecha de fallecimiento desconocida. Nacimiento y fallecimiento permiten fecha completa (`AAAA-MM-DD`) o solo año (`AAAA`), sin inventar mes ni día. Flatpickr 4.6.13 se distribuye localmente con idioma español y un selector interactivo de años. Los filtros, contadores, fichas y etiquetas negras reconocen el estado aunque no haya fecha. Los registros anteriores con fecha de fallecimiento siguen funcionando. Las validaciones comparan intervalos cuando solo se conoce el año. Verificación adicional: `node tests/family-dates.cjs`.

Actualización del formulario: se retiraron la persona de referencia y la selección manual de parentesco. Se capturan los progenitores y la pareja directamente; el árbol calcula hermanos, tíos y primos mediante los progenitores compartidos. Los antiguos parentescos declarados se conservan como datos, pero no generan líneas en la gráfica. Las líneas discontinuas se reservan para parejas. El catálogo permanece disponible en SQLite. La marca de fallecimiento es un rectángulo negro pequeño y vertical en la esquina superior derecha; las personas vivas no llevan marca.

El registro captura nombre(s), apellido paterno y apellido materno por separado. Ambos apellidos son opcionales; el segundo admite otros apellidos o apellidos compuestos. Los nombres anteriores se conservan completos sin intentar dividirlos. Sexo permite Femenino, Masculino e Intersexual.

Selecciona una **persona de referencia** de cualquier rama y el parentesco de la persona nueva respecto de ella. Padre, madre, hijo/a, hermano/a y pareja establecen los vínculos directos cuando hay información suficiente. Otros parentescos se dibujan con una línea discontinua y la etiqueta «declarado»: no se inventan progenitores ni ancestros. Para calcular tíos y primos automáticamente, registra los padres que los conectan. Los parentescos de las tarjetas se calculan respecto de la persona central actual.

El catálogo `kinship_types` reside en SQLite y se carga desde Laravel. Incluye consanguinidad, afinidad, adopción, parejas y vínculos sociales. Ordena la cercanía por generaciones; los vínculos sociales sin distancia comparable quedan al final. La pareja tiene prioridad de presentación 0, no un grado de consanguinidad. Se incluyen ascendientes y descendientes hasta 12 generaciones y primos de grado genealógico 1–10 con diferencias de hasta 6 generaciones. No existe un máximo genealógico universal: el catálogo se puede extender y «Otro vínculo familiar» cubre registros todavía sin clasificar. El cálculo del árbol no impone ese límite a los progenitores registrados.

La jerarquía de consanguinidad suma las generaciones hasta el ancestro común y de regreso: padres/hijos 1, hermanos/abuelos/nietos 2, tíos/sobrinos 3, primos hermanos 4. El grado genealógico de primo es distinto de esa distancia. Referencias consultadas: [Código Civil Federal, artículos 296–300](https://www.ordenjuridico.gob.mx/Publicaciones/pdf/L221.pdf) y [explicación de líneas y grados de la SCJN](https://sjf2.scjn.gob.mx/detalle/ejecutoria/27517). Los vínculos sociales y las prioridades de presentación son convenciones de esta aplicación.

Preparación en una instalación nueva, después de configurar `.env` y Composer:

```powershell
& C:/xampp/php/php.exe artisan migrate
& C:/xampp/php/php.exe artisan db:seed --class=KinshipTypeSeeder
& C:/xampp/php/php.exe artisan db:seed --class=ServiceCatalogSeeder
```

Requiere PDO SQLite para desarrollo o PDO MySQL para producción. En esta computadora ya se ejecutaron migraciones y catálogo. Para iniciar, ejecuta `./start-local.ps1` o el comando `artisan serve` de abajo. Con sesión iniciada, personas, historias y documentos se guardan mediante Laravel.

El árbol usa `family-network.js` con D3 para incluir las ramas colaterales y maternas conectadas, conserva zoom, selección y filtros por generaciones, y no necesita compilación. La vista predeterminada muestra tres niveles e incluye tíos y primos dentro de esos niveles. «Todas las generaciones» amplía la vista a toda la familia conectada.

Validación: `php artisan test`, `node tests/prototype.cjs`, `node tests/family-demo.mjs`, `node tests/family-filters.mjs` y `node tests/family-network.mjs`.

Prototipo en Laravel 12 para explorar una historia familiar y organizar ingresos y gastos de negocios y trabajos propios.

## Abrir localmente

En esta computadora, desde la carpeta del proyecto:

```powershell
& C:/xampp/php/php.exe artisan serve --host=127.0.0.1 --port=8000
```

Abre http://127.0.0.1:8000. También puede servirse con Apache configurando el directorio `public` como raíz web.

Para una instalación nueva: PHP 8.2+ con PDO SQLite y Composer. Ejecuta `composer install`, copia `.env.example` a `.env` y ejecuta `php artisan key:generate`, las migraciones y los dos seeders indicados arriba. No necesita Node.js ni npm para funcionar.

## Bootstrap, sin compilación

La interfaz carga Bootstrap 5.3.9 y sus archivos JavaScript desde `public/vendor/bootstrap`. Los estilos propios están en `public/css/workspace.css`, un CSS normal que puedes editar directamente. No se utiliza Tailwind, Vite, un manifest de compilación ni un servidor de frontend.

- `public/js/workspace.js`: pantallas y formularios de la demostración.
- `public/js/family-demo.js`: familia ficticia de ocho generaciones.
- `public/js/family-chart*.js`: adaptación de datos, cálculo de parentesco y árbol interactivo.
- `public/js/person-details.js` y `person-store.js`: historias, documentos y acceso a Laravel; IndexedDB para la demo sin sesión.
- `public/vendor`: Bootstrap, D3, family-chart y el conversor WebP con WebAssembly. Se distribuyen como archivos locales; el navegador no descarga paquetes de un registro.

Después de editar CSS o JavaScript, recarga el navegador. `composer run dev` inicia únicamente Laravel. Las fuentes de Google son opcionales; hay fuentes alternativas locales.

## Pantallas

- `/` muestra el catálogo público de JauService con o sin sesión. También es el destino al salir o intentar abrir el panel sin sesión. La portada no enlaza al acceso privado.
- `/inicio` muestra la vista general privada. Las cuentas sin acceso financiero propio o compartido van a `/familia`.
- `/familia`: árbol interactivo con `family-chart`, búsqueda, estado de vida y fichas. Madre, padre y cónyuge son opcionales y se eligen mediante selectores que buscan por nombre y muestran el parentesco solo como referencia. El árbol dibuja vínculos entre personas, muestra hermanos del centro, permite zoom y desplazamiento, ajustar, cambiar la persona central y volver a “Yo”, que conserva su resaltado azul. Buscar o filtrar estado muestra las tarjetas de coincidencias; limpiar los filtros recupera el árbol. Los registros antiguos conservan sus datos.
- `/negocios`: proyectos y balance de cada uno; permite agregar proyectos.
- `/movimientos`: entradas y salidas por proyecto, categoría, fecha y medio de pago; búsqueda, filtros y exportación CSV.
- `/login`: cuentas reales, registro, inicio y cierre de sesión; aceptación de invitaciones desde `/invitaciones/{token}`.
- `/familia/{id}`: vista personal con correo opcional para futuras invitaciones, historias sin límite de cantidad y fecha opcional, fotografías y artículos/documentos. Las fichas emergentes enlazan a esta vista, al igual que los modales de historias, documentos e invitación.

La [portada](docs/portada.md) carga su ilustración y sus fuentes desde el mismo sitio, sin consultar datos de cuentas ni IndexedDB. Las cuentas autenticadas usan árboles y recuerdos compartidos en la conexión activa y archivos privados en el servidor. Los datos financieros se guardan en la base activa.

## Archivo de cada persona

- Correo electrónico opcional al registrar o en el detalle; las invitaciones usan enlaces de un solo uso y cuentas reales, como se describe al inicio.
- Historias de texto con título y fecha opcional. Se guardan en la base activa para usuarios autenticados; cada guardado admite hasta 10,000 historias por persona.
- Hasta **33 imágenes por persona**, sumando todas sus historias. JPG, PNG y WebP estáticos, máximo 20 MB y 40 megapíxeles por imagen.
- Optimización con `@jsquash/webp` en un Web Worker, usando WebP **sin pérdida**, sin redimensionar y manteniendo la transparencia. Si el archivo WebP es más pesado que el original, se conserva el original. No es posible garantizar que cualquier imagen se haga más pequeña sin pérdida. No se convierten animaciones. Los metadatos de cámara no se copian al convertir.
- Hasta **5 documentos por persona** (PDF, DOC, DOCX o TXT), máximo 20 MB por archivo. Título, descripción y fecha opcional; descarga desde su detalle.
- Los límites se verifican en una transacción Laravel para usuarios autenticados y en IndexedDB para la demo. Las revisiones rechazan ediciones simultáneas sobre un perfil anterior; si falla un adjunto nuevo se revierten sus metadatos y archivos.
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

Pendiente: despliegue en un servidor accesible para los colaboradores y configuración del despliegue automático. El guardado del árbol y de los negocios ya usa Laravel. El respaldo de SQLite y la instalación MySQL se documentan en [la guía de Coolify](docs/coolify.md).
