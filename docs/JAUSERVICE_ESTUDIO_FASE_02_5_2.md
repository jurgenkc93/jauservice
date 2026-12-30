# JauService · 2.5.2 · Experiencia y automatización creativa

30 de diciembre de 2026 · Base local `95e33cc` · Revisión intermedia de 2.5. [Roadmap](../context/JauService_Roadmap.html#ruta) · [Transferencia](../context/JAUSERVICE_TRANSFERENCIA_2_5_2.md) · [Flujo independiente](n8n/JS-MKT-002-Estudio.json)

## 1. Diagnóstico inicial

La revisión cubrió Laravel, migraciones, plantillas, configuración, pruebas, [guía anterior](JAUSERVICE_ESTUDIO_FASE_02_5_1.md), [protocolo de lotes](JAUSERVICE_LOTES_FASE_02_5.md), los JSON locales y el historial de la carpeta context. La rama principal y la referencia local de origen coincidían al comenzar. No se consultaron servicios remotos. El titular informa de pruebas reales con OpenAI y de doce prompts repetidos. Los resultados y cobros de producción siguen sin verificar en esta entrega.

Ya existían estrategias compartidas, campañas con varias parrillas, navegación en ambos sentidos, una a cuatro variantes y alternativas por pieza, mosaico, variantes comparables, catálogo vinculado por marca, compositor local, versiones, permisos y aprobación por huella. El servidor ya contaba con vista previa firmada, trabajos, lotes, exclusión mutua, reserva, registro de envío, conciliación y avisos de cierre. Se conservan JS-INT-001 para identidad y JS-MKT-001 para diagnóstico.

El planificador repetía el índice de escena, lema y composición al comenzar cada parrilla. El formulario y el servidor tenían valores iniciales discordantes. Se confundían estado editorial, simulación y ejecución. El acceso dedicado exigía intervención para cada parrilla. La plantilla local de JS-MKT-002 solicitaba Gemini, con horario y rama OpenAI apagados. Un solo mensaje mezclaba requisitos de configuración, piloto y saldo. Estas observaciones describen el repositorio y no acreditan el estado del VPS.

## 2. Implementación local y recorrido de usuario

1. Abrir una marca activa. Para una campaña nueva indicar nombre, objetivo y periodo. Las instrucciones son opcionales. Revisar la estrategia y, si hace falta, ampliar la configuración. Se reutilizan los datos autorizados por finalidad, el catálogo y las audiencias. Las condiciones y los importes no se infieren del mosaico.
2. Elegir cantidad, dirección e indicaciones opcionales. Una variante inicial por defecto, ajustable hasta cuatro. Las preferencias se heredan al crear. Abrir **Editar o solicitar cambios** y **Opciones avanzadas de generación** para cambiar un destino individual con una nueva versión. Los borradores y el historial previos se conservan.
3. En **Feed**, consultar el estado de la imagen sobre la miniatura y el del texto debajo. **Por revisar** y **Aprobada** describen la decisión editorial. Un boceto puede estar aprobado sin imagen de proveedor. **Foto autorizada** identifica un recurso local. **Pendiente**, **Generando**, **Generada**, **Error**, **Cancelada** y **Resultado incierto** describen la solicitud. Una solicitud fallida puede conservar la imagen anterior. El panel resume imágenes actuales, aprobaciones, reservas y progreso de todos los intentos de imagen y texto.
4. Abrir una variante y usar **Generar imagen** o **Generar texto**, o marcar varias en **Generar selección**. Revisar tamaños, proveedor, modelo, prompts y estimación. Autorizar explícitamente. Cada confirmación crea un lote, incluso para una pieza. La selección de faltantes excluye las piezas protegidas. La regeneración múltiple requiere confirmación y solo acepta resultados sin aprobar. La sustitución individual de una aprobada requiere confirmación específica.
5. La reserva queda pendiente hasta que el servicio la recoja. La página visible consulta el progreso a los tres segundos y luego cada doce mientras haya trabajo. Si cambia el estado, actualiza el contenido del estudio sin recargar la página. Si hay edición sin guardar o una propuesta abierta se difiere el reemplazo y se muestra un aviso. Antes de actualizar, copiar cambios locales y volver a revisar la versión. El cierre queda en los avisos internos del lote. Ninguna acción publica contenido.
6. **Explorar una nueva dirección creativa** abre otra parrilla en la misma campaña. En automático rota la dirección. Una dirección explícita se respeta. A comercial, B aspiracional, C demostrativa, D mixta, E educativa y F promocional son rutas artísticas independientes del número de variantes. En F, solo se propone automáticamente una promoción cuando hay una única coincidencia autorizada y vigente hoy y en la fecha prevista. El analizador vuelve a comprobar producto, moneda, modalidad, precio y condiciones.

## 3. Archivos del cambio

| Área | Rutas relativas |
| --- | --- |
| Web | `routes/web.php`, `app/Http/Controllers/{CreativeBatchController,CreativeCampaignController,CreativeJobController,EditorialController,GenerationController}.php` |
| Servicios | `app/Services/Creative/{Generation,GenerationStatus,CreativeHistory,GridPlanner,Studio,BatchAuthorization,BatchQueue,Budget,Dispatch}.php` |
| Vistas | `resources/views/marketing/creative/{balance,batches,board,dashboard,index,metadata,order,preview,progress,providers,reconcile,settings,show}.blade.php` |
| Interacción | `public/css/creative.css`, `public/js/creative.js` |
| Esquema y n8n | La migración de la sección 4 y el JSON de la sección 6 |
| Pruebas | `tests/Feature/CreativeCampaignTest.php`, `tests/Feature/Concerns/{CreativeBatches,EditorialStudio,GenerationStudio}.php`, `tests/workspace-migrations.php`, `tests/{batches-workflow,browser-batch-budget,browser-batches,browser-creative,fixtures/plan}.cjs` |
| Documentación | Esta guía, `context/JAUSERVICE_AVANCES_ROADMAP.md`, `context/JauService_Roadmap.html` y `context/JAUSERVICE_TRANSFERENCIA_2_5_2.md` |

## 4. Migración

Una migración adicional, [2027_01_11_000000_create_creative_brand_settings.php](../database/migrations/2027_01_11_000000_create_creative_brand_settings.php), crea una fila opcional por marca con titular, revisión, destinos, variantes, topes adicionales, identificador de servicio, huella de acceso y vencimiento. Se necesita una conexión compartida sin guardar la credencial en el perfil, las exportaciones empresariales ni el historial de campañas. No hay carga inicial ni actualización de registros existentes. Requiere las migraciones anteriores del repositorio. Solo se aplicó a bases temporales.

Se reutilizan marketing_campaigns, creative_campaigns, creative_posts, creative_post_versions, creative_jobs, creative_batches, brand_catalogs, catalog_promotions y los recursos y controles empresariales existentes. El contexto de la planificación queda en el brief y las tarjetas. No se requieren nuevas tablas de agentes, escenas o colas.

## 5. Entorno y presupuesto

**Cero variables nuevas.** Revisar [config/creative.php](../config/creative.php). Se mantienen CREATIVE_ENABLED, CREATIVE_BATCHES_ENABLED, CREATIVE_GRID_CAPACITY, CREATIVE_MAX_CALLS, CREATIVE_MAX_USD_CENTS, CREATIVE_BRAND_LIMITS, CREATIVE_OPENAI_READY, CREATIVE_OPENAI_IMAGE, CREATIVE_OPENAI_CENTS, CREATIVE_GEMINI_READY, CREATIVE_GEMINI_IMAGE, CREATIVE_GEMINI_TEXT, CREATIVE_GEMINI_CENTS y CREATIVE_TEXT_CENTS. No se modificaron los valores efectivos. Las claves de proveedor corresponden exclusivamente a las credenciales de n8n.

- Preferencia inicial para imágenes de marcas sin ajustes guardados, OpenAI. El adaptador OpenAI del proyecto solo implementa imágenes. Para texto hay Gemini o preparación local. El modo **Solo bocetos** no envía solicitudes. Nunca se cambia de proveedor de pago por un error. Comparar proveedores requiere dos variantes y autorización de los destinos.
- El servidor conserva el límite mensual por marca y proveedor y el identificador del piloto validado. El piloto debe corresponder a una imagen individual manual finalizada de la misma marca y proveedor. Cada proveedor necesita su propia comprobación. Los topes opcionales del titular restringen marca, campaña y proveedor al mes y cada lote y solicitud. En la interfaz se introducen USD, internamente se calculan centavos. Vacío retira solo el tope adicional, cero bloquea gasto. El saldo mostrado por proveedor puede estar sujeto a un límite menor de marca o campaña.
- El saldo mensual descuenta consumos verificados y reservas sin liberar de ese mes, según la zona de la marca. La conciliación sustituye la reserva por el importe comprobado. Un importe desconocido impide comprobar los límites afectados. El diagnóstico manual histórico conserva la aceptación expresa de coste desconocido si ningún tope aplicable lo impide. Para una prueba nueva configurar siempre un precio verificable.
- La vista previa vence en 15 minutos. Se revalida al confirmar bajo bloqueo de marca y antes de enviar. La autorización vence como máximo en 24 horas o al vencer el acceso. Renovar la conexión no amplía lotes ya autorizados.

## 6. n8n y recuperación

[JS-MKT-002-Estudio.json](n8n/JS-MKT-002-Estudio.json) es una copia independiente e inactiva, sin secretos y con origen inválido deliberado. Sondeo HTTPS cada dos minutos, una solicitud por ejecución y una en vuelo por conexión compartida. Permite escalar gradualmente en KVM2 sin Redis, demonios nuevos ni exposición de un webhook. Una marca necesita una conexión. Las parrillas con conexión dedicada mantienen su alcance y requieren su propio flujo si deben automatizarse.

1. El flujo pide un trabajo autorizado mediante POST a `/api/creative/next`. El servidor limita por titular, marca, servicio, parrilla y proveedor. El acceso compartido no puede reclamar trabajos manuales. No hay llamadas de pago con cola vacía u ocupada.
2. La reserva técnica dura tres minutos y admite hasta tres tomas antes del envío. `/api/creative/send` comprueba identidad, revisión, presupuesto, vencimiento, política, modelo y alcance. Registra el envío una sola vez antes de devolver el cuerpo. El flujo enruta al proveedor elegido y evita reintentos de generación.
3. `/api/creative/result` acepta el mismo resultado de forma idempotente. Solo se reintenta esa entrega, hasta tres intentos. Se conserva almacenamiento privado. Ante pérdida de respuesta, error ambiguo o vencimiento tras envío, queda un resultado incierto. Comprobar el proveedor y conciliar antes de repetir. Cancelar pendientes libera solo trabajos aún sin envío.
4. La conexión compartida dura 30 días. El titular puede renovarla antes de vencer con confirmación y sin cambiar el secreto. La dedicada dura siete días. Tras vencer, resolver pendientes, emitir otra y actualizar las credenciales correspondientes. La prioridad de la dedicada persiste aunque venza. No se desplaza silenciosamente una autorización previa.

## 7. Evidencia simulada

| Validación local | Resultado |
| --- | --- |
| PHPUnit, SQLite en memoria | 298 pruebas, 5 815 aserciones, sin fallos |
| PHPUnit CreativeCampaignTest, MySQL 8.4.13 temporal | 34 correctas, 1 omitida por requerir reversión exclusiva en SQLite, 1 081 aserciones |
| tests/workspace-migrations.php en SQLite y con --mysql | Instalación, actualización de datos anteriores, repetibilidad, reversión y reaplicación correctas |
| tests/browser-creative.cjs en navegador local | Escritorio y móvil, mosaico, otras cuentas, versiones, aprobación, variantes, PNG y TXT |
| tests/browser-batches.cjs y tests/browser-batch-budget.cjs con dos procesos MySQL locales | Conexión, entrega concurrente idempotente, imagen en el feed, un resultado incierto, cuatro cancelaciones parciales, aviso y una única reserva sobre el último saldo |
| tests/{integration,creative,batches}-workflow.cjs | Contratos offline de las plantillas anteriores y la nueva, sin ejecutar nodos HTTP |

La matriz cruza 3, 6, 9 y 12 piezas con 1, 2, 3 y 4 variantes. Se probaron además solicitudes individuales y múltiples, límites en cinco niveles, cambio de proveedor y modo local, credenciales vencidas, duplicados, recuperación de reservas, aislamiento, protección de aprobadas y versiones. En dos parrillas consecutivas de doce con historial autorizado hubo cero coincidencias exactas de prompts y cero situaciones en común. Se comprobó la detección de una escena que solo cambia por fondo y posición. Los importes de prueba son ficticios y no constituyen tarifas.

## 8. Despliegue propuesto, sujeto a autorización

1. Comprobar la revisión instalada, migraciones pendientes, espacio, copias recuperables de base y originales, trabajos en curso y piloto real. No interrumpir solicitudes en tránsito. Repetir primero en staging aislado con proveedores simulados.
2. Con autorización y ventana acordada, revisar `php artisan migrate:status` y el SQL pendiente. Aplicar el conjunto aprobado con `php artisan migrate --force` solo si coincide con lo revisado. Entregar código y archivos públicos de la misma revisión. Reconstruir la caché de configuración y vistas conforme al procedimiento existente de Coolify. Verificar acceso, permisos y campañas anteriores antes de habilitar automatización.
3. Importar el JSON como flujo nuevo inactivo. Completar la sección siguiente. Probar cola vacía, destino simulado, entrega repetida y conciliación en staging. Activar en alojamiento solo tras autorización separada y validación del piloto individual. Primero una imagen, después una selección pequeña dentro de límites confirmados.
4. Si se requiere volver atrás, detener la recogida nueva y conciliar los envíos. Conservar tabla, credenciales, trabajos y versiones. Una versión anterior no interpreta el modo local ni las direcciones E/F y no aplica los topes nuevos. Bloquear nuevos gastos hasta verificar compatibilidad y recuperar la revisión adecuada. Evitar revertir el esquema con datos activos.

## 9. Configuración manual pendiente del administrador

- Confirmar el estado real de JS-MKT-001 y del piloto por proveedor. Si ya existe evidencia, verificarla antes de plantear otra llamada. Revisar tarifas, modelos disponibles, políticas, titular, idioma, logo y permisos comerciales. Registrar solo una validación individual genuina en la configuración protegida. Mantener los límites actuales salvo autorización expresa.
- En el flujo nuevo sustituir el dominio de ejemplo por el origen HTTPS autorizado, sin rutas ni redirecciones. En **Configurar cola** conservar únicamente proveedores autorizados y configurados. Para cada marca crear una conexión en JauService y copiar la credencial una vez a n8n. Asociar la cabecera Authorization de tipo Bearer únicamente a los tres nodos de JauService. Usar credenciales distintas de tipo httpTemplatedCustomAuth para el Bearer de OpenAI y x-goog-api-key de Gemini en sus respectivos nodos. Verificar importación y compatibilidad de los nodos en la versión alojada. No guardar ejecuciones ni datos de muestra con información sensible.
- Evitar dos flujos para la misma conexión. Revisar el vencimiento antes de la prueba, acordar responsable de renovación y conciliar el consumo al terminar. Ninguna de estas operaciones se ejecutó en este corte.

## 10. Riesgos y aceptación

La diversidad local usa 36 situaciones de uso, distribución por productos, personajes, estilo, dispositivo, tono, indicaciones, titulares, apoyos y palabras clave. Consulta hasta doce parrillas recientes del mismo titular y marca con permiso local de imagen e identidad. Con permisos restringidos reduce el contexto. Compara prompts normalizados y similitud Jaccard de escenas con umbral 0.65, descontando términos de posición y color. La métrica se registra al planificar las variantes base. Las comparaciones de proveedores pueden compartir prompt deliberadamente. No hay análisis semántico de píxeles. La selección puede repetir situaciones al agotar el repertorio y requiere revisión de adecuación al negocio.

El progreso depende de conectividad y pestaña visible. La programación de dos minutos permite como máximo treinta inicios por hora por flujo, antes de latencias. No se midió rendimiento del VPS ni se verificaron modelos, costes, credenciales, workflows o respuestas reales. La conciliación requiere comprobante humano. La aprobación comercial y el control presupuestario siguen siendo obligatorios.

## 11 y 12. Continuidad

[Avances y criterios](../context/JAUSERVICE_AVANCES_ROADMAP.md) · [Mapa visual](../context/JauService_Roadmap.html) · [Transferencia a ChatGPT y Elías Vértice](../context/JAUSERVICE_TRANSFERENCIA_2_5_2.md).
