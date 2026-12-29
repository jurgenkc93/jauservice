# JauService · 2.3 · Parrilla comercial piloto

**27 de diciembre de 2026** · [Roadmap](../context/JAUSERVICE_AVANCES_ROADMAP.md) · [Plantilla n8n](n8n/JS-MKT-001-Parrilla.json) · [Descargar los seis bocetos con textos y prompts](capturas/JauService-Parrilla-Simulada.zip)

**Resultado.** El titular de una marca activa puede crear una campaña, comparar dos variantes por pieza, decidir, editar y descargar. Chrome completó el recorrido en una aplicación local con datos ficticios. El borrador de n8n quedó creado, validado e inactivo en la instancia configurada. La aplicación todavía requiere despliegue y configuración de proveedores en Hostinger. No se usaron créditos, datos de trabajo, mensajes a clientes ni publicaciones.

[Vista completa en escritorio](capturas/parrilla-1440.png) · [Tarjeta en móvil](capturas/parrilla-390.png)

## Probar la campaña sin proveedores

1. Con el esquema 2.3 y la [migración de agrupación](../database/migrations/2027_01_08_000000_group_creative_grids.php) instalados, entrar como titular en **Marketing y Automatización**. Abrir una marca activa. En el [lateral de la ficha](capturas/marca-campanas-1440.png), elegir **Nueva campaña** o abrir una campaña para ver su estrategia y sus parrillas. **Añadir otra parrilla** reutiliza la estrategia. **Ver todas las parrillas** permite consultar las de esa marca y **Volver a campañas** quita la lista conjunta. En [móvil](capturas/marca-parrillas-390.png), abrir **Menú de marca**.
2. Adaptar el [ejemplo editable](../resources/JauService_Parrilla_Piloto.json) o elegir **Empezar en blanco**. El ejemplo se mantiene en recursos internos. No crea registros de trabajo ni es un archivo importable de n8n. El objetivo y las tres piezas proceden del brief. Audiencia, oferta y llamada a la acción se precargan como propuestas editables.
3. Seleccionar Instagram, Facebook o ambos y entre una y tres piezas. **Conceptos** compara dos composiciones con un mismo proveedor previsto. **Proveedores** usa el mismo prompt visual en A y B, con destinos distintos. En este segundo modo los bocetos iniciales son iguales hasta recibir fondos externos.
4. Crear propuestas simuladas. La primera fila reúne las variantes A y la segunda las B. En móvil se agrupan por pieza. El boceto usa ilustraciones programadas de cafetería, taller y carpintería. Para otro brief se conservan esos motivos de muestra hasta sustituir el fondo.
5. Elegir una variante, revisar el alcance y confirmar la versión. Un cambio de selección retira la aprobación de la alternativa anterior de esa pieza. Editar, solicitar cambios o regenerar altera la versión afectada. Una revisión de marca, un cambio de logotipo o de alcance relevante exige revisar de nuevo. Una petición de cambios queda como nota interna. El titular incorpora la corrección al editar. La regeneración local cambia el encuadre del boceto.
6. Descargar el PNG individual y el TXT con texto, palabra, pregunta inicial y prompt. También se pueden descargar propuestas sin aprobar para revisión interna. El ZIP adjunto contiene seis exportaciones de prueba y sus textos. El visto bueno en la captura pertenece a una base ficticia.

**Revisión del catálogo.** La tercera pieza del brief atribuye una galería a Express Plus. El catálogo base no documenta ese alcance. La tarjeta conserva el original y bloquea su aprobación. Para continuar, cotejar la oferta pública y corregir el apoyo y el pie, por ejemplo con «Express Plus · Una página con los colores de tu marca y contacto por WhatsApp». Revisar también la palabra clave y la pregunta para mantener la coherencia. El analista consulta los paquetes visibles, señala duplicados entre piezas, omisiones, cifras y promesas, y exige verificación humana. Las reglas son heurísticas y se concentran en las ofertas del piloto. Una afirmación nueva requiere revisar su alcance manualmente.

## Diseño y contrato

| Componente | Responsabilidad |
| --- | --- |
| [CreativeCampaignController](../app/Http/Controllers/CreativeCampaignController.php) | Titular, sesión, CSRF, comparación de revisiones, selección, decisión, acceso a fondos y alta o revocación del servicio |
| [Studio](../app/Services/Creative/Studio.php) y [roles v1](../resources/creative/roles-v1.json) | Dante Valerio estructura la estrategia, Community Manager produce texto y pregunta interna, Elías Vértice define el motivo y el analista recomienda y señala incidencias. La simulación usa reglas y el brief. Gemini puede devolver estrategia y redacción juntas en JSON |
| [Compositor](../public/js/creative.js) | Canvas en el navegador, DM Sans local, 1080 × 1350, margen de texto de 80 px, ajuste de líneas, contraste y paleta de la marca con reserva del piloto. Solo usa un logotipo oficial vigente con permiso local, dentro de la identidad y disponible en disco. Si falta, lo indica y omite |
| [Dispatch](../app/Services/Creative/Dispatch.php) y [proveedor](../app/Services/Creative/CreativeProvider.php) | El servidor fija destino, modelo, parámetros, prompt mínimo, topes y reserva por lote. El adaptador prepara la petición. El transporte y las credenciales quedan en n8n |
| [CreativeJobController](../app/Http/Controllers/CreativeJobController.php) | Reclamación atómica y resultado por trabajo. Solo el proveedor elegido puede recibir el cuerpo previsto mediante su rama de n8n |
| [Migración](../database/migrations/2027_01_07_000000_create_creative_campaigns.php) | Dos tablas. La campaña guarda el brief, las tarjetas actuales y el acceso de servicio. Los trabajos guardan versión, lote, proveedor y estado. Las imágenes se guardan en disco privado. La versión se usa para control de concurrencia y aprobación, sin restauración de textos históricos |

La ficha comercial deja preparada una pregunta por palabra clave. El CRM, la calificación, las cotizaciones automáticas, el seguimiento y la publicación quedan fuera de la entrega.

| Método y ruta | Uso |
| --- | --- |
| `GET /marketing/{brand}/parrilla` | Listado y formulario. La marca se identifica por su ID numérico en la interfaz |
| `POST /marketing/{brand}/parrilla` | Crea la campaña simulada |
| `GET /marketing/{brand}/parrilla/{campaign}` | Abre la comparación por UUID de campaña |
| `POST /marketing/{brand}/parrilla/{campaign}` | Acción del titular con revisión de campaña y marca, y versión de variante cuando corresponde |
| `GET /marketing/{brand}/parrilla/{campaign}/{slot}/fondo?v={version}` | Fondo privado para el titular de esa campaña y versión |
| `POST /api/creative/claim` | Solicita un único UUID de trabajo. Devuelve la reserva, la marca y el cuerpo mínimo de proveedor |
| `POST /api/creative/result` | Recibe el UUID del trabajo, marca, reserva, estado y texto estructurado o imagen. Los fallos solo informan un estado fijo |

Las dos rutas manuales comparten una identidad por parrilla, vigencia de siete días y acceso limitado a trabajos autorizados. Cada confirmación identifica variante, versión, proveedor y prompt. La autorización de memoria y las rutas v1 permanecen intactas. Las políticas exigen destino externo y comercial, además de texto o bien imágenes y consulta visual. La confirmación humana se exige incluso si la política general no la requiere.

El trabajo espera hasta 24 horas y la reserva dura diez minutos. Se bloquean reclamaciones dobles, cambios de marca, revisión anterior, retirada de autorización, modelo distinto y entrega obsoleta. La devolución repetida de un trabajo finalizado devuelve su estado sin volver a guardar. No hay reintento automático. Ante incertidumbre, comprobar el consumo en el proveedor antes de cancelar y autorizar otra versión. Cancelar no revierte una llamada que ya llegó al proveedor.

El resultado de imagen se transporta transitoriamente en base64 con límite de 8 400 000 caracteres. Laravel comprueba tipo detectado, cabecera de imagen y dimensiones de 512 a 4096 px por lado. Admite PNG, JPEG y WebP. Guarda el binario bajo `creative/` en el disco privado de marcas y compone al visualizar. Los resultados anteriores pueden quedar en disco tras una regeneración. Planificar limpieza de huérfanos con copia de seguridad. Evitar registros de cuerpos en proxies y servidores.

## Borrador confirmado por MCP

Se buscó el prefijo antes de crear el flujo. Se validaron nueve configuraciones de nodo y el grafo completo mediante el SDK. Después de crear **JS-MKT-001 · Parrilla comercial piloto** se consultó su definición. Había una coincidencia, nueve nodos y nueve conexiones. Los parámetros y el cableado coincidieron con la plantilla. Ninguna credencial quedó asignada. El JSON omite referencias de credencial en lugar de incluir identificadores nulos.

El flujo tiene disparador manual y horario diario de las 09 h deshabilitado. El nodo de configuración bloquea el dominio de ejemplo y exige un UUID. La reserva elige la rama Gemini u OpenAI y la salida normalizada vuelve a Laravel. El disparador diario comparte el mismo UUID. Para una cola diaria distinta se necesitaría un selector autorizado de trabajo. No habilitarlo para el ensayo.

MCP devolvió `active=false`, ninguna versión publicada, `saveManualExecutions=false`, `saveExecutionProgress=false` y guardado de éxito y error en `none`. Se confirmó la configuración del borrador, sin probar el almacenamiento efectivo del motor ni los registros de infraestructura. JS-INT-001 conservó el estado y la fecha de modificación observados. Sus ajustes siguen siendo una revisión independiente.

## Activación futura en Hostinger

### 1. Preparar la aplicación y los datos

- Respaldar base y archivos privados antes del despliegue autorizado. Comprobar las migraciones pendientes con `php artisan migrate:status` y el proceso existente de Coolify mediante `app:production-prepare`. Incluir la migración del 7 de enero de 2027 y las fases anteriores. Volver a consultar el estado tras arrancar. Verificar el catálogo visible con su responsable.
- Confirmar que `BRAND_STORAGE_DISK=brands` apunta al volumen persistente de `BRAND_STORAGE_PATH`, por defecto `/app/storage/app/private/brands` en el contenedor, con escritura para PHP y sin exposición pública. Probar persistencia después de recrear el contenedor. Verificar HTTPS, límite del proxy para 8,5 MB de JSON y disponibilidad de DM Sans y Fileinfo.
- Mantener desactivada la generación durante el despliegue. El [archivo de configuración](../config/creative.php) contiene modelos y topes. Los secretos se gestionan exclusivamente en n8n. No hay dependencia de procesos en una PC ni de inferencia en el VPS.

### 2. Crear tres credenciales independientes en n8n

Los nombres de la tabla son sugerencias de configuración. En el editor seleccionar **Generic Credential Type → Templated Custom Auth** (`httpTemplatedCustomAuth`). Guardar cada valor en el campo secreto de su propia credencial. Limitar los dominios permitidos al destino correspondiente. No pegar claves en el nodo, conversaciones, notas o exportaciones.

| Nombre sugerido | Asignación | Autenticación y origen |
| --- | --- | --- |
| JS-MKT API creativa | Reservar una variante y Entregar sin publicar | Bearer exclusivo de la campaña. El titular lo emite una vez desde Procesamiento externo. Al cambiar de campaña, cambiar la referencia correspondiente |
| JS-MKT Gemini | Gemini · texto o fondo | Clave de proyecto Gemini API en el campo de autenticación de Google `x-goog-api-key` |
| JS-MKT OpenAI | OpenAI · fondo | Bearer del proyecto OpenAI API con acceso a imágenes |

La inspección no acreditó cuota utilizable de ningún proveedor. No se intentó consumirla. El orden de la interfaz inicia con Gemini y permite elegir OpenAI. Una suscripción web no acredita saldo de API.

### 3. Revisar modelos, cuotas y topes

| Parámetro | Valor inicial o acción |
| --- | --- |
| `CREATIVE_ENABLED` | Desactivado. Activar en el entorno autorizado para emitir acceso y aceptar reservas |
| `CREATIVE_GEMINI_READY`, `CREATIVE_OPENAI_READY` | Ambos desactivados. Habilitar solo el que tenga proyecto, cuota y credencial verificados |
| `CREATIVE_GEMINI_IMAGE` | `gemini-3.1-flash-image`, una salida visual 4:5 de 1K |
| `CREATIVE_GEMINI_TEXT` | `gemini-3.6-flash`, salida JSON limitada a 4096 tokens en esta aplicación |
| `CREATIVE_OPENAI_IMAGE` | `gpt-image-2.5-flare`, una imagen PNG vertical de 1024 × 1536, calidad baja. El compositor recorta al formato final |
| `CREATIVE_MAX_CALLS` | 1 por lote. Elevar a 6 únicamente después del ensayo individual y de revisar el presupuesto |
| `CREATIVE_GEMINI_CENTS`, `CREATIVE_OPENAI_CENTS`, `CREATIVE_TEXT_CENTS` | Sin valor por defecto. Usar un máximo conservador verificado en centavos USD por solicitud. Sin tarifa se requiere aceptación expresa del coste desconocido |
| `CREATIVE_MAX_USD_CENTS` | 0 por defecto para reservas con tarifa conocida. El lote debe caber en este tope y en el importe confirmado por el titular |

Las reservas son controles internos por lote. No equivalen a cargos medidos ni a un límite acumulado de la cuenta. Configurar también límites en el proveedor y comprobar su facturación. Una tarifa desconocida solo permite limitar el número de solicitudes.

Google recibe `POST /v1beta/models/{model}:generateContent`. Se revisaron el [contrato de Google](https://ai.google.dev/api/generate-content), los modelos [Nano Banana 2](https://ai.google.dev/gemini-api/docs/models/gemini-3.1-flash-image) y [Flash para texto](https://ai.google.dev/gemini-api/docs/models/gemini-3.6-flash), y las [cuotas por proyecto](https://ai.google.dev/gemini-api/docs/rate-limits). OpenAI recibe `POST /v1/images/generations` con una sola imagen según la [referencia de imágenes](https://developers.openai.com/api/reference/resources/images/methods/generate/) y el [modelo Flare](https://developers.openai.com/api/docs/models/gpt-image-2.5-flare). Confirmar acceso al modelo, región, precios y límites por minuto en las cuentas antes de habilitarlos.

### 4. Producir la primera imagen con la PC apagada

1. Desde el panel alojado, abrir una campaña propia con políticas autorizadas, generar el acceso creativo y guardarlo directamente en n8n. Configurar el origen HTTPS de confianza en **Configurar origen y trabajo**, sin ruta ni barra final. Mantener la programación apagada y las cuatro opciones de retención desactivadas.
2. En una sola tarjeta, preferiblemente P01A, abrir **Solicitud real para esta variante**. Revisar el prompt de fondo, destino, modelo y límite de una solicitud. Confirmar únicamente esa imagen. La solicitud de texto es independiente.
3. Copiar el UUID del trabajo pendiente mostrado en Procesamiento externo al campo `job` del nodo de configuración. Con las credenciales asociadas, iniciar manualmente el borrador desde el editor alojado. No fijar datos ni guardar ejecuciones. El flujo procesa un único UUID por ejecución.
4. Actualizar la campaña y verificar el fondo, la composición, el texto y el consumo. Si falla, revisar el proveedor antes de volver a autorizar. Si falta un proveedor, las composiciones simuladas permanecen disponibles.
5. Registrar la evidencia del piloto. La [fase 2.5](JAUSERVICE_LOTES_FASE_02_5.md) sustituye la acción manual de lote completo por una vista previa y una autorización específica. Al elegir solo las faltantes se conserva P01A. La regeneración requiere confirmación individual.

### Reversión

Revocar el acceso de la campaña, apagar los indicadores y mantener el borrador inactivo. Revertir el código por el proceso normal de despliegue. Conservar las tablas y archivos si se necesitan las propuestas. La reversión de esquema elimina ambas tablas y requiere respaldo y una decisión explícita de descarte. No revoca costes externos ni elimina por sí misma los fondos privados. JS-INT-001 y su autorización permanecen independientes.

## Verificación

| Comprobación final | Resultado |
| --- | --- |
| PHPUnit completo en SQLite | 266 de 266 pruebas, 4 827 comprobaciones |
| PHPUnit completo en MySQL 8.4.13 | 266 de 266 pruebas, 4 827 comprobaciones |
| Pruebas dirigidas de campaña en SQLite | 6 de 6 pruebas, 100 comprobaciones |
| Ciclo de migración SQLite y MySQL | Correcto en los dos motores |
| Chrome en 1440 y 390 px | Seis tarjetas, doce descargas válidas, aprobación y cambio de versión |
| Plantillas de lectura y creación | Contratos locales correctos. Nueve nodos y nueve conexiones del nuevo borrador cotejados por MCP |

Las pruebas utilizan SQLite en memoria o una instancia temporal de MySQL 8.4.13 en loopback, esquemas separados y discos ficticios. El navegador usa el servidor aislado de pruebas y bloquea el tráfico fuera de él. No se ejecutaron el borrador remoto ni los modelos reales.

- [Pruebas de campaña](../tests/Feature/CreativeCampaignTest.php) cubren titular, dos marcas, catálogo disponible y ausente, versiones, duplicados, políticas, credenciales revocadas, límites de gasto, reserva doble, expiración, errores parciales, devolución repetida, carga privada y respuesta de texto simulada.
- [Prueba de navegador](../tests/browser-creative.cjs) comprueba seis tarjetas, aprobación, edición, regeneración individual y las doce descargas. Se verificaron las dimensiones de cada PNG y la palabra clave en cada TXT a partir del brief.
- [Contrato creativo](../tests/creative-workflow.cjs) comprueba la plantilla y transforma respuestas ficticias de ambos proveedores, incluidas respuestas inválidas. [Contrato de lectura](../tests/integration-workflow.cjs) comprueba por separado JS-INT-001.
- [Migraciones](../tests/workspace-migrations.php) verifica instalación, conservación de datos, repetición, reversión y reaplicación en ambos motores.

Para repetir en el entorno de pruebas, usar `php vendor/bin/phpunit --filter CreativeCampaignTest` con `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` y sin URL de base de datos. Ejecutar `node tests/creative-workflow.cjs` y `node tests/integration-workflow.cjs`. Para Chrome iniciar `php tests/serve-browser-tests.php` en una terminal y `node tests/browser-creative.cjs` en otra. Detener el servidor al finalizar. Para MySQL seguir el aislamiento del [informe 2.2.1](JAUSERVICE_CONTEXTO_FASE_02_2_1.md) con esquemas vacíos exclusivos de prueba.
