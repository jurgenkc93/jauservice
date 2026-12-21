# SQLite local y MySQL en Coolify

La sección financiera requiere una cuenta administradora o el rol Persona de confianza. Después de desplegar, utiliza `php artisan app:admin tu-correo@ejemplo.com` en la terminal del contenedor para promover una cuenta existente a administrador. Desde Usuarios podrá asignar Persona de confianza a gente cercana, sin exigir parentesco. El registro público crea usuarios normales. Todos los roles acceden a Mi familia, limitados a sus árboles propios o compartidos. Consulta [roles y creación de administradores](roles.md).

La opción preparada en este repositorio es ahora **Build Pack Dockerfile**: su entrypoint realiza la preparación de producción automáticamente antes de iniciar Apache. Sigue [los ajustes de despliegue y separación de entornos](deployment.md). Los comandos manuales de abajo sirven para diagnóstico o para una imagen distinta; no los dupliques como Post-deployment con este Dockerfile.

La aplicación usa la conexión predeterminada de `config/database.php`, elegida por las variables de Laravel. No hay condiciones por dominio ni cambios de código al desplegar. `DB_URL`, si se define, puede sobrescribir `DB_HOST`, credenciales y base: elimínala si vas a usar las variables individuales.

## Correo con Zoho Mail

En el recurso de la aplicación, vincula las ocho variables compartidas de Coolify con los mismos nombres y habilítalas en **tiempo de ejecución**. Conserva la contraseña de aplicación como secreto. Cada valor vacío o ausente usa la alternativa de Laravel de su fila.

| Variable compartida | Alternativa | Valor esperado |
| --- | --- | --- |
| `ZOHO_MAILER` | `MAIL_MAILER` | `smtp` para ambos puertos |
| `ZOHO_SCHEME` | `MAIL_SCHEME` | `smtp` con STARTTLS o `smtps` con TLS implícito |
| `ZOHO_HOST` | `MAIL_HOST` | Servidor SMTP de la cuenta, sin protocolo ni credenciales |
| `ZOHO_PORT` | `MAIL_PORT` | `587` con `smtp` o `465` con `smtps` |
| `ZOHO_USERNAME` | `MAIL_USERNAME` | Usuario de la cuenta SMTP |
| `ZOHO_PASSWORD` | `MAIL_PASSWORD` | Contraseña de aplicación |
| `ZOHO_FROM_ADDRESS` | `MAIL_FROM_ADDRESS` | Dirección corporativa autorizada para esa cuenta |
| `ZOHO_FROM_NAME` | `MAIL_FROM_NAME` | Nombre visible del remitente |

Si se omite el esquema en ambas variables, el puerto 465 selecciona TLS implícito y el 587 exige STARTTLS. Los ajustes SMTP de Zoho tienen prioridad sobre una posible `MAIL_URL` antigua. El diagnóstico requiere las variables individuales. En local, con las variables de Zoho en blanco y `MAIL_MAILER=log`, las invitaciones generan un enlace para compartir a mano y evitan registrar el contenido del mensaje.

El arranque habitual de producción reconstruye la caché de configuración. Después de cambiar las variables, vuelve a desplegar con ese mismo procedimiento. Evita imprimir la configuración completa o compartir el archivo de caché, que contiene secretos.

### Comprobación después del despliegue

Primero ejecuta `php artisan mail:test --check` en el contenedor de la aplicación. Este comando revisa la configuración activa, indica qué variables de Zoho faltan y abre y cierra una sesión SMTP sin enviar correo. El servidor todavía puede rechazar el remitente o el destinatario durante un envío real.

Si aparece `mailer_log`, Laravel está usando el controlador local. En la aplicación de Coolify vincula las [variables compartidas](https://coolify.io/docs/applications/configuration/environment-variables#shared-variables) según su ámbito y habilita su uso en ejecución. Por ejemplo, para una variable compartida del entorno, asigna `ZOHO_MAILER={{environment.ZOHO_MAILER}}` y comprueba que la variable de origen valga `smtp`. Repite el vínculo con las otras siete claves. El servidor SMTP debe coincidir con el indicado en [la configuración de tu cuenta de Zoho](https://www.zoho.com/mail/help/zoho-smtp.html).

Para comprobar una entrega real después de validar la conexión, sigue estos pasos.

1. Abre la terminal del contenedor en ejecución. Sustituye la dirección por una cuenta que controles. **Este comando envía un correo real** si supera las validaciones.

   ```sh
   php artisan mail:test destinatario@ejemplo.com
   echo $?
   ```

2. Comprueba servidor, puerto, esquema y remitente. El código 0 indica que SMTP aceptó el mensaje. Verifica la recepción en la bandeja de entrada o en correo no deseado y revisa el remitente.
3. Si falla, usa el código de salida para decidir qué revisar. El comando omite los detalles de autenticación y las respuestas completas del servidor.

| Código | Resultado | Qué revisar |
| --- | --- | --- |
| 1 | Envío cancelado u otro rechazo | Destinatario y restricciones del servicio |
| 2 | Entrada o configuración inválida | Dirección, variables vinculadas, esquema, puerto y caché |
| 3 | Autenticación fallida | Usuario y contraseña de aplicación |
| 4 | Conexión fallida | Servidor, salida de red, puerto y TLS |
| 5 | Remitente rechazado | Dirección o alias autorizado por la cuenta |

Por defecto, **Cuéntame tu proyecto** muestra únicamente el número empresarial y el enlace a WhatsApp. El formulario y el envío por `POST /contacto` quedan desactivados. Para reactivarlos, configura `PROJECT_FORM_ENABLED=true`. El formulario envía los mensajes a `contacto@jauservice.com` y usa el correo del visitante como `Reply-To`. En modo `log` o `array`, o si el envío falla, conserva el texto y ofrece WhatsApp como alternativa. El límite es de cinco intentos válidos por minuto por dirección IP.

Las invitaciones de Mi familia se envían de forma síncrona. Si el envío falla, el enlace sigue disponible para compartirlo manualmente. El destinatario debe iniciar sesión con el mismo correo y aceptar dentro de siete días. Las cotizaciones mantienen sus canales de WhatsApp y enlace compartido.

## Local: conservar SQLite

El archivo efectivo comprobado en esta copia es `C:\xampp\htdocs\jauservice\database\database.sqlite`. Se obtuvo abriendo la conexión activa y consultando `PRAGMA database_list`; no solamente leyendo `.env`. El `.env` local no se cambia. `.env.example` conserva `DB_CONNECTION=sqlite`; sin `DB_DATABASE`, se usa `database/database.sqlite`.

Antes de aplicar nuevas migraciones:

```powershell
& C:/xampp/php/php.exe artisan app:database-check --backup
& C:/xampp/php/php.exe artisan migrate
& C:/xampp/php/php.exe artisan db:seed --class=ServiceCatalogSeeder
& C:/xampp/php/php.exe artisan serve
```

El comando de respaldo usa `VACUUM INTO`, verifica el original con `quick_check`, abre la copia y ejecuta `integrity_check`. Imprime ruta y SHA256, nunca credenciales. Si falla, detén la actualización. Los respaldos están en `storage/app/private/backups`; cópialos también fuera del equipo. No uses `migrate:fresh`, `db:wipe` ni reemplaces el archivo SQLite.

## Producción: primera instalación

Si el contenedor recibe HTTP detrás del TLS de Coolify, la aplicación fuerza HTTPS en las URLs generadas cuando `APP_ENV=production` y `APP_URL` comienza con `https://`. Esto cubre scripts, CSS, imágenes, navegación y el endpoint de telemetría, incluso antes de configurar el proxy confiable. Se admite `ASSET_URL`; el ejemplo lo fija en `https://jauservice.com`. Si estaba definido con HTTP, se normaliza a HTTPS en ese entorno. Después de actualizar variables o código, ejecuta en el contenedor final `php artisan config:clear`, `php artisan view:clear` y `php artisan config:cache`, y vuelve a desplegar la versión corregida. Se conserva la `APP_KEY` existente.

Para logs y recursos HTTPS, aplica también las variables de auditoría del ejemplo y configura `TRUSTED_PROXIES` con la IP/CIDR real del proxy de Coolify. La bitácora `audit_stderr` conserva eventos `info` aunque el log general esté en `warning`. No se confía en `X-Forwarded-Host`. Consulta [verificación de logs y recursos](logging-and-assets.md); las pruebas locales simulan el proxy, no comprueban el despliegue real.

1. Crea un recurso **MySQL** en Coolify y una base/usuario para la aplicación. Conecta la aplicación a la misma red de destino. Toma **el hostname privado de MySQL URL (internal)** del recurso para `DB_HOST`; no uses `localhost` ni publiques el puerto. El nombre exacto lo asigna tu instancia de Coolify.
2. Carga las variables de `.env.production.example` como variables de ejecución de la aplicación. Completa `DB_PASSWORD` y el resto con los valores del recurso. **Conserva la `APP_KEY` que ya existe en Coolify** y asegúrate de que esté disponible durante la ejecución del contenedor. El ejemplo omite la asignación de esa variable para no reemplazarla por un valor vacío. Laravel la lee mediante `env('APP_KEY')`; no hace falta copiarla al repositorio, comunicarla ni generar otra. No ejecutes `key:generate` durante el despliegue. No copies el `.env` local.
3. La imagen necesita PHP 8.2 o posterior, las extensiones de Laravel y **`pdo_mysql`**. Para desarrollo SQLite usa `pdo_sqlite`. Necesita también `fileinfo`, `mbstring`, `openssl`, `ctype`, `dom`, `session`, `tokenizer`, `xml`, `curl` y `filter`. `gd` es opcional: el procesamiento WebP y el recorte siguen en el navegador. Ejecuta `composer check-platform-reqs --no-dev` en la imagen final. Instala dependencias con `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader`; no uses `composer run setup` para producción.
4. Sirve exclusivamente `public/` como raíz web. Usa HTTPS en `https://jauservice.com`. Monta un volumen persistente en **`/app/storage/app/private`** si el proyecto vive en `/app` (ajusta el prefijo a la ruta real de tu imagen). Los adjuntos quedan en `storage/app/private/family`; no requieren `storage:link` ni deben exponerse con un alias web. El usuario del proceso PHP debe poder escribir. MySQL requiere su propio volumen en **`/var/lib/mysql`**; Coolify lo crea para su recurso MySQL. Haz respaldos de base y archivos por separado.
5. En una terminal del contenedor final, con las variables de producción ya disponibles y MySQL saludable, ejecuta:

```sh
php artisan config:clear
php artisan app:key-check
php artisan app:database-check
php artisan migrate:status
php artisan migrate --force
php artisan db:seed --class=KinshipTypeSeeder --force
php artisan db:seed --class=ServiceCatalogSeeder --force
php artisan config:cache
php artisan app:key-check
php artisan route:cache
php artisan view:cache
```

`app:database-check` debe mostrar `Connection: mysql` y el nombre esperado de la base. `migrate` aplica solo las migraciones pendientes. `KinshipTypeSeeder` usa `upsert` sobre el índice único `code`: repetirlo actualiza el catálogo sin duplicarlo. **No ejecutes `db:seed` sin `--class` ni `migrate --seed`**: `DatabaseSeeder` crea un usuario de prueba y queda fuera de producción. Después de un despliegue comprueba `/up`, registro/inicio de sesión, creación de familiares y descarga de un documento. Las migraciones deben ejecutarse con el volumen ya montado y antes de servir solicitudes nuevas.

En despliegues manuales posteriores aplica las migraciones pendientes con `migrate --force` y ejecuta `php artisan db:seed --class=ServiceCatalogSeeder --force` para [actualizar el catálogo](portada.md#persistencia-e-importación). Cada versión se aplica una sola vez. El contenedor ya ejecuta ambos pasos al arrancar. No ejecutes migraciones contra MySQL durante la construcción si las variables o la red de producción solo existen en ejecución. Con `SESSION_DRIVER=database` las sesiones sobreviven al reemplazo de contenedor. La migración existente crea `sessions`. `QUEUE_CONNECTION=sync` evita depender de un worker para estas funciones.

## Datos y acceso

`app:key-check` valida la clave activa sin imprimirla ni escribir archivos. En producción exige que `APP_KEY` esté disponible en el entorno y detecta una caché distinta a esa variable. Ejecuta `config:cache` en el contenedor final, con las variables de ejecución de Coolify presentes; una caché creada durante el build puede contener una clave vacía o antigua. No se ha activado ningún disparador de despliegue ni comando remoto en Coolify desde esta copia local.

- `family_trees.people` conserva las personas, fechas, miniaturas y vínculos que usa la gráfica existente. Las revisiones evitan sobrescribir cambios de colaboradores.
- `family_profiles` guarda las historias y metadatos de documentos por árbol/persona; `family_assets` enlaza archivos privados, MIME, tamaño y nombre original. Las escrituras usan la conexión activa y transacciones, con revisión por perfil. Los archivos nunca se aceptan como rutas elegidas por el cliente.
- Todas las consultas, escrituras, importaciones y descargas requieren sesión y pertenencia al árbol en `family_members`. Los colaboradores autorizados pueden editar. Se rechazan progenitores cíclicos, relaciones inexistentes, revisiones antiguas y archivos inválidos. Máximos: 33 imágenes y 5 documentos por persona, 20 MB por archivo, 40 megapíxeles por imagen. Configura `upload_max_filesize` al menos a `20M`, `post_max_size` al menos a `800M`, `max_file_uploads` al menos a `38` y el límite de petición del proxy acorde si quieres admitir un lote completo de 38 archivos. Son máximos, no un requisito de subir todo en una petición.
- Los negocios, productos, ventas, movimientos y cortes también se guardan en la conexión activa, privados del propietario. La migración `2026_12_12_020000_create_business_workspace` forma parte de `migrate --force`. No hay seeder de negocios ficticios. Consulta [negocios e importación financiera](businesses.md). Los colaboradores del árbol no reciben acceso a estos datos.

## Importación explícita del navegador

Entra en tu cuenta, selecciona el árbol destino y pulsa **Importar familiares de este navegador**. El formulario distingue la demostración de la copia anterior de tu cuenta y avisa que la demo contiene personas ficticias.

Formatos reconocidos: `localStorage['raices-demo-v1'].people`, la copia de `jauservice-user-{id}` preservada en `jauservice-user-{id}-legacy`, e IndexedDB `jauservice-memories` / `jauservice-memories-{usuario}-{árbol}`, almacén `profiles` con `{id, stories, documents}` y adjuntos Blob. No se borra ni modifica el origen. La gráfica sigue usando el mismo formato de personas.

La base registra la correspondencia entre origen/persona y persona destino (`family_imports`). Se remapean madre, padre, parejas y sus etiquetas; se conservan campos antiguos como `legacyParent` y se reporta si falta decidir si era madre o padre. Nunca se importan vínculos de acceso `userId`. Al repetir desde el mismo origen y usuario/árbol no se agregan personas ni historias/documentos ya importados y no se pisan sus ediciones en el servidor. No borres la clave `jauservice-import-source-*` del navegador: identifica el origen para los reintentos. No se intenta deduplicar personas por nombre entre orígenes distintos.

Si la copia anterior de tu cuenta ya tiene esas personas en el árbol destino y solo le faltan sus recuerdos locales, marca **Vincular recuerdos a personas que ya existen con el mismo identificador y nombre** antes de la primera importación. Es una elección explícita y solo se aplica al origen de tu cuenta: las coincidencias conservan los datos del servidor, sin crear otra persona. La demostración siempre se copia como personas nuevas. Revisa el árbol destino antes de elegir esta opción.

El resumen informa personas nuevas/omitidas, historias, imágenes y documentos nuevos y errores pendientes por persona. Si falla un archivo, las personas ya importadas permanecen; repite para reintentar recuerdos. Los documentos no encontrados en este navegador no pueden recuperarse desde otro equipo. Importaciones realizadas con la versión anterior no tienen correspondencias y pueden requerir reconciliación manual; esta versión no adivina coincidencias por nombre.

**El primer despliegue crea el esquema y el catálogo, sin copiar tus datos locales.** SQLite y MySQL son bases independientes. Llevar datos del equipo a producción requiere una operación posterior, explícita y con respaldo. El almacenamiento del navegador se separa por origen (dominio/puerto): producción no puede leer el `localStorage` o IndexedDB de `127.0.0.1`. Esta importación funciona en el origen donde están los datos y no es un traslado automático entre servidores. No copies directamente el archivo SQLite sobre MySQL.

## Verificación reproducible

```powershell
& C:/xampp/php/php.exe artisan test
node tests/collaboration-ui.cjs
node tests/prototype.cjs
node tests/profile-photo.cjs
node tests/family-dates.cjs
node tests/business-sales.cjs
node tests/family-demo.mjs
node tests/family-network.mjs
node tests/family-filters.mjs
node tests/image-lossless.mjs
```

PHPUnit usa SQLite `:memory:`. Para MySQL usa exclusivamente una base vacía dedicada a pruebas con nombre terminado en `_test` o `_testing`, usuario limitado a esa base y `APP_ENV=testing`; nunca las credenciales de producción. Consulta `tests/run-mysql.php`. La suite puede recrear el esquema de esa base de prueba. Ambas ejecuciones deben incluir las mismas migraciones, catálogo repetido, vínculos, aislamiento de cuentas, archivos y repetición de importación.

Ejemplo para un MySQL de pruebas ya creado:

```powershell
$env:TEST_DB_DATABASE='jauservice_test'
$env:TEST_DB_HOST='127.0.0.1'
$env:TEST_DB_PORT='3306'
$env:TEST_DB_USERNAME='jauservice_test'
$env:TEST_DB_PASSWORD='credencial-del-usuario-de-pruebas'
& C:/xampp/php/php.exe tests/run-mysql.php
```

`tests/TestCase.php` rechaza una conexión fuera de esas bases aisladas antes de ejecutar `RefreshDatabase`. El runner MySQL verifica que no sea MariaDB y exige realmente el driver `mysql`.

La prueba de navegador requiere `playwright-core`, Chrome y Edge (rutas configurables con `TEST_CHROME` y `TEST_EDGE`). Las pruebas de interfaz previas requieren `jsdom`; son herramientas de desarrollo, no dependencias de ejecución del sitio. En una terminal inicia `php tests/serve-browser-tests.php` (SQLite temporal) o `php tests/serve-browser-tests.php --mysql` (variables `TEST_DB_*` de otra base dedicada a navegador). En otra ejecuta `node tests/browser-persistence.cjs` y `node tests/browser-business-persistence.cjs`. El servidor aislado usa `127.0.0.1:18080`, sesiones separadas, archivos temporales y un directorio de subidas propio; detenlo al terminar. No apuntes el script al servidor local normal ni a producción.

Referencias: [Laravel 12: bases de datos](https://laravel.com/docs/12.x/database), [migraciones](https://laravel.com/docs/12.x/migrations), [MySQL en Coolify](https://coolify.io/docs/databases/mysql), [volúmenes de aplicaciones](https://coolify.io/docs/applications/configuration/persistent-storage).
