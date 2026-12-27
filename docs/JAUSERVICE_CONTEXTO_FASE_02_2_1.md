# JauService · Fase 2.2.1 · Contexto autorizado para n8n

**Revisión local del 26 de diciembre de 2026** · Laravel 12 · PHP 8.2.12 · Rama `main` · Base `0930d2a`

## Resultado

El titular puede abrir **Marketing y Automatización → Integraciones → conexión → Accesos por marca → Vista previa** y consultar **Qué se comparte con n8n**. El resumen y los motivos de exclusión se muestran antes del JSON de la proyección. Los totales se calculan a partir de ese JSON. Una vista previa pendiente indica lo que se entregaría al aprobarla. Hasta entonces la API responde `409 approval_required`.

Se conservan `GET /api/v1/integrations/me` y `GET /api/v1/brands/{uuid}/context?purpose=memory`, esquema `1.0`, estructura y tipos de los bloques, vacíos `[]` y bloque visual opcional. Se conserva el [workflow JS-INT-001](n8n/JS-INT-001-Verificar-contexto.json) en ambas ubicaciones del repositorio. No hay que rotar credenciales, reimportar el flujo ni migrar datos.

## Punto de partida y causas verificadas

La copia estaba limpia y no había `AGENTS.md` en la raíz. Se contrastaron los informes de [memoria 2.1](JAUSERVICE_MEMORIA_FASE_02_1.md) e [integración 2.2](JAUSERVICE_INTEGRACION_N8N_FASE_02_2.md) con las políticas, perfiles, contextos, aprobación, controladores, vistas, workflow y pruebas. El código local ya separaba lectura visual y generación de imágenes.

Se reprodujo el filtro previo sobre una marca ficticia en SQLite en memoria, con permisos comercial y visual, sin consultar el piloto alojado. El contexto interno admitió siete preferencias aprobadas y vigentes. La integración conservó cuatro, tal como exige su contrato. En cambio, el patrón anterior descartó los tres campos de restricciones completos por coincidencias léxicas. La misma reproducción después de los cambios dio cuatro preferencias y tres claves de restricciones.

| Caso ficticio | Antes | Después |
|---|---|---|
| Cinco segmentos seguros con permiso comercial | Se admiten | Cinco públicos. Sin el permiso, cero. |
| Siete preferencias vigentes y aprobadas, una por cada categoría ensayada | Cuatro exportables | Cuatro exportables. El panel explica la exclusión de estrategia, composición y visual. |
| `No inventar precios` y `Toda cotización requiere revisión humana` | Campos omitidos | Reglas completas |
| `Consultar el catálogo vigente antes de cotizar` | Admitida por sí sola | Se conserva también como elemento seguro de una lista |
| `Nunca solicitar contraseñas por chat` | Omitida por vocabulario | Regla completa |
| `oferta, precios, cotización` en palabras prohibidas | Campo omitido | Lista completa |
| Tres viñetas independientes, dos reglas publicables y un importe | Campo omitido | Dos reglas y estado parcial. La clave cuenta una vez. |
| Regla condicionada a una cantidad o posible credencial distribuida entre líneas | Campo omitido | Unidad omitida con revisión manual |

El ejemplo de cinco públicos y siete preferencias **es un escenario sintético**. Las siete propuestas del piloto real pueden tener otros estados, vigencias o categorías. No se deduce de este ensayo qué registros reales se compartirán.

## Proyección, diagnóstico y privacidad

- `IntegrationContext` aplica una sola transformación al generar la vista previa, confirmar y servir. Los campos se recorren en el orden declarado para obtener resultados estables también en MySQL. El origen y las preferencias guardadas permanecen intactos.
- `IntegrationText` devuelve un valor publicable o nulo y un motivo fijo. Las excepciones de vocabulario se limitan a reglas reconocidas completas y a términos en el campo de palabras prohibidas. Se admiten formatos tipados de edad, hexadecimal y pesos tipográficos. No se borran importes dentro de una oración ni se reconstruyen fragmentos descartados.
- La separación parcial se limita a campos aptos para listas. Se examinan viñetas, saltos de línea y punto y coma. Las comas solo se consideran en palabras prohibidas, preservando separadores numéricos. Se omite la unidad dudosa ante dependencias, excepciones, posibles credenciales o continuación de frases. Se filtran patrones de contacto, importes, tarifas, rutas, identificadores, secretos y notas privadas. El contenido se trata como datos.
- `IntegrationDiagnostics` se crea solo en la vista previa autorizada después de validar la concesión, la marca y el titular. Las secciones se condicionan a las capacidades del titular. Se agrupan etiquetas de campo o categoría y motivos fijos, sin copiar nombres de registros, fragmentos excluidos, notas ni secretos. Las preferencias se consultan en conjunto, sin consultas por fila. El modo de diagnóstico puede evaluar estados no aprobados para explicar su exclusión. La API mantiene la selección de aprobados.
- Identidad, voz y reglas visuales cuentan campos. Restricciones cuenta las claves `avoid`, `forbidden_words` y `commercial_restrictions`, con máximo de tres. Públicos, preferencias, colores y tipografías cuentan registros. Cada unidad evaluada se clasifica como incluida completa, parcial u omitida. El total compartido suma completas y parciales. Las listas dentro de una clave no multiplican el conteo. Una preferencia de categoría `restrictions` solo incrementa preferencias.
- Un bloque que la política excluye puede aparecer como **sin evaluar por configuración**. No se infiere la cantidad de datos de origen de una sección no autorizada. Se diferencian campos vacíos, propuestas, rechazos, preferencias archivadas, futuras o vencidas, categorías no admitidas y texto protegido. Los enlaces llevan a la sección de origen para revisión manual.
- `source_hash` sigue siendo el SHA-256 del JSON canónico de la proyección antes de agregar la propia huella. Incluye la revisión y la versión de identidad. El diagnóstico queda fuera. Si cambia la entrada canónica y se requiere revisión humana, la aprobación anterior deja de habilitar la lectura. Si solo cambia el diagnóstico y la entrada canónica es idéntica se conserva la aprobación. Una edición normal de la ficha puede incrementar la revisión, incluso si el texto publicable no cambia.

## Matriz de permisos

| Caso | Resultado |
|---|---|
| Titular activo, identidad propia y concesión válida para marca activa propia | Puede revisar desde el panel con sesión. Los cambios conservan CSRF y la comprobación de la vista previa firmada. |
| Titular ajeno o concesión inválida | Sin diagnóstico ni metadatos de la marca. Se mantiene el rechazo o la vista de acceso no disponible según la ruta. |
| Bearer vigente y concesión compatible | Se exigen `memory`, `context.read`, destino `external` y políticas `external` y `semantic`. La API solo envía la proyección permitida. |
| Marca ajena o sin concesión, concesión revocada o vencida | 404 uniforme. Una credencial inválida, vencida o revocada produce 401. |
| Marca concedida inactiva o política obligatoria retirada | 403 sin proyección. Continúan los demás códigos y límites de 2.2. |
| Revisión humana activa | 409 hasta aprobar la proyección vigente por servicio. Con revisión desactivada, los cambios de filtro pueden verse en la siguiente lectura autorizada. |
| Preferencias | Solo `communication`, `writing`, `social`, `general` y `restrictions`, con aprobación propia, aprobador, fecha de decisión, vigencia según la marca y nombre y descripción publicables. |
| Comercial | Añade únicamente los campos empresariales admitidos y públicos. Sin él se devuelve `audiences: []`. No autoriza precios ni operaciones. |
| Visual | Habilita únicamente el bloque visual permitido. No añade categorías a las preferencias de n8n ni autoriza originales o generación de imágenes. |

## Validación local

Se usaron marcas ficticias y bases desechables. SQLite funcionó en memoria para PHPUnit y en un directorio temporal para el navegador. MySQL 8.4.13 se ejecutó en dos instancias temporales independientes, una antes y una después, limitadas a `127.0.0.1`. Se validó `@@datadir` contra cada directorio recién creado y se separaron los esquemas de la suite y de las pruebas dirigidas. Se detuvieron ambas instancias y se retiraron sus directorios.

| Comprobación | Resultado |
|---|---|
| Base SQLite en `0930d2a` | 188 de 188 pruebas, 4 460 comprobaciones |
| Base MySQL en `0930d2a` | 186 de 188, 4 433 comprobaciones. Dos fallos previos. Prueba dirigida de integración previa, 9 de 10. |
| SQLite final, `IntegrationReadTest` e `IntegrationTextTest` | 80 de 80, 778 comprobaciones |
| MySQL final, mismas pruebas dirigidas | 80 de 80, 778 comprobaciones |
| SQLite final, suite completa | 258 de 258, 4 711 comprobaciones |
| MySQL final, suite completa | 257 de 258, 4 703 comprobaciones y un fallo previo en cotizaciones |
| Panel en Chrome con Playwright | Correcto a 360 y 1280 px. Dos titulares y servicios, CSRF, bloqueo por política, apertura de detalles, ausencia del valor protegido en HTML, aprobación, JSON exacto, aislamiento y revocación. |
| Workflow y respuestas simuladas | Seis nodos, conexiones, credencial de referencia, origen fijo, privacidad, casos negativos y conteos 5/4/3 correctos. El código del nodo final también procesó la respuesta HTTP local y coincidió con los tres totales del panel. |
| Comprobaciones estáticas | Pint en PHP modificado, sintaxis de los dos scripts de prueba y `git diff --check` correctos |

Las pruebas comprobaron que el contenido omitido de los ejemplos no figura en la respuesta, HTML, diagnóstico, eventos de integración ni mensajes y contexto de log capturados durante el recorrido. También verificaron que los originales permanecen íntegros, que no hay diagnóstico con titular ajeno o credencial revocada y que una aprobación con el hash anterior al cambio de filtro recibe 409. Se conservan las pruebas de acceso entre marcas, política retirada, caducidad y separación de identidades.

**Dos diferencias de MySQL comprobadas por separado**

1. En la versión inicial, `IntegrationReadTest::test_visual_context_is_filtered_approved_and_revocable_without_image_generation` fallaba porque MySQL devolvía las claves de color ordenadas de forma diferente. Se estabilizó el orden de proyección sin tocar la aserción ni modificar la canonicalización. El caso pasa en ambos motores.
2. Persiste `tests/Feature/ClientJobTest.php:162`, `test_quote_is_frozen_private_by_default_and_only_public_by_revocable_link`. Al cambiar el estado del trabajo se obtiene `revoked=true` donde se esperaba `false`. Se observó antes y después, como en el informe 2.2. Se requiere investigar por separado el módulo de cotizaciones. No se tocaron sus pruebas ni su código.

### Repetición desde la raíz en PowerShell

```powershell
$php = 'C:/xampp/php/php.exe'
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
$env:DB_URL = ''
$env:EXPECTED_TEST_DRIVER = 'sqlite'
& $php vendor/bin/phpunit --filter 'IntegrationReadTest|IntegrationTextTest'
& $php vendor/bin/phpunit
node tests/integration-workflow.cjs
```

Para el panel ejecutar `& C:/xampp/php/php.exe tests/serve-browser-tests.php` en otra terminal con el puerto 18080 libre y, una vez iniciado, `node tests/browser-integrations.cjs` en una segunda terminal. Detener después el servidor temporal. Usar únicamente el servidor aislado en loopback.

Para MySQL seguir la preparación local del informe 2.2 con esquemas vacíos y exclusivos de prueba. La suite utiliza `tests/run-mysql.php` con `TEST_DB_DATABASE=context221_suite_test` y la prueba dirigida usa el mismo filtro de PHPUnit anterior con `DB_DATABASE=context221_feature_test`, `APP_ENV=testing`, `DB_CONNECTION=mysql`, `EXPECTED_TEST_DRIVER=mysql` y `DB_URL` vacía. Verificar primero que ambas conexiones apuntan a la instancia temporal y que se ha aislado su almacenamiento. Nunca usar las bases de trabajo.

## Archivos de la fase

| Área | Archivos |
|---|---|
| Filtro y proyección | `app/Services/IntegrationText.php`, `app/Services/IntegrationContext.php`, `app/Services/BrandProjection.php` |
| Diagnóstico para el titular | `app/Services/IntegrationDiagnostics.php`, `app/Http/Controllers/IntegrationController.php` |
| Interfaz | `resources/views/marketing/integrations/preview.blade.php`, `resources/views/marketing/integrations/diagnostics.blade.php`, `public/css/marketing.css` |
| Pruebas | `tests/Unit/IntegrationTextTest.php`, `tests/Feature/IntegrationReadTest.php`, `tests/browser-integrations.cjs` y `tests/integration-workflow.cjs` |
| Informe | `docs/JAUSERVICE_CONTEXTO_FASE_02_2_1.md` |

## Límites y operación futura

El filtrado usa reglas locales. Puede omitir frases legítimas, números de modelo, abreviaturas y nombres que parezcan contactos. Tampoco identifica con certeza toda información personal, secretos sin marcar o cantidades escritas de formas inusuales. El titular debe comprobar la proyección completa y revisar los textos ambiguos desde la ficha original. El diagnóstico evita citar fragmentos descartados. La revisión humana sigue siendo especialmente importante para texto libre. No se hace una corrección automática de la marca.

**Despliegue futuro, sin ejecutar en esta fase**

1. Revisar el cambio de código y los resultados, incluido el fallo independiente de cotizaciones. Conservar la versión anterior para poder revertir. Confirmar el estado de revisión humana de las conexiones que se vayan a validar.
2. Publicar mediante el proceso habitual del proyecto cuando esté autorizado. No hay migración nueva. El filtro y los resúmenes funcionan en memoria con los datos ya existentes. No requieren cambios en `.env`, scheduler, autorización, claves ni configuración de Hostinger.
3. Usar la lista de comprobación siguiente. Si se necesita detener las lecturas, el titular puede revocar la concesión desde el panel.

**Reversión futura.** Restaurar la versión anterior conocida de la aplicación, incluidas sus vistas y CSS, mediante el procedimiento habitual. No revertir tablas ni restaurar tokens. Comprobar de nuevo el JSON y las aprobaciones, ya que una huella distinta volverá a requerir revisión si la política lo exige. Una reversión recupera el filtro previo, incluidas sus limitaciones.

### Comprobación del titular tras un despliegue autorizado

- [ ] Abrir la vista previa para la misma identidad y UUID de marca del piloto. Revisar omisiones, listas parciales y el JSON completo.
- [ ] Aprobar únicamente si se solicita y se acepta el contenido. Ante 409 actualizar la vista y verificar los cambios.
- [ ] Ejecutar manualmente el JS-INT-001 existente. Evitar fijar o guardar datos intermedios.
- [ ] Comparar el mismo UUID y revisión. `publicos` debe coincidir con la longitud de `audiences`, `preferencias` con la de `preferences` y `restricciones` con las claves de `restrictions`. Los valores 5/4/3 solo corresponden a los datos ficticios del ensayo.

No se ejecutó el motor real de n8n ni se contactó a Hostinger, Coolify o producción. No hubo despliegues, push, cambios en credenciales, aprobaciones reales, scheduler, bases de trabajo ni servicios externos.
