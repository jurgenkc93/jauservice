# Usuarios y administradores

| Sección | Usuario normal | Administrador |
| --- | --- | --- |
| Árbol, personas, historias y documentos de sus árboles | Sí | Sí |
| Cuenta e invitaciones | Sí | Sí |
| Vista general financiera | No | Sí |
| Negocios, productos, ventas, movimientos, cortes e imágenes | No | Sí |

Los permisos se verifican en Laravel mediante `auth` y `admin`, además de ocultar los menús. Las API financieras también exigen administrador. Una cuenta normal recibe 403 y su sesión enviada a la interfaz no incluye datos financieros. La raíz `/` la redirige a `/familia`.

El administrador conserva el acceso únicamente a sus negocios y a los árboles de los que es miembro. El rol no permite consultar información de otras cuentas. La membresía de propietario/colaborador del árbol es independiente de este rol.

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

## Pruebas

`AdminRolesTest` verifica registro sin escalada de privilegios, páginas/API restringidas, árbol accesible a ambos roles, aislamiento entre administradores y comandos de creación/promoción sin duplicados. Usa bases aisladas como el resto de la suite.

Con `php tests/serve-browser-tests.php` o su variante `--mysql`, ejecuta `node tests/browser-roles.cjs`. El servidor de pruebas crea dos administradores exclusivos de su base aislada; `tests/browser-business-persistence.cjs` usa esas cuentas para verificar finanzas e imágenes. Las pruebas del árbol siguen usando usuarios normales. Las identidades temporales están en `tmp/browser-test-accounts.json`, excluido de Git y de la imagen de producción.
