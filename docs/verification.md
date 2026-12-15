# Verificación de integración

## Migraciones y adaptación de negocios, colaboradores y tareas

La revisión comprobó instalación nueva y actualización desde el esquema anterior con usuarios, proyectos, tareas madre/hija y comentarios, sin modificar sus registros. Se verificaron permisos por proyecto, repetición de migraciones sin duplicados ni restitución de accesos revocados, rollback con datos y reaplicación en SQLite y MySQL Community 8.4.13 aislados. Se corrigió la reversión de tareas: SQLite impedía eliminar la tabla mientras existían referencias autorrestrictivas de subtareas. El `down()` ahora desvincula esas relaciones antes de eliminar las tablas de la función. El `up()` y los datos locales existentes se conservan.

Pasaron **69 pruebas PHP y 1691 aserciones en cada motor**. `tests/workspace-migrations.php` conserva la comprobación completa del ciclo y su variante SQLite se agregó a CI. MySQL utilizó una instancia nueva limitada a `127.0.0.1:13326`, con bases vacías exclusivas de pruebas dentro de `tmp/mysql-test/responsive-review`; se mantuvo la conexión local SQLite del usuario.

La revisión responsiva usa 11 vistas a ocho anchos, de 320 a 1600 px, con textos largos y cuentas reales de una base desechable. Se ajustaron mínimos de ancho en tarjetas y rejillas Kanban, formularios y candidatos de invitación, nombres de colaboradores, disposición de cabeceras de negocios y botones en Movimientos. Las capturas y el informe medido están en `tmp/responsive-review/`. El recorrido funcional de persistencia, conflictos, colaboradores y revocación también pasó. La prueba táctil a 390 px confirmó cambio de columna y ajuste de duración guardados sin aperturas accidentales de detalle.

Comandos reproducibles y límites de las pruebas: [revisión de tareas y pantallas](task-board.md#revisión-de-migraciones-y-pantallas).

## Selección de imagen de negocio mediante canvas

La carga y el reemplazo del negocio ahora permiten elegir el área mediante canvas: arrastre con puntero, zoom, flechas de teclado y restablecimiento. Se carga también la imagen guardada para ajustar su área sin elegir otro archivo. El encuadre 7:3 coincide con el mostrado en tarjetas/detalle y se exporta a PNG de 1400 × 600 sin guías. Archivos inválidos bloquean el guardado y no sustituyen la imagen previa; cierre y envíos duplicados se bloquean durante la petición. Se limpian recursos y se ignoran cargas antiguas cuando se cambia de archivo o se cierra el diálogo.

Pasaron **63 pruebas PHP y 1378 aserciones en SQLite y MySQL 8.4.13 aislados**, la geometría del nuevo recortador, la prueba existente de foto familiar y las 41 referencias públicas. El recortador se incorporó a las comprobaciones JavaScript de CI. En navegador se verificaron píxeles seleccionados realmente guardados (sin guías), arrastre/zoom/teclado, reapertura de la imagen existente, recarga, rechazo de archivo inválido, reemplazo por una foto vertical, eliminación del archivo previo, acceso privado y disposición móvil. Ese recorrido pasó en ambos motores. Sobre MySQL pasó también el recorrido financiero completo con Chrome → cierre de sesión → Edge usando el nuevo formulario de imagen.

La foto principal familiar ya disponía de su propio canvas circular y se conservó. El logo del sitio y sus metadatos no se modificaron en esta tarea. No se aplicaron migraciones ni se tocaron `.env`, datos o imágenes de la base local. Los cambios permanecen en `main` local; falta publicar/desplegar esta versión en Coolify.

## Icono de pestaña y metadatos para compartir

El favicon y el icono de inicio usan el mismo PNG del menú lateral (`img/jauservice-logo.png`). El título ahora identifica JauService. Se agregó una parcial con descripción, Open Graph y tarjeta de X/Twitter: título, sitio, descripción, imagen pública con dimensiones reales/tipo/alternativa y URL de portada. Las URLs usan los generadores de Laravel y mantienen HTTPS en producción detrás de Coolify.

La vista previa es genérica; no copia nombres/correos de personas o usuarios, documentos privados, parámetros de consulta ni tokens de invitación. El canonical y `og:url` apuntan a la portada, las invitaciones usan `no-referrer` y la aplicación privada conserva `noindex, nofollow, noarchive`. La imagen puede consultarse sin sesión. No se cambiaron autenticación, base de datos ni `.env`.

Las pruebas de metadatos comprueban el mismo logo en favicon/menú/vista previa, dimensiones PNG, HTTPS y ausencia de datos privados en las etiquetas. La suite completa pasó **63 pruebas y 1354 aserciones con SQLite y MySQL 8.4.13 aislados**. Las 40 referencias públicas siguen siendo válidas; en navegador/SQLite se verificaron el título, el favicon idéntico al logo del menú y la imagen social pública con HTTP 200 y MIME PNG. La publicación real en Coolify y la actualización de cachés de vista previa de cada plataforma siguen pendientes de desplegar esta versión.

## Superadmin y proporciones de Usuarios

Se agregó Superadmin protegido mediante columna aditiva `is_superadmin`, fuera de asignación masiva. No puede editarse, degradarse, bloquearse ni eliminarse desde Usuarios, ni por un administrador ni por otro Superadmin. El propietario conserva el cambio de datos/contraseña desde Mi cuenta. La promoción/creación se realiza exclusivamente con `app:superadmin`, reutilizando la validación y creación transaccional existentes. `app:admin` conserva los privilegios de un Superadmin. La privacidad de árboles y finanzas continúa por cuenta/membresía.

Usuarios ahora tiene anchos de columna proporcionados, textos legibles, acciones compactas, etiquetas de rol/estado y una indicación de cuenta protegida sin botones de edición. En móvil las filas se convierten en fichas; el formulario pasa de dos columnas a una, con ancho y altura limitados al viewport, y scroll vertical cuando hace falta. La clase del diálogo se retira al cerrar para conservar los demás formularios.

Pasaron **60 pruebas PHP y 1279 aserciones en SQLite y MySQL 8.4.13 aislados**. La prueba de navegador/SQLite comprobó rechazo de modificación directa por administrador, etiquetas de Superadmin y proporciones a 1440 y 390 píxeles sin desbordamiento horizontal; se inspeccionaron capturas de escritorio y móvil. También pasaron las referencias de recursos públicos y la prueba de colaboración JavaScript.

Antes de aplicar la migración local se creó y abrió un respaldo íntegro de SQLite. Se ejecutó `app:superadmin jurgenkc@gmail.com` y se comprobó que la cuenta local quedó activa con rol Superadmin; su contraseña y datos se conservaron. `.env` y producción no se modificaron. Para producción hay que desplegar y ejecutar el comando documentado en [roles](roles.md) desde la terminal de Coolify.

## Mi familia disponible para todos los roles

Se ajustó la matriz según la aclaración posterior: Usuario, Persona de confianza y Administrador pueden acceder a Mi familia, sus historias/documentos y las API del árbol. Se conserva la comprobación de membresía por árbol; ser administrador o persona de confianza no permite leer árboles ajenos. Vista general/negocios/finanzas siguen reservados a Persona de confianza y Administrador, y la gestión de usuarios a Administrador. Los menús y accesos desde Mi cuenta reflejan esta separación.

Pasaron **56 pruebas PHP y 1244 aserciones en SQLite y MySQL 8.4.13 aislados**, incluyendo acceso al árbol propio y rechazo de un árbol ajeno para cada rol. En navegador/SQLite pasaron la navegación de usuarios/administradores y el recorrido de Persona de confianza con menú, página y API familiares disponibles. No hubo migraciones ni cambios en `.env` o datos locales. Las secciones inferiores describen verificaciones anteriores y sus reglas previas; la matriz vigente es la de esta sección y [roles](roles.md).

## Preferencias de cuenta y separación con Persona de confianza

La configuración incorpora edición de nombre/correo, formato regional real de fechas/números, zona horaria, listado privado de sesiones y cierre de las demás sesiones. El correo y el cierre requieren contraseña actual; se revocan versiones anteriores conservando la sesión actual. El perfil y preferencias validan su revisión, y no aceptan cambios de rol. Las marcas de tiempo siguen almacenándose con la zona de la aplicación; el día financiero y la presentación usan la zona elegida.

Los roles vigentes son Usuario (Mi familia), Persona de confianza (vista general, negocios y finanzas) y Administrador (usuarios y finanzas). Solo usuarios normales acceden a páginas/API familiares, aunque las otras cuentas hubieran sido miembros de un árbol. El parentesco no determina el acceso financiero. El inicio de sesión redirige por rol y el HTML financiero omite datos familiares. La administración permite asignar los tres roles, manteniendo la privacidad financiera por cuenta.

Pasaron **56 pruebas PHP y 1238 aserciones en SQLite y MySQL 8.4.13 aislados**. Cubren perfiles, preferencias, sesiones sin exposición de identificadores/payloads, versiones revocadas, matriz de roles y calendario financiero en una zona adelantada a UTC. Se separaron los contadores de registro, telemetría, invitaciones y operaciones de cuenta para que un flujo no consuma el límite de otro; una prueba específica verifica que la telemetría no bloquee el registro. Pasaron las diez suites JavaScript y las 40 referencias públicas. Los recorridos nuevos de navegador pasaron sobre ambos motores: editar correo/nombre, preferencias persistidas, formato efectivo, cierre de otra sesión y asignación de Persona de confianza desde la interfaz con las restricciones correspondientes. Se volvió a comprobar el cambio de contraseña de usuario/administrador y la administración completa de usuarios sobre MySQL después de separar los roles. La comprobación de menús y redirecciones de ambos tipos de acceso también pasó.

Se respaldó y verificó el SQLite local antes de aplicar las migraciones aditivas de preferencias/rol. No se cambió `.env`, no se sustituyeron datos ni se modificó el usuario local de prueba. La cuenta administradora local conserva su acceso administrativo/financiero; Mi familia requiere una cuenta de rol Usuario. Los cambios siguen en `main` local y deben desplegarse en Coolify; la preparación existente aplicará ambas migraciones, conservando APP_KEY y datos de producción.

## Cambio de contraseña desde la cuenta

Se agregó el formulario para ambos roles en Mi cuenta → Configuración de cuenta → Cambiar contraseña y el endpoint autenticado `PUT /api/account/password`. Valida la contraseña actual, la fortaleza/confirmación de la nueva y que sea distinta; aplica 5 solicitudes/minuto. El cambio se serializa en la cuenta, incrementa sus versiones de autenticación/revisión y revoca las demás sesiones. La actual se conserva renovando identificador y CSRF. Las contraseñas no se devuelven ni se registran en logs.

La suite pasó **48 pruebas y 1121 aserciones en SQLite y en MySQL 8.4.13 aislados**. El recorrido de navegador sobre MySQL pasó para ambos roles con dos sesiones: formulario visible, cambio real, sesión actual conservada, otra sesión revocada, contraseña anterior rechazada y nueva aceptada; el logout posterior funcionó sin recargar, comprobando el token CSRF renovado. Pasaron también las comprobaciones de colaboración JavaScript y las 39 dependencias públicas. No se modificó la base local ni `.env` para este cambio; utiliza las columnas de seguridad ya incorporadas. La publicación en Coolify sigue pendiente.

## Administración de usuarios, seguridad del login y vista general

Se completó `/usuarios`, exclusiva de administradores activos: listado paginado, búsqueda, creación con árbol propio, edición de datos/rol/contraseña, bloqueo/desbloqueo y eliminación lógica. Todas las mutaciones requieren la contraseña actual del administrador, revisión vigente y CSRF. Se protegen la cuenta del propio administrador y la existencia de un administrador activo. Eliminar revoca el acceso y oculta la cuenta, conservando sus registros e historiales.

El login rechaza cuentas bloqueadas/eliminadas con el mismo error de credenciales inválidas, normaliza entradas y limita 5 intentos por correo y 20 por IP/minuto. Los cambios sensibles revocan sesiones mediante versión de autenticación; desbloquear no restaura las anteriores. Se validan fortaleza/confirmación de contraseñas y longitud segura para bcrypt. Se registran acciones e identificadores sin contraseñas, correos ni nombres. Detalles en [roles y administración](roles.md).

Verificaciones de esta versión:

- **SQLite aislado:** 45 pruebas PHP, 1076 aserciones.
- **MySQL 8.4.13 aislado:** las mismas 45 pruebas PHP, 1076 aserciones.
- **Navegador con ambos motores:** crear, buscar, editar rol/contraseña, bloquear/desbloquear y eliminar; sesiones previas rechazadas; login bloqueado genérico; control real 429/Retry-After con caché persistente en la base aislada. Sin errores JavaScript inesperados.
- **Vista general en navegador/MySQL:** ingresos, egresos y balance del mes; registro de ingreso y gasto desde la propia pantalla; persistencia al recargar; negocio obligatorio y resumen sin desbordamiento en ancho móvil. El recorrido completo de vista general no se repitió con SQLite; comparte la API financiera cubierta por las pruebas de ambos motores.
- Las diez suites JavaScript existentes pasaron. El resumen nuevo pasó además `prototype.cjs`. Las 39 dependencias públicas se verificaron por referencias estáticas.

Se creó y abrió un respaldo íntegro del SQLite local antes de aplicar `2026_12_15_000000_add_account_security`; `quick_check` pasó después. No se modificó `.env`, no se administraron cuentas reales ni se trasladaron datos. Los cambios continúan en `main` local y requieren publicar/desplegar esta versión en Coolify. El arranque ya configurado aplicará la migración pendiente; no se cambia APP_KEY. No se ejecutaron Docker ni CI remotos en esta tarea.

## Roles de usuario y administrador

Se agregó `users.is_admin`, falso por defecto y excluido de asignación masiva. Registro público y cuentas existentes son usuarios normales. El árbol y las funciones de cuenta/invitación siguen disponibles para ambos roles; vista general financiera, negocios, movimientos y todas las API financieras requieren administrador. Los menús se adaptan al rol y la sesión HTML de un usuario normal omite los datos financieros. El rol no elude la privacidad entre cuentas ni las membresías del árbol.

`app:admin` promueve cuentas existentes sin cambiar contraseñas o datos, o crea una nueva con su árbol mediante contraseña oculta y confirmada. Se reutiliza la creación transaccional de cuentas del registro público. Instrucciones en [roles](roles.md).

Pasaron **35 pruebas PHP y 936 aserciones en cada motor**, SQLite aislado y MySQL 8.4.13 aislado. Incluyen acceso prohibido en todas las páginas/API financieras para usuarios normales, registro sin escalada de privilegios, acceso de ambos roles al árbol, aislamiento entre administradores y creación/promoción idempotente. Pasaron las pruebas JavaScript afectadas de colaboración, formularios familiares y finanzas, y las 38 referencias públicas.

La prueba de navegador `browser-roles.cjs` pasó con ambos motores: menú de familia para usuarios normales, 403 financiero y menú completo para administradores. La prueba de finanzas e imagen con Chrome → cierre de sesión → Edge se repitió con SQLite y administradores creados por el comando en la base aislada. La prueba de navegador de finanzas sobre MySQL de la sección anterior corresponde a la versión previa a los roles; no se repitió ese recorrido completo en esta tarea.

Se respaldó y abrió correctamente el SQLite local antes de aplicar la migración aditiva del rol. `quick_check` pasó después. No se modificó `.env`, no se promovieron cuentas reales ni se desplegó esta versión en Coolify. Para recuperar acceso financiero de una cuenta existente hay que promoverla explícitamente en el entorno correspondiente.

## Espacio privado y fotografías de negocios

La vista general, familia, negocios, movimientos y detalles requieren sesión. Los detalles verifican pertenencia al árbol activo o cuenta y rechazan registros ajenos con 404. La interfaz carga únicamente datos del servidor; se retiraron los registros ficticios y la fecha fija del dashboard. El antiguo ejemplo genealógico está en `tests/fixtures`, fuera de los recursos públicos. Las copias previas del navegador siguen disponibles para importación explícita.

Se agregó imagen privada del negocio con vista previa, reemplazo, validación de formato/tamaño/dimensiones, revisión concurrente y metadatos persistidos. Una modificación JSON no permite falsificar la URL ni quitar la imagen guardada. Se registran los flujos de carga y consulta, incluidos rechazos, sin contenido ni nombres de archivos.

Verificado en esta tarea:

- **SQLite aislado:** 30 pruebas PHP, 881 aserciones.
- **MySQL 8.4.13 aislado:** las mismas 30 pruebas PHP, 881 aserciones.
- **Navegadores con ambos motores:** personas, progenitores, parejas, historias, documentos, negocios, productos, ventas, gastos, cortes, importación repetida sin duplicación y conservación de originales. La imagen se cargó mediante el formulario, sobrevivió a recarga/cierre de sesión y estuvo disponible al acceder desde Edge después de Chrome; otra cuenta recibió 404.
- Las diez suites JavaScript configuradas en CI pasaron con fixtures explícitos. Se comprobaron las 38 dependencias públicas actuales. La prueba HTTP de recursos y telemetría pasó con ambos motores; incluye redirección de invitados, MIME correctos y conversión WebP mediante worker.
- Se creó y abrió un respaldo íntegro del SQLite efectivo `database/database.sqlite` antes de aplicar la migración aditiva de imágenes. `quick_check` pasó nuevamente después. El `.env` no se modificó y no se trasladaron datos a producción.

**Publicación pendiente:** estos cambios se implementaron en `main` local. No se accedió al panel ni se desplegó en Coolify. El arranque Docker existente aplicará la nueva migración al desplegar esta versión; las imágenes utilizan el volumen persistente `/app/storage/app/private`. Docker/CI remoto no se ejecutaron desde este equipo.

## Separación de entornos y preparación automática

Se añadió una imagen de producción con arranque separado del XAMPP local: `Dockerfile`, `.dockerignore`, configuración Apache/PHP y `docker/entrypoint.sh`. El contenedor limpia su caché de configuración y ejecuta `app:production-prepare` antes de arrancar Apache. El comando exige producción y MySQL tanto en las variables actuales como en la configuración activa, valida URLs, clave, directorios y conexión, serializa preparaciones con un bloqueo MySQL y aplica solo migraciones pendientes, `KinshipTypeSeeder` y cachés de ejecución. No se genera una clave ni se copia `.env`/SQLite a la imagen.

Pasaron **29 pruebas y 904 aserciones** con SQLite aislado. En MySQL 8.4.13 pasó también la suite completa y la prueba independiente `tests/production-prepare.php` sobre una base vacía dedicada: primer esquema, 185 parentescos y cero usuarios de ejemplo; repetición conservando la clave y datos de un usuario/negocio de prueba; bloqueo ante preparación concurrente; rechazo de una configuración SQLite y recuperación tras limpiar la caché. Los scripts rechazaron también arranques locales y SQLite antes de ejecutar comandos de preparación.

Se validaron la sintaxis del entrypoint y el YAML/pasos shell de `.github/workflows/ci.yml`; las 38 referencias públicas siguen siendo válidas. El workflow incorpora las suites de ambos motores, construcción de imagen y prueba de arranque/recreación del contenedor con volumen privado.

**Límite de verificación:** Docker no está instalado en este equipo, por lo que no se ejecutó aquí `docker build` ni la prueba del contenedor Linux; esos pasos quedan incluidos en CI y aún deben ejecutarse allí. Tampoco se modificó el panel de Coolify ni se publicó un despliegue. Para activarlo hay que publicar los cambios de `main`, seleccionar Dockerfile/puerto 80, configurar el volumen y habilitar el disparador del panel. Se documentó que Auto Deploy nativo no espera los checks de GitHub. El `.env` y el SQLite locales quedaron intactos y no se migraron en esta tarea. Consulta [los ajustes concretos](deployment.md).

## Corrección posterior de contenido mixto

Se reprodujo el escenario reportado: una petición HTTP recibida por el contenedor con `APP_ENV=production`, `APP_URL=https://jauservice.com` y ningún proxy confiable. `PublicUrlScheme` fuerza HTTPS para recursos, enlaces y telemetría en ese entorno, y normaliza un origen `ASSET_URL` HTTP a HTTPS. Se añadió la lectura de `ASSET_URL` a `config/app.php`. La prueba recorre cinco páginas públicas y mantiene la comprobación de HTTP/puerto en local. El ejemplo de producción incluye `ASSET_URL=https://jauservice.com`.

Después de la corrección pasaron **27 pruebas y 892 aserciones con SQLite aislado**, además de la comprobación estática de las 38 dependencias públicas. No se repitió MySQL para este cambio de generación de URLs. El sitio de producción no se pudo consultar mediante la herramienta web; no se afirma haber desplegado ni verificado la corrección en el contenedor real. Hay que publicar esta versión y reconstruir la caché con las variables de ejecución de Coolify. El `.env` local y la `APP_KEY` existente no se modificaron.

Actualización del 13 de diciembre de 2026: logs de flujos, privacidad y recursos públicos. Se conserva debajo el detalle de los respaldos y pruebas de la integración anterior.

Trabajo realizado en `main`, conservando los cambios locales preexistentes. No se publicó ni se trasladaron datos locales a producción.

| Comprobación | SQLite | MySQL |
| --- | --- | --- |
| Motor de pruebas | PDO SQLite, `:memory:` y archivo temporal de navegador | MySQL Community Server 8.4.13, actualización 8.4.13.1; driver PDO `mysql` |
| Suite PHP completa, incluyendo negocios y logs | 24 pruebas, 459 aserciones, aprobadas | Las mismas 24 pruebas y 459 aserciones, aprobadas |
| Migraciones | Las siete migraciones, aprobadas | Las mismas siete migraciones, aprobadas |
| Catálogo repetible | Sin duplicados | Sin duplicados; 185 parentescos |
| Prueba HTTP y navegador real | Aprobada | Aprobada |

La instancia MySQL de pruebas fue portable, con archivos dentro de `.setup/mysql-test`, enlazada exclusivamente a `127.0.0.1:13316`. Se usaron bases separadas `jauservice_test` y `jauservice_browser_test`, con un usuario limitado a ellas. El servidor HTTP de pruebas usó `127.0.0.1:18080` y directorios temporales de archivos separados del almacenamiento real. No se usó MariaDB como sustituto de MySQL.

El recorrido de navegador usó **Chrome y luego Edge**, con contextos independientes: registro, importación de personas/progenitores/parejas y etiquetas, historias con imágenes y documentos Blob de IndexedDB, repetición sin duplicados, descarga autenticada, recorte de una imagen importada para foto principal, edición de historia, carga de un documento, cierre de sesión y cierre de Chrome. Después se inició la misma cuenta en Edge, que recuperó el árbol, sus vínculos, retrato, historia editada y documentos desde Laravel. Una cuenta distinta obtuvo 403 al consultar/editar el árbol, consultar recuerdos y descargar archivos. Se comprobó que el JSON y el Blob originales del navegador seguían intactos y que repetir la importación no pisaba la historia editada ni duplicaba archivos.

Las pruebas PHP adicionales verificaron invitaciones, revisiones obsoletas, rechazo de ciclos, aislamiento de lectura/escritura/importación, vínculo explícito con personas existentes y reversión de archivos escritos cuando otro adjunto del mismo guardado es inválido. `tests/TestCase.php` impide ejecutar esas pruebas contra la base local normal o una base de producción; el runner exige realmente MySQL cuando corresponde.

También pasaron las nueve pruebas JavaScript existentes: `collaboration-ui.cjs`, `prototype.cjs`, `profile-photo.cjs`, `family-dates.cjs`, `business-sales.cjs`, `family-demo.mjs`, `family-network.mjs`, `family-filters.mjs` e `image-lossless.mjs`. Se comprobó que las rutas se pueden cachear y se limpió esa caché después. `git diff --check` no encontró errores de espacios.

## Archivo SQLite local

Ruta efectiva: `C:\xampp\htdocs\jauservice\database\database.sqlite`, obtenida de la conexión abierta con `PRAGMA database_list`. Se conservó el `.env` local sin editarlo.

Antes de aplicar la migración pendiente `2026_12_12_010000_create_family_memories` se creó y abrió este respaldo privado:

```text
storage/app/private/backups/sqlite-20261212-204434-a2e19d68.sqlite
SHA256 21b004a5830047c9ba51c68db020f5952aa8a34d35985486601201bf3929b216
```

El original pasó `quick_check` y la copia pasó `integrity_check`. Después de la migración, una comparación completa de las filas ordenadas por ID confirmó que `users`, `family_trees`, `family_members`, `family_invitations` y `kinship_types` no cambiaron. En esta copia había 185 parentescos y todavía no había usuarios ni árboles en SQLite: los árboles previos del navegador deben importarse explícitamente desde su navegador de origen. No se abrió ni modificó el perfil real del navegador del usuario durante las pruebas.

## Alcance de lo verificado

Se verificaron ambos motores y la aplicación HTTP local con bases y navegadores aislados. No se ejecutó un despliegue en Coolify, no se probaron sus credenciales/red/volúmenes reales y no se configuró SMTP. La guía `coolify.md` y `.env.production.example` preparan esa instalación. La ampliación de negocios que se describe a continuación incorpora también los datos financieros de las cuentas a Laravel.

## Ampliación: negocios

La migración `2026_12_12_020000_create_business_workspace` se probó con SQLite y MySQL 8.4.13. Añade siete tablas para negocios, productos, ventas, movimientos, cortes, revisiones e importaciones. No añade negocios de ejemplo ni cambia la inicialización de producción: sigue usándose únicamente `KinshipTypeSeeder`.

`BusinessPersistenceTest` aporta seis pruebas y 96 aserciones: persistencia tras cerrar sesión, privacidad incluso frente a colaboradores del árbol, venta/ingreso atómicos, totales inválidos, productos de otro negocio, revisiones concurrentes, reintentos idempotentes, precios y nombres históricos, transiciones/bloqueos de cortes e importaciones repetidas y con pendientes. El total final de la suite es **17 pruebas y 267 aserciones**, aprobado en cada motor.

`tests/browser-business-persistence.cjs` pasó con ambos motores: creación y edición del negocio, producto, venta con precio negociado, ingreso vinculado, gasto, PDF sin ingresos adicionales, corte abierto/cerrado/revisado, bloqueo del período, importación de un negocio con ticket y corte históricos y repetición sin duplicados. Conservó el JSON original del navegador. Después de cerrar sesión y cerrar Chrome, Edge recuperó los negocios, productos, ventas y cortes desde el servidor; otra cuenta no pudo leer la venta ni ver los negocios. También se repitió el recorrido real del árbol familiar contra MySQL después de la integración, sin regresiones.

Antes de aplicar esta migración al SQLite local se creó y abrió otro respaldo:

```text
storage/app/private/backups/sqlite-20261212-214512-f31b634f.sqlite
SHA256 a87d0d853db308d0a881247069982d878587ea74f016a235b259424618811e7d
```

El original pasó `quick_check` y la copia `integrity_check`. Después se compararon todas las filas de las 15 tablas anteriores (excepto la tabla de control de migraciones): no cambió ningún registro. El `.env` se conservó y la copia sigue en `main`. La importación de los negocios reales del usuario permanece explícita y no se ejecutó con sus perfiles reales de navegador. El despliegue automático en Coolify continúa pendiente de configuración; no se publicó nada durante esta integración.

## Logs y recursos públicos: 13 de diciembre

Se añadieron bitácora de solicitudes, eventos de dominio posteriores a las transacciones, eventos de autenticación y comandos, y telemetría del navegador. Las pruebas nuevas verifican correlación `X-Request-ID`, actor del cierre de sesión, ausencia de datos privados, rechazo de eventos falsificados, conflictos y reintentos sin anunciar cambios duplicados, fallos 419/429/500, salida de comandos y continuidad de la aplicación si falla el transporte del log. También verifican que los recursos usen el host/puerto local real y HTTPS con un proxy confiable simulado, ignorando `X-Forwarded-Host`.

El total final es **24 pruebas y 459 aserciones** por motor, aprobado en SQLite aislado y MySQL 8.4.13. No se añadieron migraciones ni se modificó el `.env` local en esta actualización.

`tests/public-assets.cjs` encontró **38 dependencias locales** de CSS/JS/imagen/WASM. Todas existen dentro de `public/`; la única referencia externa identificada es el CSS opcional de fuentes de Google. `tests/browser-public-assets.cjs` pasó con servidores de prueba SQLite y MySQL: las 38 dependencias respondieron HTTP 200 con tipos MIME correctos, se cargaron cinco páginas sin fallos locales inesperados y el worker procesó una imagen con WebP. Los errores sintéticos de JavaScript, promesa, API y recurso faltante produjeron telemetría aceptada sin incluir textos privados. Se corrigió una carrera de CSRF al cerrar sesión esperando los lotes de logs pendientes antes de rotar la sesión, con una espera limitada.

Pasaron los recorridos completos de árbol y negocios en Chrome → Edge en ambos motores. También pasaron las nueve pruebas JavaScript anteriores y la validación estática de recursos. Se verificó el cacheado de rutas y se limpió después. Las pruebas usan directorios separados para bases, adjuntos y logs; no usan las cuentas ni el perfil real del navegador del usuario.

Los logs locales de operaciones quedan en `storage/logs/audit-YYYY-MM-DD.log`; el ejemplo de producción los envía como JSON a stderr. El HTTPS del proxy se probó por simulación; todavía hay que configurar en el despliegue real `TRUSTED_PROXIES` con su IP/CIDR. No se verificó ni publicó un despliegue real de Coolify. Consulta [configuración y límites de los logs](logging-and-assets.md).
