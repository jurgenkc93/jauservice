# Verificación del 12 de diciembre de 2026

Trabajo realizado en `main`, conservando los cambios locales preexistentes. No se publicó ni se trasladaron datos locales a producción.

| Comprobación | SQLite | MySQL |
| --- | --- | --- |
| Motor de pruebas | PDO SQLite, `:memory:` y archivo temporal de navegador | MySQL Community Server 8.4.13, actualización 8.4.13.1; driver PDO `mysql` |
| Suite PHP completa, incluyendo negocios | 17 pruebas, 267 aserciones, aprobadas | Las mismas 17 pruebas y 267 aserciones, aprobadas |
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
