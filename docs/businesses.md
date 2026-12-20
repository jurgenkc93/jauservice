# Negocios guardados con Laravel

Con sesión iniciada, negocios, productos, ventas, movimientos y cortes se guardan en la conexión activa: SQLite local o MySQL de producción. El propietario puede invitar colaboradores por negocio o trabajo; cada colaborador solo consulta los proyectos asignados. Invitar a alguien al árbol familiar no le da acceso a los negocios, y la colaboración de negocios tampoco da acceso a la familia.

## Colaboradores por negocio o trabajo

En **Colaboradores**, selecciona el proyecto y pulsa **Invitar colaborador**. También puedes hacerlo desde **Ver negocio / trabajo**, donde se muestra la lista completa de personas con acceso y sus roles de consulta. Busca una cuenta por correo y utiliza **Dar acceso**: queda incorporada inmediatamente, sin aceptación ni envío de correo. Los roles se administran exclusivamente desde Usuarios con los permisos existentes de Administrador y Superadmin.

Compartir un proyecto permite consultar sus productos, ventas, tickets, movimientos, cortes e imágenes y participar en sus tareas y comentarios. Las finanzas las modifica el propietario. **Quitar acceso** afecta únicamente al proyecto elegido. El servidor filtra los listados, detalles, archivos y tareas, incluso cuando un mismo propietario tiene otros proyectos privados. Consulta [tareas y permisos por proyecto](task-board.md).

## Operaciones y consistencia

- Crear y editar negocios; crear y editar productos y precios.
- Registrar ingresos y gastos. Una entrada marcada como venta guarda la venta y su único movimiento de ingreso en una transacción. Se usan importes enteros en centavos para validar y guardar las cantidades monetarias.
- Ajustar el precio de un producto para una venta específica sin modificar su catálogo. Cada ticket conserva el nombre del negocio, nombres de productos y precios de esa venta. Editar el catálogo o el nombre actual del negocio no altera los tickets históricos.
- Al guardar cualquier entrada, salida o venta, se abre el ticket en una vista aparte. **Desglosar productos de una venta** permite incluir las partidas de una entrada. El comprobante conserva el folio, fecha, negocio, concepto, categoría, método de pago e importe en MXN. Las notas quedan fuera del ticket.
- **Ver ticket** permite reabrirlo desde la vista general, el historial o el negocio. Se puede imprimir y descargar en PDF con jsPDF local. Consultar y descargar no duplica movimientos. Los movimientos anteriores sin venta toman el nombre del proyecto al migrar. Las ventas mantienen su nombre histórico y los precios de cada producto.
- Generar cortes abiertos con movimientos y totales del período, cerrarlos con efectivo contado y marcarlos como revisados. Laravel verifica los movimientos incluidos y calcula ingresos, gastos y efectivo esperado; rechaza totales manipulados, períodos superpuestos y transiciones inválidas. Un período queda bloqueado desde que se crea su corte, aun abierto. Los ajustes se registran fuera de ese período.

Los movimientos, ventas y totales/períodos de cortes ya guardados no se eliminan ni se sobrescriben. El efectivo contado no cambia una vez cerrado el corte. No se añadió control de inventario. Las ediciones del catálogo y de los datos del negocio sí están disponibles.

El servidor conserva una revisión por cuenta. Un guardado de una pestaña antigua recibe 409 y no sobrescribe cambios de otra sesión. Usa **Actualizar negocios** en la lista antes de reintentar. Los botones esperan la confirmación del servidor antes de mostrar éxito. Una operación identificada puede reintentarse con la misma petición sin duplicar la venta; reutilizar ese identificador con otros datos se rechaza. Cada guardado es atómico.

## Esquema

La migración `2026_12_12_020000_create_business_workspace` añade:

| Tabla | Contenido |
| --- | --- |
| `business_ledgers` | Revisión por cuenta y última operación para reintentos |
| `business_projects` | Propietario e identificador del negocio usado por la interfaz |
| `business_products` | Negocio, producto y precio en centavos |
| `business_sales` | Negocio, fecha, total y copia histórica de los productos vendidos |
| `business_movements` | Negocio, fecha, tipo, importe en centavos y vínculo único a la venta |
| `business_closings` | Período, estado, fondo, efectivo esperado y copia de movimientos/totales |
| `business_imports` | Correspondencias de identificadores para importaciones repetibles |

Las claves foráneas y restricciones únicas complementan la validación de Laravel. Las columnas `content` conservan el formato de la interfaz y los datos históricos. `BusinessProject` reutiliza Eloquent y `BusinessWorkspace` coordina transacciones, validaciones e importaciones usando la conexión predeterminada. Las consultas se limitan siempre al usuario autenticado.

Los datos se cargan desde Laravel al iniciar sesión o recargar. Los guardados usan `PUT /api/business-workspace`. Las lecturas usan `GET /api/business-workspace`, las ventas se consultan en `GET /api/business-sales/{id}` y cada comprobante en `GET /movimientos/{id}/ticket`. Se exige sesión y permiso de consulta del proyecto.

## Conservar e importar los datos del navegador

Antes de sustituir la caché financiera por la respuesta del servidor se guarda su copia en `jauservice-finance-legacy-{usuario}`. También se reconoce la copia anterior `jauservice-user-{usuario}-legacy` y el origen público `raices-demo-v1`. Si ya existe una copia preservada no se sobrescribe. No se importa nada automáticamente.

En **Negocios y trabajos → Importar negocios de este navegador**, elige el origen correcto y confirma el formulario. El origen público contiene datos ficticios. Se procesan las colecciones reales `businesses`, `products`, `movements`, `sales` y `closings`, incluidos los identificadores numéricos o UUID anteriores, referencias de venta/ingreso, líneas de ticket y movimientos de cada corte.

Cada negocio se importa como una unidad: si su venta, ingreso o corte es inconsistente, no se copia parcialmente el dinero de ese negocio y el resumen lo muestra pendiente. Los demás negocios válidos sí pueden importarse. Se remapean los identificadores para evitar colisiones con los negocios existentes. Los nombres/precios históricos, folios y estados de los cortes se conservan. Los registros sin negocio de origen también se reportan como pendientes. Identificadores de origen duplicados impiden comenzar la importación para evitar mezclar negocios distintos.

El resumen muestra nuevos, omitidos y pendientes por colección. Repetir desde el mismo origen y la misma cuenta conserva la cantidad de registros ya importados y sus ediciones del servidor. Los originales siguen en el navegador; no se borran ni cambian. La clave `jauservice-business-import-source-*` identifica el origen: consérvala para reintentar. No se buscan coincidencias por nombre entre copias/orígenes diferentes; evita importar dos copias del mismo conjunto como si fueran orígenes distintos.

La importación permite agregar registros nuevos de ese origen, pero no sincroniza modificaciones de registros ya importados. Un nuevo movimiento dentro de un corte ya importado queda pendiente porque el corte permanece protegido. Hay que revisar esos casos, sin alterar el cierre histórico.

El navegador separa los datos por dominio y puerto. La web de producción no puede leer automáticamente lo guardado en `127.0.0.1`; importar localmente no transporta datos a MySQL de producción. Ese traslado entre servidores continúa siendo una operación separada y explícita.

## Instalación y pruebas

Se mantienen los pasos de [Coolify](coolify.md). `php artisan migrate --force` crea también este esquema en MySQL. Los seeders de parentescos y servicios públicos dejan intactos los datos de negocios. Antes de migrar el SQLite existente, ejecuta `php artisan app:database-check --backup` y verifica que termine correctamente. No se requiere otro volumen para tickets, porque se conservan sus datos en la base y los PDF se generan al solicitarlos.

La suite PHP incluye `BusinessPersistenceTest`: persistencia entre sesiones, privacidad incluso para colaboradores del árbol, venta/ingreso atómicos, importes alterados, productos de otro negocio, revisiones e idempotencia, conservación de precios históricos, cortes y importaciones repetidas/parciales. Usa SQLite `:memory:` o el runner MySQL aislado `tests/run-mysql.php`.

`node tests/business-sales.cjs` verifica los cálculos y tickets con datos de prueba explícitos. Con el servidor aislado `php tests/serve-browser-tests.php` (o `--mysql` y las variables `TEST_DB_*`), ejecuta `node tests/browser-business-persistence.cjs`: prueba las operaciones reales, la importación, la imagen y el cierre de Chrome seguido de acceso con la misma cuenta desde Edge. No apunta al servidor local normal ni a producción.

## Espacio privado e imagen del negocio

La vista general de administradores muestra ingresos, egresos y balance del mes actual. **Registrar movimiento** abre el mismo formulario de ingresos/gastos sin abandonar la página y guarda por la API financiera existente. Los totales se actualizan después del guardado. Si no existe un negocio, el botón queda deshabilitado y se ofrece crear uno. `tests/browser-dashboard.cjs` comprueba el guardado y la persistencia de ambos tipos desde esa pantalla.

Las páginas de familia, negocios, movimientos y vista general requieren sesión. Los detalles devuelven 404 cuando la persona no pertenece al árbol activo o el negocio no pertenece a la cuenta. La pantalla de acceso y los enlaces de invitación siguen disponibles para iniciar sesión. Las páginas privadas y las imágenes se entregan sin caché. La interfaz inicia con los registros del servidor, sin insertar personas, proyectos ni importes ficticios. Los ejemplos de genealogía se conservan solamente como fixtures de pruebas. Las copias antiguas del navegador se conservan para importación explícita; los registros ya importados no se borran automáticamente.

Después de guardar un negocio, utiliza **Subir imagen** o **Cambiar imagen** en su tarjeta o detalle. El canvas permite arrastrar el área visible con ratón/táctil, moverla con flechas (Mayús para pasos mayores), acercar y restablecer el encuadre. Se puede ajustar la imagen guardada o seleccionar otra. El recorte mantiene proporción 7:3, coincidente con su presentación, y se guarda como PNG de 1400 × 600; las guías del canvas no se incluyen en el archivo. El guardado requiere una imagen válida y bloquea envíos duplicados/cierre durante la petición.

Se admiten originales JPG, PNG y WebP de hasta 5 MB y 4096 × 4096 píxeles. Solo se almacena el área recortada; para recuperar zonas descartadas hay que seleccionar de nuevo el original. Los archivos inválidos no reemplazan la imagen existente. El servidor conserva sus validaciones, nombre generado y metadatos en `business_projects`; la ruta privada nunca se acepta desde el navegador. Una actualización financiera no puede sustituir la imagen. Las revisiones impiden reemplazos desde pestañas desactualizadas.

`tests/canvas-cropper.cjs` comprueba límites y proporciones del recorte. `tests/browser-business-crop.cjs`, con el servidor aislado, comprueba los píxeles realmente guardados, arrastre/zoom/teclado, persistencia, rechazo de archivo inválido, reemplazo y adaptación móvil.

Los archivos están en `storage/app/private/businesses`, dentro del volumen persistente de Coolify `/app/storage/app/private`. No requieren `storage:link`. Los mismos endpoints autenticados comprueban propietario para subir y consultar. Reemplazar una imagen elimina la anterior después de confirmar la transacción. Se registra `business.image.updated` y los fallos de limpieza, sin nombres de archivos ni contenido.

La migración `2026_12_13_000000_add_business_images` agrega columnas opcionales y conserva los registros existentes. En producción la ejecuta el arranque ya configurado del contenedor; requiere desplegar esta versión. La configuración y APP_KEY de Coolify siguen siendo las existentes.
