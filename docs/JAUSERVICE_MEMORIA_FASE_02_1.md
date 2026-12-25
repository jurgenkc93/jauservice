# JauService · Memoria empresarial multimarca · Fase 2.1

**Validación local del 25 de diciembre de 2026** · Rama `main` · Base de comparación `36cd3ce` · PHP 8.2.12

## Resultado y alcance

El panel se abre en **Marketing y Automatización → marca → Memoria**, en `GET /marketing/{brand}/control/memory`. La ruta usa la PK numérica de la interfaz existente. Cada ámbito de memoria usa UUID de marca, actor, finalidad `memory` y destino `local`. La simulación permite revisar las altas, modificaciones y bajas antes de confirmar. Conserva huellas y referencias. No ofrece búsqueda, vectores, inferencia ni respuestas comerciales.

Todo el trabajo se realizó en la copia local. No se modificaron la base de trabajo, las políticas de marcas reales, `.env`, dependencias, despliegue, redes ni servicios externos. No se activaron tareas de sistema. No se encontró un AGENTS.md aplicable. Git ya mostraba los tres informes retirados de la raíz y `context/` sin seguimiento. Se conservaron estos cambios.

### Contraste con el repositorio

- La auditoría `context/JAUSERVICIO_CONTEXTO_AUTOMATIZACION_MULTIMARCA.md` es anterior al módulo de marcas. La relación vigente es propietario → proyecto → marcas. La clave local del negocio no identifica la marca. Los permisos financieros no otorgan acceso a memoria.
- `context/JAUSERVICE_MARKETING_FASE_01.md` describe el editor y la ficha. La fase 1.1 ya incorporó restauración, papelera, versiones y derechos. Se reutilizan la política, las membresías, el almacenamiento privado y la navegación.
- `context/JAUSERVICE_MARKETING_FASE_01_1.md` dejaba pendiente la instalación de su ampliación. La SQLite de trabajo registra 29 migraciones. La consulta de solo lectura a `migrations` confirma los días 1, 2 y 3 de enero de 2027. La migración del día 3 incluye recuperación de instalaciones parciales, UUID y unicidad de revisión por marca en `brand_changes`. No se alteró ese historial.
- **Pendientes en SQLite de trabajo** · `2027_01_04_000000_link_jobs_to_quotes.php` y `2027_01_05_000000_create_brand_memory.php`. La primera ya estaba en código y es independiente de memoria. El verificador antiguo suponía que el día 3 era la última migración. Se corrigió la secuencia de reversión. Los dos motores desechables recibieron el historial completo. Se desconoce el estado de cualquier otra base.
- El encargo implementado es `context/JauService_Codex_Fase_2_1.md`. El panel avisa si aún falta instalar la tabla de ámbitos. El propietario deberá revisar respaldos y autorizar la instalación en el entorno que corresponda antes de usarlo con datos de trabajo.

## Archivos y modelo

| Archivo o directorio | Responsabilidad |
| --- | --- |
| `database/migrations/2027_01_05_000000_create_brand_memory.php` | Migración adicional y reversión de las tres tablas derivadas |
| `app/Models/BrandMember.php`, `app/Policies/BrandPolicy.php` | Capacidades optativas y validación independiente del panel y las acciones |
| `app/Models/BrandAsset.php`, `app/Services/BrandAiContext.php` | Verificación estricta local optativa. Los consumidores anteriores conservan el comportamiento predeterminado |
| `app/Services/Memory/Inventory.php`, `MemoryPlan.php` | Proyección vigente y diferencias por fuente |
| `app/Services/Memory/MemoryIndex.php`, `SimulatedIndex.php`, `app/Providers/AppServiceProvider.php` | Contrato, adaptación transaccional y registro en Laravel |
| `app/Services/Memory/BrandMemory.php` | Lectura verificada, confirmación, bloqueo, conciliación, reconstrucción y auditoría |
| `app/Http/Controllers/BrandControlController.php`, `routes/web.php`, `resources/views/marketing/control/memory.blade.php` | Panel privado, 12 fuentes por página y acciones protegidas. Reutiliza el menú de paneles y marketing.js |
| `app/Console/Commands/BrandMemoryCommand.php`, `routes/console.php` | Operaciones por lotes y tareas programadas |
| `tests/Feature/BrandMemoryTest.php`, `tests/browser-marketing.cjs`, `tests/workspace-migrations.php` | Aceptación, navegador y ciclo de esquema |
| `docs/JAUSERVICE_MEMORIA_FASE_02_1.md` | Informe y operación local |

| Tabla | Contenido |
| --- | --- |
| `brand_memory_scopes` | Clave única por UUID de marca, ID de usuario, finalidad y destino. FK a marca y cuenta. Revisión procesada, versión creativa, esquema, huella del contexto, estado, última conciliación y fecha de error |
| `brand_memory_sources` | Una clave por ámbito y fuente. Huella, confirmación humana y fecha de retirada. Al retirar se elimina la huella y se anula la confirmación. Se conserva la referencia para explicar bajas y evitar duplicados |
| `brand_memory_runs` | Ámbito que identifica al actor, operación, origen manual o programado, revisión, fecha, resultado y conteos. Los fallos se registran como `failed`, sin texto de excepciones, notas ni rutas |

La reversión elimina solo las tablas de esta fase, incluidos su historial y sus confirmaciones. Para recuperar decisiones reales se necesitaría un respaldo. Una reconstrucción recalcula los datos vigentes, sin recrear decisiones humanas perdidas.

## Autorización, fuentes y vigencias

- El titular activo mantiene los permisos de su propia marca. Los colaboradores empiezan sin `memory` ni `syncMemory`. Solo el titular puede otorgarlos. `memory` abre el resumen. Para ver el detalle y operar se exigen también `contexts`, `syncMemory`, marca sin archivar, cuentas activas y políticas `local` y `semantic` habilitadas. Un administrador ajeno tampoco recibe acceso. Los borradores admiten simulación conforme a 1.1.
- La vista previa llama a `BrandAiContext::forUser($user, $brand, 'memory', 'local', strictLocal: true)`, que reutiliza `BrandContext`. Se calcula la huella SHA-256 de cada fuente normalizando claves y conservando el orden de las listas. Se separan la revisión técnica, el número de versión de identidad y el esquema de proyección `1/1.1`. Un cambio en permisos puede incrementar la revisión sin modificar el contenido.
- Las secciones sin UUID usan claves fijas por ámbito. `identity` cubre nombre, nombre corto, eslogan, idioma, país y región. `visual`, `voice` y `guidelines` representan las secciones no vacías. Se excluyen mensajes comerciales, instrucciones libres de agentes, audiencias y ampliaciones comerciales de la ficha. La huella global proviene del contexto autorizado original. Las diferencias por fuente deciden las escrituras.
- `preference:<uuid>` exige estado aprobado, aprobador, fecha de decisión y vigencia. `asset:<uuid>` representa únicamente metadatos permitidos. Debe pertenecer a la identidad, tener permiso local y huella válida, estar fuera de papelera, sin restricción estructurada y con derechos vigentes. La fecha mostrada es el último día inclusivo en la zona de la marca. El siguiente día la fuente queda fuera. El respaldo horario es America/Mexico_City.
- Los originales permanecen en su disco privado. La verificación lee el flujo para comprobar integridad, sin extraer texto de manuales ni copiar archivos. No se consultan finanzas, contratos de clientes, conversaciones, cotizaciones, secretos ni precios. Las notas internas no se proyectan. El catálogo sigue siendo la referencia de precios. El texto libre y los términos de una licencia requieren revisión humana antes de cualquier procesamiento futuro. Esta fase no guarda el contenido de esos campos.
- Los POST a `/marketing/{brand}/memoria/sync` y `/marketing/{brand}/memoria/rebuild` requieren sesión, CSRF, permiso, UUID coincidente, revisión, confirmación explícita y huella de vista previa vinculada al actor y al inventario. El servidor fija actor, finalidad y destino. Una vista obsoleta devuelve 409. Una confirmación manual abarca todas las páginas y crea el ámbito. Ningún comando inscribe actores.
- Si la política exige aprobación humana, solo se pueden conservar automáticamente las huellas confirmadas que sigan vigentes. Las nuevas esperan confirmación. Una reemplazada deja de usarse de inmediato y el proceso puede retirar su versión obsoleta. Las preferencias siempre necesitan su propia aprobación. Una política sin aprobación humana permite incorporar diferencias automáticamente en ámbitos iniciados por el usuario.

## Sincronización y recuperación

1. `sync` selecciona ámbitos con errores recuperables o una revisión posterior en `brand_changes`. Conserva todos los eventos. `reconcile` revisa todos los ámbitos inscritos, incluso sin eventos. Detecta expiraciones, nuevas vigencias, archivos ausentes, pérdida de acceso y bajas de cuenta. `rebuild` exige un único UUID y actor y reconstruye las entradas activas del ámbito.
2. La revisión del ámbito es el punto de control de la última evaluación correcta. `ready` indica evaluación completa, `pending` indica confirmaciones pendientes e `inactive` corresponde a un ámbito desactivado o todavía sin primera ejecución válida. Una desactivación retira los derivados y exige nueva confirmación en el panel para reanudar. El proceso trabaja con el actor original y puede retirar datos incluso tras su baja.
3. El servicio bloquea primero la marca y protege proyecto, cuentas y ámbito dentro de la transacción. Usa diferencias por referencia para evitar reescribir fuentes intactas. Tras aplicar el índice vuelve a verificar identidad, permisos, revisión, huellas y vigencia antes de actualizar el punto de control. Una edición posterior al bloqueo genera otra revisión pendiente. SQLite serializa escrituras de forma diferente a InnoDB. Hay pruebas de resultado obsoleto y reintento, sin ensayo de carga paralela.
4. El uso simulado se consulta mediante `BrandMemory::preview` y su lista `usable`. Se contrasta cada huella con la fuente vigente y las autorizaciones actuales. Una retirada pendiente de limpieza ya impide usar esa fuente. Un fallo de verificación bloquea el uso. La vista previa y `--dry-run` no crean auditorías ni cambian el índice.
5. Una ausencia comprobable o una huella distinta retira la entrada. Un error de lectura, un directorio padre inaccesible o un disco no local dejan la comprobación pendiente. Se revierte la escritura parcial mediante un punto de restauración transaccional. Se conserva la revisión procesada y se registra el fallo. Si la base impide registrar la transacción, queda un aviso técnico saneado en el registro de Laravel cuando esté disponible.
6. Para recuperar, revisar el disco, permisos, integridad y conexión, previsualizar con `reconcile --dry-run` y repetir la conciliación. Un primer intento fallido debe repetirse desde el panel. Si persiste una divergencia, reconstruir el ámbito y volver a consultar. No editar el historial de marca ni reactivar permisos para sortear un bloqueo.

## Resultados observados

| Verificación | Resultado |
| --- | --- |
| SQLite en memoria, BrandMemoryTest | 9 de 9 pruebas, 172 comprobaciones |
| MySQL 8.4.13 desechable, BrandMemoryTest | 9 de 9 pruebas, 172 comprobaciones |
| SQLite, suite completa | 175 de 175 pruebas, 3 865 comprobaciones |
| MySQL 8.4.13, suite completa | 174 de 175 pruebas, 3 857 comprobaciones ejecutadas y un fallo previo en cotizaciones |
| Ciclo de migraciones en ambos motores | Correcto. Instalación, actualización con datos anteriores, repetición, reversión y reaplicación |
| Chrome local con SQLite y almacenamiento aislados | Correcto a 360 y 1280 px. Panel bloqueado, activación ficticia, confirmación, sincronización, reconstrucción, cero diferencias y regresión del editor |
| Comprobaciones adicionales | Dos entradas de scheduler y ruta POST registradas. Pint en el módulo, sintaxis del script de navegador, 79 referencias locales y revisión de espacios de Git correctas |

La suite de MySQL falla en `tests/Feature/ClientJobTest.php:162`, prueba `test_quote_is_frozen_private_by_default_and_only_public_by_revocable_link`. Al cambiar el estado del trabajo sin cambiar la cotización se obtiene `revoked=true` en lugar de `false`. Se reprodujo por separado sobre una copia de `36cd3ce` sin la fase 2.1, con MySQL limpio, una prueba y 26 comprobaciones hasta el mismo fallo. Conviene revisar el orden de claves JSON en la comparación estricta del documento. Esa hipótesis no está confirmada. No se cambió el módulo de cotizaciones ni se deshabilitó su prueba.

Las pruebas de memoria usan Limonada Aurora y Taller Boreal con propietario y colaborador. Cubren el aislamiento de marcas y actores, permisos financieros, manipulación de parámetros, confirmaciones obsoletas, huellas, idempotencia, paginación, privacidad, licencias, preferencias, integridad, papelera, permisos revocados, baja lógica, recuperación, simulación de revisión concurrente y reconstrucción. No hubo omisiones de las suites pedidas. Se comprobó el registro del scheduler y se invocaron sus comandos, sin esperar disparos de un servicio permanente.

## Repetición local en PowerShell

Ejecutar desde la raíz en terminales nuevas. PHP y dependencias ya están instalados en esta copia. Las pruebas de características usan la protección de `tests/TestCase.php`. No ejecutar los verificadores sobre esquemas de trabajo.

```powershell
Set-Location C:\xampp\htdocs\jauservice
$php = 'C:/xampp/php/php.exe'
& $php vendor/bin/phpunit --filter BrandMemoryTest
& $php vendor/bin/phpunit
& $php tests/workspace-migrations.php
node --check tests/browser-marketing.cjs
node tests/public-assets.cjs
& $php vendor/bin/pint --test app/Services/Memory app/Console/Commands/BrandMemoryCommand.php app/Http/Controllers/BrandControlController.php app/Models/BrandAsset.php app/Models/BrandMember.php app/Policies/BrandPolicy.php app/Services/BrandAiContext.php database/migrations/2027_01_05_000000_create_brand_memory.php tests/Feature/BrandMemoryTest.php
```

### MySQL local desechable

La validación usó el binario local MySQL 8.4.13, enlazado a 127.0.0.1 en el puerto 34897. Las instancias de validación ya se detuvieron y se retiraron sus datos temporales. Para repetir, preparar una instancia local desechable y tres esquemas vacíos exclusivos con los nombres indicados. El usuario de pruebas necesita permisos de DDL y creación de disparadores en ellos. Los ejecutores pueden reconstruir el esquema. Usar una ventana de PowerShell exclusiva y cerrarla al terminar. Este bloque no crea instancias ni escribe en .env.

```powershell
Set-Location C:\xampp\htdocs\jauservice
$php = 'C:/xampp/php/php.exe'
$env:TEST_DB_HOST = '127.0.0.1'
$env:TEST_DB_PORT = '34897'
$credential = Get-Credential -Message 'Cuenta MySQL exclusiva de la instancia desechable'
$env:TEST_DB_USERNAME = $credential.UserName
$env:TEST_DB_PASSWORD = $credential.GetNetworkCredential().Password
$env:TEST_DB_DATABASE = 'memory_cycle_test'
& $php tests/workspace-migrations.php --mysql
if ($LASTEXITCODE) { throw 'Revisar ciclo de migración' }
$env:TEST_DB_DATABASE = 'memory_suite_test'
& $php tests/run-mysql.php
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'mysql'
$env:EXPECTED_TEST_DRIVER = 'mysql'
$env:DB_DATABASE = 'memory_feature_test'
$env:DB_HOST = $env:TEST_DB_HOST
$env:DB_PORT = $env:TEST_DB_PORT
$env:DB_USERNAME = $env:TEST_DB_USERNAME
$env:DB_PASSWORD = $env:TEST_DB_PASSWORD
& $php vendor/bin/phpunit --filter BrandMemoryTest
```

### Navegador y recorrido manual

En una primera terminal local, iniciar el servidor aislado. El proceso crea una SQLite y un disco privado nuevos bajo `tmp/browser-test-*`. Mantenerlo abierto solo durante la prueba.

```powershell
Set-Location C:\xampp\htdocs\jauservice
& C:/xampp/php/php.exe tests/serve-browser-tests.php
```

En una segunda terminal de la raíz, ejecutar el recorrido automatizado con Chrome y Playwright instalados. Usa las cuentas ficticias del servidor de pruebas. La prueba termina archivando su marca.

```powershell
node tests/browser-marketing.cjs
```

Para una revisión manual, usar exclusivamente [el servidor aislado](http://127.0.0.1:18080/marketing). La cuenta temporal figura en `tmp/browser-test-accounts.json` y el acceso de prueba está definido en `tests/serve-browser-tests.php`.

1. Crear un negocio ficticio y dos marcas de nombres distintos. Entrar en Memoria. Debe mostrar procesamiento bloqueado, sin lista ni formularios.
2. En la primera marca ficticia, habilitar únicamente procesamiento local e indexación semántica. Conservar aprobación humana. Crear una preferencia y aprobarla. Autorizar localmente un recurso ficticio con derechos. Deben aparecer identidad, preferencia y metadatos elegibles, sin textos privados.
3. Actualizar la vista previa dos veces. La revisión procesada sigue vacía. Confirmar y sincronizar. Deben quedar cero diferencias. Reconstruir y verificar el mismo conjunto. La segunda marca permanece intacta.
4. Modificar el tono y revisar el cambio. Con la política humana activa, la tarea de fondo no aprueba el tono. Confirmar en el panel. Retirar el recurso y comprobar la baja en la vista previa y su retirada tras conciliar.
5. Probar con un colaborador con solo `memory`. Puede abrir el resumen sin detalles. Añadir `contexts` y `syncMemory` para iniciar su propio ámbito. Retirar un permiso y comprobar el bloqueo inmediato. La siguiente conciliación debe retirar solo su proyección.

### Prueba del scheduler sin activar infraestructura

Usar una tercera terminal exclusiva en la raíz. Introducir la ruta SQLite exacta que imprimió el servidor aislado, sin el prefijo de su mensaje. El bloque exige una base temporal en la carpeta de pruebas. Seleccionar un ámbito ya confirmado en el panel ficticio. La consulta obtiene solo el UUID y el ID técnico del primer ámbito activo.

```powershell
Set-Location C:\xampp\htdocs\jauservice
$php = 'C:/xampp/php/php.exe'
$db = (Resolve-Path -LiteralPath (Read-Host 'Ruta de la SQLite temporal')).Path
$dir = Split-Path $db
if ((Split-Path $dir) -ne (Resolve-Path tmp).Path -or (Split-Path $dir -Leaf) -notlike 'browser-test-*' -or (Split-Path $db -Leaf) -ne 'database.sqlite') { throw 'Se requiere SQLite de pruebas' }
$env:APP_ENV = 'testing'
$env:APP_CONFIG_CACHE = Join-Path $dir 'unused-config.php'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = $db
$env:CACHE_STORE = 'array'
$env:SESSION_DRIVER = 'array'
$env:BRAND_STORAGE_DISK = 'brands'
$env:BRAND_STORAGE_PATH = Join-Path $dir 'brands'
& $php artisan schedule:list
& $php artisan memory:run sync --batch=50 --dry-run
& $php artisan memory:run reconcile --batch=50 --dry-run
$scope = @'
<?php
$db = new PDO('sqlite:'.getenv('DB_DATABASE'), null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]);
echo json_encode($db->query("SELECT brand_uuid, actor_id FROM brand_memory_scopes WHERE status <> 'inactive' ORDER BY id LIMIT 1")->fetch(PDO::FETCH_ASSOC));
'@ | & $php | ConvertFrom-Json
if (!$scope) { throw 'Confirmar un ámbito ficticio en el panel' }
$uuid = $scope.brand_uuid
$actor = $scope.actor_id
& $php artisan memory:run rebuild --brand=$uuid --actor=$actor --dry-run
& $php artisan memory:run sync --batch=50
& $php artisan memory:run reconcile --batch=50
& $php artisan memory:run rebuild --brand=$uuid --actor=$actor
```

Cerrar esa terminal al terminar y detener el servidor de pruebas con Ctrl+C. El lote acepta de 1 a 500 ámbitos y se recorre por ID. El código de salida 0 indica ejecución correcta, 1 indica error y 2 argumentos inválidos. Cero ámbitos significa que no había trabajo seleccionado.

## Operación futura y fase 2.2

Las entradas de Laravel proponen sincronización cada cinco minutos y conciliación cada hora, con exclusión de solapamientos de 60 y 120 minutos, respectivamente. Para operación continua se requiere que un único planificador invoque `php artisan schedule:run` cada minuto, caché persistente con bloqueos, acceso a la base y al almacenamiento privado, y supervisión de fallos. No se requiere un trabajador de cola en esta fase. La PC puede estar apagada solo si el futuro servidor dispone de los originales, Laravel, datos y planificador. No se comprobó Hostinger.

Riesgos operativos pendientes y próximos pasos para la fase 2.2

- Medir tiempos de lectura, memoria y contención por marca. La interfaz pagina los resultados tras construir el inventario completo. Se recalculan huellas de originales durante la verificación. Acordar retención de auditorías y referencias retiradas.
- Validar respaldo y restauración coordinados de base y originales, disponibilidad del volumen y tratamiento de fallos de almacenamiento remoto antes de permitir otros adaptadores.
- Definir una identidad técnica revocable e independiente de cuentas humanas. Laravel deberá autenticar al servicio, resolver concesiones expresas por UUID, finalidad, destino y operación, volver a autorizar lecturas y resultados, y auditar sin exponer secretos. Una concesión técnica no heredará el ámbito de un usuario ni sustituirá aprobaciones.
- Diseñar una cola transaccional de salidas, acuses idempotentes y borrado verificable antes de sustituir el índice local. Un proveedor remoto no participa en los puntos de restauración SQL. Medir consistencia, coste y latencia con datos ficticios.
- Preparar el caso comercial con el catálogo vigente como autoridad de precios y revisión humana de fuentes. No se implementaron API externa, agentes, CRM, automatización de respuestas, n8n, Ollama, Qdrant, embeddings, OpenAI ni Meta.
