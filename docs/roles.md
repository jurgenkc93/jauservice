# Usuarios, personas de confianza, administradores y Superadmin

| Sección | Usuario normal | Persona de confianza | Administrador | Superadmin |
| --- | --- | --- | --- | --- |
| Mi familia, personas, historias, documentos e invitaciones | Sí | Sí | Sí | Sí |
| Configuración de su cuenta | Sí | Sí | Sí | Sí |
| Vista general, negocios, ventas, movimientos y cortes | No | Sí | Sí | Sí |
| Administrar usuarios y asignar roles ordinarios | No | No | Sí | Sí |
| [Administrar catálogos y paquetes de la portada](portada.md) | No | No | No | Sí |
| [Clientes, trabajos y cotizaciones](cotizaciones.md) | No | No | No | Sí, solo sus registros |

## Superadmin protegido

Superadmin conserva los accesos del administrador y está protegido frente a cambios desde Usuarios. Ningún administrador puede editar su nombre/correo, cambiarle contraseña o rol, bloquearlo ni eliminarlo; las API rechazan esas operaciones aunque se envíen directamente. Tampoco puede hacerlo otro Superadmin desde Usuarios. El propietario edita sus datos y contraseña desde Mi cuenta, sin perder el rol.

El rol se concede exclusivamente mediante consola, nunca mediante registro público o el formulario de usuarios. `is_superadmin` no admite asignación masiva. Repetir la promoción no duplica cuentas, no cambia la contraseña y no revoca sesiones de nuevo. La promoción inicial sí revoca sesiones anteriores; hay que volver a iniciar sesión. `app:admin` nunca degrada un Superadmin.

Después de desplegar esta versión en Coolify, ejecuta dentro de `/app`:

```sh
php artisan app:superadmin jurgenkc@gmail.com
```

Si todavía no existe esa cuenta en producción:

```sh
php artisan app:superadmin jurgenkc@gmail.com --create --name="test"
```

La creación solicita una contraseña nueva y confirmación ocultas, con las validaciones normales de producción. La promoción de una cuenta existente conserva su contraseña y datos. La migración `2026_12_18_000000_add_superadmin_role` se aplica mediante el arranque de producción existente. No hay un seeder que cree o promueva cuentas automáticamente.

La cuenta `jurgenkc@gmail.com` fue promovida únicamente en el SQLite local, después de respaldar y verificar la base. Ejecutar el comando en Coolify es una operación separada sobre MySQL.

Los permisos se verifican en Laravel mediante `auth`, `family`, `finance` y `admin`, además de adaptar los menús. La raíz `/` siempre muestra la portada pública. Tras entrar por `/login`, los usuarios normales van a `/familia`. Personas de confianza y administradores ingresan a la vista general financiera en `/inicio` y también tienen Mi familia en el menú y en su cuenta. Todos los roles pueden usar las API familiares, siempre restringidos a sus árboles propios o compartidos. La vista general financiera muestra proyectos y dinero, sin tarjetas de familia.

El rol **Persona de confianza** se asigna en **Usuarios → Crear/Editar → Rol**. Está pensado para gente cercana, sin exigir parentesco ni invitación a un árbol. Sus finanzas siguen siendo privadas por cuenta: asignar el rol no comparte automáticamente negocios de otra persona. Los administradores gestionan cuentas y sus propias finanzas. Mi familia está disponible para todos los roles; cambiar de rol conserva sus árboles y membresías. La membresía familiar por sí sola no concede permisos financieros. El registro público siempre crea usuarios normales.

La columna `access_role` distingue usuarios y personas de confianza; la condición de administrador existente se conserva. Cambiar roles desde Usuarios revoca sesiones antiguas. No se convierten cuentas existentes automáticamente a Persona de confianza.

## Preferencias y sesiones de mi cuenta

En **Mi cuenta** los tres roles pueden editar nombre y correo con su contraseña actual, elegir formato regional `es-MX`/`en-US`, zona horaria, revisar sesiones recientes y cerrar las demás sin cambiar la contraseña. Cambiar el correo revoca las demás sesiones, conserva la actual y permite ingresar con el nuevo correo; no renombra perfiles genealógicos existentes.

El formato regional afecta fechas, calendarios e importes, manteniendo MXN. Los textos de navegación continúan en español. La zona horaria de la cuenta determina el día del calendario financiero y la hora de actividad de las sesiones. Las fechas familiares no cambian de día.

En **Tareas**, el reloj, los comentarios, las fechas sugeridas, los vencimientos y el indicador de hoy en Gantt usan la zona horaria del navegador. Las fechas de inicio y fin guardadas se mantienen al cambiar de zona.

El listado de sesiones es privado, muestra dispositivo, IP y última actividad cuando está disponible, y nunca entrega identificadores de sesión ni contenido interno. Cerrar otras sesiones exige la contraseña actual y conserva esta mediante renovación de sesión/CSRF. Las preferencias y el perfil usan revisión para evitar sobrescribir cambios de otra pestaña. Revisa o recarga la configuración ante un conflicto 409.

## Promover una cuenta existente

En la terminal del contenedor de Coolify, dentro de `/app`, después de desplegar esta versión:

```sh
php artisan app:admin tu-correo@ejemplo.com
```

Se conserva su contraseña, árbol y datos financieros. Repetir el comando no duplica usuarios ni árboles. No se necesita otra APP_KEY.

## Crear una cuenta administradora

```sh
php artisan app:admin admin@ejemplo.com --create --name="Administrador"
```

Introduce una contraseña de 10 a 128 caracteres y su confirmación cuando la terminal lo solicite. La contraseña se introduce oculta; no se pasa como argumento ni se imprime. La cuenta nueva incluye su árbol y perfil inicial. Si la cuenta ya existe, se promueve conservando su nombre y contraseña. La creación requiere una terminal interactiva.

En XAMPP, desde la carpeta del proyecto, utiliza `C:\xampp\php\php.exe` en lugar de `php`.

## Migración y seguridad

La migración `2026_12_14_000000_add_admin_role_to_users` agrega `is_admin` con valor falso por defecto. **Las cuentas existentes quedan como usuarios normales** hasta promover explícitamente la que corresponda. Sus datos se conservan. El registro público siempre crea usuarios normales: enviar `is_admin`, `isAdmin` o `role` no concede privilegios. Ese campo no admite asignación masiva.

No se crean administradores mediante seeders de producción ni se incluye una contraseña predeterminada. El comando usa la conexión activa: ejecutarlo localmente no modifica MySQL de Coolify. El arranque de producción aplica la migración al desplegar esta versión; la promoción se realiza por separado en la terminal de producción.

Se registran `account.admin.granted` y el resultado del comando sin correo, contraseña ni contenido personal.

## Cambiar la contraseña de mi cuenta

Usuarios normales y administradores tienen **Mi cuenta → Configuración de cuenta → Cambiar contraseña** en `/login` al estar autenticados. Se solicita la contraseña actual, una nueva distinta y su confirmación. Se aplica la misma política de contraseñas del registro y la administración, con 5 solicitudes de cambio por minuto por cuenta.

El cambio afecta únicamente a la cuenta autenticada. Renueva el identificador y token CSRF de su sesión, conserva esa sesión y revoca las demás. La contraseña anterior deja de servir para entrar. El formulario limpia los campos tras guardar y actualiza el token usado por las otras acciones sin exigir recargar la página. Se registra `account.password.changed` sin contraseñas ni tokens.

`AccountPasswordTest` verifica permisos, contraseña actual/confirmación/fortaleza, rechazo de reutilización, límite, CSRF y revocación para ambos roles. `tests/browser-account-password.cjs` comprueba el formulario con dos sesiones y el cierre de sesión usando el nuevo token CSRF.

## Administración de usuarios y seguridad de acceso

Los administradores disponen del menú **Usuarios** (`/usuarios`). Incluye búsqueda, paginación, creación, edición del nombre/correo/rol y contraseña opcional, bloqueo/desbloqueo y eliminación. Las páginas y todas las API `/api/users` exigen administrador activo. Los formularios requieren la contraseña actual del administrador; los cambios llevan revisión para rechazar ediciones desactualizadas con 409.

La creación incluye un árbol propio. Cambiar los datos de la cuenta no reescribe los perfiles genealógicos existentes. No es posible bloquearse, eliminarse o quitarse el rol propio, y las transacciones protegen la existencia de un administrador activo.

Eliminar realiza una baja lógica: revoca el acceso y oculta la cuenta del listado, conservando árboles, documentos e historiales. El correo queda reservado; no se reutiliza ni se restaura la cuenta desde este panel. Bloquear conserva la cuenta visible para permitir desbloquearla. Desbloquear exige un nuevo inicio de sesión y no recupera sesiones anteriores.

Los cambios de correo, contraseña, rol, bloqueo o eliminación incrementan una versión de autenticación; las sesiones antiguas se rechazan en la siguiente petición con cualquier driver de sesión. Con sesiones en base también se eliminan sus registros. Al editar su propia cuenta, el administrador conserva solo su sesión actual. El comando `app:admin` también revoca sesiones al conceder permisos y rechaza cuentas bloqueadas/eliminadas.

Las contraseñas nuevas requieren al menos 10 caracteres, mayúsculas, minúsculas y números, confirmación y máximo 128 caracteres. Con bcrypt se rechazan valores de más de 72 bytes para evitar truncamiento, además de caracteres nulos. Las contraseñas existentes no se sustituyen automáticamente. El login normaliza el correo, limita entradas y devuelve el mismo error para credenciales incorrectas, cuentas bloqueadas, eliminadas o inexistentes. Se permiten 5 intentos por correo/minuto y 20 por IP/minuto; el exceso responde 429 con `Retry-After`. Usa `CACHE_STORE=database` en producción para mantener esos contadores entre peticiones/instancias.

Se mantienen CSRF, regeneración de sesión, cookies de producción seguras/HTTP-only y respuestas privadas sin caché. Las API devuelven únicamente campos de administración, nunca hashes, tokens o versiones internas de autenticación. Los logs registran acciones e identificadores sin nombres, correos ni contraseñas.

La migración `2026_12_15_000000_add_account_security` agrega bloqueo, versiones y eliminación lógica sin borrar usuarios. El arranque de Coolify la aplica al desplegar esta versión. No requiere otra APP_KEY ni trasladar datos locales.

Ejecuta `node tests/browser-user-management.cjs` con el servidor aislado para comprobar el recorrido real y el límite del login; ese servidor usa caché persistente en su base de prueba. `UserManagementTest` y `LoginSecurityTest` cubren validaciones, permisos, sesiones, CSRF, límites y privacidad de logs.

## Pruebas anteriores de roles

`AdminRolesTest` verifica registro sin escalada de privilegios, páginas/API restringidas, árbol accesible a ambos roles, aislamiento entre administradores y comandos de creación/promoción sin duplicados. Usa bases aisladas como el resto de la suite.

Con `php tests/serve-browser-tests.php` o su variante `--mysql`, ejecuta `node tests/browser-roles.cjs`. El servidor de pruebas crea dos administradores exclusivos de su base aislada; `tests/browser-business-persistence.cjs` usa esas cuentas para verificar finanzas e imágenes. Las pruebas del árbol siguen usando usuarios normales. Las identidades temporales están en `tmp/browser-test-accounts.json`, excluido de Git y de la imagen de producción.
