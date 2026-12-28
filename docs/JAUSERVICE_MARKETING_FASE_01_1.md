# JauService · Marketing y Automatización · Fase 1.1

## Alcance y contraste con el proyecto

JauService sigue siendo la fuente de verdad de la identidad vigente. La fase 1.1 añade trazabilidad, preferencias, derechos y proyecciones internas en Laravel. No ejecuta agentes, campañas, publicaciones, entrenamiento ni llamadas a proveedores. No agrega dependencias, APIs externas ni cambios de infraestructura.

El diagnóstico de `JAUSERVICIO_CONTEXTO_AUTOMATIZACION_MULTIMARCA.md` describía una app sin marcas. El código posterior ya tiene el módulo documentado en `JAUSERVICE_MARKETING_FASE_01.md`. Se verificaron los accesos por cuenta y negocio, la resolución de propietario y proyecto en `BrandController`, las membresías y el disco privado. Se conserva la PK interna `business_projects.id`. El identificador de la interfaz `client_id` solo tiene sentido dentro de la cuenta de su propietario. Las concesiones financieras de `business_collaborators` permanecen separadas.

La fase 1 documentaba la migración original como pendiente fuera de pruebas. La inspección de solo lectura de `sqlite_master` de la SQLite local mostró `brands`, `brand_audiences`, `brand_members` y `brand_assets`. Se eligió una **migración adicional**, sin leer filas de trabajo y sin aplicar cambios a dicha base. No se tocó producción.

## Archivos y responsabilidades

| Área | Implementación |
| --- | --- |
| Esquema | `database/migrations/2027_01_03_000000_extend_marketing_identity.php`. Se mantiene la migración del 2 de enero |
| Modelos | `app/Models/Brand.php`, `BrandMember.php`, `BrandAsset.php`, `BrandAudience.php`, `BrandVersion.php`, `BrandPreference.php`, `BrandAiPolicy.php` y `Concerns/HasMarketingUuid.php` |
| Acceso | `app/Policies/BrandPolicy.php`, `routes/web.php`, `app/Http/Controllers/BrandController.php`, `BrandControlController.php` y `Concerns/ChangesBrand.php` |
| Servicios | `app/Services/BrandHistory.php`, `BrandStorage.php`, `BrandContext.php`, `BrandAiContext.php`. Se reutiliza `BrandProfile` |
| Vistas | `resources/views/marketing/` con `show`, `assets`, `asset-fields`, `panel-links`, `control` y los parciales en `control/`. Estilos y comportamiento en `public/css/marketing.css` y `public/js/marketing.js` |
| Verificación | `tests/Feature/MarketingTest.php`, `tests/workspace-migrations.php`, `tests/browser-marketing.cjs` |

Las rutas de gestión están en el grupo de sesión web autenticada, bajo `/marketing/{brand}`. Se mantienen las rutas internas numéricas. El selector de versión y las acciones de preferencias consultan el UUID dentro de la relación de esa marca. Los UUID son identificadores públicos, nunca permisos de acceso. Los servicios futuros deberán aceptar UUID y resolver titular, marca y finalidad en cada operación.

## Datos y relaciones

| Tabla | Cambio y restricciones |
| --- | --- |
| `brands` | UUID único y obligatorio, además del ID numérico. La revisión técnica se mantiene |
| `brand_audiences` | UUID único, recuperable al restaurar el segmento. Un segmento recreado puede tener otro ID numérico |
| `brand_assets` | UUID único, clasificación, autoría, licencia, fecha de derechos, ancho, alto, SHA-256, permisos local, externo y entrenamiento, participación en identidad. Se conservan procedencia, restricciones, tipo, disco, clave de objeto, tamaño y baja lógica |
| `brand_members` | Mismo esquema. Nuevas capacidades optativas en la lista de permisos, sin asignación automática |
| `brand_versions` | Nueva. UUID único, pareja única marca y número, esquema, instantánea de identidad, huella, autor, descripción, origen de restauración y fecha |
| `brand_preferences` | Nueva. UUID único, categoría, nombre, descripción, prioridad, origen, estado, fechas inclusivas, autor, aprobador, fecha de aprobación, notas y fechas técnicas. Índice por marca y estado |
| `brand_ai_policies` | Nueva. Historial por marca y revisión única, configuración completa, responsable y fecha. La decisión más reciente es la vigente |
| `brand_changes` | Nueva. Registro transaccional de invalidación por marca y revisión única, motivo, actor, detalle opcional y fecha. Sin copia del contexto ni archivos |

Los UUID se generan en el servidor y las claves foráneas existentes siguen siendo internas. Las nuevas referencias históricas restringen borrados físicos. Se conserva la baja lógica de cuentas. Las fechas de vigencia se calculan en la zona de la marca con respaldo en `America/Mexico_City`.

```mermaid
erDiagram
    users ||--o{ business_projects : posee
    business_projects ||--o{ brands : contiene
    users ||--o{ brand_members : colabora
    brands ||--o{ brand_members : autoriza
    brands ||--o{ brand_audiences : segmenta
    brands ||--o{ brand_assets : conserva
    brands ||--o{ brand_versions : registra
    brands ||--o{ brand_preferences : establece
    brands ||--o{ brand_ai_policies : controla
    brands ||--o{ brand_changes : invalida
    users |o--o{ brand_versions : autor
    users ||--o{ brand_preferences : crea
    users |o--o{ brand_preferences : aprueba
    users ||--o{ brand_ai_policies : decide
    users |o--o{ brand_changes : responsable
    brand_versions }o..o{ brand_assets : referencias_UUID
    brand_versions }o..o{ brand_audiences : segmentos_historicos
    brand_versions |o..o{ brand_versions : restaurada_desde
```

Las líneas discontinuas son vínculos de la instantánea o del número de versión de origen, sin FK. Las continuas corresponden a relaciones físicas. La versión de migración tiene autor nulo, identificado en pantalla como Migración.

## Revisión, historial y restauración

1. La creación guarda v1. Al actualizar desde la fase 1 se genera v1 de la identidad encontrada sin fabricar historia anterior. No se crean marcas para proyectos.
2. Cada escritura valida la capacidad requerida y comprueba la revisión de la marca dentro de una transacción con bloqueo. Una revisión anterior devuelve HTTP 409. La revisión aumenta también al administrar permisos y controles.
3. `BrandHistory` extrae nombre, identidad general, visual, comunicación, lineamientos, segmentos por UUID y referencias activas con UUID, tipo, formato, descripción y huella disponible. Normaliza claves de objetos y valores vacíos, conserva el orden de listas y compara la huella SHA-256 con la última versión. Una edición equivalente no consume otro número. Los permisos, preferencias, autorizaciones, políticas y el estado administrativo quedan fuera de la identidad creativa.
4. Los disparadores de SQLite y MySQL impiden actualizar y borrar filas de versiones y políticas. La comparación muestra únicamente campos diferentes y empareja audiencias y originales por UUID. El esquema de identidad es el de `BrandContext` 1.0, con campos aditivos. Las proyecciones especializadas tienen su propio esquema 1.1.
5. Restaurar genera una nueva versión con responsable y `restored_from`. Recupera la ficha y sustituye los segmentos por los de la instantánea. Los segmentos sustituidos permanecen recuperables en el historial. La restauración conserva el estado actual de la marca, permisos, preferencias, políticas, licencias, metadatos actuales y archivos. Ajusta `in_identity` para seleccionar referencias. Los originales posteriores quedan disponibles en la biblioteca.
6. Las referencias ausentes, retiradas, restringidas, vencidas o con integridad fallida se señalan y se omiten. La restauración no retira originales de la papelera. Si el resultado recuperable coincide con el vigente, se revierte la operación y se informa que no hay diferencias. Los metadatos históricos sirven de evidencia y no reemplazan los actuales.

## Permisos y aislamiento

El propietario activo conserva todas las capacidades de sus marcas. El colaborador recibe consulta de la marca vinculada y solo las capacidades otorgadas. Las demás marcas, incluso del mismo proyecto, requieren autorización independiente. No se agregan permisos de finanzas, ventas, cortes o familia.

| Capacidad | Alcance |
| --- | --- |
| Consulta básica | Ficha, identidad y originales activos privados. La membresía otorga esta consulta |
| `create` | Crear otra marca en el negocio autorizado. El creador delegado recibe edición y gestión de recursos de la nueva marca |
| `update`, `assets` | Edición de identidad o gestión de originales y sus metadatos respectivamente |
| `members` | Gestionar colaboradores. Un delegado solo puede conceder edición o recursos que posea. Se mantiene el bloqueo de autopromoción |
| `archive` | Archivar y devolver a borrador |
| `versions` | Consultar historial, detalle y comparación |
| `restoreVersion` | Restaurar con acceso de consulta de versiones |
| `preferences` | Crear, editar y archivar preferencias |
| `approve` | Revisar, aprobar o rechazar preferencias. La consulta está disponible con cualquiera de las dos capacidades de preferencias |
| `policies` | Cambiar políticas y autorizaciones individuales de los originales |
| `restoreAsset` | Consultar papelera y recuperar originales |
| `storage` | Ver monitor de almacenamiento de la marca |
| `contexts` | Previsualizar proyecciones de IA sujetas a destino, finalidad y políticas |

Las marcas archivadas bloquean contextos de IA y escrituras salvo reactivación y retirada de acceso. Los borradores admiten simulaciones autorizadas. Todavía no existe ejecución automática.

## Preferencias y políticas

Las doce categorías, cuatro prioridades y cuatro orígenes se definen en `BrandPreference`. Todo registro nuevo empieza como propuesta, incluso los de análisis automatizado. Una edición sustantiva exige una nueva aprobación humana. Rechazar o archivar excluye la preferencia. Se conserva la última aprobación hasta que se edita la propuesta. Las notas internas, autores y aprobadores se excluyen de las proyecciones.

El aviso local contrasta propuestas y aprobaciones que coinciden en categoría y fechas, tienen descripciones distintas y comparten nombre normalizado o son ambas obligatorias. No resuelve conflictos por sí mismo. Antes de aprobar, revisar las coincidencias y retirar la instrucción que ya no deba aplicarse.

Por defecto solo está activada la aprobación humana. Permanecen deshabilitados procesamiento local y externo, generación de texto, imagen, audio y video, análisis de retroalimentación, indexación semántica, preparación de datasets, entrenamiento, transferencia externa, publicación automática y acceso comercial. Las opciones son permisos declarativos. No instalan ni ejecutan esas funciones. Se rechaza publicar automáticamente si se exige aprobación humana y transferir archivos sin procesamiento externo. Cada decisión de política guarda configuración, revisión, autor y fecha. Las autorizaciones individuales quedan en el registro de cambios.

## Contratos internos y minimización

La ficha humana se obtiene con `BrandContext::forUser($usuario, $marca)` y conserva los ID internos que necesita el editor. Para usos de IA se debe invocar `BrandAiContext::forUser($usuario, $marca, $finalidad, $destino)`. Vuelve a cargar la cuenta, la marca, los permisos y la política vigente bajo transacción. Los destinos válidos son `local` y `external`, ambos requieren autorización expresa. Ninguna instrucción de texto puede activar opciones del servidor.

| Finalidad | Permiso adicional | Información proyectada |
| --- | --- | --- |
| `visual` | Imágenes | Identidad visual, preferencias visuales, referencias gráficas autorizadas |
| `images` | Imágenes | Identidad visual, fotografía e ilustración entre las preferencias y referencias gráficas autorizadas |
| `copy` | Texto | Voz, redacción, eslogan, idioma y ubicación general. Sin archivos |
| `strategy` | Texto y acceso comercial | Propuesta de valor, información comercial de marca, audiencias y comunicación seleccionada |
| `memory` | Indexación semántica | Material permitido de identidad, voz, preferencias y metadatos autorizados, incluidos manuales cuando correspondan |

Se incluyen lineamientos de uso, indicaciones y restricciones pertinentes, UUID, versión de identidad, revisión, destino, aprobación humana y huella de fuente. Las preferencias deben tener aprobación registrada y vigencia efectiva. Se ordenan por prioridad. Se omiten audiencias, mensajes clave y detalle comercial sin autorización comercial. Ninguna finalidad consulta movimientos financieros, familia, credenciales, lista de colaboradores ni otras marcas. La información libre debe revisarse antes de cualquier integración futura porque una lista de campos permitidos no detecta secretos escritos por el usuario.

### Ejemplo de generación de imágenes local

Ejemplos ilustrativos con UUID ficticios. La primera proyección corresponde a una marca sin originales aptos para este uso.

```json
{
  "schema_version": "1.1",
  "brand_uuid": "ae145d81-4da0-4744-b3ad-5c4c9c7e5339",
  "name": "Estudio Brisa",
  "identity_version": 4,
  "revision": 9,
  "human_approval_required": true,
  "guidelines": {
    "usage": "Composición limpia",
    "avoid": "Evitar degradados",
    "ai_instructions": null
  },
  "purpose": "images",
  "destination": "local",
  "preferences": [
    {
      "uuid": "29398434-bc18-4c36-b0ab-223abc3d50c4",
      "category": "color",
      "name": "Fondo",
      "description": "Usar azul profundo",
      "priority": "high",
      "starts_on": null,
      "ends_on": null
    }
  ],
  "visual": {
    "style": "Editorial",
    "composition": "Dos columnas",
    "visual_restrictions": null,
    "references": null,
    "colors": [
      {
        "group": "primary",
        "hex": "#214FEB",
        "name": "Azul",
        "purpose": "Fondo"
      }
    ],
    "fonts": []
  },
  "assets": [],
  "source_hash": "e57080121d259f8ac4abb065866ded9667ef11cddb2b291183e27c1f17defc04"
}
```

### Ejemplo de redacción externa

Presupone autorización explícita de texto y destino externo. La preferencia de color anterior no corresponde a redacción. No se realizó ninguna transferencia.

```json
{
  "schema_version": "1.1",
  "brand_uuid": "ae145d81-4da0-4744-b3ad-5c4c9c7e5339",
  "name": "Estudio Brisa",
  "identity_version": 4,
  "revision": 9,
  "human_approval_required": true,
  "guidelines": {
    "usage": "Composición limpia",
    "avoid": "Evitar degradados",
    "ai_instructions": null
  },
  "purpose": "copy",
  "destination": "external",
  "preferences": [],
  "general": {
    "slogan": "Ideas para crecer",
    "language": "es-MX",
    "short_name": "Brisa",
    "country": "MX",
    "region": null
  },
  "voice": {
    "personality": null,
    "tone": "Directo",
    "formality": null,
    "writing": null,
    "frequent_words": null,
    "forbidden_words": null,
    "expressions": null,
    "emojis": null,
    "address": "Tú",
    "commercial_restrictions": null
  },
  "source_hash": "1a9fa2fe14ca7f0e11cebf9667c6e00fcddd8f36b1b94ede0e4593440ada5c68"
}
```

## Originales privados, derechos y persistencia

Se conservan el disco de Laravel Storage y la clave del objeto. El UUID es la referencia estable. La ubicación física queda fuera de los contratos. El disco predeterminado `brands` utiliza `storage/app/private/brands`, configurable mediante `BRAND_STORAGE_PATH` y `BRAND_STORAGE_DISK`. El soporte para otro disco requiere que el adaptador correspondiente esté configurado. No se añadió un adaptador ni se modificaron volúmenes. Antes de cambiar de disco, copiar originales, comprobar hashes, actualizar localizadores de forma controlada y verificar permisos. Respaldar base y originales de forma coordinada, incluida la papelera.

- Se mantienen el máximo de 10 MB, JPEG, PNG y WebP de hasta 8192 × 8192 y PDF para manual o referencia. Se calcula la huella del original y dimensiones cuando corresponde. Las altas no reemplazan archivos anteriores.
- Clasificación entre original oficial, referencia creativa, material autorizado, generado y restringido. El estado distingue activo y retirado mediante `deleted_at`. `in_identity` indica participación en la ficha, independientemente de la conservación física.
- La migración evita leer originales privados. Los recursos previos comienzan como referencias sin permisos de procesamiento. Al autorizar o recuperar un original anterior se calculan los metadatos faltantes. Antes del primer cálculo no existe una huella histórica con la cual compararlo.
- El permiso global y el del archivo deben coincidir. Para destino externo se exige también transferencia de recursos. Un original restringido, vencido, fuera de la identidad, sin huella, retirado o que no pase la verificación se omite de los contextos. Los PDF no se proyectan para usos visuales. Los indicadores del editor describen los permisos de uso, mientras la vista previa aplica además los filtros de finalidad e integridad.
- La licencia y las restricciones escritas requieren revisión humana. La restricción estructurada y la fecha sí se aplican en código. Una modificación de metadatos de uso reinicia los consentimientos. Restaurar desde la papelera comprueba el original y deja sus permisos de IA desactivados.
- El monitor de cada marca suma los tamaños registrados, con distribución por formato, detalle individual y subtotal de papelera. El informe separado en `BrandStorage::report` permite incorporar cuotas más adelante. El total representa espacio lógico registrado, no ocupación física comprobada ni coste del proveedor. No se realiza purga automática.

## Instalación local y verificación manual

Verificar la conexión de desarrollo y respaldar la base y el disco privado antes de aplicar cambios. Se necesitan usuarios, negocios y las cuatro tablas de la fase 1. En MySQL verificar permisos de DDL y de creación de disparadores antes de comenzar. Conviene evitar escrituras concurrentes durante el relleno de UUID. El DDL de MySQL puede confirmar operaciones parciales.

En esta copia, que ya tiene las tablas de la fase 1, revisar el estado y aplicar únicamente el archivo adicional desde la raíz.

```powershell
& C:/xampp/php/php.exe artisan migrate:status
& C:/xampp/php/php.exe artisan migrate --path=database/migrations/2027_01_03_000000_extend_marketing_identity.php
& C:/xampp/php/php.exe artisan serve --host=127.0.0.1 --port=8000
```

Si otra instalación tiene las migraciones base y todavía carece de la fase 1, aplicar primero `2027_01_02_000000_create_marketing_brands.php`. En una instalación vacía de desarrollo se puede ejecutar el historial completo con `php artisan migrate`. No hacen falta seeders. Nunca utilizar `migrate:fresh` sobre una base de trabajo.

1. Iniciar sesión en la aplicación local y abrir [Marketing y Automatización](http://127.0.0.1:8000/marketing). Seleccionar una marca propia o crearla para un negocio existente.
2. Modificar una sección y revisar el historial. Guardar el mismo contenido y luego cambiar un permiso. Comprobar que el número creativo no aumenta. Probar una edición desde una segunda pestaña con la revisión anterior.
3. Comparar dos versiones, restaurar la anterior y comprobar la nueva entrada con el usuario responsable. Revisar las referencias si algún original está retirado.
4. Crear dos preferencias de la misma categoría, nombre y fechas con textos distintos. Verificar el aviso. Aprobar una y comprobar su vigencia en la marca. Editarla y confirmar que vuelve a propuesta.
5. Verificar que los contextos están bloqueados por defecto. En una marca de prueba habilitar solo procesamiento local y texto. Consultar redacción local y contrastarla con el destino externo bloqueado. El editor no necesita un servidor de procesamiento.
6. Subir una imagen autorizada de prueba, habilitar imágenes y activar su permiso local en Políticas de IA. Revisar la vista previa, retirarla, consultar almacenamiento, restaurarla y confirmar que requiere otra autorización.
7. Probar una membresía con consulta básica, sin controles nuevos. Archivar la marca y comprobar el bloqueo de proyecciones.

El método `down` se probó en esquemas descartables. Retira UUID, metadatos nuevos, historial, preferencias, políticas y cambios de esta ampliación. Conserva datos y referencias originales de la fase 1. No usarlo como método de recuperación de datos reales. Reaplicar después de revertir asignaría UUID nuevos. Para conservarlos se requiere restaurar un respaldo.

## Resultados de pruebas

| Verificación | Resultado |
| --- | --- |
| Laravel en SQLite aislada en memoria | 161 pruebas y 3,563 comprobaciones correctas |
| Suite completa en MySQL 8.4.13 aislado | 161 pruebas y 3,563 comprobaciones correctas |
| Marketing en SQLite, incluido en la suite | 15 pruebas y 334 comprobaciones, incluidas las ocho pruebas de la fase 1 |
| Ciclo de migraciones en SQLite y MySQL | Correcto con esquema previo, asignación de UUID, identidad inicial, preservación de permisos, segmentos y localizadores, reversión y reaplicación |
| Chrome en servidor de pruebas privado | Correcto a 360 y 1280 px. Ambos accesos, editor, colaboración, ficha, preferencias, autorizaciones, vista previa local y bloqueo externo, versiones, comparación, restauración, papelera, almacenamiento, archivo y filtros |
| Calidad | Pint de PHP del módulo, sintaxis de JavaScript, 76 referencias locales de activos y comprobación de espacios de Git correctos |

El conjunto prueba UUID y unicidad, inmutabilidad por SQL, deduplicación, conflictos de revisión, separación de marcas, revocación de autorizaciones, aprobaciones, caducidad, integridad, archivos faltantes o retirados y proyecciones limitadas. La prueba de concurrencia usa revisiones obsoletas, no una prueba de carga.

```powershell
& C:/xampp/php/php.exe artisan test --compact --filter=MarketingTest
& C:/xampp/php/php.exe artisan test --compact
& C:/xampp/php/php.exe tests/workspace-migrations.php
node tests/public-assets.cjs
```

Para navegador, ejecutar `php tests/serve-browser-tests.php` y en otra terminal `node tests/browser-marketing.cjs`. Utiliza SQLite y almacenamiento de pruebas en el puerto 18080. Detenerlo después.

Para MySQL, usar una instancia descartable y dos esquemas vacíos independientes con sufijo `_test` o `_testing`. Configurar `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_USERNAME`, `TEST_DB_PASSWORD` y seleccionar el esquema correspondiente mediante `TEST_DB_DATABASE`. Ejecutar `php tests/workspace-migrations.php --mysql` para el ciclo y `php tests/run-mysql.php` en el otro esquema para la suite. No apuntar estos ejecutores a una base existente de trabajo. No se aplicaron migraciones a la copia local de trabajo ni a producción.

## Límites y transferencia a la fase 2.1

- La base conserva los datos vigentes, instantáneas e invalidaciones. El registro `brand_changes` es una señal transaccional por revisión. No hay consumidores, checkpoints, colas externas ni borrado remoto. El UUID de marca se resuelve a partir de su FK. Los cambios de autorización también invalidan las proyecciones.
- Para reconstruir un índice futuro, enumerar únicamente marcas y finalidades autorizadas, generar de nuevo las proyecciones y reconciliar los UUID de sus fuentes. Separar los espacios por marca, destino y finalidad. Comparar revisión y `source_hash`, hacer las actualizaciones idempotentes, retirar fuentes ausentes y purgar la proyección si se bloquea el acceso o se archiva la marca. Volver a autorizar antes de consumir cada resultado.
- Las fechas, la ausencia física de un archivo y la baja de una cuenta pueden cambiar la disponibilidad sin una escritura en la marca. Prever conciliación periódica y al vencer derechos o preferencias. La huella se recalcula al solicitar el contexto, no existe un proceso programado. No considerar un JSON histórico como prueba de consentimiento vigente.
- Antes de incorporar agentes, definir autenticación de servicio, alcance por marca y finalidad, aprobación humana, reintentos, límites de transferencia y auditoría. Los futuros roles técnicos deberán permanecer separados de los permisos de las personas. MySQL no contiene vectores ni modelos.
- Para carteras grandes conviene paginar historial, preferencias y biblioteca. La comprobación de integridad de originales puede generar lecturas costosas en almacenamiento remoto. No se probaron almacenamiento remoto real, proveedores, transferencias, integraciones externas, despliegue ni infraestructura de producción.
- La detección de preferencias incompatibles es orientativa. Las decisiones de licencia y la revisión de datos privados en texto libre siguen siendo humanas. Las restricciones automáticas cubren campos estructurados. El historial de preferencias no constituye un sistema completo de revisión editorial.
