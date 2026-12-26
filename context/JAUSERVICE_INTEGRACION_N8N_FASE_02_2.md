# JauService · Fase 2.2 · Lectura de contexto desde n8n

**Validación local del 25 de diciembre de 2026** · Rama `main` · Revisión inicial `5a5912f` · Laravel 12 · PHP 8.2.12

[Descargar el workflow JS-INT-001](JS-INT-001-Verificar-contexto.json) · [Memoria de la fase 2.1](../docs/JAUSERVICE_MEMORIA_FASE_02_1.md)

El recorrido HTTP local demostró que una identidad sin permisos empieza con 404, recibe 409 mientras espera aprobación y obtiene exactamente el JSON revisado de la marca A tras aprobarlo. La marca B y un UUID desconocido producen el mismo 404. Revocar la concesión vuelve a dar 404 para A. Revocar la credencial produce 401 en la siguiente consulta. El titular completó el ciclo mediante el panel de pruebas, sin editar SQL.

## Inspección y estado de las bases

Se contrastaron los informes de `context/` y la memoria 2.1 con el código, las rutas y la configuración. El archivo de instrucciones `context/JauService_Codex_Fase_2_2.md` ya estaba sin seguimiento y se conservó. Sin cambios en dependencias, `.env`, Docker, Coolify, credenciales reales ni políticas guardadas. No hubo llamadas a servicios externos, push ni despliegue.

- La auditoría inicial del proyecto precedía al modelo multimarca. La fase 1.1 ya aporta UUID, historial, revisiones, preferencias, permisos por proyecto y políticas. La titularidad procede de `business_projects.user_id`. Se conservan los permisos humanos existentes.
- `BrandContext` y `BrandAiContext::forUser` trabajan con un actor humano. La memoria 2.1 guarda referencias y huellas por actor en un índice simulado local. El servicio reconstruye una proyección actual desde la marca. No busca un usuario suplente, versiones anteriores de contenido ni ámbitos privados de memoria.
- Las rutas anteriores bajo `/api` pertenecen al grupo web con sesión. Se agregó `routes/api.php` con el prefijo estándar `/api` y el subgrupo `v1` independiente. Composer no incluía Sanctum. Se usaron las primitivas de PHP, Laravel y sus límites de solicitudes sin agregar dependencias.
- El planificador conserva `memory:run sync --batch=50` cada cinco minutos y `memory:run reconcile --batch=50` cada hora. La lectura no necesita colas, el scheduler ni una PC encendida cuando ambos servicios estén alojados.

Se confirmó el entorno local SQLite y se consultó únicamente el historial de migraciones con PDO en modo de solo lectura. Las migraciones de cotizaciones interactivas, marcas e identidad de los días 1 a 3 de enero de 2027 figuran aplicadas. **La base de trabajo mantiene tres migraciones pendientes**.

| Archivo en `database/migrations/` | Alcance |
|---|---|
| `2027_01_04_000000_link_jobs_to_quotes.php` | Enlace previo entre trabajos y cotizaciones |
| `2027_01_05_000000_create_brand_memory.php` | Memoria previa de la fase 2.1 |
| `2027_01_06_000000_create_brand_integrations.php` | Nuevo esquema de la fase 2.2 |

El listado avisa si falta el esquema. El alta requiere que las migraciones estén aplicadas. Se probaron únicamente en bases desechables. La nueva migración crea tres tablas vacías. Su reversión retira eventos, concesiones e identidades en ese orden. Se perderían sus registros, por lo que para detener la integración se usa el panel.

| Tabla | Contenido |
|---|---|
| `integration_identities` | UUID, titular, nombre, instancia, destino, estado, huella única del token, caducidad, revocación y último uso |
| `integration_grants` | UUID, identidad, UUID de marca, finalidad, operación, destino, vigencia, revocación y constancia de aprobación por titular, fecha y huella |
| `integration_events` | Identidad, UUID de concesión si aplica, actor humano si aplica, solicitud, operación, resultado HTTP, fecha y milisegundos |

## Autorización y frontera de confianza

**Solo el titular activo** administra una identidad propia y concede acceso a marcas activas de sus proyectos. Ser administrador, superadministrador, colaborador financiero o tener permisos humanos sobre la marca no otorga concesiones técnicas. Se validan de nuevo propiedad y estado en el servidor. No hay comodines ni herencia entre servicios. Tanto la credencial como la concesión tienen vigencias independientes de 1 a 365 días. Cada renovación de un acceso vencido o revocado crea una nueva concesión.

La identidad distingue `hostinger` de `local`. **Ambas usan `external`** porque cada respuesta sale del proceso de JauService. `local` en la política existente protege el procesamiento interno. El servidor fija `memory` y `context.read` y obtiene el destino del registro técnico. Se requieren `external` y `semantic` habilitados en la marca. `transfer` regula recursos y este recorrido no entrega archivos. El permiso `commercial` amplía solo los campos descritos abajo. La política predeterminada mantiene la revisión humana y bloquea la salida.

El token contiene 32 bytes de `random_bytes` codificados en 64 caracteres hexadecimales. Solo se guarda su SHA-256. El panel lo muestra al emitir o rotar, limpia el diálogo al cerrarlo o salir de la página y evita la caché. Quien posea el Bearer puede ejercer los permisos de esa identidad. La etiqueta de instancia no certifica físicamente el origen de la petición. Usar una credencial por instancia, proteger su acceso y no compartirla.

En cada lectura se comprueba la huella bajo el mismo bloqueo que usa la rotación, además de titular activo, estado, vigencia, alcance exacto, titularidad de la marca, políticas y aprobación vigente. La vista previa y la respuesta usan `IntegrationContext`. La prueba firmada de confirmación vincula identidad, concesión, credencial y huella de la proyección. El servidor recalcula todo al confirmar. Una prueba desactualizada produce 409. Con revisión humana exigida, cualquier cambio de huella requiere volver a aprobar. Sin esa exigencia, una concesión vigente puede habilitar lectura inmediata si la política lo permite.

`BrandProjection` comparte el filtrado de preferencias con `BrandAiContext`. Se exige aprobación propia de cada preferencia y vigencia según la fecha de la marca, incluso si la revisión de la proyección está desactivada. Un vencimiento puede cambiar la huella aunque la revisión numérica siga igual.

### Actualización del 26 de diciembre de 2026 · Identidad visual

En **Políticas de IA**, activar **Consulta de identidad visual** (`visual`) para incluir la paleta, tipografías y reglas visuales en los destinos autorizados. La opción empieza desactivada incluso en marcas que ya permitían generar imágenes. Cada destino conserva su propio permiso de procesamiento. La generación de imágenes (`images`) y los derechos de uso de originales son independientes.

En las integraciones con acceso a la marca se mantienen los requisitos de memoria externa. Si la marca exige aprobación humana, revisar el nuevo JSON en **Integraciones → Accesos por marca → Vista previa** y aprobarlo para cada servicio. Si la revisión está desactivada, el cambio afecta a las lecturas autorizadas desde la siguiente consulta. El workflow existente acepta el bloque opcional y conserva su resumen sin textos visuales. No hay migración de datos.

## Panel y operación

En **Marketing y Automatización → Integraciones**, con sesión activa y CSRF en los formularios, las rutas son las siguientes. `{identity}` y `{grant}` representan UUID.

| Método | Ruta | Función |
|---|---|---|
| GET | `/marketing/integraciones` | Listado y formulario |
| POST | `/marketing/integraciones` | Emitir la primera credencial |
| GET | `/marketing/integraciones/{identity}` | Estado, vigencia, último uso, accesos y auditoría paginada |
| POST | `/marketing/integraciones/{identity}/credencial/{action}` | `rotate`, `revoke` o `disable` |
| POST | `/marketing/integraciones/{identity}/accesos` | Conceder acceso por UUID y vigencia |
| GET | `/marketing/integraciones/{identity}/accesos/{grant}` | Revisar el JSON exacto o ver el motivo del bloqueo |
| POST | `/marketing/integraciones/{identity}/accesos/{grant}/{decision}` | `approve` o `revoke` |

1. Seleccionar una marca piloto activa propia. Comprobar su política y las preferencias aprobadas. Mantener revisión humana para el piloto. Si falta permiso de salida o de indexación semántica, detener la prueba hasta que el titular decida sobre ese uso.
2. Crear una identidad **n8n Hostinger**, indicar nombre y vigencia. Guardar el valor completo del diálogo directamente en Header Auth según el apartado de importación.
3. Elegir la marca por nombre y UUID, indicar vigencia, confirmar y pulsar **Conceder y revisar**. Leer los campos y retirar información sensible en la ficha antes de autorizar. Abrir la vista previa de nuevo si hubo cambios.
4. Marcar la confirmación y pulsar **Aprobar esta proyección**. Verificar la auditoría y el último uso después de la consulta. El último uso indica una solicitud autenticada, que puede haber terminado en denegación.

### Revocación y recuperación

| Acción del titular | Efecto y recuperación |
|---|---|
| Revocar acceso | Solo se retira la concesión de esa marca. Con token válido devuelve 404. Para volver, conceder un nuevo acceso y revisar. |
| Rotar credencial | La anterior deja de funcionar y se borran las aprobaciones activas. Actualizar la credencial en n8n y volver a revisar las concesiones vigentes. |
| Revocar credencial | Invalida el token de toda la identidad y borra aprobaciones. Para recuperar una identidad activa, rotar y actualizar n8n. Las concesiones vigentes se conservan y pueden reanudarse sin revisión si la política lo permite. |
| Desactivar identidad | Revoca credencial y todas sus concesiones de forma definitiva. Conserva marcas y auditoría. Retirar la credencial en n8n. Para reiniciar, crear otra identidad. |

Ante pérdida o exposición, revocar primero, comprobar los eventos y retirar la credencial de los sistemas que la almacenaban. La revocación impide nuevas lecturas. Los datos ya recibidos dependen de los controles de retención del destinatario.

## Contrato HTTP v1

Usar HTTPS, GET sin cuerpo, `Accept: application/json` y `Authorization: Bearer <secreto>`. La sesión web no autentica el servicio. Enviar credenciales solo por cabecera. Se rechazan los parámetros adicionales. La API devuelve JSON con `Cache-Control: private, no-store` y `X-Request-ID`, sin redirección al inicio de sesión ni cookie de sesión.

| Solicitud | Resultado autorizado |
|---|---|
| `GET /api/v1/integrations/me` | Solo `uuid`, `instance` y `destination` de la identidad autenticada |
| `GET /api/v1/brands/{uuid}/context?purpose=memory` | Proyección actual autorizada de una marca |

Ejemplos saneados con marcadores sin valor operativo.

```json
{"uuid":"<uuid-servicio>","instance":"hostinger","destination":"external"}
```

```json
{
  "schema_version": "1.0",
  "brand_uuid": "<uuid-marca-A>",
  "revision": 3,
  "identity_version": 1,
  "identity": {"name": "Marca de prueba"},
  "voice": {"tone": "Amable"},
  "restrictions": [],
  "audiences": [],
  "preferences": [],
  "source_hash": "<sha256-hexadecimal-de-la-proyeccion>"
}
```

La huella cubre el JSON canónico filtrado antes de agregar `source_hash`. Los bloques vacíos se serializan como `[]`. Los campos opcionales ausentes se omiten.

| Bloque | Lista de campos admitidos |
|---|---|
| `identity` | `name, short_name, slogan, language, country, region`. Con permiso comercial se añaden `sector, industry, value_proposition`. |
| `voice` | `tone, formality, personality, writing, address, emojis` |
| `visual` | Solo con permiso y datos publicables. Admite `style, composition, visual_restrictions`, colores con `group, hex, name, purpose` y tipografías con `family, weights, usage`. Se excluyen referencias creativas, archivos y rutas. |
| `restrictions` | `avoid, forbidden_words, commercial_restrictions` |
| `audiences` | Solo con permiso comercial, `name, age_min, age_max, interests, needs, channels` |
| `preferences` | `category, priority, name, description` para comunicación, escritura, redes, generales y restricciones |

Quedan fuera archivos, originales, rutas, instrucciones para IA, notas, usuarios, datos de clientes, finanzas, precios, cotizaciones y secretos. Se descartan campos sospechosos por patrones de contacto, rutas, importes y credenciales. Este filtro es heurístico. El titular debe revisar los textos libres porque podrían contener información sensible sin patrones reconocibles. El flujo trata los textos como datos y no los envía a otros servicios.

| HTTP | Código de error JSON o resultado | Interpretación |
|---|---|---|
| 200 | Datos | Lectura permitida |
| 401 | `unauthenticated` | Falta credencial o es inválida, vencida o revocada. También identidad o titular inactivos. Cabecera `WWW-Authenticate: Bearer`. |
| 403 | `forbidden` | Marca concedida inactiva, política bloqueada o conexión sin HTTPS fuera de local y pruebas |
| 404 | `not_found` | UUID válido ajeno o desconocido, concesión ausente, incompatible, vencida o revocada |
| 405 | `method_not_allowed` | Método no admitido. Laravel lista GET y HEAD, el controlador exige GET. |
| 409 | `approval_required` | Revisar y confirmar la proyección actual en el panel |
| 422 | `invalid_parameters` | UUID o finalidad inválidos, parámetros extra o formato no admitido |
| 429 | `rate_limited` | Esperar según `Retry-After: 60` |
| 500 | `internal_error` | Error genérico. Usar el identificador de solicitud para investigar. |

Una denegación uniforme devuelve `{"error":"not_found"}`. Los límites por minuto son `INTEGRATION_READS_PER_MINUTE` (60 por identidad) e `INTEGRATION_ATTEMPTS_PER_MINUTE` (20 intentos anónimos por IP). Se utiliza el limitador de Laravel y su caché. En varias réplicas se requiere una caché compartida para contar globalmente.

El historial del panel guarda operaciones de servicio identificables y cambios confirmados. `AuditRequest` cubre también denegaciones web e intentos sin identidad mediante metadatos de ruta, estado, fecha, duración e identificador de solicitud. Los registros de auditoría omiten cabeceras, consulta, credencial y cuerpos.

## Importación de JS-INT-001 en n8n Hostinger

Procedimiento para un piloto futuro autorizado. **No se accedió a n8n real**.

1. Importar desde archivo [JS-INT-001-Verificar-contexto.json](JS-INT-001-Verificar-contexto.json). Mantenerlo inactivo y limitar el acceso al editor, credencial y ejecuciones.
2. En **Configurar piloto** editar únicamente `origin` y `brand_uuid`. Escribir el dominio HTTPS canónico de confianza, sin usuario, puerto, ruta ni barra final, y el UUID de la marca concedida. Los marcadores iniciales impiden ejecutar el piloto por accidente. Verificar el dominio antes de conectar la credencial.
3. Crear una credencial **Header Auth** llamada `JauService piloto Hostinger`. En **Name** indicar `Authorization`. En **Value** pegar el valor completo mostrado por el panel, incluido `Bearer ` una sola vez. Seleccionar esa misma credencial en **Consultar identidad** y **Consultar contexto**. El JSON solo lleva una referencia por nombre con ID nulo. No pegar secretos en código, parámetros, URL o notas.
4. Revisar ambos HTTP Request. Usan GET, tiempo de espera de 15 segundos, validación TLS, redirecciones desactivadas y error ante fallo HTTP. Ambas URL parten de la misma configuración. Ningún valor recibido decide el destino. No habilitar continuar ante error.
5. Comprobar en ajustes que no se guarden ejecuciones exitosas, fallidas, manuales ni el progreso. La respuesta completa **sigue visible en los nodos intermedios durante la prueba manual**. No fijar datos, exportar ejecuciones ni habilitar trazas de cabeceras o cuerpos en n8n, proxy o servidor. Limpiar la sesión de prueba y comprobar las reglas de retención de la instancia.
6. Ejecutar **Verificar manualmente**. La validación intermedia exige una identidad Hostinger externa. **Validar y resumir** exige el UUID esperado, esquema 1.0, versiones positivas, formato de huella y bloques esperados. Comprueba el formato de la huella sin recalcularla. La salida final solo contiene `estado, uuid, revision, preferencias, publicos, restricciones`. Ante cualquier fallo detenerse y consultar la tabla HTTP.
7. Para la aceptación del piloto comprobar A autorizada, B sin concesión y revocación de A. Verificar que el flujo se detenga en las denegaciones y cotejar el historial del panel. No hay webhook, escritura comercial, publicación, IA ni envío posterior.

## Verificación ejecutada

| Prueba local | Resultado |
|---|---|
| `IntegrationReadTest` en SQLite y MySQL 8.4.13 | 8 de 8 en cada motor, 429 comprobaciones por motor |
| PHPUnit completo en SQLite en memoria | 183 de 183, 4 294 comprobaciones |
| PHPUnit completo en MySQL desechable | 182 de 183, 4 286 comprobaciones, un fallo previo de cotizaciones |
| Migraciones SQLite y MySQL | Instalación limpia, actualización con datos, repetición, reversión y reaplicación correctas |
| `tests/production-prepare.php` local | Esquema y catálogo, arranque repetible, preservación de datos y clave de prueba, bloqueo concurrente y rechazo de SQLite correctos |
| Servidor HTTP de pruebas y Chrome con Playwright | Dos titulares, marcas e identidades ficticias. Panel a 360 y 1280 px, CSRF 419, sesión sin Bearer 401, aprobación, coincidencia exacta, aislamiento, rotación, revocación y desactivación correctos |
| Workflow sin conexión | JSON válido, seis nodos con cinco conexiones, credencial sin secreto, origen fijo, privacidad y casos negativos comprobados. Se ejecutó el código de validación en Node también sobre respuestas del servidor local. |
| Verificaciones adicionales | Dos rutas API, siete rutas del panel, dos tareas de memoria, sintaxis JS, 79 referencias locales a recursos, Pint en clases y prueba de integración y `git diff --check` correctos |

Los casos cubren además colaborador con permisos financieros y de marca, manipulación de finalidad, operación, destino y propietario, servicios separados sobre la misma marca, caducidad de preferencias, aprobación desactualizada, política retirada, marca archivada, titular inactivo, vencimientos, límites, auditoría saneada y rechazo de escrituras.

**Fallo pendiente en MySQL.** `tests/Feature/ClientJobTest.php:162`, `test_quote_is_frozen_private_by_default_and_only_public_by_revocable_link`, observa `revoked=true` cuando esperaba `false` tras cambiar el estado de un trabajo. El informe 2.1 documenta la misma reproducción sobre `36cd3ce`. No se alteraron esta prueba ni el CRM. Conviene resolverlo antes de depender de la continuidad de enlaces públicos de cotización.

**Pendiente de aceptación en n8n.** Las comprobaciones locales no ejecutaron el motor de n8n. Falta confirmar la importación en la versión instalada, la selección de credencial, la configuración de privacidad y el recorrido HTTPS real del piloto.

### PowerShell local

Ejecutar desde la raíz en una terminal nueva con las dependencias ya instaladas. Estos comandos aíslan SQLite de la base de trabajo.

```powershell
$php = 'C:/xampp/php/php.exe'
$env:APP_ENV = 'testing'
$env:APP_CONFIG_CACHE = "$PWD/tmp/n8n-test-unused-config.php"
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
$env:DB_URL = ''
$env:EXPECTED_TEST_DRIVER = 'sqlite'
& $php vendor/bin/phpunit --filter IntegrationReadTest
& $php vendor/bin/phpunit
& $php tests/workspace-migrations.php
& $php artisan route:list --path=api/v1 -v
& $php artisan route:list --path=integraciones
& $php artisan schedule:list
node --check public/js/marketing.js
node tests/integration-workflow.cjs
node tests/public-assets.cjs
```

Para el navegador, en una terminal nueva ejecutar `& C:/xampp/php/php.exe tests/serve-browser-tests.php` con el puerto 18080 libre. Esperar al servidor de prueba en `127.0.0.1`. En otra terminal ejecutar `node tests/browser-integrations.cjs`. Usa `playwright-core` y Chrome local, configurable mediante `TEST_CHROME`. Detener el servidor con Ctrl+C al acabar. El servidor genera cuentas y SQLite de prueba bajo `tmp/`.

Para MySQL usar otra terminal y una instancia **local desechable** con cuatro esquemas vacíos exclusivos de prueba y una cuenta limitada a ellos. Los scripts recrean datos. Sustituir el puerto por el de esa instancia. Cerrar la terminal al terminar. Las instancias usadas en esta ejecución se detuvieron y retiraron.

```powershell
$php = 'C:/xampp/php/php.exe'
$testUser = Get-Credential -Message 'MySQL local desechable'
$env:TEST_DB_HOST = '127.0.0.1'
$env:TEST_DB_PORT = '34897'
$env:TEST_DB_USERNAME = $testUser.UserName
$env:TEST_DB_PASSWORD = $testUser.GetNetworkCredential().Password
$env:TEST_DB_DATABASE = 'n8n_cycle_test'
& $php tests/workspace-migrations.php --mysql
$env:TEST_DB_DATABASE = 'n8n_cache_test'
& $php tests/production-prepare.php
$env:TEST_DB_DATABASE = 'n8n_suite_test'
& $php tests/run-mysql.php
$env:APP_ENV = 'testing'
$env:APP_CONFIG_CACHE = "$PWD/tmp/n8n-test-unused-config.php"
$env:EXPECTED_TEST_DRIVER = 'mysql'
$env:DB_CONNECTION = 'mysql'
$env:DB_URL = ''
$env:DB_HOST = $env:TEST_DB_HOST
$env:DB_PORT = $env:TEST_DB_PORT
$env:DB_USERNAME = $env:TEST_DB_USERNAME
$env:DB_PASSWORD = $env:TEST_DB_PASSWORD
$env:DB_DATABASE = 'n8n_feature_test'
& $php vendor/bin/phpunit --filter IntegrationReadTest
```

### Comprobaciones futuras en Coolify

No ejecutadas. En un arranque futuro de la imagen con estos cambios, `docker/entrypoint.sh` llama a `app:production-prepare` antes de Apache. La preparación usa bloqueo, aplica las migraciones pendientes con `migrate --force` y prepara cachés. Subir código por sí solo no ejecuta migraciones. Verificar en la terminal del contenedor una vez autorizado ese entorno.

```sh
cd /app
php artisan migrate:status
php artisan route:list --path=api/v1 -v
php artisan route:list --path=integraciones
php artisan schedule:list
```

Comprobar que el dominio canónico sirve HTTPS directamente, el proxy preserva `Authorization` y transmite el protocolo original. `public/.htaccess` reenvía la cabecera. `PublicUrlScheme` afecta a la generación de enlaces. La API exige que Laravel detecte realmente HTTPS fuera de local y pruebas. Limitar `TRUSTED_PROXIES` a las IP o redes del proxy efectivo. Evitar confiar en orígenes arbitrarios. Mantener depuración desactivada y revisar que los registros de infraestructura excluyan secretos y cuerpos.

## Archivos de la fase

| Área | Archivos nuevos o modificados |
|---|---|
| Registro y límites | `bootstrap/app.php`, `routes/api.php`, `routes/web.php`, `config/integrations.php` |
| Persistencia | `database/migrations/2027_01_06_000000_create_brand_integrations.php`, `app/Models/IntegrationIdentity.php`, `app/Models/IntegrationGrant.php` |
| Acceso y proyección | `app/Policies/BrandPolicy.php`, `app/Services/BrandAiContext.php`, `app/Services/BrandProjection.php`, `app/Services/IntegrationContext.php`, `app/Services/IntegrationAudit.php` |
| Controladores | `app/Http/Controllers/IntegrationController.php` y `app/Http/Controllers/IntegrationReadController.php` |
| Vistas en `resources/views/marketing/` | `layout.blade.php`, `control/policies.blade.php` y en `integrations/` los archivos `index.blade.php`, `show.blade.php`, `preview.blade.php`, `secret.blade.php` y `pages.blade.php` |
| Interfaz | `public/css/marketing.css`, `public/js/marketing.js` |
| Pruebas | `tests/Feature/IntegrationReadTest.php`, `tests/workspace-migrations.php`, `tests/browser-integrations.cjs`, `tests/integration-workflow.cjs` |
| Entrega | `docs/n8n/JS-INT-001-Verificar-contexto.json` y `docs/JAUSERVICE_INTEGRACION_N8N_FASE_02_2.md` |

## Siguiente paso comercial

Validar manualmente en Hostinger una sola marca piloto con revisión humana, vigencia corta y una prueba de revocación. Tras esa aceptación, definir una lectura comercial independiente con permisos explícitos y catálogo vigente como fuente de precios. Mantener la revisión del titular antes de cualquier comunicación. Quedan para fases posteriores las escrituras, cola de salidas, CRM, agentes, Meta, OpenAI, Qdrant y procesamiento multimedia.
