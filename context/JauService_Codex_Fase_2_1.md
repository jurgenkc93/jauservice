# JauService · Fase 2.1 · Memoria empresarial multimarca

Trabaja en el repositorio local de JauService. Implementa y prueba esta fase completa en Laravel. Entrega código funcional y un informe. El objetivo es poder comprobar, desde cada marca, qué conocimiento está autorizado hoy, qué cambió y qué se debe retirar. Simula la sincronización dentro de Laravel sin transferir datos. El primer uso posterior será atención comercial desde Hostinger con la PC apagada.

## 1. Comprueba el punto de partida

- Lee AGENTS.md, revisa la rama y git status, conserva cambios ajenos. Busca JAUSERVICIO_CONTEXTO_AUTOMATIZACION_MULTIMARCA.md, JAUSERVICE_MARKETING_FASE_01.md y JAUSERVICE_MARKETING_FASE_01_1.md. Contrasta los informes con el código actual y documenta diferencias. Si falta un informe, continúa con el código disponible.
- Comprueba BrandPolicy, BrandContext, BrandAiContext, brand_changes, políticas, preferencias, versiones, miembros, derechos de recursos, disco privado brands y pruebas. Verifica las migraciones de enero de 2027, especialmente 2027_01_03_000000_extend_marketing_identity.php. Distingue existencia en código de aplicación en cada base. Si el entorno local es inequívoco, consulta solo el estado de migraciones sin modificar datos. Si falta el código esencial de 1.1, indica qué falta antes de intentar implementar sobre otro esquema.
- Resume el plan brevemente y continúa con la implementación. Usa migraciones adicionales reversibles compatibles con SQLite y MySQL. Ejecuta migraciones y pruebas únicamente en bases desechables verificadas. No alteres la base de trabajo, .env, producción, Coolify, Docker, DNS ni n8n. Evita publicar, hacer push o enviar mensajes.

## 2. Fuentes y autorización

- Reutiliza BrandAiContext::forUser con finalidad memory y destino local, según la firma real. Aplica las políticas actuales, incluida aprobación humana cuando corresponda. Mantén todo permiso nuevo desactivado por defecto. Verifica el acceso al panel por separado del permiso para procesar contenido.
- Genera un inventario de fuentes elegibles a partir de identidad vigente, tono, preferencias aprobadas y metadatos de recursos permitidos. Respeta alcance, vigencia, archivo, papelera, licencia, integridad y existencia física. Los manuales se representan solo por sus metadatos autorizados. No extraigas texto ni copies archivos. Excluye notas privadas, credenciales, finanzas, conversaciones, clientes, cotizaciones y precios. El catálogo vigente seguirá siendo la fuente de precios.
- Aísla por UUID de marca, finalidad y destino. Si los permisos producen resultados distintos por persona, separa además por actor y revalida su autorización. No sustituyas al usuario por un administrador. El proceso programado solo revalida ámbitos ya autorizados y puede retirar datos aun si el actor perdió acceso. No crees cuentas de servicio todavía.
- Guarda únicamente referencias estables, huellas, revisión, versión de esquema, fechas y estado técnico necesarios. Distingue revisión técnica de versión de identidad. No dupliques el contexto completo. Separa la interfaz del índice de su implementación simulada persistente. Permite comprobar las altas, cambios y bajas con datos ficticios.

## 3. Sincronización y recuperación

- Consume brand_changes como señal transaccional, conservando el historial original. Mantén un punto de control por ámbito. Para la carga inicial y la reconstrucción recalcula el estado vigente. Compara revisión, source_hash y huellas por fuente para actualizar solo diferencias y retirar ausencias. Si no hay identificador por fuente, define claves estables y documenta la decisión.
- Implementa sincronización incremental, conciliación periódica y reconstrucción completa por ámbito. Incluye comandos Artisan con modo de vista previa sin escrituras, ejecución por lotes y programación en el scheduler de Laravel. Documenta la frecuencia propuesta y cómo probarla sin activar infraestructura. Detecta vencimientos, archivos faltantes y bajas de usuario incluso sin una nueva revisión.
- Revalida antes de leer y antes de confirmar cambios. Si se revoca el acceso, se archiva la marca o vence una fuente, impide inmediatamente su uso aunque la limpieza siga pendiente. Retira solo los datos derivados afectados. Si falla una comprobación, bloquea el uso y registra el error recuperable. No confundas una falla temporal con una eliminación confirmada.
- Evita ejecuciones simultáneas incompatibles y resultados atrasados. Garantiza reintentos idempotentes, sin adelantar el punto de control ante fallos ni perder eventos concurrentes. Registra actor, ámbito, fecha, operación, conteos y errores saneados. No incluyas contenido privado en logs o excepciones visibles.

## 4. Panel de memoria

Dentro de la interfaz actual de cada marca agrega una sección Memoria con los estilos y navegación existentes. Muestra que el procesamiento es simulado, estado de autorización, fuentes elegibles, pendientes y retiradas, revisión actual y procesada, última conciliación, siguiente vencimiento y errores. Permite previsualizar cambios, sincronizar y reconstruir con confirmación y autorización del servidor. Pagina listados. Oculta los detalles de fuentes sin permiso. No muestres una búsqueda semántica ficticia ni métricas de almacenamiento inventadas.

## 5. Pruebas de aceptación

Usa dos marcas ficticias con contenido claramente distinguible y usuarios con permisos diferentes. Crea estos datos solo en pruebas aisladas. Comprueba como mínimo lo siguiente.

1. Políticas iniciales cerradas. Un colaborador financiero sin permiso de marca no obtiene acceso. Manipular UUID, rutas o formularios no cruza marcas.
2. Una fuente aprobada se incorpora una sola vez. Repetir la sincronización sin cambios produce cero altas, modificaciones y bajas. Cambiar una fuente modifica solo esa fuente.
3. La revocación de permisos, baja del actor, archivo de marca, caducidad de preferencia o licencia y pérdida de un recurso bloquean su uso y generan la retirada correspondiente. Simula el paso del tiempo sin escrituras.
4. Una ejecución fallida se recupera sin duplicados. Una revisión nueva durante la sincronización permanece pendiente o se procesa correctamente. Una reconstrucción reproduce el conjunto autorizado sin afectar la segunda marca.
5. La vista previa no escribe. El panel protege sus acciones y no filtra datos privados. Las pruebas funcionan sin red, modelos ni servicios externos.
6. Ejecuta pruebas específicas y la suite de regresión en SQLite aislada. Verifica ciclo de migración y suite en MySQL desechable si está disponible, siguiendo los ejecutores existentes y usando esquemas separados. Reporta bloqueos reales y pruebas omitidas. Nunca uses migrate:fresh en una base de trabajo.

## 6. Entrega y límites

Genera docs/JAUSERVICE_MEMORIA_FASE_02_1.md con archivos modificados, esquema, decisiones, permisos, comandos exactos de PowerShell para validar localmente, ruta del panel, prueba manual con resultados esperados, conteos de pruebas por motor, migraciones pendientes, requisitos del scheduler, recuperación y riesgos. Documenta cómo se conectaría una futura identidad técnica con permisos por marca, finalidad y destino, sin implementarla. Incluye una lista de pendientes para la fase 2.2.

Deja fuera de esta entrega la API externa, autenticación de agentes, conexión a n8n, Ollama, Qdrant, embeddings, OpenAI, CRM, Meta y automatización de respuestas. No habilites políticas reales para demostrar el panel. Al finalizar, indica qué quedó comprobado, qué sigue simulado y qué requiere intervención del propietario.
