# Logs de flujos y recursos públicos

## Bitácora del servidor

Los flujos HTTP de Laravel registran método, patrón de ruta, resultado, estado HTTP, duración, ID de usuario autenticado y `request_id`. La respuesta lleva el mismo identificador en `X-Request-ID`. Esto cubre páginas, registro/inicio/cierre de sesión, invitaciones, selección/consulta/edición/importación de árboles, recuerdos y descargas privadas, consultas/guardados/importaciones de negocios y tickets almacenados. Se registran también rechazos de acceso, validaciones, conflictos, invitaciones vencidas, CSRF, límites de solicitudes y errores inesperados. `error_code` permite distinguirlos sin copiar los mensajes privados.

Los cambios confirmados de personas, historias, documentos, negocios, productos, movimientos, ventas y cortes tienen además eventos de dominio con cantidades de registros creados/actualizados/eliminados y revisión. Estos eventos se escriben después de completar las transacciones. Los reintentos de negocios se marcan con `replayed`; no se vuelven a anunciar cambios que no ocurrieron. Los adjuntos revertidos se registran como `family.memories.rolled_back`. La entrega fallida de una invitación se registra aparte, sin el correo ni el enlace. Las importaciones de negocios registran unidades confirmadas y pendientes.

Los comandos de instalación/operación habituales (`migrate`, `migrate:status`, `db:seed`, `app:database-check`, cachés de configuración, rutas y vistas) registran inicio y salida. No se copian sus argumentos.

La preparación automática `app:production-prepare` registra también `deployment.prepare.started`, `deployment.prepare.completed`, `deployment.prepare.failed` y el bloqueo de un despliegue concurrente. Los datos de conexión y la clave no se imprimen; la imagen se detiene si esa preparación falla.

La bitácora utiliza una lista explícita de metadatos permitidos. No copia cuerpos de solicitudes/respuestas, contraseñas, cookies, cabeceras, correo, nombres, textos de historias, archivos, importes, SQL, tokens de invitación ni parámetros de URL. Se guarda el patrón `api/invitations/{token}/accept`, nunca el token real. Los errores estándar de Laravel continúan en el canal habitual; la bitácora de flujos es un canal separado.

## Dónde consultar

En desarrollo, sin cambiar el `.env` existente, el canal predeterminado de auditoría crea JSON por línea en:

```text
storage/logs/audit-YYYY-MM-DD.log
```

Retención predeterminada: 14 días. Los errores habituales de Laravel siguen en `storage/logs/laravel.log`, según la configuración existente. Ambos directorios están fuera de `public/`.

Variables opcionales:

```dotenv
AUDIT_LOG_ENABLED=true
AUDIT_LOG_CHANNELS=audit_daily
AUDIT_LOG_LEVEL=info
AUDIT_LOG_DAYS=14
CLIENT_LOG_ENABLED=true
```

`AUDIT_LOG_PATH` permite cambiar la ubicación base del archivo; las pruebas de navegador lo apuntan a su directorio temporal. Se puede combinar `audit_daily,audit_stderr`. Un fallo del transporte no repite ni revierte una operación guardada: se emite un registro mínimo de respaldo a la salida de errores.

Con `AUDIT_LOG_CHANNELS=audit_stderr` la aplicación escribe en la consola de Coolify y también en `/app/storage/logs/audit-AAAA-MM-DD.log`. El archivo se crea con el primer evento y puede perderse al reemplazar el contenedor. El nivel `AUDIT_LOG_LEVEL=info` es independiente del nivel general de Laravel. Si `AUDIT_LOG_ENABLED=false`, se desactivan ambos destinos de auditoría.

Para localizar un fallo del formulario busca la referencia de ocho caracteres que muestra la portada al inicio de `request_id`. Usa los eventos `project.contact.sent`, `project.contact.rejected` y `project.contact.delivery_failed`. En este último, `error_code` distingue el controlador inactivo (`mailer_log` o `mailer_array`), variables ausentes (`smtp_missing_*`), resolución del servidor (`smtp_dns`), espera agotada (`smtp_timeout`), conexión rechazada (`smtp_refused`), cifrado (`smtp_tls`), autenticación (`smtp_authentication`) y rechazo del remitente (`smtp_sender_rejected`). La aceptación SMTP no garantiza la recepción final.

## Navegador

`public/js/telemetry.js` se carga antes de los recursos del resto de la página. Registra navegación (incluida la navegación interna), intentos de acciones y envío de formularios, notificaciones sin texto, errores JavaScript, promesas rechazadas, fallos al cargar recursos y errores de API correlacionados mediante `X-Request-ID`. Esto incluye las acciones de exportar CSV, crear/compartir un ticket, agregar recuerdos, recortar una foto e importar datos. La demo registra también guardados locales confirmados de familia, negocios y recuerdos.

Los eventos llegan a `POST /api/telemetry`, con sesión/CSRF de Laravel, validación de una lista cerrada y límite de 30 solicitudes por minuto. Los lotes contienen hasta 20 eventos; el navegador limita su cola y permite como máximo 200 eventos por minuto. No envía mensajes de error, pilas, valores de formularios ni contenido de notificaciones. Las URLs se reducen a archivos públicos conocidos sin parámetros. Una ruta pública desconocida se registra como `[missing-public-resource]`.

Estos eventos llevan `source=browser` y resultado `reported`/`reported_error`: son informes del cliente, no pruebas de una transacción confirmada. El servidor no permite que el navegador declare eventos de dominio ni suplante al actor. El envío es de mejor esfuerzo; sin conexión o si se cierra el navegador antes del envío puede faltar telemetría. Las operaciones confirmadas en Laravel conservan su propio registro del servidor.

## Rutas CSS, JS, imágenes y WebAssembly

Blade usa `asset()` para los archivos bajo `public/`, sin incluir `/public/` en la URL. La raíz web del servidor debe ser ese directorio. Los módulos y el worker usan rutas relativas a su propio archivo; no necesitan Vite, un manifest ni descargar paquetes de npm en ejecución.

En local se verificó el host y puerto reales (`http://127.0.0.1:8000`). También se verificó con una petición de proxy simulada que el dominio `jauservice.com` genera recursos HTTPS y que una cabecera `X-Forwarded-Host` ajena no cambia su host.

La regresión de contenido mixto se cubre además **sin proxy confiable ni cabeceras reenviadas**: con `APP_ENV=production` y `APP_URL=https://jauservice.com`, el middleware `PublicUrlScheme` fuerza HTTPS en los recursos y enlaces generados aunque el contenedor reciba HTTP. También normaliza un `ASSET_URL` HTTP a HTTPS en ese caso. El entorno local HTTP conserva su esquema y puerto. Este respaldo no sustituye configurar el proxy real para que Laravel reconozca correctamente el origen de la petición.

Para Coolify configura **`TRUSTED_PROXIES` con la IP o CIDR real de su proxy**. El valor vacío no confía en cabeceras reenviadas. La aplicación reconoce el protocolo/puerto reenviados únicamente desde esos proxies; no confía en `X-Forwarded-Host`. Mantén `APP_URL=https://jauservice.com`; el ejemplo también declara `ASSET_URL=https://jauservice.com`, que puedes cambiar si utilizas un servidor HTTPS de recursos distinto. Después de cambiar variables ejecuta `php artisan config:clear`, `php artisan view:clear` y `php artisan config:cache` en el contenedor final. La IP real, TLS, volúmenes y configuración del despliegue de Coolify no pueden verificarse desde la copia local.

## Verificación

- `node tests/public-assets.cjs`: recorre las referencias de Blade, módulos, CSS y WebAssembly; comprueba que los archivos permanezcan dentro de `public/` y existan. La fuente de Google es opcional y externa; hay fuentes alternativas locales.
- `php artisan test`: incluye `FlowLoggingTest` y `PublicAssetUrlsTest`, además de los flujos de familia y negocios. El runner `tests/run-mysql.php` ejecuta la misma suite contra MySQL aislado.
- Con el servidor temporal `php tests/serve-browser-tests.php`, ejecuta `node tests/browser-public-assets.cjs`: solicita cada dependencia por HTTP, verifica 200 y tipos MIME de CSS/JS/WASM, recorre cinco páginas y comprueba el worker WebP y la entrega de logs de errores sintéticos sin contenido privado. El 404 que genera deliberadamente pertenece solo a esta prueba.
- Los recorridos `tests/browser-persistence.cjs` y `tests/browser-business-persistence.cjs` comprueban que los logs no alteren el guardado ni la recuperación de datos entre Chrome y Edge.

Las pruebas usan bases, archivos y logs aislados. Este cambio no necesita migraciones ni modifica el `.env` local.
