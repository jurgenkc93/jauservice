# JauService · Contexto para automatización empresarial multimarca

**Auditoría técnica y funcional del árbol de trabajo local · 23 de diciembre de 2026**  
**Destino** Equipo de diseño de Laravel y n8n y asistente que recibirá el contexto.  
**Alcance** Código disponible, incluidos cambios locales sin confirmar, y metadatos del archivo SQLite local. Sin acceso a producción.

**Guía de lectura**

- Para transferir contexto rápidamente, empezar por [14. Resumen técnico para transferencia de contexto a ChatGPT](#seccion-14) y [7. Gestión multinegocio](#seccion-7).
- Para comprobar el estado actual, consultar [1. Resumen ejecutivo](#seccion-1) · [2. Arquitectura actual](#seccion-2) · [3. Diccionario de datos](#seccion-3) · [4. Diagramas entidad-relación](#seccion-4) · [5. Módulos existentes](#seccion-5) · [6. APIs e integraciones](#seccion-6).
- Para estudiar la evolución, consultar [8. Matriz de reutilización](#seccion-8) · [9. Análisis de alternativas](#seccion-9) · [10. Recomendaciones técnicas](#seccion-10) · [11. Riesgos y dependencias](#seccion-11) · [12. Información pendiente de confirmar](#seccion-12) · [13. Referencias a archivos relevantes del proyecto](#seccion-13).

<a id="seccion-1"></a>

## 1. Resumen ejecutivo

**JauService puede servir de panel central si se introduce un dominio de marcas con permisos y contratos de integración propios.** Ya distingue usuarios, propietarios, negocios y colaboradores. También permite crear tareas, gestionar contenido web y calcular propuestas. La estructura actual separa principalmente finanzas y trabajo por proyecto. Faltan el aislamiento del contexto de IA, las versiones creativas, las aprobaciones editoriales y la publicación multicanal.

| Evidencia cuantitativa | Resultado |
| --- | --- |
| Esquema local | 39 tablas, 333 columnas, 38 FK declaradas, 41 índices físicos enumerados por SQLite |
| Fuente de estructura | 27 migraciones de aplicación, 38 tablas propias del historial de migraciones y 1 tabla de registro del framework |
| Acceso a datos | 9 clases Eloquent propias, Query Builder y documentos serializados |
| Inventario funcional | 40 capacidades evaluadas. 22 implementadas, 10 parciales, 2 solo estructurales, 5 ausentes, 1 no verificable |
| Superficie HTTP | 106 combinaciones explícitas de método y ruta en `routes/web.php`, 47 de ellas bajo `/api/`. Salud aparte en `/up` |
| Integración con n8n | Sin contrato servidor a servidor, webhook de negocio ni consumidor de automatizaciones identificado |

### Hallazgos que condicionan el diseño

1. El **propietario del espacio** y el **negocio** son dimensiones distintas. Un mismo propietario puede tener varios proyectos. La interfaz y algunas relaciones usan identificadores de cliente válidos únicamente dentro de un propietario. No enviar un número de negocio aislado a n8n.
2. Los productos vendidos sí pertenecen a proyectos. El catálogo de servicios, el portafolio, las demos y los ajustes del cotizador son globales. Los clientes comerciales dependen de una cuenta. Se necesitan decisiones explícitas para relacionarlos con marcas.
3. La API interna sirve al navegador. Publicar contenido en portafolio implica actualizar JauService. No publica en redes sociales. Las rutas JSON privadas requieren sesión y controles web.
4. **Propuesta reversible**. Probar un módulo independiente dentro de Laravel para gobierno de marcas y aprobaciones, con n8n como orquestador y un trabajador local opcional. Empezar por una campaña de prueba sin cuentas sociales reales. La sección 9 compara alternativas.
5. Los nombres JauService, Cervecería Küster, Cervecería Kaiser, KeMenuQR, Panadería y futuros negocios provienen del encargo. No se verificó su existencia como filas, su titularidad ni la relación entre marcas y empresas.

### Método y límites

Los apartados 2 a 7 describen código y estructura observados. Las inferencias operativas se identifican como tales. Los apartados 8 a 12 evalúan posibilidades y propuestas. Las referencias y la síntesis de transferencia cierran el informe. Los hechos describen esta copia local y no certifican un despliegue.

Se leyeron fuentes, configuración técnica no sensible, declaraciones de migración, modelos, seeders y nombres de pruebas. La inspección de SQLite utilizó PDO con apertura explícita de solo lectura. Se usaron `sqlite_schema`, `table_xinfo`, `foreign_key_list`, `index_list`, `index_info` y la versión del motor. No se consultaron registros de aplicación, historial de ejecución de migraciones, archivos personales ni contenido de sesiones. No se arrancó Laravel, no se ejecutaron comandos Artisan, pruebas, migraciones, cargas de datos ni comunicaciones externas. Tampoco se comprobó la capacidad del hardware. Los nombres de campos y parámetros sensibles se documentan exclusivamente como identificadores estructurales. No se reproducen valores reales.

<a id="seccion-2"></a>

## 2. Arquitectura actual

### 2.1 Pila y organización comprobadas

| Capa | Evidencia | Lectura para el diseño |
| --- | --- | --- |
| Framework | Laravel **12.75.0** según `composer.lock` y la constante instalada de Application. Restricción `^12.0`. PHP requerido `^8.2` | La aplicación es un monolito web organizado por funcionalidades, sin paquetes de módulos autónomos detectados. |
| Ejecución | PHP CLI local **8.2.12** de XAMPP. Imagen prevista en Dockerfile `php:8.3-apache-bookworm`, Composer 2 y extensiones pdo_mysql, intl, zip, bcmath | No inferir la versión del servidor real a partir del CLI. El contenedor utiliza Apache y expone el puerto 80. |
| Entrada | `bootstrap/app.php` registra web, consola y salud. `routes/web.php` mezcla grupos de controladores y un cierre que prepara el espacio | El cierre hidrata cuenta, árboles, miembros, finanzas autorizadas y tablero. No conviene serializar ese objeto completo para IA. |
| Presentación | Blade, CSS y JavaScript de navegador en `public`. Bootstrap 5.3.9, jsPDF 4.2.1, Flatpickr 4.6.13, D3 7.9.0, family-chart 0.9.0, @jsquash/webp 1.5.0 y WebAssembly según `public/vendor/README.md` | Vistas dedicadas junto a una pantalla de trabajo con navegación en JS, fetch, formularios y generación de PDF local. No hay manifiesto package.json en la raíz. |
| Lógica | Controladores en `app/Http/Controllers`, servicios en `app/Services`, reglas de acceso, validación y auditoría en `app/Support` | Hay transacciones, bloqueos y revisiones explícitas. Las reglas están repartidas entre servicios y controladores. |
| Datos | SQLite local, motor **3.39.2** vía PDO. Configuración local sin sustitución de la ruta predeterminada `database/database.sqlite`. Eloquent y Query Builder | No hay una clase por tabla. Varias representaciones se guardan como JSON en texto, además de columnas de consulta y control. |
| Sesión, caché y cola | Selección local `file`, `file` y `sync` respectivamente. Correo `log` | Las tablas de infraestructura pueden existir sin estar en uso activo. La presencia de una tabla de cola no implica un trabajador ejecutándose. |
| Operación | Dockerfile, `docker/entrypoint.sh`, `ProductionPrepare`, documentación Coolify y flujo CI | La preparación de producción valida entorno de producción, depuración apagada y MySQL. Incluye bloqueo, migraciones, dos seeders y cachés. CI contempla SQLite y MySQL 8.4. No se verificó el servidor remoto. |

La arquitectura es de base compartida y autorización por consulta. No se encontró middleware universal de inquilino, base por empresa ni una relación de marca aplicada sistemáticamente. Los datos financieros se escriben como estado agregado. El catálogo y los documentos tienen mecanismos de edición y revisión propios.

### 2.2 Autenticación, permisos y superficie pública

El guard `web` usa sesiones y proveedor Eloquent de `User`. El alta y el acceso se resuelven en FamilyCollaborationController. CreateAccount crea también un árbol y una membresía de propietario. El inicio verifica la cuenta activa, regenera sesión y guarda la versión de autenticación. La salida invalida sesión y renueva la protección CSRF. RequireActiveAccount contrasta bloqueo, baja lógica y versión. Hay límites de acceso por cuenta e IP. La existencia de un campo de verificación de correo no demuestra verificación obligatoria.

| Actor o control | Alcance acreditado | Límite relevante |
| --- | --- | --- |
| Visitante | Portada, acceso y registro, demos visibles, entrada a portafolio protegido, cotizador de su sesión, liga manual válida y página de invitación | Conocer un identificador de cotización privada no otorga titularidad. Aceptar invitación requiere cuenta y destinatario coincidente. |
| `user` | Cuenta, familia activa por membresía, tareas y colaboración según espacio | En el propio espacio no administra finanzas. Si se le comparte un negocio accede en consulta a sus finanzas. |
| `trusted` | Facultades de usuario y administración de finanzas propias | No habilita administración de usuarios, catálogo o cotizaciones privadas de otro titular. |
| `admin` | Incluye finanzas propias, usuarios, portafolio y sitios de ejemplo | UserManagementController restringe cambios sobre superadmins, operaciones sobre la propia cuenta y pérdida del último administrador activo. |
| `superadmin` | También es admin. Gates `manage-catalog` y `manage-quotes` para catálogo, clientes, trabajos y reglas del cotizador | No equivale a permiso universal para leer carteras o espacios ajenos. Se aplican consultas por propietario. |
| Propietario y colaborador | Relación contextual evaluada por WorkspaceAccess. El propietario administra concesiones y flujo de estados | No hay roles creativos por negocio. El colaborador puede leer finanzas compartidas y participar en tareas conforme a autoría. |
| Familia | RequireFamilyUser comprueba cuenta activa. FamilyAccess exige membresía del árbol | Estos permisos no autorizan el uso de información familiar con fines comerciales. |

La precedencia de `User::accessRole()` es superadmin, admin, trusted y user. Se obtiene de dos indicadores y un campo de acceso. No se identificó un catálogo extensible de permisos de marca. Las preferencias de cuenta incluyen zona horaria e idioma. El cambio de perfil, preferencias y credenciales tiene rutas propias.

### 2.3 Fuentes externas y límites

Se identificaron enlaces de conversación WhatsApp, envío de correo con Laravel Mail, una referencia de tipografía externa y opciones de configuración de servicios. No se acreditó una conexión programática a WhatsApp Business, redes sociales, pasarelas financieras, proveedores de IA o n8n. El detalle de capacidades y almacenamiento se encuentra en 6.3 y 6.4.

<a id="seccion-3"></a>

## 3. Diccionario de datos

### 3.0 Conciliación de estructura y reglas de lectura

**Resultado comprobado.** Las 27 migraciones definen o modifican 38 tablas con 330 columnas. El repositorio de migraciones agrega una tabla con tres columnas. El catálogo de SQLite devuelve 39 tablas de usuario, 333 columnas, 38 FK y 41 índices físicos, de los que 5 respaldan PK, 28 son otros índices únicos y 8 son no únicos. No se observaron vistas, disparadores ni cláusulas CHECK en las tablas relevadas. Se excluyen objetos reservados `sqlite_%`.

Se contrastaron los bloques de creación y modificación, incluidos el método compartido `record` de M07 y los campos implícitos de fechas, baja lógica y sesión persistente. Se cotejaron nombres de tabla y columna, tipos traducidos a SQLite, nulabilidad, predeterminados normalizados, PK, referencias y acción de borrado, columnas y unicidad de índices. **No se encontraron discrepancias estructurales en esos atributos.** La tabla `migrations` la administra Laravel. No se verificaron lotes, integridad de filas, éxito de rellenos históricos, contenido inicial ni equivalencia con MySQL. El esquema local refleja el resultado de M27 aunque el archivo estuviera pendiente de incorporación a Git durante la revisión.

- **Blueprint** muestra el tipo previsto por Laravel. `string` sin longitud explícita se expresa con su tamaño normal de 255. `timestamps` genera dos marcas opcionales. `softDeletes` agrega la fecha opcional de baja. La columna de SQLite muestra el tipo realmente declarado. No deducir de SQLite que se preservan longitudes, signo o semántica JSON. `modes` se declara texto deliberadamente.
- **Admite NULL** indica opcionalidad física. Un “No” exige valor, salvo generación automática o predeterminado. Las reglas HTTP pueden ser más estrictas. En predeterminados, “—” indica ausencia de DEFAULT explícito. “Auto” indica el autoincremento, distinto de un DEFAULT. Las comillas de SQLite representan el literal registrado.
- **Claves e índices**. En cada tabla se indica la PK, cada FK saliente y su acción ON DELETE y las referencias entrantes. ON UPDATE es NO ACTION en las 38 FK. SQLite puede resolver una PK entera sin índice separado. Los nombres `sqlite_autoindex_*` son internos del motor. Las restricciones se describen según el DDL, sin probar escrituras ni el estado de ejecución de otras conexiones.
- **Modelo** se refiere a clases de `App\Models`. La ausencia de modelo propio no significa falta de uso. Las referencias M01 a M27 se resuelven en 13.1.

**Semillas y carga declarada.** DatabaseSeeder invoca KinshipTypeSeeder y ServiceCatalogSeeder. El primero hace upsert por código de parentesco. El segundo utiliza la versión de semilla 1, valida enlaces y parte del documento heredado `catalog.json` en el disco catalog o de `config/catalog.php` en primera carga. Su consolidación incorpora elementos de la oferta y compara campos anteriores para conservar ediciones. `catalog_state` diferencia versión de semilla y revisión de negocio. La configuración fuente contempla `sitios`, `informacion` y `sistemas` con 6, 4 y 4 paquetes. Esto describe definiciones, sin contar filas actuales. ExampleSiteSeeder es independiente, limitado a local y pruebas, con diez demos en borrador y verificación de clave y slug incluso entre eliminadas. Usa recursos de fixtures. M16, M20 y M27 inicializan registros de control o documento. M15 traslada permisos y M22 preserva el nombre del comprobante. No se ejecutó ninguna de estas operaciones.

### 3.1 Identidad, sesiones y operación

#### `users`

**Modelo** `User` · **Origen** M01, M09, M10, M11, M12, M13 · **PK** `id`

Cuenta global. Autenticación, perfil, permisos, bloqueo, eliminación lógica y revocación de sesiones. `auth_version` invalida autenticaciones previas y `account_revision` protege la edición. La cuenta se vincula lógicamente a sesiones, al perfil de persona y al historial del cotizador. Usada por CreateAccount, AccountSettingsController, UserManagementController y autorizaciones.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `name` | `string(255)` | `varchar` | No | — | — |
| `email` | `string(255)` | `varchar` | No | — | — |
| `email_verified_at` | `timestamp` | `datetime` | Sí | — | — |
| `password` | `string(255)` | `varchar` | No | — | — |
| `remember_token` | `string(100)` | `varchar` | Sí | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |
| `is_admin` | `boolean` | `tinyint(1)` | No | `'0'` | — |
| `is_blocked` | `boolean` | `tinyint(1)` | No | `'0'` | — |
| `auth_version` | `unsignedInteger` | `INTEGER` | No | `'1'` | — |
| `account_revision` | `unsignedInteger` | `INTEGER` | No | `'1'` | — |
| `deleted_at` | `timestamp` | `datetime` | Sí | — | — |
| `timezone` | `string(64)` | `varchar` | No | `'UTC'` | — |
| `locale` | `string(10)` | `varchar` | No | `'es-MX'` | — |
| `access_role` | `string(20)` | `varchar` | No | `'user'` | — |
| `is_superadmin` | `boolean` | `tinyint(1)` | No | `'0'` | — |

**Índices físicos** UNIQUE `users_email_unique` (`email`).

**FK entrantes** `business_closings.user_id`, `business_collaborators.user_id`, `business_imports.user_id`, `business_ledgers.user_id`, `business_movements.user_id`, `business_products.user_id`, `business_projects.user_id`, `business_sales.user_id`, `family_imports.user_id`, `family_invitations.created_by`, `family_members.user_id`, `family_trees.owner_id`, `quote_clients.user_id`, `workspace_collaborators.user_id`, `workspace_collaborators.owner_id`, `workspace_task_comments.author_id`, `workspace_task_workflows.owner_id`, `workspace_tasks.author_id`, `workspace_tasks.owner_id`.

#### `password_reset_tokens`

**Modelo** sin clase Eloquent propia · **Origen** M01 · **PK** `email`

Soporte estándar para recuperación por correo. El identificador de correo podría corresponder a users.email sin FK. No se encontró flujo web de recuperación. Cambiar contraseña con sesión activa es otro proceso.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `email` | `string(255)` | `varchar` | No | — | PK |
| `token` | `string(255)` | `varchar` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** PK `sqlite_autoindex_password_reset_tokens_1` (`email`).

**FK entrantes** ninguna.

#### `sessions`

**Modelo** sin clase Eloquent propia · **Origen** M01 · **PK** `id`

Persistencia del guard web cuando se usa el controlador de sesiones en base de datos. user_id es un enlace opcional e indexado, sin FK. AccountSettingsController solo enumera sesiones con ese controlador. En local el soporte es por archivo.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `string(255)` | `varchar` | No | — | PK |
| `user_id` | `foreignId` | `INTEGER` | Sí | — | — |
| `ip_address` | `string(45)` | `varchar` | Sí | — | — |
| `user_agent` | `text` | `TEXT` | Sí | — | — |
| `payload` | `longText` | `TEXT` | No | — | — |
| `last_activity` | `integer` | `INTEGER` | No | — | — |

**Índices físicos** INDEX `sessions_last_activity_index` (`last_activity`) · INDEX `sessions_user_id_index` (`user_id`) · PK `sqlite_autoindex_sessions_1` (`id`).

**FK entrantes** ninguna.

#### `cache`

**Modelo** sin clase Eloquent propia · **Origen** M02 · **PK** `key`

Caché clave/valor con expiración del proveedor database. Estructura de Laravel disponible, en local se seleccionan archivos. Sin vínculo empresarial.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `key` | `string(255)` | `varchar` | No | — | PK |
| `value` | `mediumText` | `TEXT` | No | — | — |
| `expiration` | `integer` | `INTEGER` | No | — | — |

**Índices físicos** INDEX `cache_expiration_index` (`expiration`) · PK `sqlite_autoindex_cache_1` (`key`).

**FK entrantes** ninguna.

#### `cache_locks`

**Modelo** sin clase Eloquent propia · **Origen** M02 · **PK** `key`

Bloqueos del almacén de caché database. owner representa al titular del bloqueo, no a users. Sin relación física con cache.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `key` | `string(255)` | `varchar` | No | — | PK |
| `owner` | `string(255)` | `varchar` | No | — | — |
| `expiration` | `integer` | `INTEGER` | No | — | — |

**Índices físicos** INDEX `cache_locks_expiration_index` (`expiration`) · PK `sqlite_autoindex_cache_locks_1` (`key`).

**FK entrantes** ninguna.

#### `jobs`

**Modelo** sin clase Eloquent propia · **Origen** M03 · **PK** `id`

Cola del controlador database. Intentos y tiempos de reserva/disponibilidad. Independiente de client_jobs. No se encontró un productor de trabajos de negocio propio.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `queue` | `string(255)` | `varchar` | No | — | — |
| `payload` | `longText` | `TEXT` | No | — | — |
| `attempts` | `unsignedTinyInteger` | `INTEGER` | No | — | — |
| `reserved_at` | `unsignedInteger` | `INTEGER` | Sí | — | — |
| `available_at` | `unsignedInteger` | `INTEGER` | No | — | — |
| `created_at` | `unsignedInteger` | `INTEGER` | No | — | — |

**Índices físicos** INDEX `jobs_queue_index` (`queue`).

**FK entrantes** ninguna.

#### `job_batches`

**Modelo** sin clase Eloquent propia · **Origen** M03 · **PK** `id`

Metadatos del procesamiento en lotes de Laravel. Contadores, identificadores fallidos y opciones serializadas. Sin FK a jobs. No se identificó uso funcional propio.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `string(255)` | `varchar` | No | — | PK |
| `name` | `string(255)` | `varchar` | No | — | — |
| `total_jobs` | `integer` | `INTEGER` | No | — | — |
| `pending_jobs` | `integer` | `INTEGER` | No | — | — |
| `failed_jobs` | `integer` | `INTEGER` | No | — | — |
| `failed_job_ids` | `longText` | `TEXT` | No | — | — |
| `options` | `mediumText` | `TEXT` | Sí | — | — |
| `cancelled_at` | `integer` | `INTEGER` | Sí | — | — |
| `created_at` | `integer` | `INTEGER` | No | — | — |
| `finished_at` | `integer` | `INTEGER` | Sí | — | — |

**Índices físicos** PK `sqlite_autoindex_job_batches_1` (`id`).

**FK entrantes** ninguna.

#### `failed_jobs`

**Modelo** sin clase Eloquent propia · **Origen** M03 · **PK** `id`

Registro de fallos del proveedor de colas configurado. No existe FK a jobs ni un módulo de reintentos de campañas. Contenido potencialmente sensible.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `uuid` | `string(255)` | `varchar` | No | — | — |
| `connection` | `text` | `TEXT` | No | — | — |
| `queue` | `text` | `TEXT` | No | — | — |
| `payload` | `longText` | `TEXT` | No | — | — |
| `exception` | `longText` | `TEXT` | No | — | — |
| `failed_at` | `timestamp` | `datetime` | No | `CURRENT_TIMESTAMP` | — |

**Índices físicos** UNIQUE `failed_jobs_uuid_unique` (`uuid`).

**FK entrantes** ninguna.

#### `migrations`

**Modelo** sin clase Eloquent propia · **Origen** Laravel · DatabaseMigrationRepository · **PK** `id`

Repositorio interno del migrador de Laravel. Control de nombres y lotes. Creado por el framework, fuera de los 27 archivos de migración de la aplicación. No se leyeron sus filas.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `—` | `INTEGER` | No | Auto | PK |
| `migration` | `—` | `varchar` | No | — | — |
| `batch` | `—` | `INTEGER` | No | — | — |

**Índices físicos** sin índices adicionales a la clave primaria.

**FK entrantes** ninguna.

### 3.2 Negocios y finanzas

#### `business_projects`

**Modelo** `BusinessProject` · **Origen** M07, M08 · **PK** `id`

Maestro por propietario. BusinessWorkspace::persist usa BusinessProject::updateOrCreate y convierte content a arreglo. El identificador de interfaz se resuelve dentro de la cuenta. Referencia lógica desde tareas mediante el par owner_id y business_id. BusinessImageController gestiona la imagen actual.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `client_id` | `unsignedBigInteger` | `INTEGER` | No | — | — |
| `content` | `longText` | `TEXT` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |
| `image_path` | `string(255)` | `varchar` | Sí | — | — |
| `image_mime` | `string(40)` | `varchar` | Sí | — | — |
| `image_size` | `unsignedInteger` | `INTEGER` | Sí | — | — |
| `image_version` | `uuid` | `varchar` | Sí | — | — |

**Índices físicos** UNIQUE `business_projects_user_id_client_id_unique` (`user_id`, `client_id`).

**FK entrantes** `business_closings.project_id`, `business_collaborators.project_id`, `business_movements.project_id`, `business_products.project_id`, `business_sales.project_id`.

#### `business_collaborators`

**Modelo** sin clase Eloquent propia · **Origen** M15 · **PK** `id`

Concesión vigente por negocio y usuario. WorkspaceAccess y WorkspaceCollaborationController la usan para descubrir espacios, recortar lecturas y autorizar colaboración. Sin bandera de rol, canal o especialidad.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `project_id` | `foreignId` | `INTEGER` | No | — | FK → `business_projects.id` · CASCADE |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `business_collaborators_project_id_user_id_unique` (`project_id`, `user_id`).

**FK entrantes** ninguna.

#### `business_ledgers`

**Modelo** sin clase Eloquent propia · **Origen** M07 · **PK** `id`

Revisión de la instantánea completa de finanzas de una cuenta. BusinessWorkspace contrasta la última operación y su huella. La imagen también avanza la revisión. No es una bitácora histórica de operaciones.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `revision` | `unsignedInteger` | `INTEGER` | No | `'0'` | — |
| `operation_id` | `string(80)` | `varchar` | Sí | — | — |
| `request_hash` | `string(64)` | `varchar` | Sí | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `business_ledgers_user_id_unique` (`user_id`).

**FK entrantes** ninguna.

#### `business_imports`

**Modelo** sin clase Eloquent propia · **Origen** M07 · **PK** `id`

Correspondencias de identificadores de importación local. BusinessWorkspace::import evita duplicados dentro de usuario, origen y entidad. target_id depende del tipo y carece de FK al destino.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `source` | `string(64)` | `varchar` | No | — | — |
| `entity` | `string(20)` | `varchar` | No | — | — |
| `source_id` | `string(80)` | `varchar` | No | — | — |
| `target_id` | `string(80)` | `varchar` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `business_import_identity` (`user_id`, `source`, `entity`, `source_id`).

**FK entrantes** ninguna.

#### `business_products`

**Modelo** sin clase Eloquent propia · **Origen** M07 · **PK** `id`

Oferta simple de un proyecto. Nombre y precio unitario en content, precio en centavos en columna. Las líneas históricas de venta refieren el identificador cliente dentro del JSON. Sin existencias.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `project_id` | `foreignId` | `INTEGER` | No | — | FK → `business_projects.id` · CASCADE |
| `client_id` | `string(80)` | `varchar` | No | — | — |
| `content` | `longText` | `TEXT` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |
| `price_cents` | `unsignedBigInteger` | `INTEGER` | No | — | — |

**Índices físicos** UNIQUE `business_products_user_id_client_id_unique` (`user_id`, `client_id`).

**FK entrantes** ninguna.

#### `business_sales`

**Modelo** sin clase Eloquent propia · **Origen** M07 · **PK** `id`

Ventas por proyecto. Fecha y total indexables como columnas, partidas y datos del comprobante en content. BusinessWorkspace valida productos y sumas. El movimiento apunta a esta tabla y el JSON lleva movementId.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `project_id` | `foreignId` | `INTEGER` | No | — | FK → `business_projects.id` · CASCADE |
| `client_id` | `string(80)` | `varchar` | No | — | — |
| `content` | `longText` | `TEXT` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |
| `occurred_on` | `date` | `date` | No | — | — |
| `total_cents` | `unsignedBigInteger` | `INTEGER` | No | — | — |

**Índices físicos** UNIQUE `business_sales_user_id_client_id_unique` (`user_id`, `client_id`).

**FK entrantes** `business_movements.sale_id`.

#### `business_movements`

**Modelo** sin clase Eloquent propia · **Origen** M07, M22 · **PK** `id`

Entradas y salidas por proyecto. El contenido incluye concepto, categoría, forma de pago y notas. La FK opcional y única enlaza un ingreso con su venta. El nombre histórico de negocio preserva el ticket de movimientos independientes.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `project_id` | `foreignId` | `INTEGER` | No | — | FK → `business_projects.id` · CASCADE |
| `client_id` | `string(80)` | `varchar` | No | — | — |
| `content` | `longText` | `TEXT` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |
| `sale_id` | `foreignId` | `INTEGER` | Sí | — | FK → `business_sales.id` · NO ACTION |
| `occurred_on` | `date` | `date` | No | — | — |
| `type` | `string(10)` | `varchar` | No | — | — |
| `amount_cents` | `unsignedBigInteger` | `INTEGER` | No | — | — |
| `ticket_business_name` | `string(255)` | `varchar` | Sí | — | — |

**Índices físicos** UNIQUE `business_movements_sale_id_unique` (`sale_id`) · UNIQUE `business_movements_user_id_client_id_unique` (`user_id`, `client_id`).

**FK entrantes** ninguna.

#### `business_closings`

**Modelo** sin clase Eloquent propia · **Origen** M07 · **PK** `id`

Cortes por negocio e intervalo. BusinessWorkspace verifica fechas, sumas y movimientos incluidos. content guarda referencias lógicas a movimientos y efectivo observado. No hay tabla de detalle de corte.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `project_id` | `foreignId` | `INTEGER` | No | — | FK → `business_projects.id` · CASCADE |
| `client_id` | `string(80)` | `varchar` | No | — | — |
| `content` | `longText` | `TEXT` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |
| `starts_on` | `date` | `date` | No | — | — |
| `ends_on` | `date` | `date` | No | — | — |
| `status` | `string(10)` | `varchar` | No | — | — |
| `opening_cents` | `unsignedBigInteger` | `INTEGER` | No | — | — |
| `expected_cents` | `bigInteger` | `INTEGER` | No | — | — |

**Índices físicos** UNIQUE `business_closings_user_id_client_id_unique` (`user_id`, `client_id`).

**FK entrantes** ninguna.

### 3.3 Espacios y tareas

#### `workspace_collaborators`

**Modelo** sin clase Eloquent propia · **Origen** M14 · **PK** `id`

Concesiones heredadas por propietario. La migración M15 copió concesiones a proyectos entonces existentes. La tabla permanece físicamente. El control actual consulta business_collaborators, sin sincronización permanente detectada.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `owner_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `workspace_collaborators_owner_id_user_id_unique` (`owner_id`, `user_id`).

**FK entrantes** ninguna.

#### `workspace_tasks`

**Modelo** sin clase Eloquent propia · **Origen** M14, M17, M19 · **PK** `id`

Tablero operativo de un propietario. Tarea con autor, fechas, progreso, etiqueta principal, etiquetas adicionales y descripción HTML saneada. El negocio opcional es una clave del cliente por propietario, sin FK. Estado por nombre y madre principal por FK.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `owner_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `author_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · RESTRICT |
| `client_id` | `string(80)` | `varchar` | No | — | — |
| `parent_id` | `foreignId` | `INTEGER` | Sí | — | FK → `workspace_tasks.id` · RESTRICT |
| `business_id` | `unsignedBigInteger` | `INTEGER` | Sí | — | — |
| `title` | `string(120)` | `varchar` | No | — | — |
| `description` | `text` | `TEXT` | Sí | — | — |
| `status` | `string(30)` | `varchar` | No | — | — |
| `priority` | `string(10)` | `varchar` | No | — | — |
| `tag` | `string(40)` | `varchar` | No | — | — |
| `starts_on` | `date` | `date` | No | — | — |
| `ends_on` | `date` | `date` | No | — | — |
| `progress` | `unsignedSmallInteger` | `INTEGER` | No | `'0'` | — |
| `revision` | `unsignedInteger` | `INTEGER` | No | `'1'` | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |
| `extra_tags` | `json` | `TEXT` | Sí | — | — |
| `description_html` | `text` | `TEXT` | Sí | — | — |

**Índices físicos** INDEX `workspace_tasks_owner_id_author_id_index` (`owner_id`, `author_id`) · UNIQUE `workspace_tasks_owner_id_client_id_unique` (`owner_id`, `client_id`).

**FK entrantes** `workspace_task_comments.task_id`, `workspace_task_extra_parents.parent_id`, `workspace_task_extra_parents.task_id`, `workspace_tasks.parent_id`.

#### `workspace_task_extra_parents`

**Modelo** sin clase Eloquent propia · **Origen** M18 · **PK** `id`

Vínculos adicionales de una subtarea con madres principales. WorkspaceTaskController impone raíz y mismo proyecto. Los dos extremos referencian filas internas de tareas.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `task_id` | `foreignId` | `INTEGER` | No | — | FK → `workspace_tasks.id` · CASCADE |
| `parent_id` | `foreignId` | `INTEGER` | No | — | FK → `workspace_tasks.id` · RESTRICT |

**Índices físicos** INDEX `workspace_task_extra_parents_parent_id_index` (`parent_id`) · UNIQUE `workspace_task_extra_parents_task_id_parent_id_unique` (`task_id`, `parent_id`).

**FK entrantes** ninguna.

#### `workspace_task_comments`

**Modelo** sin clase Eloquent propia · **Origen** M14 · **PK** `id`

Comentarios por tarea con autor y UUID del cliente. El controlador verifica el acceso y admite repetir una operación idéntica de ese autor. Comentario sin dictamen formal ni versión creativa.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `task_id` | `foreignId` | `INTEGER` | No | — | FK → `workspace_tasks.id` · CASCADE |
| `author_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · RESTRICT |
| `client_id` | `uuid` | `varchar` | No | — | — |
| `body` | `text` | `TEXT` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `workspace_task_comments_task_id_client_id_unique` (`task_id`, `client_id`).

**FK entrantes** ninguna.

#### `workspace_task_workflows`

**Modelo** sin clase Eloquent propia · **Origen** M17 · **PK** `owner_id`

Configuración de estados ordenados por propietario. TaskWorkflow usa valores predeterminados si falta la fila. El estado de la tarea se asocia por nombre dentro del espacio. No hay catálogo relacional de estados por marca.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `owner_id` | `foreignId` | `INTEGER` | No | — | PK · FK → `users.id` · CASCADE |
| `statuses` | `json` | `TEXT` | No | — | — |
| `revision` | `unsignedInteger` | `INTEGER` | No | — | — |

**Índices físicos** sin índices adicionales a la clave primaria.

**FK entrantes** ninguna.

### 3.4 Catálogo y cotización

#### `catalog_state`

**Modelo** sin clase Eloquent propia · **Origen** M20, M23 · **PK** `id`

Control global de revisión y versión de carga. M20 inicializa la fila 1. La revisión nula señala que falta la primera importación correcta. ServiceCatalog coordina cambios y siembra con bloqueo.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `revision` | `unsignedBigInteger` | `INTEGER` | Sí | — | — |
| `seed_version` | `unsignedInteger` | `INTEGER` | No | `'0'` | — |

**Índices físicos** sin índices adicionales a la clave primaria.

**FK entrantes** ninguna.

#### `service_catalogs`

**Modelo** `ServiceCatalog` · **Origen** M20 · **PK** `id`

Familias globales del sitio. Textos, objetivo, tema y notas por grupo. El modelo declara packages() y services(). El servicio homónimo hidrata y filtra la oferta.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `code` | `string(64)` | `varchar` | No | — | — |
| `label` | `string(255)` | `varchar` | No | — | — |
| `heading` | `string(255)` | `varchar` | Sí | — | — |
| `theme` | `string(64)` | `varchar` | Sí | — | — |
| `goal` | `string(255)` | `varchar` | No | — | — |
| `purpose` | `string(255)` | `varchar` | No | — | — |
| `intro` | `text` | `TEXT` | No | — | — |
| `setup_label` | `string(255)` | `varchar` | No | — | — |
| `notes` | `json` | `TEXT` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `service_catalogs_code_unique` (`code`).

**FK entrantes** `catalog_packages.catalog_id`, `catalog_services.catalog_id`.

#### `catalog_packages`

**Modelo** `CatalogPackage` · **Origen** M20, M23, M24 · **PK** `id`

Paquetes de una familia. modes es texto JSON ordenado convertido a arreglo, con claves de modalidad y precios. setup y maintenance apuntan por códigos a servicios del mismo catálogo. is_visible gobierna la oferta pública.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `catalog_id` | `foreignId` | `INTEGER` | No | — | FK → `service_catalogs.id` · CASCADE |
| `code` | `string(64)` | `varchar` | No | — | — |
| `name` | `string(255)` | `varchar` | No | — | — |
| `icon` | `string(255)` | `varchar` | Sí | — | — |
| `result` | `text` | `TEXT` | No | — | — |
| `price` | `string(255)` | `varchar` | Sí | — | — |
| `price_label` | `string(255)` | `varchar` | Sí | — | — |
| `term` | `string(255)` | `varchar` | Sí | — | — |
| `modes` | `text` | `TEXT` | Sí | — | — |
| `limits` | `json` | `TEXT` | No | — | — |
| `scope` | `json` | `TEXT` | No | — | — |
| `exclusions` | `json` | `TEXT` | Sí | — | — |
| `setup` | `string(64)` | `varchar` | Sí | — | — |
| `maintenance` | `json` | `TEXT` | Sí | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |
| `position` | `unsignedInteger` | `INTEGER` | No | `'0'` | — |
| `is_visible` | `boolean` | `tinyint(1)` | No | `'1'` | — |

**Índices físicos** UNIQUE `catalog_packages_catalog_id_code_unique` (`catalog_id`, `code`).

**FK entrantes** ninguna.

#### `catalog_services`

**Modelo** `CatalogService` · **Origen** M20 · **PK** `id`

Partidas por catálogo, grupo y código. Los grupos setup, maintenance y extras provienen de la configuración. Los vínculos de compatibilidad y la inclusión se resuelven en lógica y configuración. El precio es texto opcional.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `catalog_id` | `foreignId` | `INTEGER` | No | — | FK → `service_catalogs.id` · CASCADE |
| `category` | `string(32)` | `varchar` | No | — | — |
| `code` | `string(64)` | `varchar` | No | — | — |
| `position` | `unsignedInteger` | `INTEGER` | No | — | — |
| `name` | `string(255)` | `varchar` | No | — | — |
| `price` | `string(255)` | `varchar` | Sí | — | — |
| `detail` | `text` | `TEXT` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `catalog_services_catalog_id_category_code_unique` (`catalog_id`, `category`, `code`).

**FK entrantes** ninguna.

#### `quote_clients`

**Modelo** `QuoteClient` · **Origen** M21 · **PK** `id`

Contactos de la cartera privada de cada superadmin. QuoteClient::jobs() expone sus trabajos. No hay project_id ni equivalencia con client_id de las finanzas.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `name` | `string(255)` | `varchar` | No | — | — |
| `email` | `string(255)` | `varchar` | Sí | — | — |
| `phone` | `string(40)` | `varchar` | Sí | — | — |
| `revision` | `unsignedInteger` | `INTEGER` | No | `'0'` | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** sin índices adicionales a la clave primaria.

**FK entrantes** `client_jobs.client_id`.

#### `client_jobs`

**Modelo** `ClientJob` · **Origen** M21 · **PK** `id`

Trabajo, oportunidad y cotización manual. ClientJob::client() identifica al cliente. items guarda conceptos, referencias de origen e importes. La liga externa se puede revocar. Sin FK a proyectos, ventas o cotizaciones interactivas.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `client_id` | `foreignId` | `INTEGER` | No | — | FK → `quote_clients.id` · RESTRICT |
| `title` | `string(255)` | `varchar` | No | — | — |
| `status` | `string(32)` | `varchar` | No | — | — |
| `internal_notes` | `text` | `TEXT` | Sí | — | — |
| `recipient` | `string(255)` | `varchar` | No | — | — |
| `items` | `json` | `TEXT` | No | — | — |
| `terms` | `text` | `TEXT` | Sí | — | — |
| `issued_on` | `date` | `date` | No | — | — |
| `valid_until` | `date` | `date` | Sí | — | — |
| `share_token` | `char(64)` | `varchar` | Sí | — | — |
| `revision` | `unsignedInteger` | `INTEGER` | No | `'0'` | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `client_jobs_share_token_unique` (`share_token`).

**FK entrantes** ninguna.

#### `quote_settings`

**Modelo** sin clase Eloquent propia · **Origen** M27 · **PK** `id`

Ajustes globales del cotizador. M27 crea la fila 1 con reglas vacías. QuoteRules combina ajustes por códigos y relaciones existentes. No guarda otra lista de precios.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `months` | `unsignedSmallInteger` | `INTEGER` | No | `'1'` | — |
| `revision` | `unsignedInteger` | `INTEGER` | No | `'1'` | — |
| `rules` | `json` | `TEXT` | No | — | — |

**Índices físicos** sin índices adicionales a la clave primaria.

**FK entrantes** ninguna.

#### `interactive_quotes`

**Modelo** `InteractiveQuote` · **Origen** M27 · **PK** `id`

Borradores y emisiones versionadas del cotizador. owner_key discrimina cuenta o sesión invitada, sin FK. previous_id único define cadenas sin bifurcaciones. selection conserva la entrada, snapshot el desglose y condiciones de emisión. El vencimiento se deriva al consultar.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `owner_key` | `string(80)` | `varchar` | No | — | — |
| `previous_id` | `foreignId` | `INTEGER` | Sí | — | FK → `interactive_quotes.id` · NO ACTION |
| `version` | `unsignedInteger` | `INTEGER` | No | `'1'` | — |
| `revision` | `unsignedInteger` | `INTEGER` | No | `'1'` | — |
| `status` | `string(16)` | `varchar` | No | `'draft'` | — |
| `issued_on` | `date` | `date` | Sí | — | — |
| `valid_until` | `date` | `date` | Sí | — | — |
| `selection` | `json` | `TEXT` | No | — | — |
| `snapshot` | `json` | `TEXT` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `interactive_quotes_previous_id_unique` (`previous_id`) · INDEX `interactive_quotes_owner_key_index` (`owner_key`).

**FK entrantes** `interactive_quotes.previous_id`.

### 3.5 Contenido web

#### `portfolios`

**Modelo** sin clase Eloquent propia · **Origen** M16 · **PK** `id`

Documento global de presentación en fila 1 creada por M16. PortfolioController y PortfolioDocument gestionan perfil, secciones, imágenes, publicación protegida y versión de acceso de sesión. Sin asociación a negocio o historial completo.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `draft` | `longText` | `TEXT` | Sí | — | — |
| `published` | `longText` | `TEXT` | Sí | — | — |
| `password_hash` | `string(255)` | `varchar` | Sí | — | — |
| `access_version` | `uuid` | `varchar` | Sí | — | — |
| `revision` | `unsignedBigInteger` | `INTEGER` | No | `'0'` | — |
| `published_at` | `timestamp` | `datetime` | Sí | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** sin índices adicionales a la clave primaria.

**FK entrantes** ninguna.

#### `example_sites`

**Modelo** `ExampleSite` · **Origen** M25, M26 · **PK** `id`

Demos globales por slug con borrado lógico, revisión, colores, portada, opciones, contactos y contenido estructurado. ExampleSiteController separa borradores, visibles y archivo. El código de paquete pertenece a una lista de demos, sin FK a catalog_packages.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `sample_key` | `string(80)` | `varchar` | Sí | — | — |
| `name` | `string(100)` | `varchar` | No | — | — |
| `slug` | `string(80)` | `varchar` | No | — | — |
| `industry` | `string(100)` | `varchar` | No | — | — |
| `package` | `string(20)` | `varchar` | No | — | — |
| `status` | `string(16)` | `varchar` | No | `'draft'` | — |
| `description` | `string(280)` | `varchar` | No | — | — |
| `cover` | `string(255)` | `varchar` | Sí | — | — |
| `illustration` | `string(20)` | `varchar` | No | — | — |
| `primary_color` | `char(7)` | `varchar` | No | — | — |
| `accent_color` | `char(7)` | `varchar` | No | — | — |
| `sections` | `json` | `TEXT` | No | — | — |
| `contacts` | `json` | `TEXT` | No | — | — |
| `revision` | `unsignedInteger` | `INTEGER` | No | `'1'` | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |
| `deleted_at` | `timestamp` | `datetime` | Sí | — | — |
| `options` | `json` | `TEXT` | Sí | — | — |

**Índices físicos** UNIQUE `example_sites_slug_unique` (`slug`) · UNIQUE `example_sites_sample_key_unique` (`sample_key`).

**FK entrantes** ninguna.

### 3.6 Familia y memoria privada

#### `kinship_types`

**Modelo** sin clase Eloquent propia · **Origen** M04 · **PK** `id`

Diccionario global de parentescos. KinshipTypeSeeder actualiza por código. El cierre de workspace lo entrega al cliente para relaciones y visualización. No modela vínculos comerciales.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `code` | `string(255)` | `varchar` | No | — | — |
| `label` | `string(255)` | `varchar` | No | — | — |
| `category` | `string(255)` | `varchar` | No | — | — |
| `proximity` | `unsignedInteger` | `INTEGER` | Sí | — | — |
| `generation_offset` | `integer` | `INTEGER` | Sí | — | — |
| `structural_role` | `string(255)` | `varchar` | Sí | — | — |
| `description` | `text` | `TEXT` | No | — | — |

**Índices físicos** UNIQUE `kinship_types_code_unique` (`code`).

**FK entrantes** ninguna.

#### `family_trees`

**Modelo** sin clase Eloquent propia · **Origen** M05 · **PK** `id`

Árbol propiedad de una cuenta. people guarda personas y relaciones como documento serializado. El registro crea árbol y membresía. La sesión mantiene active_tree_id. Existe control de revisión.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `name` | `string(255)` | `varchar` | No | — | — |
| `owner_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · NO ACTION |
| `people` | `longText` | `TEXT` | No | — | — |
| `revision` | `unsignedInteger` | `INTEGER` | No | `'1'` | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** sin índices adicionales a la clave primaria.

**FK entrantes** `family_imports.tree_id`, `family_invitations.tree_id`, `family_members.tree_id`, `family_profiles.tree_id`.

#### `family_members`

**Modelo** sin clase Eloquent propia · **Origen** M05 · **PK** `id`

Acceso usuario–árbol utilizado por FamilyAccess. CreateAccount añade al propietario y aceptar una invitación incorpora al colaborador. El rol familiar es distinto del rol global.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `tree_id` | `foreignId` | `INTEGER` | No | — | FK → `family_trees.id` · CASCADE |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `role` | `string(255)` | `varchar` | No | `'collaborator'` | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `family_members_tree_id_user_id_unique` (`tree_id`, `user_id`).

**FK entrantes** ninguna.

#### `family_invitations`

**Modelo** sin clase Eloquent propia · **Origen** M05 · **PK** `id`

Invitaciones por árbol y creador, con destinatario, huella de acceso, caducidad y uso. person_id opcional se refiere a una entrada en people. FamilyCollaborationController verifica destinatario y aceptación.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `tree_id` | `foreignId` | `INTEGER` | No | — | FK → `family_trees.id` · CASCADE |
| `created_by` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · NO ACTION |
| `email` | `string(255)` | `varchar` | No | — | — |
| `token_hash` | `string(64)` | `varchar` | No | — | — |
| `person_id` | `unsignedBigInteger` | `INTEGER` | Sí | — | — |
| `expires_at` | `timestamp` | `datetime` | No | — | — |
| `accepted_at` | `timestamp` | `datetime` | Sí | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `family_invitations_token_hash_unique` (`token_hash`).

**FK entrantes** ninguna.

#### `family_profiles`

**Modelo** sin clase Eloquent propia · **Origen** M06 · **PK** `id`

Recuerdos de una persona por árbol. person_id pertenece al JSON del árbol. FamilyMemoryController controla revisiones y referencias a adjuntos. No es memoria de agentes.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `tree_id` | `foreignId` | `INTEGER` | No | — | FK → `family_trees.id` · CASCADE |
| `person_id` | `unsignedBigInteger` | `INTEGER` | No | — | — |
| `content` | `longText` | `TEXT` | No | — | — |
| `revision` | `unsignedInteger` | `INTEGER` | No | `'0'` | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `family_profiles_tree_id_person_id_unique` (`tree_id`, `person_id`).

**FK entrantes** `family_assets.profile_id`.

#### `family_assets`

**Modelo** sin clase Eloquent propia · **Origen** M06 · **PK** `id`

Metadatos de archivos privados por perfil. El documento usa identificadores de cliente. La descarga verifica acceso al árbol, pertenencia al contenido y existencia en disco. No reutilizar los archivos personales.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `profile_id` | `foreignId` | `INTEGER` | No | — | FK → `family_profiles.id` · CASCADE |
| `client_id` | `string(100)` | `varchar` | No | — | — |
| `kind` | `string(20)` | `varchar` | No | — | — |
| `path` | `string(255)` | `varchar` | No | — | — |
| `name` | `string(255)` | `varchar` | No | — | — |
| `mime` | `string(150)` | `varchar` | No | — | — |
| `size` | `unsignedBigInteger` | `INTEGER` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `family_assets_profile_id_client_id_unique` (`profile_id`, `client_id`).

**FK entrantes** ninguna.

#### `family_imports`

**Modelo** sin clase Eloquent propia · **Origen** M06 · **PK** `id`

Importaciones de personas por árbol, usuario y origen. La unicidad evita repetir una identidad de origen. person_id apunta lógicamente a una persona del documento, sin tabla independiente de personas.

| Columna | Blueprint | SQLite | Admite NULL | Por defecto | Clave y borrado del padre |
| --- | --- | --- | --- | --- | --- |
| `id` | `id` | `INTEGER` | No | Auto | PK |
| `tree_id` | `foreignId` | `INTEGER` | No | — | FK → `family_trees.id` · CASCADE |
| `user_id` | `foreignId` | `INTEGER` | No | — | FK → `users.id` · CASCADE |
| `source` | `string(64)` | `varchar` | No | — | — |
| `source_person_id` | `unsignedBigInteger` | `INTEGER` | No | — | — |
| `person_id` | `unsignedBigInteger` | `INTEGER` | No | — | — |
| `created_at` | `timestamp` | `datetime` | Sí | — | — |
| `updated_at` | `timestamp` | `datetime` | Sí | — | — |

**Índices físicos** UNIQUE `family_import_identity` (`tree_id`, `user_id`, `source`, `source_person_id`).

**FK entrantes** ninguna.

<a id="seccion-4"></a>

## 4. Diagramas entidad-relación

Se representan las 38 FK y varios vínculos lógicos esenciales. En estos diagramas, línea continua con etiqueta **FK** significa restricción física. **FK_E** señala también una relación declarada por Eloquent. Línea punteada **L** indica correspondencia de aplicación, propiedad de un documento o inferencia lógica sin FK. La notación de extremos expresa exactamente uno (`||`), cero o uno (`o|` o `|o`) y cero a muchos (`o{` o `}o`). Se dibuja la cardinalidad que permite la base. Una venta puede tener cero o un movimiento por el DDL, aunque el servicio exige el ingreso correspondiente al guardarla.

**Relaciones Eloquent explícitas**. `ServiceCatalog::packages()` y `services()` son hasMany. `QuoteClient::jobs()` es hasMany y `ClientJob::client()` es belongsTo. Las cuatro declaraciones están respaldadas por tres FK. No se encontró una relación declarada únicamente mediante un método de relación Eloquent sin FK. Los enlaces por códigos, sesión o JSON son lógica de aplicación. `persona_json` es un elemento del documento, no una tabla. `sessions.user_id` se asocia opcionalmente a una cuenta sin restricción. Las tablas de infraestructura sin FK quedan en el diccionario.

### 4.1 Negocios y finanzas

```mermaid
erDiagram
    users ||--o{ business_projects : "FK user_id"
    users ||--o{ business_collaborators : "FK user_id"
    business_projects ||--o{ business_collaborators : "FK project_id"
    users ||--o| business_ledgers : "FK user_id"
    users ||--o{ business_imports : "FK user_id"
    business_projects ||--o{ business_products : "FK project_id"
    users ||--o{ business_products : "FK user_id"
    business_projects ||--o{ business_sales : "FK project_id"
    users ||--o{ business_sales : "FK user_id"
    business_sales |o--o| business_movements : "FK sale_id"
    business_projects ||--o{ business_movements : "FK project_id"
    users ||--o{ business_movements : "FK user_id"
    business_projects ||--o{ business_closings : "FK project_id"
    users ||--o{ business_closings : "FK user_id"
    business_sales }o..o{ business_products : "L items por negocio"
    business_closings |o..o{ business_movements : "L movementIds por intervalo"
```

### 4.2 Espacios y tareas

```mermaid
erDiagram
    users ||--o{ workspace_collaborators : "FK user_id"
    users ||--o{ workspace_collaborators : "FK owner_id"
    workspace_tasks |o--o{ workspace_tasks : "FK parent_id"
    users ||--o{ workspace_tasks : "FK author_id"
    users ||--o{ workspace_tasks : "FK owner_id"
    workspace_tasks ||--o{ workspace_task_extra_parents : "FK parent_id"
    workspace_tasks ||--o{ workspace_task_extra_parents : "FK task_id"
    users ||--o{ workspace_task_comments : "FK author_id"
    workspace_tasks ||--o{ workspace_task_comments : "FK task_id"
    users ||--o| workspace_task_workflows : "FK owner_id"
    business_projects |o..o{ workspace_tasks : "L owner_id y business_id"
    workspace_task_workflows |o..o{ workspace_tasks : "L propietario y nombre de estado"
```

### 4.3 Catálogo y cotización

```mermaid
erDiagram
    service_catalogs ||--o{ catalog_packages : "FK_E catalog_id"
    service_catalogs ||--o{ catalog_services : "FK_E catalog_id"
    users ||--o{ quote_clients : "FK user_id"
    quote_clients ||--o{ client_jobs : "FK_E client_id"
    interactive_quotes |o--o| interactive_quotes : "FK previous_id"
    catalog_packages }o..o{ catalog_services : "L codigos y reglas"
    users |o..o{ interactive_quotes : "L cuenta o invitado"
    quote_settings ||..o{ catalog_packages : "L claves de reglas globales"
    catalog_state ||..o{ service_catalogs : "L revision compartida"
```

### 4.4 Contenido web

```mermaid
erDiagram
    catalog_packages |o..o{ example_sites : "L codigo de demo sin FK"
    portfolios {
        int id PK
        text draft
        text published
    }
```

### 4.5 Familia y memoria privada

```mermaid
erDiagram
    users ||--o{ family_trees : "FK owner_id"
    users ||--o{ family_members : "FK user_id"
    family_trees ||--o{ family_members : "FK tree_id"
    users ||--o{ family_invitations : "FK created_by"
    family_trees ||--o{ family_invitations : "FK tree_id"
    family_trees ||--o{ family_profiles : "FK tree_id"
    family_profiles ||--o{ family_assets : "FK profile_id"
    users ||--o{ family_imports : "FK user_id"
    family_trees ||--o{ family_imports : "FK tree_id"
    family_trees ||..o{ persona_json : "L people"
    persona_json |o..o{ family_invitations : "L persona opcional"
    persona_json ||..o| family_profiles : "L tree_id y person_id"
    persona_json ||..o{ family_imports : "L destino dentro de people"
    kinship_types }o..o{ persona_json : "L semantica de parentesco"
```

<a id="seccion-5"></a>

## 5. Módulos existentes

Se cuentan **40 capacidades evaluadas** según las filas siguientes. Hay **32 con función total o parcial**. El criterio separa los dos flujos de cotización y distingue la programación de correo de la entrega externa verificable. No equivale al número de pantallas ni de tablas. Cada estado describe el alcance indicado en la fila.

- **Implementado (22)**. Hay un recorrido identificable en controladores o servicios, una interfaz o consumidor y una salida funcional.
- **Parcialmente implementado (10)**. Existe parte del resultado requerido, con brechas concretas.
- **Únicamente estructura de base de datos (2)**. Hay soporte de esquema y eventualmente configuración estándar, sin flujo propio acreditado para esa función.
- **No existente (5)**. No se encontró implementación del dominio solicitado en el código revisado.
- **No verificable (1)**. La comprobación exige evidencia operativa fuera de la revisión autorizada.

| N.º | Capacidad | Estado | Evidencia y alcance |
| --- | --- | --- | --- |
| 1 | Acceso y sesiones | Implementado | FamilyCollaborationController, AccountPasswordController y AccountSettingsController. Registro, inicio, cierre, cambio y revocación. La enumeración de sesiones depende del almacén. |
| 2 | Recuperación por correo | Únicamente estructura de base de datos | `password_reset_tokens` y configuración del broker. No se hallaron vistas ni rutas de solicitud y restablecimiento. |
| 3 | Usuarios, roles y preferencias | Implementado | UserManagementController y User. Alta, edición, bloqueo, baja lógica, permisos, idioma y zona horaria. Control de revisión y restricciones para cuentas privilegiadas. |
| 4 | Espacios y colaboradores | Implementado | WorkspaceAccess, WorkspaceCollaborationController y collaborators.js. Cambio de propietario, consulta, alta y retiro por proyecto. Sin rol de marketing. |
| 5 | Negocios | Implementado | BusinessWorkspace, business-persistence.js y workspace.js. Registro y edición, detalle, vínculos financieros, importación y fotografía. No se observa baja ordinaria en el guardado completo. |
| 6 | Productos | Implementado | business-sales.js y business_products. Nombre, precio y selección en venta dentro de proyecto. Sin ficha comercial extensa. |
| 7 | Ventas | Implementado | BusinessWorkspace::validate y business-sales.js. Partidas, cantidades, montos, folio, ingreso asociado y datos históricos. |
| 8 | Movimientos de caja | Implementado | BusinessWorkspaceController y workspace.js. Ingresos y gastos con concepto, categoría libre, método, fecha y notas. |
| 9 | Cortes y conciliación de efectivo | Implementado | business-closings.js y business_closings. Apertura, cierre y revisión, sumas y efectivo real frente al esperado. |
| 10 | Pagos | Parcialmente implementado | Ventas y movimientos registran Efectivo, Transferencia o Tarjeta. Sin pasarela, transacción bancaria, conciliación bancaria ni cobro del cotizador. |
| 11 | Pedidos | No existente | Una venta ya registrada y la mención de pedidos en ofertas o demos no constituyen una orden con estados, entrega o surtido. |
| 12 | Inventarios | No existente | Las cantidades vendidas son partidas históricas. Sin almacenes, existencias, reservas, kardex o ajustes. |
| 13 | Reportes | Parcialmente implementado | workspace.js calcula totales, balance y filtros por período, negocio, tipo y texto. Exporta movimientos a CSV. Sin informes programados ni atribución de campañas. |
| 14 | Comprobantes | Implementado | Ticket de movimiento mediante BusinessWorkspaceController, movement-ticket.blade.php y business-ticket.js. Comprobantes de venta y PDF en navegador. Sin evidencia de facturación fiscal. |
| 15 | Clientes | Implementado | QuoteClient, ClientJobController y jobs.js. Cartera por superadmin, con trabajos y control de borrado. No hay dimensión de marca. |
| 16 | Prospectos | Parcialmente implementado | ClientJob admite estado lead y trabajo sin conceptos. Sin embudo independiente, fuente de adquisición estructurada, asignación o captura automática del formulario. |
| 17 | Servicios y oferta pública | Implementado | CatalogController::home, ServiceCatalog y welcome.blade.php. Familias visibles y presentación de servicios de JauService. No hay oferta de servicios por negocio. |
| 18 | Categorías | Implementado | service_catalogs y edición de familia. Categorías comerciales globales. Las categorías de movimientos son texto independiente. |
| 19 | Paquetes y modalidades | Implementado | catalog_packages, catalog-editor.js y CatalogController::savePackage. Visibilidad, textos, plazos, límites, precios simples y por modalidad. |
| 20 | Servicios adicionales | Implementado | catalog_services, QuoteRules y QuoteCalculator. Instalación, mantenimiento y extras con enlaces por código y reglas por paquete. La edición de partidas está dentro de la familia. |
| 21 | Trabajos y cotización manual | Implementado | ClientJob, QuoteCatalog y quote.js. Ciclo lead, quoted, accepted, active, done y lost. Conceptos del catálogo o libres, importes acordados, notas internas, PDF y enlace revocable. |
| 22 | Cotizador interactivo | Implementado | InteractiveQuoteController, QuoteRules, QuoteAmount, QuoteCalculator y calculator.js. Flujo guiado, recálculo, borradores, instantáneas, PDF y nueva versión tras vencimiento. Presente en el árbol de trabajo. |
| 23 | Contratos | No existente | La aceptación de una cotización no crea un contrato administrado. Sin plantillas contractuales, firma, vigencias de contrato o anexos. |
| 24 | Proyectos y ejecución | Parcialmente implementado | business_projects admite trabajo independiente o proyecto personal. client_jobs sigue trabajo comercial y workspace_tasks cubre ejecución. Sin enlace integral entre los tres, hitos o entregables contractuales. |
| 25 | Tareas y comentarios | Implementado | WorkspaceTaskController, TaskWorkflow, SafeHtml y tasks.js. Estados configurables, etiquetas múltiples, prioridad, progreso, fechas, texto enriquecido, madres y comentarios. No se identificó ruta para eliminar tareas. |
| 26 | Calendarios | Parcialmente implementado | Rangos de fechas de tarea, períodos financieros y selectores Flatpickr. Sin agenda editorial, programación de publicaciones ni sincronización de calendario. |
| 27 | Portafolio | Implementado | PortfolioController, PortfolioDocument y portfolio.js. Editor, imágenes, borrador, vista previa, publicación protegida y retirada de un documento global. |
| 28 | Sitios de ejemplo | Implementado | ExampleSite, ExampleSiteInput, ExampleSiteController y example-sites.js. Gestión de cinco tipos de demos, previsualización privada, visibilidad, baja y restauración. Contactos y formularios de demo simulados. |
| 29 | Árboles familiares | Implementado | CreateAccount, FamilyAccess, FamilyPeople y FamilyCollaborationController. Árboles, personas en JSON, parentescos, selección, importación, invitaciones y colaboración. |
| 30 | Recuerdos y documentos | Parcialmente implementado | FamilyMemoryController y person-store.js. Relatos y adjuntos de familia, incluidos PDF, Word y texto. Hay PDF de otros módulos. Sin biblioteca documental empresarial transversal. |
| 31 | Recursos multimedia | Parcialmente implementado | BusinessImageController, FamilyMemoryController, portafolio, demos, canvas-cropper.js e image-worker.js. Carga, recorte, WebP y acceso por dominio. Sin acervo multimarca de originales, licencias y derivados. |
| 32 | Configuraciones | Implementado | Cuenta, estados por propietario, catálogo y reglas globales de cotización, configuración Laravel por entorno. No hay panel de preferencias de marca independiente. |
| 33 | Correos electrónicos | Parcialmente implementado | Mailables FamilyInvitation y ProjectInquiry, MailDiagnostics y mail:test. Envíos transaccionales condicionados a configuración. El contacto web es opcional. Sin campañas ni secuencias. |
| 34 | Entrega real de correo externo | No verificable | El entorno local selecciona log. La entrega en otro entorno, autenticación del dominio y recepción no se comprobaron. Es una dependencia operativa separada del código de envío. |
| 35 | Notificaciones | Parcialmente implementado | Avisos de interfaz e invitaciones por correo. User usa Notifiable. No se encontró bandeja persistente, preferencias por canal, push ni integración Telegram. |
| 36 | Marketing | Parcialmente implementado | Portada, llamadas a la acción, enlaces de contacto, ejemplos y materiales de presentación. Sin campañas administradas, segmentos, presupuestos, atribución o pruebas de variantes. |
| 37 | Redes sociales | No existente | Los enlaces de contacto y metadatos para compartir no son gestión de cuentas sociales. No se halló autorización de plataformas, publicación, moderación o captura de métricas. |
| 38 | Auditoría y telemetría | Implementado | AuditRequest, Audit, TelemetryController y telemetry.js. Registro técnico de solicitudes, acciones y errores con lista de campos. Sin equivalencia con indicadores de rendimiento social. |
| 39 | Colas de automatización | Únicamente estructura de base de datos | jobs, job_batches y failed_jobs disponibles para el entorno de colas Laravel. No se identificaron trabajos propios para campañas ni despachador persistente del dominio. |
| 40 | Agentes, generación y aprobación creativa | No existente | Sin agentes, contexto por marca, motor de inferencia, parrilla de conceptos, linaje creativo, aprobación de una versión o coordinador n8n. |

### Separaciones funcionales que afectan la automatización

**Dos cotizaciones distintas.** El trabajo de cliente pertenece a la cartera del superadmin. Puede tener términos y vencimiento opcional, partidas con importe acordado, totales inicial y mensual, y destinatario histórico. Cambios públicos pueden invalidar la liga. La consulta externa comprueba enlace, vigencia y que la cartera corresponda a un superadmin activo. El cotizador interactivo pertenece a la sesión del visitante o a la cuenta. Su folio y numeración de versiones no vinculan automáticamente trabajo, venta o cliente.

**Emisión interactiva.** Se filtra el catálogo visible y se valida una categoría, un paquete y una modalidad. QuoteAmount interpreta cadenas del catálogo en centavos, distingue precio fijo, rango, mínimo abierto y pendiente y agrupa por período. QuoteRules toma identificadores compuestos de familia, paquete y servicio. Hay reglas de inclusión y compatibilidad iniciales en código y ajustes en BD. La publicación de las modalidades iniciales de Express usa la clave textual que identifica la modalidad en el mapa de precios. Renombrar esa clave exige revisar su asociación. El diagnóstico declarado como pagado se abona una sola vez en desarrollo y requiere comprobación. El importe de conexión de dominio no cubre la adquisición, renovación o gestión.

La aplicación recalcula al guardar y contrasta la huella del resumen. Solo permite aceptar propuestas formales vigentes. El plazo predeterminado es un mes calendario sin desbordamiento, configurable de 1 a 36 meses. El fin del día de vencimiento se interpreta en Ciudad de México. Los estados persistidos incluyen `draft`, `issued`, `accepted` y `cancelled`. `expired` se deriva de la fecha. No hay proceso que emita de oficio un evento de vencimiento. Una estimación pendiente no equivale a una venta.

**Publicación de contenido.** Los sitios de ejemplo tienen estados `draft`, `visible` y `archived`. Los límites son 3 secciones en Express, 4 en Express Plus, 7 en Landing, 3 páginas con hasta 3 secciones por página en Informativo y 15 fichas en Catálogo. El portafolio separa borrador y versión publicada con control de acceso. Ningún flujo exige un dictamen verificable de un segundo actor sobre una versión inmutable.

<a id="seccion-6"></a>

## 6. APIs e integraciones

### 6.1 Inventario HTTP verificado en las declaraciones

La columna final corresponde a `routes/web.php` en la copia auditada. Se expandieron prefijos, controladores de grupo y las ocho rutas del cierre de espacio. Los dos Route::match se consignan con ambos verbos en una fila. Las 104 filas equivalen a **106 pares método–ruta**. Se excluyen HEAD implícito, rutas internas registradas por paquetes y la comprobación de salud `GET /up` definida en `bootstrap/app.php`. Los parámetros entre llaves son marcadores, nunca valores reales.

**Controles comunes.** No se registra un archivo `routes/api.php`. Tanto las páginas como las rutas con prefijo api están en web. Se aplican sesión, cookies, protección CSRF para escrituras y middleware web de cuenta activa. La cabecera Accept puede solicitar JSON. El redireccionamiento de invitados web apunta a la portada. Los límites de la tabla son los explícitos en rutas y grupos. También hay validaciones, autorización de recurso, control de revisión y limitadores en código. AuditRequest y PublicUrlScheme actúan globalmente.

| Clave | Significado |
| --- | --- |
| P | Ruta sin requisito general de cuenta. Puede exigir condiciones como una liga válida, visibilidad del contenido, desbloqueo o bandera de función. |
| S | auth. Comprobar además titular, autor, proyecto y rol según operación. |
| T | Titular de cotización interactiva, sesión invitada o cuenta. El inicio con borrador o versión y el guardado también validan la propiedad al usar una referencia. |
| V | Acceso de sesión a la versión publicada del portafolio. |
| A | auth y admin, incluidos superadmins. |
| Q | auth y can:manage-quotes. |
| C | auth y can:manage-catalog. |
| N | auth y finance. Propietario financiero o consulta GET de espacio compartido autorizado. |
| F | auth y family. Se verifica el árbol u otro recurso cuando procede. |

| Método | Ruta completa | Destino | Acceso y límite explícito | Línea |
| --- | --- | --- | --- | --- |
| GET | `/` | `CatalogController@home` | P | 20 |
| POST | `/contacto` | `ProjectContactController@__invoke` | P | 21 |
| GET | `/cotizador` | `InteractiveQuoteController@index` | P | 24 |
| POST | `/cotizador/calcular` | `InteractiveQuoteController@calculate` | P · 120/min | 25 |
| POST | `/cotizador` | `InteractiveQuoteController@save` | P · 15/min | 26 |
| GET | `/cotizador/{id}` | `InteractiveQuoteController@show` | T | 27 |
| POST | `/cotizador/{id}` | `InteractiveQuoteController@transition` | T | 28 |
| GET | `/administracion/cotizador` | `InteractiveQuoteController@settings` | Q | 30 |
| PUT | `/administracion/cotizador` | `InteractiveQuoteController@configure` | Q | 31 |
| GET | `/ejemplos/{slug}/portada` | `ExampleSiteController@cover` | P | 36 |
| GET | `/ejemplos/{slug}/fotos/{photo}` | `ExampleSiteController@photo` | P | 37 |
| GET | `/ejemplos/{slug}/{page?}` | `ExampleSiteController@show` | P | 38 |
| GET | `/administracion/sitios-de-ejemplo` | `ExampleSiteController@index` | A | 40 |
| GET | `/administracion/sitios-de-ejemplo/nuevo` | `ExampleSiteController@editor` | A | 41 |
| POST | `/administracion/sitios-de-ejemplo` | `ExampleSiteController@save` | A | 42 |
| POST | `/administracion/sitios-de-ejemplo/vista-previa/{site?}` | `ExampleSiteController@previewChanges` | A | 43 |
| GET | `/administracion/sitios-de-ejemplo/{site}/editar` | `ExampleSiteController@editor` | A | 44 |
| GET | `/administracion/sitios-de-ejemplo/{site}/vista-previa/{page?}` | `ExampleSiteController@preview` | A | 45 |
| GET | `/administracion/sitios-de-ejemplo/{site}/fotos/{photo}` | `ExampleSiteController@previewPhoto` | A | 46 |
| GET | `/administracion/sitios-de-ejemplo/{site}/portada` | `ExampleSiteController@previewCover` | A | 47 |
| PUT | `/administracion/sitios-de-ejemplo/{site}` | `ExampleSiteController@save` | A | 48 |
| DELETE | `/administracion/sitios-de-ejemplo/{site}` | `ExampleSiteController@destroy` | A | 49 |
| POST | `/administracion/sitios-de-ejemplo/{site}/restaurar` | `ExampleSiteController@restore` | A | 50 |
| GET | `/cotizacion/{token}` | `ClientJobController@published` | P | 54 |
| GET | `/administracion/clientes` | `ClientJobController@index` | Q | 58 |
| POST | `/administracion/clientes` | `ClientJobController@saveClient` | Q | 59 |
| PUT | `/administracion/clientes/{client}` | `ClientJobController@saveClient` | Q | 60 |
| DELETE | `/administracion/clientes/{client}` | `ClientJobController@deleteClient` | Q | 61 |
| POST | `/administracion/clientes/trabajos` | `ClientJobController@saveJob` | Q | 62 |
| PUT | `/administracion/clientes/trabajos/{job}` | `ClientJobController@saveJob` | Q | 63 |
| DELETE | `/administracion/clientes/trabajos/{job}` | `ClientJobController@deleteJob` | Q | 64 |
| GET | `/administracion/clientes/trabajos/{job}/cotizacion` | `ClientJobController@preview` | Q | 65 |
| POST/DELETE | `/administracion/clientes/trabajos/{job}/liga` | `ClientJobController@share` | Q | 66 |
| GET | `/administracion/catalogos` | `CatalogController@index` | C | 71 |
| POST | `/administracion/catalogos` | `CatalogController@saveFamily` | C | 72 |
| PUT | `/administracion/catalogos/{family}` | `CatalogController@saveFamily` | C | 73 |
| DELETE | `/administracion/catalogos/{family}` | `CatalogController@destroy` | C | 74 |
| POST | `/administracion/catalogos/{family}/paquetes` | `CatalogController@savePackage` | C | 75 |
| PUT | `/administracion/catalogos/{family}/paquetes/{package}` | `CatalogController@savePackage` | C | 76 |
| DELETE | `/administracion/catalogos/{family}/paquetes/{package}` | `CatalogController@destroy` | C | 77 |
| GET | `/portafolio` | `PortfolioController@show` | P | 81 |
| POST | `/portafolio/acceso` | `PortfolioController@unlock` | P · 6/min | 82 |
| POST | `/portafolio/salir` | `PortfolioController@lock` | P | 83 |
| GET | `/portafolio/imagen/{file}` | `PortfolioController@image` | V | 84 |
| GET | `/administracion/portafolio` | `PortfolioController@edit` | A | 86 |
| GET | `/administracion/portafolio/imagen/{file}` | `PortfolioController@image` | A | 87 |
| POST | `/api/portafolio/borrador` | `PortfolioController@save` | A | 88 |
| POST | `/api/portafolio/preview` | `PortfolioController@preview` | A | 89 |
| POST | `/api/portafolio/publicar` | `PortfolioController@publish` | A | 90 |
| POST | `/api/portafolio/retirar` | `PortfolioController@unpublish` | A | 91 |
| GET | `/inicio` | `cierre workspace` | S | 116 |
| GET | `/familia` | `cierre workspace` | F | 116 |
| GET | `/negocios` | `cierre workspace` | N | 116 |
| GET | `/movimientos` | `cierre workspace` | N | 116 |
| GET | `/tareas` | `cierre workspace` | S | 116 |
| GET | `/colaboradores` | `cierre workspace` | S | 116 |
| GET | `/usuarios` | `cierre workspace` | A | 116 |
| GET | `/login` | `cierre workspace` | P | 116 |
| GET | `/familia/{person}` | `cierre workspace` | F | 124 |
| GET | `/negocios/{business}` | `cierre workspace` | N | 125 |
| GET | `/invitaciones/{token}` | `cierre workspace` | P | 126 |
| POST | `/api/register` | `FamilyCollaborationController@register` | P · 10/min | 127 |
| POST | `/api/login` | `FamilyCollaborationController@login` | P · 5/cuenta y 20/IP por min | 128 |
| POST | `/api/telemetry` | `TelemetryController@store` | P · 30/min | 129 |
| GET | `/api/workspace-collaborators` | `WorkspaceCollaborationController@index` | S | 131 |
| POST | `/api/workspaces/select` | `WorkspaceCollaborationController@select` | S | 132 |
| POST | `/api/workspace-collaborators/lookup` | `WorkspaceCollaborationController@lookup` | S · 30/min | 133 |
| POST | `/api/workspace-collaborators` | `WorkspaceCollaborationController@store` | S · 30/min | 134 |
| DELETE | `/api/workspace-collaborators/{user}` | `WorkspaceCollaborationController@destroy` | S | 135 |
| GET | `/api/workspace-tasks` | `WorkspaceTaskController@index` | S | 136 |
| POST | `/api/workspace-tasks/preview` | `WorkspaceTaskController@previewDescription` | S · 60/min | 137 |
| POST | `/api/workspace-task-statuses` | `WorkspaceTaskController@status` | S · 60/min | 139 |
| PUT/DELETE | `/api/workspace-task-statuses/{status}` | `WorkspaceTaskController@status` | S · 60/min | 140 |
| POST | `/api/workspace-tasks` | `WorkspaceTaskController@save` | S · 120/min | 142 |
| PUT | `/api/workspace-tasks/{task}` | `WorkspaceTaskController@save` | S · 120/min | 143 |
| POST | `/api/workspace-tasks/{task}/comments` | `WorkspaceTaskController@comment` | S · 60/min | 144 |
| GET | `/api/account` | `AccountSettingsController@show` | S | 145 |
| GET | `/api/account/sessions` | `AccountSettingsController@sessions` | S | 146 |
| PUT | `/api/account/profile` | `AccountSettingsController@profile` | S · 10/min | 148 |
| PUT | `/api/account/preferences` | `AccountSettingsController@preferences` | S · 10/min | 149 |
| POST | `/api/account/sessions/revoke` | `AccountSettingsController@revokeSessions` | S · 10/min | 150 |
| PUT | `/api/account/password` | `AccountPasswordController@update` | S · 5/min | 152 |
| GET | `/api/users` | `UserManagementController@index` | A | 154 |
| POST | `/api/users` | `UserManagementController@store` | A · 30/min | 156 |
| PUT | `/api/users/{user}` | `UserManagementController@update` | A · 30/min | 157 |
| PATCH | `/api/users/{user}/status` | `UserManagementController@status` | A · 30/min | 158 |
| DELETE | `/api/users/{user}` | `UserManagementController@destroy` | A · 30/min | 159 |
| GET | `/movimientos/{movement}/ticket` | `BusinessWorkspaceController@ticket` | N | 163 |
| GET | `/api/businesses/{business}/image` | `BusinessImageController@show` | N | 165 |
| POST | `/api/businesses/{business}/image` | `BusinessImageController@store` | N | 166 |
| GET | `/api/business-workspace` | `BusinessWorkspaceController@show` | N | 167 |
| PUT | `/api/business-workspace` | `BusinessWorkspaceController@save` | N | 168 |
| POST | `/api/business-workspace/import` | `BusinessWorkspaceController@import` | N | 169 |
| GET | `/api/business-sales/{sale}` | `BusinessWorkspaceController@sale` | N | 170 |
| POST | `/api/logout` | `FamilyCollaborationController@logout` | S | 172 |
| POST | `/api/trees/{id}/import` | `FamilyCollaborationController@import` | F | 174 |
| GET | `/api/trees/{tree}/people/{person}/memories` | `FamilyMemoryController@show` | F | 175 |
| POST | `/api/trees/{tree}/people/{person}/memories` | `FamilyMemoryController@save` | F | 176 |
| GET | `/api/family-assets/{asset}` | `FamilyMemoryController@download` | F | 177 |
| GET | `/api/trees/{id}` | `FamilyCollaborationController@show` | F | 178 |
| PUT | `/api/trees/{id}` | `FamilyCollaborationController@update` | F | 179 |
| POST | `/api/trees/{id}/select` | `FamilyCollaborationController@select` | F | 180 |
| POST | `/api/trees/{id}/invitations` | `FamilyCollaborationController@invite` | F · 20/min | 181 |
| POST | `/api/invitations/{token}/accept` | `FamilyCollaborationController@accept` | F | 182 |

### 6.2 Contratos internos y consumo posible por n8n

| Superficie | Qué hace hoy | Alcance real para un flujo |
| --- | --- | --- |
| Portada, demo visible, salud | Entrega HTML, imágenes autorizadas o señal de disponibilidad | HTTP de lectura para comprobación de presencia o salud. No ofrece enumeración estable de inventario ni catálogo JSON público. Una liga privada o un portafolio protegido no son feeds. |
| Cotizador | POST de cálculo acepta una selección con family, package, mode, services y, si procede, external y diagnostic. Al guardar recibe intent y fingerprint. Historial por titular | La simulación es accesible con sesión web y CSRF. Emitir crea documentos del titular. Para operaciones de ventas se requiere una interfaz explícita, recortada y trazable. |
| Espacio y negocios | GET de estado filtrado por propietario y concesiones. PUT con state, revision y operationId. Importación con identidad source. Consulta de venta individual y carga de imagen | Exige sesión y autorización financiera. La lectura puede abarcar varios proyectos y notas personales. No usar el PUT de estado completo para tareas aisladas de n8n. Crear lecturas por marca y acciones acotadas. |
| Tablero y colaboradores | Instantáneas, selección de propietario, estados, CRUD parcial de tareas y comentarios. UUID de cliente para tarea y comentario, revisión en edición | Técnicamente invocable con contexto web autorizado, sin cuenta de servicio ni alcance exclusivo para marketing. Exponer una fachada limitada para crear solicitudes y actualizar seguimiento. |
| Familias, usuarios y cuenta | Datos de cuenta, árbol, adjuntos y seguridad | Excluir de la interfaz de automatización. No se necesita para generar piezas ni publicar. |
| Catálogo, clientes y trabajos | Administración con sesión privilegiada. Guarda datos por familias y paquetes o cartera del titular | Para n8n preparar proyecciones de lectura y eventos de negocio permitidos. Evitar delegar la sesión de superadmin o replicar su cartera. |
| Demos y portafolio | Editor, vista previa, publicación web, visibilidad y carga de imágenes | Las operaciones afectan páginas del sitio. No conectan redes sociales. Reutilizar validación y presentación en un contexto nuevo. |
| Telemetría | Lotes de hasta 20 eventos de navegador validados, registros de interfaz o errores y salida sin contenido | No admite callbacks arbitrarios de n8n. Carece de modelo de campaña, resultado remoto y autorización de integración. |

**Resultado.** No se encontró API versionada de integración, autenticación de máquina, emisor de eventos externos ni receptor de webhooks de negocio. No se identificaron rutas con Sanctum, Passport o credenciales de servicio. Una sesión de navegador puede ser un consumidor técnico para pruebas autorizadas. No constituye un contrato duradero de automatización. Para la plataforma propuesta faltan contextos de marca, recepción y confirmación de trabajos, resultados, versiones, aprobaciones, publicaciones, reconciliación y métricas. Las operaciones sugeridas en 10.4 todavía no existen.

### 6.3 Eventos, colas, registro y comandos

- `AppServiceProvider::boot` define gates y limita acceso. Los listeners Login, Failed y Logout escriben auditoría de autenticación. CommandStarting y CommandFinished registran una lista limitada de comandos. Se observó auditoría explícita mediante `Audit::write` y `Audit::changes`. Los eventos DOM del cliente no son eventos de negocio publicados al exterior.
- `AuditRequest` y `TelemetryController` registran información operativa filtrada. `config/audit.php` permite activar o desactivar auditoría y telemetría de cliente. Los registros técnicos no constituyen un libro de decisiones editoriales.
- `config/queue.php` contempla sync, database, Beanstalkd, SQS, Redis, deferred, background y failover. La configuración local usa sync. El esquema incluye infraestructura de colas. No se identificaron clases propias de trabajos en cola, manejadores ShouldQueue de marketing, workers de aplicación en el punto de entrada ni un programador de campañas. No se inspeccionó si existen cron o procesos externos al proyecto.
- `routes/console.php` registra `inspire`. No se encontró una definición propia Schedule en los puntos de arranque revisados. La preparación de despliegue es un proceso de arranque, distinto de una tarea recurrente.

| Comando registrado | Clase o archivo | Propósito según fuente |
| --- | --- | --- |
| `app:admin` | AdminUser | Promoción administrativa y opción de crear cuenta. |
| `app:superadmin` | SuperadminUser | Gestión de privilegio superior por consola. |
| `app:key-check` | ApplicationKeyCheck | Comprobación de la configuración de la clave de aplicación. |
| `app:database-check` | DatabaseCheck | Diagnóstico de conexión y opción de respaldar y verificar SQLite. |
| `app:production-prepare` | ProductionPrepare | Condiciones de producción, bloqueo MySQL, migraciones, semillas de parentescos y catálogo, cachés de configuración, rutas y vistas. |
| `mail:test` | MailTest | Diagnóstico de correo con posibilidad de envío. |
| `inspire` | routes/console.php | Comando de ejemplo de Laravel sin propósito de automatización comercial. |

### 6.4 Servicios externos y almacenamiento

| Componente | Integración acreditada | Límites |
| --- | --- | --- |
| WhatsApp | Enlaces `wa.me` desde vistas para iniciar conversaciones | La acción depende de la persona. No hay conexión comprobada a API de mensajería, recepción de mensajes o historial. |
| Laravel Mail | `FamilyInvitation` para invitaciones con vencimiento de siete días. `ProjectInquiry` para contacto. Se observan llamadas send. Validación y limitación de cinco intentos en 60 segundos en contacto | `catalog.project_form_enabled` está apagado por defecto y no se identificó activación en la selección local revisada. El controlador responde 404 si está apagado. Sin alta automática de lead. El transporte local log no prueba entrega SMTP. |
| Configuración de terceros | Configuración de SMTP y otros transportes, entradas de Postmark, Resend, SES y Slack. Referencia a Google Fonts en recursos web | Configuración o referencia no acredita cuenta activa ni integración funcional de negocio. Sin solicitudes externas durante la auditoría. |
| Discos privados locales | `family` → `app/private/family`, `business` → `app/private/businesses`, `portfolio` → `app/private/portfolio`, `catalog` → `app/private/catalog` y `examples` → `app/private/examples`, relativos a storage y configurables | Referencias físicas o nombres de archivo en BD o documentos. Las rutas de lectura comprueban acceso según dominio. catalog sirve para el documento heredado de importación. |
| Archivos generales | Discos local, public y configuración s3. Recursos de interfaz bajo public, PDF y CSV generados en navegador | No se constató uso real de S3 ni un repositorio de activos de marketing con originales, permisos y versiones. No asumir que cada PDF descargado existe como archivo del servidor. |
| Navegador | `localStorage` en rutas de compatibilidad/importación, IndexedDB para memoria local, recorte Canvas y conversión WebP en trabajador web | No tratar los almacenes del navegador como base corporativa o memoria de IA. No confundir un Web Worker con un proceso de cola Laravel. |

El perfil de empresa admite una imagen JPEG, PNG o WebP de hasta 5 120 KB y dimensiones hasta 4 096 × 4 096 según BusinessImageController. Se conserva la ruta de la imagen actual, MIME, tamaño y versión. Al reemplazar se intenta retirar el archivo anterior. El portafolio y las demos también gestionan archivos sustituidos. Esto importa para derechos de uso, reproducibilidad y conservación de originales.

<a id="seccion-7"></a>

## 7. Gestión multinegocio

### 7.1 Registro, selección y escritura actuales

1. **Registro.** En `/negocios` el propietario autorizado agrega o edita un proyecto. `public/js/workspace.js` genera para altas ordinarias una clave numérica de cliente mediante Date.now(). El formulario pide nombre y descripción. El servidor admite descripción opcional. Los tipos validados son Negocio, Trabajo independiente y Proyecto personal. El servidor limita a 1 000 negocios en el estado remitido.
2. **Persistencia.** `business-persistence.js` prepara el estado de negocios, productos, ventas, movimientos y cortes. Envía la revisión y un UUID de operación. BusinessWorkspace valida el conjunto en transacción y actualiza por propietario y clave de cliente. Los proyectos se guardan mediante Eloquent. Las demás colecciones utilizan Query Builder. Los límites de entrada son 10 000 productos, 50 000 movimientos, 50 000 ventas y 10 000 cortes por estado remitido. Son límites de validación, no cifras de uso o capacidad medida.
3. **Propietario activo.** `POST /api/workspaces/select` recibe ownerId y guarda `workspace_owner` en sesión después de validar WorkspaceAccess::canRead. Al cambiar se limpia la selección de árbol familiar. Una petición puede indicar `X-Workspace-Owner` o la consulta `workspace_owner`. La referencia explícita se valida. Sin selección, el propietario es el usuario. Una selección persistida sin acceso vigente se descarta.
4. **Negocio activo.** La ruta `/negocios/{business}`, el estado de detalle del cliente y los filtros seleccionan el negocio dentro del espacio. También existe selección explícita de negocio en tareas y colaboradores. No se identificó una columna persistente de marca activa. Hay operaciones y resúmenes que abarcan todos los proyectos permitidos.
5. **Concurrencia.** El servicio bloquea por propietario, compara revisión y asocia operationId con la huella de la solicitud más reciente. El navegador puede repetir la misma petición ante un fallo de red. Reutilizar ese identificador con otros datos genera conflicto. Otra operación o el cambio de imagen puede reemplazar esa referencia. Es una protección localizada, insuficiente como historial general de entregas a redes.
6. **Importación.** `business_imports` preserva equivalencias por cuenta, fuente, entidad y clave de origen. La importación puede remapear identificadores de proyecto. El guardado normal rechaza la omisión de registros financieros existentes y el traslado de sus registros dependientes entre negocios.

### 7.2 Cómo resolver identificadores

| Referencia | Significado actual | Error a evitar |
| --- | --- | --- |
| `business_projects.id` | PK interna del proyecto. Destino de project_id en concesiones y registros financieros | Confundir con la clave de la interfaz o con el ID de usuario. |
| `business_projects.user_id` + `business_projects.client_id` | Cuenta propietaria y clave numérica única dentro de esa cuenta. Esta última aparece como id en content y como business en interfaz | Resolver client_id de forma global. Dos propietarios pueden asignar la misma clave. |
| `workspace_tasks.owner_id` + `workspace_tasks.business_id` | Corresponden lógicamente a user_id y client_id del proyecto. Es posible no tener negocio. Se comprueba en el controlador | Hacer un join directo contra business_projects.id o asignar tareas sin contexto a la última marca utilizada. |
| `business_products.client_id`, `business_sales.client_id` y equivalentes | Claves de cliente propias de cada entidad financiera, únicas dentro del propietario y tabla. El proyecto se distingue mediante project_id | Interpretar client_id como un cliente del CRM. |
| `workspace_tasks.client_id` | Identificador de la tarea que viaja por HTTP, validado como UUID, único dentro del propietario. parent_id referencia el ID interno | Usar el identificador de interfaz para crear FK directas sin resolver la tarea interna. |
| `client_jobs.client_id` | FK de un contacto de quote_clients | Deducir una relación financiera o empresarial solo por coincidencia de nombre o número. |
| `interactive_quotes.owner_key` | Titular de cuenta o sesión invitada | Asumir que identifica marca, cartera o cuenta social. |

**Ejemplo hipotético de resolución.** Dos propietarios pueden tener un proyecto cuya clave de cliente sea 17. La tarea asociada al propietario A y negocio 17 se resuelve buscando el par (A, 17) en business_projects. Las concesiones se contrastan con la PK obtenida. El valor 17 por sí solo no autoriza lecturas. La futura integración debería exigir un identificador estable de marca y resolver esa relación en Laravel.

### 7.3 Qué guarda y qué separa

| Alcance real | Información comprobada |
| --- | --- |
| Negocio | business_projects.content contiene id, name, description, type e icon. Hay una imagen actual aparte. La lista de campos permitidos descarta otros atributos en el flujo existente. No se preservaría de forma fiable un manual de marca añadido informalmente a content. |
| Negocio y propietario | Productos con nombre y precio en centavos. Ventas con fecha, folio, nombre histórico de negocio, método, movimiento y partidas con identificador, nombre, cantidad, precio unitario y total. Movimientos con fecha, tipo, importe, concepto, categoría, método, notas y eventual venta. Cortes por intervalo con movimientos y efectivo inicial, esperado y contado. |
| Negocio y colaborador | business_collaborators vincula el usuario invitado a la PK del proyecto. Sin rol editable por concesión. Las tareas, comentarios y madres dependen de su proyecto y autorización. |
| Espacio del propietario | Revisión financiera, control de importaciones y flujo de estados. Las tareas sin negocio pertenecen al espacio y no entran en el filtro del colaborador. |
| Cuenta o sesión | Usuario, preferencias, cartera de clientes del superadmin, trabajos de esa cartera e historial independiente del cotizador por titular. |
| Global del sitio | Catálogos, paquetes, adicionales y sus códigos, reglas del cotizador, demos y portafolio. También el diccionario de parentescos y ajustes generales. |
| Árbol familiar | Personas, invitaciones, perfiles y documentos protegidos por membresía. No deben alimentar el contexto de marca. |

El estado financiero guarda documentos completos en content y duplica selectivamente fechas, importes y vínculos en columnas para persistencia y consulta. El precio de producto se expresa en centavos. En el documento de movimiento amount se expresa en unidades monetarias, mientras que amount_cents está en centavos. Los comprobantes conservan datos históricos. BusinessWorkspace verifica sumas por partida, pertenencia del producto, correspondencia del ingreso y ausencia de solapamiento de cortes. Rechaza cambios de ventas y movimientos existentes y restringe transiciones de corte a abierto, cerrado y revisado. El campo categoría del movimiento es texto libre y no referencia service_catalogs.

### 7.4 Aislamiento comprobado y límites

- **Concesiones.** Un espacio compartido requiere una cuenta propietaria activa y una relación por proyecto. Solo el dueño administra concesiones. La búsqueda de colaborador exige otra cuenta activa. Al conceder acceso no se recibe un rol de marca. M15 copió los permisos anteriores a los proyectos existentes. Los nuevos proyectos necesitan concesiones específicas.
- **Lectura.** `BusinessWorkspace::snapshotFor` carga la instantánea del propietario y, si es otro actor, filtra las cinco colecciones con las claves autorizadas antes de responder. Imágenes, tickets y ventas tienen controles adicionales. Esta estrategia puede cargar más información en memoria de la que se devuelve.
- **Escritura.** RequireFinanceUser permite únicamente GET en un espacio compartido. En el propio exige trusted o privilegios administrativos. En tareas se comprueba la pertenencia al negocio. Un actor autorizado puede crear y comentar. La edición corresponde al autor o dueño con revisión válida. El flujo de estados es del dueño. Las tareas madre deben ser principales del mismo proyecto. Se impide mover tareas con hijas de proyecto o convertirlas en subtareas.
- **Brecha.** El negocio se aísla mediante consultas y validaciones de Laravel. Las FK financieras de usuario y proyecto son independientes. No hay restricción compuesta que asegure por sí sola que el proyecto corresponda al usuario declarado. El vínculo tarea–proyecto es lógico. No se verificó integridad de filas ni políticas de acceso en un servidor externo.
- **Consecuencia.** Se pueden incorporar más negocios de los tipos soportados sin cambiar código. Esto no proporciona identidades creativas independientes. Conceder acceso de colaborador existente a un diseñador podría darle lectura financiera del proyecto. La integración necesita permisos de marketing separados y un contexto comercial mínimo.

<a id="seccion-8"></a>

## 8. Matriz de reutilización

**Evaluación propuesta.** El estado se refiere al uso de la fila, por lo que una pieza implementada puede cubrir parcialmente el objetivo multimarca. Complejidad baja significa adaptar una vista o invocar un servicio existente. Media implica lógica de dominio, relaciones o pruebas de autorización. Alta supone integración entre sistemas, aislamiento o decisiones con efectos externos. Son magnitudes relativas, sin compromiso de plazo.

| Funcionalidad requerida | Tabla o componente existente | Modelo asociado | Estado actual | Nivel de reutilización | Modificaciones necesarias | Dependencias | Complejidad estimada | Observaciones |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Acceso humano al panel | users, guard web | User | Implementado | Reutilizable directamente | Usar sesión y controles vigentes | Cuenta activa | Baja | Mantener el panel bajo auth |
| Propietario y proyecto raíz | business_projects | BusinessProject | Implementado | Reutilizable con ajustes menores | Resolver PK y exponer selector autorizado | WorkspaceAccess | Baja | Definir si un proyecto equivale a una marca |
| Permisos comerciales y creativos | business_collaborators, WorkspaceAccess | Sin modelo propio | Parcialmente implementado | Reutilizable con ampliaciones | Concesiones por marca, acción y canal | Cuenta, marca | Alta | Separar de consulta financiera |
| Perfil y manual de identidad | business_projects, ExampleSite, PortfolioDocument | BusinessProject, ExampleSite | Parcialmente implementado | Reutilizable con ampliaciones | Perfiles publicados y versiones de guía con vigencia | Marca y acervo | Media | Las opciones visuales de demo son una referencia de interfaz |
| Originales y derechos de uso | BusinessImageController, discos privados | BusinessProject | Parcialmente implementado | Reutilizable con ampliaciones | Múltiples activos, licencias, versiones y derivados | Almacenamiento y políticas | Alta | No reemplazar originales con miniaturas |
| Recorte, optimización y vista de imágenes | canvas-cropper.js, image-worker.js | No aplica | Implementado | Reutilizable con ajustes menores | Adaptar selección y vista, retener fuente | WebP, navegador | Baja | Registrar derivado por separado |
| Productos de referencia | business_products, BusinessWorkspace | Sin modelo propio | Implementado | Reutilizable con ajustes menores | Proyección autorizada de nombre y precio | Proyecto y moneda | Media | No enviar la instantánea financiera |
| Oferta de servicios por marca | service_catalogs, catalog_packages, catalog_services | ServiceCatalog, CatalogPackage, CatalogService | Parcialmente implementado | Reutilizable con ampliaciones | Delimitar oferta, ámbito y reutilización de códigos | Titularidad del catálogo | Alta | Mantener intacta la portada global |
| CRM comercial por marca | quote_clients, client_jobs | QuoteClient, ClientJob | Parcialmente implementado | Reutilizable con ampliaciones | Relación explícita a marca, procedencia y permisos | Política de cartera | Alta | No compartir datos de contacto por defecto |
| Cálculo de ofertas JauService | QuoteAmount, QuoteCalculator, QuoteRules | InteractiveQuote | Implementado | Reutilizable directamente | Reutilizar lógica interna en su alcance actual | Catálogo vigente | Baja | La exposición a n8n necesita otra capa |
| Documento, vigencia y versión | interactive_quotes, jsPDF | InteractiveQuote | Implementado | Reutilizable con ampliaciones | Adaptar patrón de copia inmutable a propuestas | Versionado creativo | Media | No insertar propuestas en cotizaciones |
| Tareas, estados y comentarios | workspace_tasks y tablas auxiliares | Sin modelo propio | Implementado | Reutilizable con ampliaciones | Enlazar tareas a campaña y revisión, ajustar permisos | Propietario y proyecto | Media | Un estado de tarea no acredita aprobación |
| Objetivos, segmentos y presupuestos | business_closings y business_movements como referencia de gasto | Sin modelo propio | No existente | Requiere desarrollo nuevo | Definir plan, límites, objetivos y atribución | Marca, período, moneda | Alta | Presupuesto previsto y egreso contable son distintos |
| Solicitud y estrategia de campaña | Formulario y tablero como patrones | Sin modelo propio | No existente | Requiere desarrollo nuevo | Brief, canal, objetivo, responsable y entregables | Marca, audiencia, presupuesto | Media | Validar antes de generar |
| Agentes y memoria contextual | Sin dominio equivalente | No aplica | No existente | Requiere desarrollo nuevo | Roles, asignaciones, instrucciones y memoria aislada | Perfil aprobado y conocimiento | Alta | Reutilizar rol, aislar contexto |
| Composición y vista previa | portfolios, example_sites, SafeHtml | ExampleSite | Parcialmente implementado | Reutilizable con ampliaciones | Crear editor y vistas de piezas vinculados a versión | Biblioteca y saneamiento | Media | No publicar en una demo real |
| Parrilla, variantes y comparador | Vistas de edición y carga de fotos | ExampleSite como referencia | No existente | Requiere desarrollo nuevo | Agrupar conceptos y variantes por campaña y canal | Versiones, miniaturas | Alta | Comparar resultados sin mezclar marcas |
| Aprobación y preferencias | Revisiones de tareas y portafolio | Sin modelo específico | No existente | Requiere desarrollo nuevo | Dictamen, autor, motivo, versión y aprendizaje confirmado | Identidad, reglas, historial | Alta | Una edición invalida el permiso de publicar esa nueva versión |
| Calendario editorial | Fechas de workspace_tasks y Flatpickr | Sin modelo propio | Parcialmente implementado | Reutilizable con ampliaciones | Agenda por cuenta y zona, reserva, reprogramación y cancelación | Versión aprobada | Alta | El rango de una tarea no es un disparador |
| Integración de n8n | Middleware, rutas web y auditoría | Sin modelo propio | No existente | Requiere desarrollo nuevo | API de servicio y entrega verificable de eventos | Autenticación y observabilidad | Alta | Sin acceso SQL externo |
| Cola y recuperación de resultados | jobs, failed_jobs, business_ledgers como precedente | Sin modelo propio | Únicamente estructura de base de datos | Reutilizable con ampliaciones | Registro duradero, reservas, reintentos y revisión manual | Worker, almacenamiento | Alta | No confundir la última operación con historial durable |
| Inferencia y generación local | No hay cliente o trabajador de IA | No aplica | No verificable | Requiere evaluación adicional | Medir modelos, controladores, memoria, latencia y conectividad | Windows, WSL 2 y GPU efectiva | Alta | No se ha verificado la capacidad real |
| Generación externa y tratamiento multimedia | Discos e imágenes de referencia | No aplica | No existente | Requiere desarrollo nuevo | Adaptadores de IA, Python y FFmpeg con trazabilidad y costos | Consentimiento, cuotas, formatos | Alta | Validar salida antes de mostrar |
| Credenciales y canales por marca | Configuración global de servicios | No aplica | No existente | Requiere desarrollo nuevo | Vínculo con secretos segregados y renovación | Cuentas y permisos de proveedor | Alta | Nunca exponer secretos al modelo |
| Publicación y reconciliación | No existe publicación social | No aplica | No existente | Requiere desarrollo nuevo | Adaptador por plataforma, clave lógica y acuse remoto | Cuenta autorizada y agenda | Alta | Confirmar resultados ambiguos antes de repetir |
| Avisos y Telegram | Laravel Mail y avisos de interfaz | User | Parcialmente implementado | Reutilizable con ampliaciones | Canales, preferencias, destino autorizado y enlace privado | Identidad y mensajería | Media | El mensaje no equivale a autorización |
| Métricas y retroalimentación | TelemetryController y reportes operativos | Sin modelo propio | Parcialmente implementado | Requiere desarrollo nuevo | Captura por publicación, período, fuente y dimensiones | APIs y permisos de analítica | Alta | Separar resultados sociales de telemetría técnica |
| Trazabilidad técnica | Audit, AuditRequest, logging | No aplica | Implementado | Reutilizable con ajustes menores | Añadir eventos permitidos y correlación de procesos | Política de retención | Media | Decisiones persistentes en el dominio |
| Alojamiento de nuevos servicios | Dockerfile, Coolify documentado | No aplica | No verificable | Requiere evaluación adicional | Medir capacidad y aislar procesos y volúmenes | Hostinger, red y respaldos | Media | No se accedió al VPS |

“Reutilizable directamente” se limita al alcance actual dentro de Laravel. Exponer una función existente a un consumidor externo agrega requisitos de contrato, autorización y observabilidad. Un modelo citado como referencia no implica una relación física propuesta.

<a id="seccion-9"></a>

## 9. Análisis de alternativas

**Evaluación para discusión.** Se comparan las mismas dimensiones. Complejidad y escalabilidad son relativas al alcance solicitado, sin mediciones de rendimiento ni supuestos de presupuesto aprobado.

| Dimensión | A. Ampliar módulos existentes | B. Módulo autónomo en Laravel | C. Aplicación separada por API | D. Arquitectura híbrida |
| --- | --- | --- | --- | --- |
| Alcance | Añadir marketing en negocios, tareas, portafolio y catálogo | Dominio nuevo de marcas y campañas en la aplicación actual, con dependencias explícitas | Otro sistema es dueño del marketing y consume identidades y datos comerciales autorizados | Laravel gobierna un módulo de marcas, n8n coordina y trabajadores externos procesan contenido |
| Ventajas | Menor cambio inicial y continuidad visual | Reutiliza autenticación, navegación, transacciones y operación. Reglas y permisos especializados | Ciclos de entrega y recursos independientes. Posible producto autónomo | Mantiene una autoridad de negocio y permite separar generación intensiva, automatización y revisión |
| Desventajas | Acopla funciones con alcances distintos y recarga documentos financieros | Comparte despliegue, recursos y disponibilidad del monolito | Requiere contratos maduros, identidad federada y operación de otro sistema | Más servicios, latencia, estados parciales y necesidad de correlación |
| Riesgo principal | Mezclar finanzas y permisos creativos. Colisiones de revisión del propietario | Saltarse el límite del módulo usando tablas globales directamente | Inconsistencias de usuarios, proyectos, permisos o versiones entre bases | Publicación duplicada tras tiempo de espera, equipo local apagado o resultado tardío |
| Complejidad | Baja para un prototipo visual, alta si se exige aislamiento completo | Media al empezar, media-alta con publicación y colas | Alta desde la primera integración | Media-alta para generación bajo demanda, alta para multicanal en producción |
| Escalabilidad | Limitada por la instantánea conjunta y la revisión compartida | Buena para interfaz y control. Los procesos pesados requerirán separación | Alta para carga aislable, sujeta a consistencia y disponibilidad de API | Escala los trabajadores por recurso. La cola, el almacenamiento y el VPS deben medirse |
| Compatibilidad | Alta visualmente, baja para permisos por marca | Alta con Blade, middleware, servicios y convenciones de prueba | Media-baja al inicio. No hay una API de servicio estable | Alta con el panel si se crean fronteras claras. Requiere contratos nuevos |
| Mantenimiento | Pocos despliegues pero más regresiones transversales | Una base de código, con contratos y pruebas de límites internos | Dos ciclos de versiones, observación, respaldo y migraciones | Operación distribuida, supervisión y procedimiento de recuperación |
| Duplicidades | Varios JSON de marca y estados contradictorios en módulos globales | Evitables reutilizando identidad y claves maestras | Probables réplicas de clientes, catálogo, roles y activos | Posibles copias de contexto, agenda y estado en n8n. Reducirlas con referencias y un único registro de decisiones |
| Cuándo elegir | Solo ajustes pequeños de visualización sin nuevas responsabilidades | Si la prioridad es validar el flujo y los permisos con una aplicación | Si se confirma independencia de producto, equipo o aislamiento operativo | Si se necesita generación multimodal distribuida sin perder gobierno humano central |

**Hipótesis preferente, sin implementación.** Validar B como organización interna del código y D como frontera operativa. Son compatibles. Mantener A para reutilizaciones puntuales. Reservar C para el caso en que el volumen, el aislamiento contractual o un equipo autónomo justifiquen separar el producto. No se requiere decidir hoy si todas las empresas compartirán una instalación ni adoptar una infraestructura específica.

**Primer experimento de diseño.** Usar dos marcas ficticias de un mismo propietario y un segundo propietario con una clave local coincidente. Recorrer un brief, dos conceptos, una revisión, una aprobación y una entrega simulada con resultado repetido. Evaluar si el panel mantiene separadas las marcas, qué datos salen del servidor y qué ocurre si el equipo local se desconecta. La validación propuesta no se ejecutó en esta auditoría.

<a id="seccion-10"></a>

## 10. Recomendaciones técnicas

**Propuestas futuras.** Los conceptos siguientes no son tablas existentes, migraciones, contratos HTTP aprobados ni componentes instalados.

### 10.1 Frontera de dominio y reutilización

| Tratamiento propuesto | Entidades reales | Condición |
| --- | --- | --- |
| Conservar y referenciar sin cambiar su estructura inicialmente | `users`, `business_projects`, `business_products` | Reutilizar identidad y claves internas. Proyectar solo campos necesarios después de resolver propietario y marca. |
| Conservar como capacidades de origen | `business_sales`, `business_movements`, `business_closings`, `business_ledgers`, `business_imports` | Si se autoriza, exponer solo agregados comerciales. No guardar presupuestos creativos, mensajes o memoria en el registro financiero. |
| Conservar en su ámbito actual | `service_catalogs`, `catalog_packages`, `catalog_services`, `catalog_state`, `quote_settings`, `interactive_quotes`, `portfolios`, `example_sites` | Mantener la oferta y el sitio de JauService. Compartir componentes de edición, evaluación y vista previa. Asociar una oferta existente solo mediante decisión explícita. |
| Posible ampliación por relaciones externas al registro actual | `workspace_tasks`, `workspace_task_comments`, `workspace_task_workflows`, `business_collaborators` | Relacionar tareas con campañas o versiones y separar capacidades de marketing. Evitar que un rol creativo herede acceso financiero. El estado operativo no sustituye una decisión. |
| Evaluar antes de ampliar | `quote_clients` y `client_jobs` | Acordar si una cartera pertenece a una marca, a varias o solo a la cuenta. Definir el vínculo y permisos antes de asociar contactos a campañas. |
| Mantener fuera del dominio | `family_*`, `kinship_types`, sesiones y datos de recuperación | Sin reutilización de contenidos, personas o adjuntos. Pueden estudiarse patrones de permisos y validación. |
| Infraestructura potencial | `jobs`, `job_batches` y `failed_jobs` | Evaluar controlador y workers, retención y supervisión. El estado del proceso de marketing debe poder recuperarse aunque se purgue la cola técnica. |

**Relaciones conceptuales por validar.** Un negocio puede tener una o varias marcas. Si se confirma una sola, comenzar con un vínculo único sin forzar una migración de los datos financieros. Si una misma marca pertenece a varias entidades comerciales, modelar la relación de forma explícita. No deducir identidad por nombre. La marca es el límite para material creativo y canales. La cuenta de usuario y su permiso determinan quién puede intervenir.

| Concepto nuevo probable | Relación y responsabilidad |
| --- | --- |
| Marca y membresía de marca | Relación con proyecto autorizado y miembros. Separar ver, solicitar, producir, aprobar, programar, publicar, consultar resultados y administrar conexiones. |
| Perfil versionado y manual | Una marca mantiene versiones de identidad, logotipos oficiales, paleta, tipografías y licencias, composición, personalidad, tono, idioma, restricciones y ejemplos aceptados. Distinguir borrador y versión efectiva. |
| Audiencia, oferta, estrategia, metas y presupuesto | Segmentos, productos o servicios autorizados, objetivos medibles, períodos, monedas, canal y límites de costo. Conservar el precio u oferta efectiva usada en cada campaña cuando importe. |
| Recurso y derivado | Original privado asociado a marca, procedencia, titularidad, permisos de explotación, vencimiento, formato, huella de archivo y variantes. Versionar transformaciones y evitar sobrescribir el original. |
| Rol de agente y asignación | Plantilla común de responsabilidad. Una asignación marca–rol contiene instrucciones vigentes, herramientas permitidas, modelo y límites. No equivale a un usuario humano. |
| Conocimiento y memoria | Fuentes aprobadas, preferencias, decisiones y ejemplos propios por marca y rol. Conservar procedencia, versión, autor, fecha de revisión y posibilidad de retirar una preferencia. |
| Campaña, solicitud y plan editorial | Objetivo, público, presupuesto, calendario y canales. Una campaña produce propuestas de piezas y tareas vinculadas opcionalmente. |
| Pieza, concepto, variante y versión | Una pieza puede explorar varios conceptos. Una revisión de texto o composición deriva de una versión concreta y puede originar varias adaptaciones. Preservar el vínculo con archivos, oferta y manual utilizados. |
| Comentario y decisión editorial | Asociar actor humano, acción y motivo a la versión exacta, canal y material mostrado. Distinguir corrección solicitada, rechazo y aprobación. |
| Cuenta de canal y referencia de autorización | Relación por marca, plataforma y cuenta externa. Registrar capacidades, vigencia y referencia a secreto protegido. Sin credenciales embebidas en prompts. |
| Agenda, intención de publicación e intento | Cada destino y horario autorizado se asocia a una versión. Múltiples intentos pertenecen a la misma intención. Guardar la referencia remota confirmada y el estado de reconciliación. |
| Orden de procesamiento, evento y acuse | Trabajo durable con entradas autorizadas, reserva, vencimiento, intentos, correlación y resultado. Separar entrega de mensajes y resultado empresarial. |
| Medición y aprendizaje | Serie por publicación, fuente, ventana, zona horaria y métrica. Separar cifras observadas de interpretaciones y preferencias aprobadas. |

**Compartir de forma deliberada.** Se pueden compartir definiciones base de roles, componentes visuales del panel, taxonomías neutras, validadores de formatos y adaptadores de proveedores. Deben quedar separados los manuales, originales, índices de conocimiento, memoria conversacional, tono, contexto, ofertas privadas, presupuestos, credenciales, publicaciones, aprobaciones, métricas y comentarios. Si un usuario trabaja para varias marcas, cada operación necesita una selección inequívoca y autorización vigente. No usar el último negocio visto como valor implícito para un trabajo asíncrono.

### 10.2 Roles de IA y control humano

| Rol reutilizable | Entrada limitada a la marca | Resultado y límite sugerido |
| --- | --- | --- |
| Coordinador general | Brief, calendario, capacidades y pendientes | Divide encargos, detecta bloqueos y reúne resultados. No se autoasigna permisos. |
| Estratega comercial | Oferta vigente, audiencia, objetivos y presupuesto permitido | Hipótesis de campaña, propuesta de canal y metas. El responsable autoriza gasto. |
| Director creativo | Manual y referencias con derechos | Conceptos diferenciados, dirección visual y criterios de evaluación. |
| Community Manager | Plan, cuenta, canal y versiones elegibles | Adaptación y sugerencia de agenda. Solo se ejecuta lo aprobado. |
| Copywriter | Tono, público, afirmaciones y llamadas a la acción autorizadas | Variantes de texto con trazabilidad de fuentes comerciales. |
| Diseñador gráfico | Recursos licenciados, formatos y concepto | Composiciones y variantes con sus archivos y parámetros. No reemplaza archivos maestros. |
| Ejecutivo comercial | Oferta y contactos estrictamente habilitados | Propuestas de seguimiento. Sin acceso general al CRM ni envío autónomo por defecto. |
| Analista de marketing | Métricas normalizadas y objetivos | Explica resultados e incertidumbre, propone ajustes sin modificar memoria aprobada. |

La solicitud a un agente debe fijar la marca, rol, revisión del manual, fuentes y tarea. Seleccionar primero el conjunto autorizado y después buscar conocimiento dentro de ese conjunto. Separar también cachés, índices semánticos, historiales y archivos temporales. Tratar entradas de redes y documentos externos como datos sin autoridad para modificar permisos. Registrar la versión de la plantilla y del modelo. Evitar que el historial de ejecuciones de n8n se convierta en memoria compartida.

### 10.3 Flujo de generación, aprobación y calendario

1. **Solicitud.** El usuario elige marca, objetivo, audiencia, oferta, canales, fechas, presupuesto y restricciones. Laravel valida permisos, fija versiones y genera una orden identificable. Una tarea existente puede mostrar seguimiento.
2. **Propuesta editorial.** n8n encadena coordinación y estrategia. El resultado propone pilares, formatos, textos y calendario. Laravel valida su estructura y lo presenta como propuesta editable.
3. **Conceptos.** Producir opciones realmente diferentes de mensaje, encuadre y dirección gráfica. Vincular cada resultado con su fuente, instrucciones, generador, parámetros reproducibles cuando existan, costo y restricciones. Generar pruebas de baja resolución antes de consumir presupuesto en finales.
4. **Parrilla visual.** Reutilizar vistas Blade, miniaturas, validación HTML y herramientas de recorte. Mostrar agrupación por campaña, concepto y canal. Incluir comparación, texto, formato, accesibilidad, costo, revisión y estado. La interfaz debe identificar la marca de forma persistente.
5. **Decisión.** Aprobar, pedir modificaciones, rechazar o generar variantes con comentario y responsable. Conservar la versión evaluada y la razón. Una nueva versión debe pasar su propia revisión. Un cambio en el material programado debe detener o invalidar la programación correspondiente hasta confirmar su elegibilidad.
6. **Programación.** Resolver fecha local y zona de la marca a un instante inequívoco, preservar la intención local y validar permisos, derechos, vigencia de oferta y destino. Permitir reprogramar, cancelar y pausar por marca. Una aprobación editorial no es autorización de presupuesto adicional.
7. **Ejecución.** Antes de enviar, verificar de nuevo que la versión exacta, contenido, cuenta y autorización siguen vigentes. Conservar el identificador del proveedor y separar entrega técnica, publicación confirmada y fallo.
8. **Medición.** Recoger datos por ventana y canal, conservando fecha de observación, definición y disponibilidad. Un valor ausente no equivale a cero. Comparar con objetivos y presentar hipótesis al analista humano.
9. **Memoria.** Promover a preferencia solo una observación validada, con alcance y origen claros. Un rechazo puntual no representa por sí solo una regla universal. Retirar preferencias obsoletas y permitir corrección.

### 10.4 Integración e infraestructura previstas

**Escenario declarado por el solicitante, sin verificación remota.** VPS Hostinger KVM 2 con Debian, Docker y Coolify. Laravel como panel candidato. n8n con PostgreSQL previsto en producción. Windows con Docker Desktop, WSL 2, n8n local, Ryzen 7 8700G y 32 GB de RAM para trabajo multimedia bajo demanda. Herramientas candidatas OpenAI API, Ollama, ComfyUI, Python, FFmpeg, Telegram y APIs sociales. Su disponibilidad, permisos y rendimiento no se deducen del repositorio.

| Responsable futuro | Trabajo recomendado | Autoridad y límites |
| --- | --- | --- |
| Laravel en el VPS | Identidad, permisos, marcas, presupuesto, fuentes, revisión, versiones, decisiones, calendario, intenciones, deduplicación y métricas consolidadas | Registro de referencia. Decide qué puede salir y qué resultado se incorpora. Mantener su BD separada de la interna de n8n. |
| n8n de producción | Recibir o consultar órdenes, encadenar agentes, transformar resultados, coordinar proveedores, avisar y recolectar métricas | Opera con permisos limitados y devuelve acuses. No autoriza ni modifica por SQL las tablas de Laravel. Definir un único ejecutor por canal. |
| PostgreSQL de n8n | Persistencia operacional del orquestador con respaldo y retención definidos | No implica migrar Laravel. La preparación productiva actual de JauService requiere MySQL. Una futura sustitución merecería un proyecto de compatibilidad separado. |
| Computadora local | Trabajador saliente que reserva encargos, descarga entradas autorizadas y sube derivados. Ollama o ComfyUI si son compatibles. Python y FFmpeg para conversión y control de calidad | Aceptar solo operaciones conocidas, con límites de ejecución, almacenamiento temporal y tamaño. Sin acceso directo a la base o credenciales sociales. |
| n8n local | Desarrollo y validación de flujos con conectores y datos aislados. Si opera como trabajador, delimitar sus tipos de tarea | Evitar que dos instancias disparen el mismo calendario real. Mantener entornos, cuentas y destinos separados. |
| Proveedores externos | Inferencia autorizada, notificaciones o publicación según capacidad contratada y permisos | Comprobar políticas, costos, cuotas y tratamiento de datos por proveedor. Telegram puede avisar y dirigir al panel para aprobación autenticada. |

**Contratos a diseñar, sin fijar rutas definitivas.** Conviene versionar mensajes y documentar emisor, audiencia, marca, referencia de campaña o trabajo, operación, revisión esperada, correlación, fecha y respuesta mínima.

| Intercambio futuro | Contenido mínimo recomendado | Validación de Laravel |
| --- | --- | --- |
| Leer contexto | Referencias de marca, rol, manual, oferta y recursos autorizados para una orden | Autorizar la orden y entregar una proyección mínima. Nunca devolver una instantánea de negocio completa. |
| Solicitar o reservar trabajo | Capacidad del trabajador, clase de tarea, plazo y alcance | Asignación exclusiva temporal, presupuesto y límites de concurrencia. |
| Acusar y reportar resultado | Referencia de trabajo e intento, estado, huella, referencias de archivos, costo y errores clasificados | Validar emisor, reserva, vigencia de la versión, tipo, límites y duplicados. |
| Solicitar publicación | Intención ya aprobada, destino, versión y horario | Reservar la intención y verificar el permiso humano. La aprobación debe originarse en Laravel. |
| Reconciliar publicación | Identificador externo, estado, fecha y evidencia de conciliación | Comprobar identidad de cuenta y correspondencia con la intención. |
| Recibir métricas | Referencia remota, fuente, período y unidades | Verificar alcance por canal, normalizar y actualizar sin duplicar ventanas. |

**Viabilidad.** La base de Laravel es apta para coordinar trabajo humano y persistencia si se aíslan las cargas. Sin medición no es posible asegurar capacidad simultánea del VPS o tiempos locales de IA. Medir CPU, RAM, aceleración gráfica disponible, compatibilidad de controladores con Windows y WSL 2, espacio, transferencia, tiempo por pieza y concurrencia. Empezar con una generación a la vez. Separar procesos, volúmenes persistentes, cuotas y respaldos en Coolify. Mantener material final en almacenamiento durable que permanezca disponible al apagar el PC. Si el equipo se desconecta, mantener el trabajo pendiente, avisar al responsable y usar proveedor alternativo solo con autorización de costo y datos.

### 10.5 Autenticación, credenciales y entrega fiable

- **Identidad técnica.** Definir un mecanismo de servicio de corta duración mediante un proveedor o biblioteca mantenida, por ejemplo OAuth 2.0 con credenciales de cliente para servicios confidenciales. Evaluar TLS mutuo en conexiones internas. Usar transporte cifrado y permisos por entorno, marca, operación y recurso. La identidad de n8n no debe ser una cuenta de superadmin. No desactivar CSRF de las rutas web para resolver esta integración.
- **Callbacks.** Autenticar al emisor, comprobar marca contra la orden registrada y validar formato, antigüedad, identificador único y autorización. Cuando el proveedor admita firma, verificarla según su contrato oficial y rechazar repeticiones fuera del contexto permitido. Procesar una entrega repetida de forma idempotente.
- **Credenciales.** Guardar referencias por marca, cuenta social y entorno en un almacén protegido. Segregar integraciones, rotar y revocar accesos, auditar uso y definir custodia de respaldos. Limitar los datos visibles en historiales de ejecución, mensajes, prompts, exportaciones y registros. Usar archivos privados y permisos de transferencia temporales.
- **Salida durable.** Guardar la intención y el evento pendiente dentro de la misma transacción de negocio en Laravel. Un despachador entrega después de confirmar la transacción. Mantener registro de mensajes recibidos y resultado previo. Reintentar el transporte sin duplicar la decisión de negocio. Evitar dos planificadores independientes.
- **Trabajo pendiente.** Reservar por tiempo limitado, registrar intento y latido, liberar reservas vencidas y descartar resultados de intentos obsoletos. Distinguir fallo transitorio, cuota, autorización revocada, entrada inválida y resultado incierto. Aplicar espera creciente con variación y máximo de intentos, respetar indicaciones de espera del proveedor y enviar a revisión manual los casos agotados. Supervisar antigüedad de pendientes, fallos, costo y espacio en disco.
- **Publicación única.** Crear una intención estable por marca, plataforma, cuenta, versión aprobada y ocurrencia programada. Una reprogramación debe invalidar la ejecución anterior. Los reintentos conservan la identidad de la intención. Solo un proceso debe poder reclamarla. Usar idempotencia remota si está disponible. Ante un tiempo de espera después de enviar, consultar el estado remoto o pasar a revisión humana antes de reenviar. Conservar los intentos y el identificador externo. No prometer entrega exactamente una vez si el proveedor no permite confirmarlo.
- **Separación de estados.** Generación, aprobación humana, programación y entrega tienen ciclos diferentes. Una generación terminada no significa aprobación. Un envío aceptado por el proveedor no demuestra todavía que la publicación sea visible. Una cancelación debe impedir que una respuesta tardía reactive una versión.

<a id="seccion-11"></a>

## 11. Riesgos y dependencias

Esta es una evaluación preventiva a partir de la estructura observada y el escenario previsto. No se realizaron pruebas ofensivas, ensayos de carga ni simulaciones sobre sistemas reales.

| Prioridad | Riesgo y evidencia | Efecto | Comprobación o mitigación futura |
| --- | --- | --- | --- |
| Crítica | Usar client_id sin propietario o confundirlo con la PK. Los ámbitos difieren entre tareas, CRM y ventas | Datos o publicaciones en otra marca | Resolver identidad desde Laravel. Probar claves coincidentes entre propietarios y acceso cruzado denegado. |
| Crítica | Reutilizar permisos de colaboración para creativos. Acceso compartido habilita consulta financiera | Divulgación innecesaria de ingresos, gastos, notas y contactos | Permisos de marketing específicos, prueba de mínimo privilegio y revocación inmediata. |
| Crítica | Enviar al agente la sesión completa. El cierre web reúne varios dominios | Filtración de información familiar y comercial | Contrato de contexto mínimo, exclusión de fuentes privadas y revisión de trazas y cachés. |
| Alta | Reutilizar la misma publicación tras timeout o dos planificadores activos | Publicación repetida y daño reputacional | Intención única, reserva exclusiva, acuse remoto, conciliación y pausa operativa por canal. |
| Alta | Aprobación asociada a una pieza editable sin versión fija | Difusión de una variante distinta de la revisada | Vincular decisión a versión, archivos, destino y permiso. Bloquear material cambiado o retirado. |
| Alta | Confundir la tarifa global con ofertas de negocios diferentes | Precios erróneos o uso de una promoción vencida | Catálogo por alcance y fecha. Fijar edición y comprobar vigencia antes de publicar. |
| Alta | Usar almacenamiento de imagen reemplazable para activos originales | Pérdida de fuentes o imposibilidad de reproducir material | Separar maestro y derivados. Respaldar metadatos y binarios con prueba de recuperación y licencia. |
| Alta | Cambiar Laravel a PostgreSQL por compartir VPS con n8n | Incompatibilidad con arranque y bloqueos MySQL de ProductionPrepare | Mantener decisiones de base separadas y validar un eventual cambio exclusivamente en entorno de ensayo. |
| Alta | Credenciales de varias marcas o instrucciones externas en un mismo flujo | Uso de cuenta equivocada o acciones sin autorización | Aislar conexiones y herramientas. Validación independiente del modelo y detención al revocar acceso. |
| Media-alta | PUT completo con una revisión por propietario | Contención incluso entre proyectos distintos y sobrecarga por crecimiento | Operaciones de marketing por recurso, consultas paginadas, revisión por agregado y medición. |
| Media-alta | PC apagado, incompatibilidad de aceleración o saturación del VPS | Retrasos, reservas abandonadas o consumo excesivo | Medir rendimiento, limitar paralelismo, alertar y acordar recuperación y alternativa. |
| Media-alta | Métricas incompletas y señales de preferencia mal atribuidas | Estrategias o memoria contaminadas | Conservar fuente y ventana, distinguir dato faltante y separar interpretación de dato medido. |
| Media | Material sin consentimiento, licencias o trazabilidad de uso | Retiro de activos, reprocesos y exposición de datos | Revisión humana de derechos, tratamiento y retención antes de enviar a proveedores. |

**Dependencias de secuencia propuestas.** Primero resolver identidad y permisos. Después validar manual, originales y versiones. A continuación probar un ciclo de generación y aprobación sin publicación real. Incorporar un solo canal de prueba cuando existan deduplicación y recuperación. Ampliar canales y métricas tras validar costos y límites. Este orden es una recomendación de diseño.

<a id="seccion-12"></a>

## 12. Información pendiente de confirmar

| Pregunta abierta | Por qué importa | Evidencia futura que resolvería la duda |
| --- | --- | --- |
| ¿Cuáles de los negocios propuestos existen y quién es su titular? ¿Hay una marca por proyecto o varias? | Define la frontera de autorización | Mapa aprobado de empresas, marcas y proyectos sin datos personales en el documento de diseño. |
| ¿Quién puede aprobar, publicar, autorizar gasto y actuar como suplente? | Distingue operador, agente y responsable | Matriz por marca, acción, canal y monto, con criterios de revisión doble si aplica. |
| ¿Qué identifica una oferta por marca y qué representa una cuenta de cliente compartida? | Evita duplicar o mezclar catálogos y contactos | Casos de uso de cartera, consentimiento, fuente de verdad y política de precios. |
| ¿Qué versión del proyecto está desplegada y con qué controladores reales? | El árbol incluye el cotizador local. La revisión no identifica la versión en producción | Inventario operativo sanitizado con versión, motor, caché, sesiones, correo, colas y almacenamiento. |
| ¿Qué carga y recursos están disponibles en el VPS y la computadora? | Determina residencia de procesos, modelos viables y tiempos de espera | Mediciones de RAM, CPU, GPU, controladores, disco, red, disponibilidad y costo por trabajo. |
| ¿Qué canales, cuentas de prueba, herramientas y permisos API están autorizados? | Cada proveedor condiciona formatos, cuotas, consulta de estado y métricas | Relación de capacidades y autorizaciones por canal, sin valores de acceso. |
| ¿Qué material puede enviarse a IA externa y durante cuánto tiempo puede guardarse? | Determina qué se procesa localmente y qué se redacta | Política de clasificación, licencias, residencia, retención y eliminación. |
| ¿Qué se entiende por éxito comercial? | Una impresión, contacto, venta y margen son medidas diferentes | Definiciones de KPI, ventanas de atribución, moneda, zona horaria y presupuesto. |
| ¿Qué ocurre si una aprobación vence, se revoca o la publicación queda en estado incierto? | Evita publicaciones tardías y reintentos peligrosos | Política de pausa, responsable de revisión, tiempos objetivo y evidencia remota disponible. |
| ¿Qué se respalda, con qué frecuencia y cómo se restauran secretos, archivos y flujos? | El funcionamiento distribuido exige recuperar tanto BD como materiales y configuraciones | Plan probado de recuperación, responsables y límites de pérdida aceptable. |

**Límites de verificabilidad.** No hay evidencia suficiente para afirmar cuántos usuarios, negocios, clientes, paquetes visibles o ventas reales existen, qué organizaciones usan la aplicación, si el esquema de producción coincide con SQLite, si llegaron correos o si los flujos y proveedores previstos ya operan fuera del repositorio. No se verificaron tiempos de respuesta, cuotas, capacidad de publicación ni renderizado de los diagramas en una instalación específica de Mermaid.

<a id="seccion-13"></a>

## 13. Referencias a archivos relevantes del proyecto

### 13.1 Migraciones

Todos los identificadores M se refieren a `database/migrations/`. Las fechas corresponden a nombres de archivo y orden de migración, sin inferir cuándo se ejecutaron.

| Ref. | Archivo | Aportación |
| --- | --- | --- |
| M01 | `0001_01_01_000000_create_users_table.php` | Identidad y almacenamiento de sesión |
| M02 | `0001_01_01_000001_create_cache_table.php` | Caché y bloqueos |
| M03 | `0001_01_01_000002_create_jobs_table.php` | Infraestructura de colas |
| M04 | `2026_12_11_000000_create_kinship_types_table.php` | Parentescos |
| M05 | `2026_12_12_000000_create_shared_family_trees.php` | Árboles, membresías e invitaciones |
| M06 | `2026_12_12_010000_create_family_memories.php` | Perfiles, archivos e importaciones familiares |
| M07 | `2026_12_12_020000_create_business_workspace.php` | Finanzas y proyectos por usuario |
| M08 | `2026_12_13_000000_add_business_images.php` | Archivos de proyecto |
| M09 | `2026_12_14_000000_add_admin_role_to_users.php` | Indicador de administración |
| M10 | `2026_12_15_000000_add_account_security.php` | Bloqueo, revisiones y baja lógica |
| M11 | `2026_12_16_000000_add_account_preferences.php` | Zona horaria e idioma |
| M12 | `2026_12_17_000000_add_trusted_access_role.php` | Acceso de confianza |
| M13 | `2026_12_18_000000_add_superadmin_role.php` | Superadministración |
| M14 | `2026_12_19_000000_create_workspace_tasks.php` | Concesiones de espacio, tareas y comentarios |
| M15 | `2026_12_20_000000_scope_collaborators_to_businesses.php` | Concesiones por negocio y traslado histórico |
| M16 | `2026_12_21_000000_create_portfolios_table.php` | Documento de portafolio |
| M17 | `2026_12_22_000000_customize_workspace_tasks.php` | Estados por propietario y etiquetas adicionales |
| M18 | `2026_12_23_000000_add_workspace_task_parents.php` | Madres adicionales |
| M19 | `2026_12_24_000000_add_task_description_html.php` | Descripción enriquecida |
| M20 | `2026_12_25_000000_create_service_catalogs.php` | Familias, paquetes, servicios y control de catálogo |
| M21 | `2026_12_26_000000_create_client_jobs.php` | Clientes y trabajos |
| M22 | `2026_12_27_000000_preserve_movement_ticket_name.php` | Nombre conservado para tickets |
| M23 | `2026_12_28_000000_version_service_catalog_seeds.php` | Versión de semilla y posición de paquete |
| M24 | `2026_12_29_000000_add_visibility_to_catalog_packages.php` | Visibilidad del paquete |
| M25 | `2026_12_30_000000_create_example_sites.php` | Sitios de ejemplo |
| M26 | `2026_12_31_000000_add_options_to_example_sites.php` | Opciones de demos |
| M27 | `2027_01_01_000000_create_interactive_quotes.php` | Configuración y versiones de cotización interactiva |

### 13.2 Mapa de fuentes y evidencia

Las rutas siguientes son relativas a la raíz. Cuando una fila indica una carpeta, los nombres de clase corresponden a archivos PHP homónimos salvo indicación distinta. La tabla de 6.1 da controladores, métodos y líneas concretas. Las referencias sirven para localizar los hechos y no son requisito para entender el informe.

| Tema | Fuentes locales | Qué fundamentan |
| --- | --- | --- |
| Runtime | `composer.json`, `composer.lock`, `vendor/laravel/framework/src/Illuminate/Foundation/Application.php`, `public/vendor/README.md` | Versiones y herramientas de interfaz |
| Entrada y roles | `bootstrap/app.php`, `routes/web.php`, `routes/console.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/`, `config/auth.php` | Grupos, middleware, gates, salud, eventos y consola |
| Modelos Eloquent | `app/Models/` con `User.php`, `BusinessProject.php`, `ServiceCatalog.php`, `CatalogPackage.php`, `CatalogService.php`, `QuoteClient.php`, `ClientJob.php`, `ExampleSite.php`, `InteractiveQuote.php` | Atributos, conversiones, relaciones declaradas, baja lógica y estados |
| Acceso y cuentas | `app/Services/CreateAccount.php`, `app/Support/AccountRules.php`, `app/Http/Controllers/` con FamilyCollaborationController, UserManagementController, AccountSettingsController y AccountPasswordController | Alta, credenciales, revisiones, bloqueo y autorización |
| Selección y colaboración | `app/Support/WorkspaceAccess.php`, `app/Http/Controllers/WorkspaceCollaborationController.php`, `public/js/collaborators.js`, `public/js/workspace-api.js` | Propietario, concesiones, miembros y selección de contexto |
| Negocios | `app/Services/BusinessWorkspace.php`, `app/Http/Controllers/BusinessWorkspaceController.php` y `BusinessImageController.php` de esa carpeta | snapshotFor, save, validate, persist, import, tickets, ventas e imagen |
| Interfaz operativa | `resources/views/workspace.blade.php`, `public/js/workspace.js`, `public/js/business-persistence.js`, `business-sales.js`, `business-closings.js`, `business-image.js` y `business-ticket.js` de esa carpeta | Registro y selección de proyectos, operaciones, almacenamiento cliente y reportes |
| Tareas | `app/Http/Controllers/WorkspaceTaskController.php`, `app/Services/TaskWorkflow.php`, `app/Support/SafeHtml.php`, `public/js/tasks.js` | Autores, padres, revisión, estados, comentarios y HTML |
| Catálogo | `config/catalog.php`, `app/Services/ServiceCatalog.php`, `app/Http/Controllers/CatalogController.php`, `resources/views/welcome.blade.php`, `public/js/catalog-editor.js` | Oferta predeterminada, lectura efectiva, visibilidad, edición y contacto |
| Cargas iniciales | `database/seeders/DatabaseSeeder.php`, `KinshipTypeSeeder.php`, `ServiceCatalogSeeder.php` y `ExampleSiteSeeder.php` de la misma carpeta | Carga base, versión, claves, ámbitos y demos opcionales |
| Cotizaciones | `app/Http/Controllers/ClientJobController.php`, `app/Http/Controllers/InteractiveQuoteController.php`, `app/Services/` con QuoteCatalog, QuoteRules, QuoteAmount y QuoteCalculator. `resources/views/jobs/` y `resources/views/calculator/` | Carteras, enlaces, reglas, vencimiento y documentos |
| Contenido web y archivos | `app/Http/Controllers/PortfolioController.php`, `app/Support/PortfolioDocument.php`, `app/Http/Controllers/ExampleSiteController.php`, `app/Services/ExampleSiteInput.php`, `config/filesystems.php` | Edición, visibilidad, archivos, publicación y validación |
| Familia | `app/Support/FamilyAccess.php`, `app/Support/FamilyPeople.php`, `app/Http/Controllers/FamilyMemoryController.php`, `public/js/person-store.js` | Límites de acceso, perfiles, archivos e importación |
| Correo y seguimiento | `app/Mail/`, `app/Http/Controllers/ProjectContactController.php`, `app/Http/Controllers/TelemetryController.php`, `app/Support/Audit.php`, `config/audit.php`, `config/mail.php`, `config/services.php` | Entrega transaccional, eventos filtrados y opciones de transporte |
| Persistencia y procesos | `config/database.php`, `config/session.php`, `config/cache.php`, `config/queue.php`, `app/Console/Commands/` | Controladores disponibles y preparación de entorno |
| Operación y CI | `Dockerfile`, `docker/entrypoint.sh`, `docker/apache.conf`, `.github/workflows/ci.yml`, `docs/coolify.md`, `docs/deployment.md` | Arquitectura de empaquetado y referencia para validación posterior |
| Referencias funcionales | `docs/businesses.md`, `docs/roles.md`, `docs/task-board.md`, `docs/cotizaciones.md` y `docs/verification.md` | Documentación de apoyo que puede contrastarse con el comportamiento observado en fuentes |

### 13.3 Material de verificación existente

Se localizaron, entre otros, `tests/Feature/BusinessPersistenceTest.php`, `BusinessImageTest.php`, `WorkspaceTasksTest.php`, `TrustedRoleTest.php`, `CatalogEditorTest.php`, `ClientJobTest.php`, `InteractiveQuoteTest.php`, `ExampleSiteTest.php`, `PortfolioTest.php` y `FlowLoggingTest.php` en el mismo directorio, además de `tests/workspace-migrations.php` y scripts de navegador en `tests/browser-*.cjs`. Son referencias para una revisión posterior. Su existencia no certifica resultados. No se ejecutaron en esta tarea.

<a id="seccion-14"></a>

## 14. Resumen técnico para transferencia de contexto a ChatGPT

**Situación.** JauService es una aplicación Laravel 12.75.0 con Blade y JavaScript de navegador. La copia local usa PHP CLI 8.2.12 y SQLite. La preparación de producción está orientada a PHP 8.3 y MySQL. No se inspeccionó producción. Hay 39 tablas locales y 9 modelos propios. Se usan extensamente Query Builder y documentos serializados. Se distingue entre lo implementado en el árbol de trabajo y lo que podría estar desplegado.

**Identidad y ámbito.** El propietario organiza el espacio. El negocio real del módulo financiero se guarda en `business_projects`. Usar su PK interna tras resolver la pareja de propietario y clave de interfaz. `business_collaborators` es la concesión actual. `workspace_collaborators` es histórica. En tareas, business_id se interpreta junto con owner_id. El permiso de colaboración actual conlleva lectura financiera. No asignarlo automáticamente a un equipo creativo. Mantener fuera del contexto comercial los árboles y los documentos de familia.

**Qué aprovechar.** Cuentas, autorización y revisiones, proyectos, lectura de productos, tablero y comentarios, edición de contenido, recorte, almacenamiento privado, PDF y auditoría. Las dos cotizaciones son independientes. La cartera depende del superadmin. Catálogos, ejemplos, portafolio y ajustes del cotizador son globales. No hay gestión nativa de marcas, memoria de IA, publicaciones en redes, inventario, pedidos, contratos, pasarela de pagos ni API de automatización autenticada entre máquinas.

**Objetivo declarado.** Coordinar JauService, Cervecería Küster, Cervecería Kaiser, KeMenuQR, Panadería y nuevos negocios. Compartir definiciones de agentes y herramientas, aislar asignaciones, instrucciones, conocimiento, materiales, decisiones y credenciales. El ciclo deseado cubre brief, propuesta, conceptos, parrilla de revisión, variantes, aprobación por versión, calendario, publicación, medición y aprendizaje supervisado.

**Hipótesis de trabajo.** Conservar Laravel como autoridad de identidad, marca, datos, presupuesto, permisos, versiones y publicación autorizada. Usar n8n con PostgreSQL propio para orquestar y un trabajador local saliente para cómputo bajo demanda. No abrir acceso directo de n8n a las tablas de Laravel. Introducir contratos mínimos, operaciones idempotentes y recuperación de resultados inciertos. El equipo local no debe ser imprescindible para publicar una pieza ya aprobada y almacenada.

**Siguiente conversación sugerida.** Resolver primero relación negocio–marca, responsabilidades humanas, alcance de datos, canales prioritarios, presupuesto y disponibilidad local. Comparar el módulo interno y la operación híbrida con un caso de dos marcas y una entrega simulada. No dar por aprobada la arquitectura, el uso de un proveedor o la exposición de datos. Este informe no contiene diseños de migración ni implementaciones nuevas.
