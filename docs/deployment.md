# Separación de local y producción y preparación automática

El código es el mismo en los dos entornos. La configuración, las bases, las claves, los archivos y los logs pertenecen a cada entorno. No se copia `.env` ni SQLite a producción.

| Aspecto | Local | Producción |
| --- | --- | --- |
| Arranque | `./start-local.ps1` o `php artisan serve` | `Dockerfile` y `docker/entrypoint.sh` |
| Configuración | `.env` existente del equipo | Variables de ejecución de Coolify |
| Base | SQLite existente, con sus datos | MySQL y volumen propios de Coolify |
| Clave | `APP_KEY` local | `APP_KEY` ya existente en Coolify |
| URL | HTTP y puerto local | `https://jauservice.com` |
| Migraciones | Manuales, después de respaldar SQLite | Pendientes, antes de iniciar Apache |
| Catálogos | `KinshipTypeSeeder` y `ServiceCatalogSeeder` | Ambos se ejecutan en cada arranque. Cada versión de los servicios se aplica una sola vez. |

## Qué ejecuta automáticamente el contenedor

1. Rechaza un arranque con un entorno distinto de producción, SQLite o sin `APP_KEY`.
2. Crea los directorios de almacenamiento/caché y permite al usuario PHP escribirlos. No borra sus archivos.
3. Limpia la caché de configuración del contenedor antes de iniciar otro proceso PHP con las variables actuales.
4. Ejecuta `php artisan app:production-prepare --no-interaction` como `www-data`.
5. Solo si todo termina correctamente arranca Apache, que sirve exclusivamente `/app/public` en el puerto 80.

`app:production-prepare` comprueba producción, debug desactivado, URLs HTTPS, clave válida, directorios y conexión MySQL efectiva. También rechaza una `DB_URL` que cambie el motor a SQLite. Obtiene un bloqueo MySQL de preparación por base de datos, disponible incluso antes de crear las tablas de caché, para evitar dos despliegues simultáneos sobre el mismo esquema.

Con el bloqueo adquirido aplica `migrate --force`, ejecuta `KinshipTypeSeeder` y `ServiceCatalogSeeder`, construye `config:cache`, vuelve a comprobar la clave y construye las cachés de rutas y vistas. La [importación del catálogo público](portada.md#persistencia-e-importación) requiere que el volumen con el JSON anterior esté montado desde el primer arranque si se desea conservarlo. Libera el bloqueo al terminar. El tiempo de espera del bloqueo es de 120 segundos; el comando admite `--lock-timeout=0..600`. Una ejecución que falla devuelve código distinto de cero y el entrypoint no inicia Apache.

No ejecuta `DatabaseSeeder`, no genera una clave, no crea usuarios ficticios y no usa operaciones de limpieza de bases. Las migraciones MySQL pueden incluir DDL no transaccional: si una migración nueva falla, no se promete revertir automáticamente lo ya ejecutado. Respalda producción antes de cambios de esquema y utiliza migraciones compatibles con la versión que aún pueda estar atendiendo solicitudes.

## Ajustes únicos en Coolify

Estos ajustes se guardan en el panel de Coolify; un archivo del repositorio no puede cambiarlos por sí solo:

| Ajuste | Valor |
| --- | --- |
| Repositorio | `jurgenkc93/jauservice` |
| Rama | `main` |
| Build Pack / Build strategy | `Dockerfile` |
| Base Directory | `/` |
| Dockerfile Location | `/Dockerfile` (Dockerfile de la raíz) |
| Puerto del contenedor | `80` |
| Dominio | `https://jauservice.com` |
| Comando personalizado de arranque | Vacío: conservar el entrypoint y CMD de la imagen |
| Comandos de migración Pre/Post-deployment | Vacíos para esta imagen: ya los ejecuta el entrypoint |
| Health check | `/up`, puerto 80; arranque con margen de 180 segundos |
| Volumen de adjuntos de la aplicación | `/app/storage/app/private` |
| Volumen del recurso MySQL | `/var/lib/mysql`, administrado en el recurso MySQL |

Configura las variables de `.env.production.example` como **disponibles en ejecución**. Conserva `APP_KEY` y completa el host privado, base, usuario y contraseña de MySQL; la aplicación y MySQL deben compartir la red de destino. El build no requiere esos secretos ni acceso a la base. No montes el `.env` ni el SQLite local. Si la imagen anterior usaba otra ruta para los adjuntos, revisa su volumen y conserva su contenido antes de cambiar el destino: esta configuración no mueve archivos de otro volumen automáticamente.

El Dockerfile instala PHP 8.3, Apache, PDO MySQL y las extensiones necesarias. Composer instala dependencias de producción sin ejecutar scripts de inicialización; el build no genera claves, migra ni cachea configuración de ejecución. `.dockerignore` excluye `.env*`, SQLite, respaldos/archivos locales de `storage`, `tmp`, herramientas de `.setup`, dependencias del equipo y cachés locales. Los módulos JS, CSS y WASM públicos sí se incluyen.

Para desplegar al publicar cambios en `main`, usa la conexión GitHub App o el webhook del repositorio y selecciona **Auto deploy → Deploy on push (webhooks)**. Haz un primer despliegue después de publicar estos archivos. La preparación y las migraciones se ejecutarán en cada contenedor nuevo sin comandos manuales. La clave de aplicación no es un token de la API de Coolify y no se usa para activar webhooks.

## Comprobaciones y CI

`.github/workflows/ci.yml` se ejecuta en pushes y pull requests hacia `main`. Prueba:

- Primer arranque y repetición de la preparación en un MySQL vacío aislado.
- Suite de aplicación en SQLite en memoria y MySQL aislado.
- Pruebas JavaScript existentes y referencias de recursos públicos.
- Construcción de la imagen en Linux, exclusión real de archivos locales y rechazo de arranques locales/SQLite.
- Arranque del contenedor con MySQL, recursos públicos HTTPS y segundo contenedor con el mismo volumen privado.

El workflow no contiene credenciales reales, no publica imágenes ni llama a Coolify. Su clave y contraseñas son fixtures desechables de CI. La opción nativa de Auto Deploy de Coolify reacciona al push y no espera este workflow: si quieres condicionar el despliegue a que CI termine, deja Auto Deploy nativo desactivado y configura después un disparador de despliegue autenticado como fase posterior a las comprobaciones. No se ha activado ese disparador desde esta copia.

Prueba local de protección: `php artisan app:production-prepare` debe rechazar el entorno local sin resolver una conexión. Para probar la preparación real usa `php tests/production-prepare.php` con `TEST_DB_*` de una **base MySQL vacía dedicada terminada en `_test`**. El runner no borra una base existente y coloca cachés y logs en `tmp/deploy-test-*`. La clave de esa prueba es efímera; nunca la usa producción.

En una máquina con Docker puedes ejecutar `docker build -t jauservice-production .`. No lo ejecutes como alternativa al arranque local SQLite: la imagen es exclusivamente de producción y necesita variables MySQL de ejecución.

Referencias: [Dockerfile en Coolify](https://coolify.io/docs/applications/builds/dockerfile), [GitHub Auto Deploy](https://coolify.io/docs/applications/sources/github/auto-deploy).
