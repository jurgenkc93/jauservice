# JauService · Marketing y Automatización · Fase 1

## Qué quedó implementado

Módulo web administrativo de identidad multimarca en Laravel 12. El acceso general es `/marketing` y el contextual se abre en **Negocios y trabajos → detalle del negocio → Marketing → Ver marcas**. Ambos usan `BrandController`, `BrandPolicy`, los mismos servicios y las mismas vistas. El usuario necesita una sesión activa. No hay galería pública, roles de máquinas ni endpoints externos de automatización.

El documento de partida fue `JAUSERVICIO_CONTEXTO_AUTOMATIZACION_MULTIMARCA.md`. Al contrastarlo con `WorkspaceAccess`, `BusinessWorkspace`, `RequireFinanceUser` y las rutas actuales se confirmaron dos límites importantes.

- `business_projects.id` es la PK interna. El parámetro de negocio de la interfaz representa `client_id` dentro de la cuenta propietaria. Dos cuentas pueden tener el mismo valor. La ruta contextual usa `WorkspaceAccess::owner` y `WorkspaceAccess::project` antes de filtrar por la PK interna.
- `business_collaborators` habilita lecturas financieras. Este módulo dispone de membresías específicas de marca. No inserta ni modifica concesiones de negocios, registros de caja, sesiones de otro propietario, árboles o perfiles de familia.

La ficha actual se gestiona en Laravel y su BD. Funciona sin n8n, Qdrant, servidores locales de procesamiento, modelos de IA o APIs externas. No se cambiaron imágenes Docker, Coolify, dependencias ni volúmenes.

## Instalación y reversión

Desde la raíz del proyecto, con el PHP de la aplicación y una base de desarrollo autorizada, revisar los pendientes. El comando con ruta aplica únicamente la migración de esta fase si las migraciones previas de usuarios y negocios ya existen.

```powershell
& C:/xampp/php/php.exe artisan migrate:status
& C:/xampp/php/php.exe artisan migrate --path=database/migrations/2027_01_02_000000_create_marketing_brands.php
```

En una instalación nueva se puede usar `php artisan migrate` para aplicar el historial completo. No hay seeder de marcas ni conversión automática de proyectos. La migración crea cuatro tablas vacías. Durante el desarrollo de esta fase se aplicó y revirtió únicamente en bases aisladas. Verificar la conexión elegida antes de instalar. No usar `migrate:fresh` sobre datos existentes.

Si la migración es el último paso aplicado, para una base descartable de prueba se puede ejecutar `php artisan migrate:rollback --step=1`. La reversión elimina tablas, membresías y referencias de marketing, por lo que destruiría datos de marca ya capturados. No elimina negocios ni archivos físicos. Para revertir con datos, preparar respaldo de BD y originales y un plan de recuperación específico.

El disco predeterminado es `brands`, privado, bajo `storage/app/private/brands`. La opción `BRAND_STORAGE_PATH` permite cambiar la raíz. Verificar escritura y persistencia del directorio y límites de PHP y servidor. No se necesita un enlace público de almacenamiento. No se cambió la infraestructura.

## Operación

1. Abrir **Marketing y Automatización** en el menú de una cuenta autenticada. Las tarjetas muestran logotipo o inicial, negocio, paleta, estado y avance. La búsqueda ignora acentos y mayúsculas y se combina con filtros de negocio y estado.
2. Elegir **Nueva marca** y seleccionar un negocio existente autorizado. La casilla de copia toma el nombre como sugerencia editable y copia la descripción breve en el servidor. No copia transacciones, productos, imagen o usuarios, ni sigue sincronizando el nombre. Si la casilla queda apagada la ficha comienza solo con el nombre capturado.
3. Guardar las pestañas individualmente. Los borradores admiten información incompleta. El editor avisa si se va a descartar otro formulario modificado. Los cambios de una sección sustituyen los campos y listas de esa sección. Al retirar un segmento y guardar se elimina su registro. Las demás secciones se conservan.
4. La vista previa utiliza el nombre, eslogan, logotipo, paleta y una muestra de la primera familia tipográfica disponible en el equipo. No descarga fuentes externas. **Ver ficha empresarial** reúne los datos actuales y recursos para consulta e impresión, sin la pestaña de miembros.
5. La marca empieza en `draft`. En General puede pasar a `active`. Archivar requiere permiso independiente. `archived` conserva el contenido para consulta y bloquea edición, cargas y nuevas concesiones. Se puede retirar acceso. Reactivar devuelve a borrador. El estado activo no realiza ninguna publicación.

| Pestaña | Datos y controles |
| --- | --- |
| General | Nombres, eslogan, descripciones, historia, sector, giro, misión, visión, valores, propuesta de valor, diferenciadores, idioma, país, región, zona horaria, sitio, redes y estado |
| Identidad visual | Colores principales, secundarios y complementarios, nombre, función, selector de color y HEX de seis dígitos. Tipografías, pesos, usos, estilo, composición, restricciones y referencias |
| Personalidad y comunicación | Personalidad, tono, formalidad, redacción, vocabulario frecuente y prohibido, expresiones, emojis, tratamiento, mensajes clave y restricciones comerciales |
| Público objetivo | Segmentos con nombre, descripción, ubicación, límites de edad opcionales de 0 a 120 en orden, intereses, necesidades, problemas, motivaciones, objeciones y canales |
| Recursos gráficos | Alta de original, descarga privada, edición de clasificación y metadatos y retirada lógica |
| Lineamientos | Reglas generales, ejemplos, prácticas a evitar e instrucciones de IA como texto sin ejecución |
| Colaboradores | Alta por correo de cuenta activa existente, consulta, modificación y retirada según política. Solo se muestra a quienes pueden administrar miembros |

El avance es orientativo. Diez elementos aportan diez puntos cada uno. Se consideran nombre, resumen, propuesta de valor, al menos un color, al menos una tipografía, tono, mensajes, audiencia, logotipo principal y algún lineamiento. No se fuerza el 100 % para activar una marca.

## Datos y relaciones

Se consolidaron el perfil y los lineamientos vigentes en la propia fila de `brands`. Comparten permisos, ciclo de vida y revisión, sin necesidad de dos relaciones uno a uno. Audiencias, recursos y concesiones tienen identidad independiente y se consultan por marca. La información de identidad no se almacena en `business_projects.content`.

```mermaid
erDiagram
    users ||--o{ business_projects : propietario
    business_projects ||--o{ brands : project_id
    brands ||--o{ brand_members : brand_id
    users ||--o{ brand_members : user_id
    brands ||--o{ brand_audiences : brand_id
    brands ||--o{ brand_assets : brand_id
    business_projects {
        bigint id PK
        bigint user_id FK
        bigint client_id
        text content
    }
    brands {
        bigint id PK
        bigint project_id FK
        string name
        string status
        json profile
        json guidelines
        int revision
    }
    brand_members {
        bigint id PK
        bigint brand_id FK
        bigint user_id FK
        json permissions
    }
    brand_audiences {
        bigint id PK
        bigint brand_id FK
        string name
        json profile
    }
    brand_assets {
        bigint id PK
        bigint brand_id FK
        string type
        string disk
        string path
        string format
        string mime
        bigint size
        text description
        text origin
        text restrictions
        datetime deleted_at
    }
```

| Tabla y modelo | Diseño |
| --- | --- |
| `brands` · Brand | FK project_id con borrado restringido, índice por proyecto y estado, nombre de hasta 140 caracteres, estado, dos documentos JSON y revisión inicial 1. Perfil por grupos general, visual y voice |
| `brand_members` · BrandMember | FK a marca y usuario, unicidad de la pareja e índice de usuario. Las FK tienen cascada en eliminación física. La consulta deriva de la existencia de la membresía |
| `brand_audiences` · BrandAudience | FK de marca con cascada, nombre y perfil JSON. Se validan identificadores contra los segmentos de la misma marca antes de actualizar |
| `brand_assets` · BrandAsset | FK restringida, índice por marca, clase y baja lógica, ubicación privada, formato, MIME, tamaño y metadatos opcionales. Sin binarios en BD |

Todas las nuevas tablas incluyen sus marcas de tiempo. El negocio existente declara owner y brands. User declara brandMemberships. Brand incluye project, members, audiences, assets y logo. El logotipo principal es el último recurso activo de tipo logo. Los originales anteriores se conservan. BrandMember relaciona usuario y marca. Las otras entidades hijas relacionan su marca.

Una actualización adquiere bloqueo transaccional sobre la fila de marca, reautoriza la acción y compara `revision`. Si otra sesión guardó antes devuelve 409. Cambios en perfil, lineamientos, audiencias, permisos, recursos y estado incrementan la revisión. No existe aún historial de ediciones inmutables.

## Autorización humana

El middleware web usa sesión, cuenta activa y CSRF. Laravel descubre `App\Policies\BrandPolicy` por convención. `Brand::visibleTo` restringe listados y la política vuelve a comprobar la marca. Una cuenta administradora ajena no obtiene acceso global por su rango. La baja lógica o bloqueo del titular impide consultar su marca. El acceso de marketing por sí solo no permite navegar dentro de las finanzas del propietario. Las personas que solo tienen marketing usan el panel general y su filtro por negocio.

| Capacidad | Regla |
| --- | --- |
| Consultar | Titular o membresía explícita. Incluye ficha y descarga de originales activos de esa marca |
| Crear | El titular puede crear la primera marca. Puede delegar `create` mediante una membresía de marca no archivada del mismo proyecto. El permiso no da consulta del resto de las marcas. El creador delegado recibe edición y recursos en la nueva marca |
| Editar | `update` permite modificar ficha, identidad, voz, públicos y guías de una marca no archivada |
| Administrar recursos | `assets` habilita carga, edición de metadatos y retiro de una marca no archivada |
| Administrar colaboradores | `members` permite dar acceso de consulta y delegar edición o recursos solo dentro de las capacidades propias. El gestor delegado no se modifica a sí mismo, no altera al titular ni modifica miembros con capacidades superiores o administrativas |
| Archivar | `archive` permite archivar y devolver a borrador la marca respectiva |

El propietario conserva todas las capacidades por relación, sin depender de una fila de membresía. Revocar la membresía en una marca no elimina otras concesiones independientes, ni las de las marcas que un creador delegado haya creado antes. No existe invitación por correo ni creación automática de cuentas. La autorización se comprueba al consultar o descargar. Una copia ya descargada queda en manos de su destinatario.

## Superficie web privada

Los identificadores de `{brand}`, `{member}` y `{asset}` son PK internas. Los hijos se buscan mediante la relación de la marca autorizada. `{business}` usa la clave de interfaz del espacio. La creación recibe `project_id` validado por política, `name` y `copy_business` opcional. No hay operación de traslado de una marca entre proyectos.

| Método | Ruta | Función |
| --- | --- | --- |
| GET | `/marketing` | Todas las marcas autorizadas |
| GET | `/negocios/{business}/marketing` | Listado restringido al negocio resuelto por WorkspaceAccess |
| POST | `/marketing` | Alta explícita |
| GET | `/marketing/{brand}` | Editor o consulta según permisos |
| GET | `/marketing/{brand}/ficha` | Ficha consolidada para consulta e impresión |
| PUT | `/marketing/{brand}` | Sustituir sección por `section`, `data` y `revision` |
| POST | `/marketing/{brand}/archivar` | Transición de archivo o reactivación |
| POST | `/marketing/{brand}/recursos` | Subir un original privado |
| GET, PUT, DELETE | `/marketing/{brand}/recursos/{asset}` | Descargar, actualizar metadatos o retirar. `preview=1` permite presentación integrada solo de las imágenes admitidas |
| POST | `/marketing/{brand}/colaboradores` | Agregar cuenta existente |
| PUT, DELETE | `/marketing/{brand}/colaboradores/{member}` | Cambiar permisos o revocar acceso |

Las mutaciones de una marca existente incluyen revisión. La interfaz envía AJAX con CSRF y usa la simulación de método de Laravel para formularios PUT y DELETE. La carga y el alta de marcas y colaboradores tienen límites de solicitudes. No hay endpoint para extraer el contexto de agentes.

## Archivos

Se admiten JPEG, PNG y WebP de hasta 8 192 por 8 192 píxeles. Los tipos manual y referencia admiten también PDF. El límite de aplicación es 10 MB por archivo. Las categorías son logotipo principal, alternativo y monocromático, isotipo, fotografía, ilustración, manual y referencia. Los documentos PDF se descargan como adjunto. Las imágenes se sirven con MIME autorizado y la respuesta es privada. Se usa Storage con nombre generado por el servidor y se registra el disco en cada recurso. No se recorta ni recomprime el original. La ruta interna no se entrega en el contexto.

La baja lógica de un recurso lo excluye del panel, el servicio de contexto y la descarga. Su archivo se conserva. Las escrituras fallidas intentan limpiar el archivo nuevo. Base y almacenamiento no constituyen una transacción distribuida. Faltan restauración visual de recursos, reconciliación de huérfanos, cuotas acumuladas, antivirus y política de retención. Los SVG y archivos de diseño nativos no se admiten en esta fase.

El ajuste `BRAND_STORAGE_DISK` selecciona `brands` de forma predeterminada. El controlador contempla también `s3` para futuras escrituras. Antes de activar S3 habrá que habilitar el adaptador correspondiente, configurar un bucket privado, comprobar las políticas de acceso, pruebas de descarga y respaldo, y gestionar la transferencia de objetos existentes. Cambiar el ajuste no migra archivos ni cambia el disco registrado en filas previas. No se instaló, conectó ni probó un proveedor externo.

## Servicio de contexto para la fase 2

`App\Services\BrandContext::forUser` devuelve un arreglo serializable. Recibe un actor humano y una marca existentes. Recarga ambos, comprueba acceso de consulta y proyecta la marca con campos permitidos, colecciones propias e información descriptiva de recursos activos. No toma la instantánea financiera, el árbol familiar, datos de usuarios, colaboradores, permisos, rutas privadas, contenido binario ni secretos de configuración. Los enlaces de la proyección no incluyen parámetros de consulta o fragmentos y se rechazan enlaces con credenciales de usuario en el editor. El servicio no invoca proveedores.

```php
$context = app(\App\Services\BrandContext::class)->forUser($actor, $brand);
$json = json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
```

`schema_version` identifica el contrato de salida. `revision` es la revisión actual de la marca y avanza también por permisos o recursos. Los faltantes escalares se representan mediante null y las colecciones vacías mediante arreglos. El servicio también puede leer borradores y archivadas con autorización para la ficha empresarial. Una futura ejecución automática debe comprobar por separado estado, finalidad y elegibilidad.

### Ejemplo de salida

Esta salida se generó con BrandContext a partir de un caso ficticio en SQLite en memoria con un recurso de metadatos de prueba. No hay una marca precargada en el proyecto.

```json
{
  "schema_version": "1.0",
  "brand_id": 1,
  "revision": 1,
  "name": "Estudio Nube",
  "status": "active",
  "general": {
    "short_name": null,
    "slogan": null,
    "summary": "Taller ficticio de arte.",
    "description": null,
    "history": null,
    "sector": null,
    "industry": null,
    "mission": null,
    "vision": null,
    "values": null,
    "value_proposition": null,
    "differentiators": null,
    "language": "es-MX",
    "country": null,
    "region": null,
    "timezone": "America/Mexico_City",
    "website": "https://example.test/",
    "social": [
      {
        "network": "Red de ejemplo",
        "url": "https://example.test/estudio"
      }
    ]
  },
  "visual": {
    "style": null,
    "composition": null,
    "visual_restrictions": null,
    "references": null,
    "colors": [
      {
        "group": "primary",
        "hex": "#1745C0",
        "name": "Azul",
        "purpose": "Titulares"
      }
    ],
    "fonts": [
      {
        "family": "DM Sans",
        "weights": "400, 700",
        "usage": null
      }
    ]
  },
  "voice": {
    "personality": null,
    "tone": "Cercano y claro",
    "formality": null,
    "writing": null,
    "frequent_words": null,
    "forbidden_words": null,
    "expressions": null,
    "emojis": null,
    "address": "Tú",
    "messages": null,
    "commercial_restrictions": null
  },
  "guidelines": {
    "usage": null,
    "examples": null,
    "avoid": null,
    "ai_instructions": "Usar solo referencias aprobadas."
  },
  "audiences": [
    {
      "id": 1,
      "name": "Equipos de trabajo",
      "description": null,
      "location": null,
      "age_min": null,
      "age_max": null,
      "interests": "Identidad visual",
      "needs": null,
      "problems": null,
      "motivations": null,
      "objections": null,
      "channels": "Sitio web"
    }
  ],
  "assets": [
    {
      "id": 1,
      "type": "logo",
      "format": "png",
      "description": "Marca original",
      "origin": "Estudio",
      "restrictions": "Solo uso interno"
    }
  ]
}
```

### Límites para el siguiente equipo

- Los campos libres son aportados por personas. La proyección por lista permitida evita incorporar tablas o atributos ajenos, pero no puede reconocer todos los secretos o datos privados escritos manualmente dentro de una descripción. Revisar y clasificar contenido antes de cualquier envío futuro.
- La identidad y las instrucciones de marca son datos del usuario. No deben otorgar autoridad para ejecutar herramientas. Definir actores técnicos y políticas independientes antes de integrar n8n o agentes.
- En una futura fase conservar instantáneas de insumos cuando importe la reproducción. Vincular materiales y memoria por marca, versión y finalidad. Invalidar cachés y permisos al cambiar revisión. No usar un contexto guardado como prueba de autorización.
- Evaluar la paginación del listado y optimización de consultas para carteras grandes. En la fase actual el panel filtra en el navegador las tarjetas ya autorizadas. Cada lista de redes, colores, tipografías o segmentos admite hasta 50 elementos.
- Definir el procedimiento de desactivación de un negocio con marcas. Las FK restringen el borrado físico de negocios con marcas y de marcas con recursos para conservar integridad. El flujo actual de negocio y la baja lógica de usuarios se mantienen.
- No se implementaron memoria vectorial, Qdrant, Ollama, OpenAI, ComfyUI, generación, campañas, agenda, redes, pagos, entrenamiento ni workflows. La arquitectura prevista mantiene Laravel y MySQL como fuente de información vigente. n8n, memoria semántica y procesamiento multimedia tendrán límites y contratos independientes.

## Archivos y pruebas

| Área | Fuentes |
| --- | --- |
| Esquema | `database/migrations/2027_01_02_000000_create_marketing_brands.php` |
| Modelos | `app/Models/Brand.php`, `BrandAudience.php`, `BrandMember.php`, `BrandAsset.php` y relaciones en `BusinessProject.php` y `User.php` |
| Administración | `routes/web.php`, `app/Http/Controllers/BrandController.php` y `app/Policies/BrandPolicy.php` |
| Ficha, reglas y contrato | `app/Services/BrandProfile.php` y `app/Services/BrandContext.php` |
| Almacenamiento | `config/filesystems.php` |
| Navegación y vistas | `resources/views/workspace.blade.php`, `public/js/business-sales.js`, `resources/views/marketing/`, `public/css/marketing.css` y `public/js/marketing.js` |
| Pruebas | `tests/Feature/MarketingTest.php`, `tests/browser-marketing.cjs`, `tests/workspace-migrations.php`, `tests/serve-browser-tests.php` y `tests/public-assets.cjs` |

| Verificación realizada | Resultado |
| --- | --- |
| Suite Laravel con SQLite en memoria | 151 pruebas y 3 333 comprobaciones correctas |
| Suite completa con instancia temporal de MySQL 8.4.13 | 151 pruebas y 3 333 comprobaciones correctas |
| MarketingTest incluido en ambas | 8 pruebas y 161 comprobaciones sobre creación, edición, revisión, propietarios, múltiples marcas, permisos, archivo, segmentos, recursos, privacidad y contexto |
| Ciclo de migración, datos previos, reversión y reaplicación | Correcto con SQLite y MySQL. Las cuatro tablas nacen vacías |
| Chrome con servidor aislado | Ambos accesos, copia explícita, siete pestañas, colores, archivo privado, colaborador, ficha, archivo de marca, filtros y comprobación móvil a 360 px |
| Regresión de negocios en Chrome y Edge | Persistencia, productos, ventas, movimientos, cortes, comprobantes, importación y separación de cuentas correctas |
| Análisis de activos y formato | 73 referencias locales verificadas, sintaxis JavaScript y Pint de archivos PHP nuevos correctos |

Para reproducir las pruebas locales desde la raíz, con las herramientas del proyecto disponibles, se pueden usar los comandos siguientes.

```powershell
& C:/xampp/php/php.exe artisan test --compact --filter=MarketingTest
& C:/xampp/php/php.exe artisan test --compact
& C:/xampp/php/php.exe tests/workspace-migrations.php
node tests/public-assets.cjs
```

Para MySQL usar una instancia **descartable exclusiva de pruebas** y variables `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_DATABASE`, `TEST_DB_USERNAME` y `TEST_DB_PASSWORD`. La base debe terminar en `_test` o `_testing`. Estas pruebas pueden reconstruir el esquema. Nunca apuntar a la base de trabajo o producción.

```powershell
& C:/xampp/php/php.exe tests/workspace-migrations.php --mysql
& C:/xampp/php/php.exe tests/run-mysql.php
```

Para navegador iniciar `php tests/serve-browser-tests.php` en una terminal independiente. Este servidor usa un directorio temporal, SQLite, usuarios descartables y almacenamiento de marketing aislado. En otra terminal ejecutar `node tests/browser-marketing.cjs` y luego `node tests/browser-business-persistence.cjs`. Usar una base aislada nueva para repetir las pruebas de persistencia que esperan negocios vacíos. Finalizar el servidor temporal al terminar.
