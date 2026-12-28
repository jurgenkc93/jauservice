# JauService · Auditoría de n8n por MCP

**27 de diciembre de 2026** · JS-INT-001 · Verificar contexto · [Avances del proyecto](JAUSERVICE_AVANCES_ROADMAP.md)

**Conexión verificada.** El servidor MCP configurado respondió y devolvió una coincidencia exacta. El workflow está disponible por MCP, inactivo, sin archivar y sin versión publicada. Su estructura coincide con la [plantilla del proyecto](../docs/n8n/JS-INT-001-Verificar-contexto.json). La prioridad antes de una prueba real es confirmar la retención de datos intermedios.

## Alcance y evidencia

La revisión utilizó `get_instance_context`, `search_workflows`, `get_workflow_details`, `get_node_types` y `search_nodes`. Se compararon los campos del borrador remoto con el JSON local y se consultaron las [rutas de Laravel](../routes/api.php), el [contrato HTTP](../docs/JAUSERVICE_INTEGRACION_N8N_FASE_02_2.md) y las [comprobaciones locales del workflow](../tests/integration-workflow.cjs).

La inspección fue de solo lectura. No se ejecutaron workflows, pruebas ni solicitudes a la API de JauService. No se modificaron ajustes de n8n. Se omiten identificadores internos, dominios, nombres de credenciales, secretos y datos de marcas. La disponibilidad de la API, la vigencia de la autenticación y la respuesta real del piloto siguen sin comprobarse.

## Recorrido del borrador

Hay seis nodos y cinco conexiones consecutivas. Cada salida principal enlaza con la entrada 0 del nodo siguiente. Los nombres, tipos, versiones y conexiones coinciden con el archivo. No se observaron nodos deshabilitados, ciclos, ramas adicionales ni conexiones rotas.

| Orden | Nodo | Tipo | Parámetros y comportamiento |
| ---: | --- | --- | --- |
| 1 | Verificar manualmente | Manual Trigger v1 | Inicio manual sin parámetros. El piloto carece de webhook y programación. |
| 2 | Configurar piloto | Code v2 | Valida el formato del origen HTTPS y del UUID de marca. Normaliza el UUID a minúsculas. |
| 3 | Consultar identidad | HTTP Request v4.2 | Consulta `GET /api/v1/integrations/me` con autenticación por cabecera. |
| 4 | Validar identidad | Code v2 | Comprueba el formato del UUID de la identidad, el destino externo y la instancia esperada. Detiene el flujo si falla la validación. |
| 5 | Consultar contexto | HTTP Request v4.2 | Consulta `GET /api/v1/brands/{uuid}/context?purpose=memory` para la marca configurada en el paso 2. |
| 6 | Validar y resumir | Code v2 | Verifica la marca, el esquema 1.0, la revisión y versión de identidad positivas, el formato de la huella y los bloques esperados. Devuelve estado, UUID, revisión y tres conteos. |

Ambas consultas comparten la misma referencia de autenticación, solicitan y procesan JSON, tienen un límite de 15 segundos, rechazan certificados inválidos y no siguen redirecciones. La definición consultada indica que por defecto fallan ante respuestas HTTP fuera de 2xx.

## Diferencias frente al JSON

| Elemento | Plantilla | Borrador remoto | Interpretación |
| --- | --- | --- | --- |
| Estado y orden | Inactivo, `v1` | Inactivo, `v1` | Coinciden |
| Configurar piloto | Dos marcadores de configuración | Dos constantes con formato válido | Personalización prevista. El resto del código coincide |
| Autenticación HTTP | Referencias sin ID asignado | Una misma referencia asignada a ambos nodos | Configuración prevista. Validez pendiente de prueba |
| Validadores de identidad y contexto | Código de referencia | Código idéntico | Sin cambios de lógica |
| Método y manejo de errores | `GET` y `neverError=false` explícitos | Ambos campos omitidos | Coinciden con los valores predeterminados del tipo HTTP Request consultado |
| Tres nodos Code | `runOnceForAllItems` explícito | Campo `mode` omitido | Confirmar el modo efectivo si se amplía el flujo a varios elementos |
| Identificadores y posiciones | Propios de la plantilla | Distintos en los seis nodos | Las conexiones permanecen idénticas |
| Ajustes adicionales | Ausentes | `binaryMode=separate` y `availableInMCP=true` | Metadatos y ajustes de la instancia |
| Persistencia de ejecuciones | Cuatro límites explícitos | Cuatro campos ausentes en la respuesta MCP | Requiere confirmación |

<a id="retencion"></a>

## Hallazgo prioritario · Retención de datos

Los dos nodos HTTP reciben respuestas completas antes de producir el resumen. La [guía del piloto](../docs/JAUSERVICE_INTEGRACION_N8N_FASE_02_2.md#L149) contempla que esas respuestas pueden verse en el editor durante una prueba manual. El resumen final reducido no garantiza su eliminación.

| Ajuste | Valor requerido por el JSON | Observación en MCP |
| --- | --- | --- |
| `saveDataErrorExecution` | `none` | Ausente |
| `saveDataSuccessExecution` | `none` | Ausente |
| `saveManualExecutions` | `false` | Ausente |
| `saveExecutionProgress` | `false` | Ausente |

**Se desconoce la retención efectiva.** La ausencia de los campos deja abiertas dos posibilidades, la herencia de valores globales y una respuesta incompleta del conector. Antes del piloto conviene comprobar los ajustes efectivos del workflow y de la instancia y evitar fijar, exportar o registrar las respuestas intermedias.

## Otras mejoras recomendadas

| Prioridad | Observación | Mejora propuesta |
| --- | --- | --- |
| Media | El origen se valida por formato HTTPS. | Comprobar que el destino pertenece a los dominios autorizados antes de enviar la solicitud autenticada. |
| Media | El validador admite cualquier UUID de identidad con formato válido que cumpla las demás condiciones. | Si el piloto está ligado a una identidad concreta, contrastarla con la esperada para detectar asignaciones equivocadas. |
| Media | La condición de tipo objeto también acepta arreglos no vacíos en identidad, voz y restricciones. | Aceptar objetos con claves permitidas y conservar la compatibilidad con `[]` para bloques vacíos. |
| Media | `source_hash` se valida por formato hexadecimal de 64 caracteres. | Documentar el alcance de la comprobación. Si se necesita comprobar el contenido, acordar la misma serialización canónica que usa [IntegrationContext](../app/Services/IntegrationContext.php). |
| Baja | Los fallos detienen el flujo y el diagnóstico puede resultar genérico. | Diferenciar autenticación (401), recurso inaccesible (404), aprobación (409), límite (429) y servicio (5xx) sin incorporar cabeceras ni cuerpos. |
| Baja | Las próximas comparaciones pueden incluir cambios de presentación. | Comparar por nombre, tipo, versión, conexiones y parámetros efectivos. Separar posiciones e identificadores internos. |

<a id="aceptacion"></a>

## Criterios para una futura prueba autorizada

| Caso | Resultado esperado |
| --- | --- |
| Marca con concesión vigente y aprobación requerida pendiente | Respuesta 409 y detención antes del resumen |
| Misma marca con aprobación vigente | Coinciden marca y revisión con la vista previa y se genera el resumen |
| Segunda marca sin concesión | Respuesta 404 sin información de la marca |
| Acceso revocado a la primera marca | Respuesta 404 en la siguiente consulta de contexto |

Comparar `publicos` y `preferencias` con la longitud de `audiences` y `preferences`. Comparar `restricciones` con el número de claves de `restrictions`, hasta tres. Los conteos 5, 4 y 3 del [ensayo local](../docs/JAUSERVICE_CONTEXTO_FASE_02_2_1.md) corresponden a datos ficticios. La aceptación se basa en la vista previa de la misma revisión. El inicio manual permite mantener el flujo inactivo.

## Capacidades de la sesión MCP

El servidor informó los siguientes permisos al consultar el workflow. Solo se comprobó la lectura mediante una operación real. La autorización para ejecutar también aparece en `canExecute=true`. La publicación y ejecución en producción dependen de que el flujo cumpla los requisitos del modo solicitado.

| Operación | Herramienta | Permiso declarado |
| --- | --- | --- |
| Consultar | `get_workflow_details` | `workflow:read` |
| Crear | `create_workflow_from_code` | `workflow:create` |
| Modificar | `update_workflow` | `workflow:update` |
| Ejecutar | `execute_workflow` | `workflow:execute` |
| Publicar | `publish_workflow` | `workflow:publish` |
| Despublicar | `unpublish_workflow` | `workflow:unpublish` |

## Inventario de las 71 herramientas MCP

Se omite el prefijo común `mcp__n8n__`. El inventario refleja las herramientas anunciadas durante la auditoría. Cada recurso puede tener permisos diferentes.

| Función | Cantidad | Herramientas |
| --- | ---: | --- |
| Consultar instancia y actividad | 3 | `get_instance_context`, `get_instance_activity`, `expand_instance_activity` |
| Buscar workflows, leerlos y listar etiquetas | 3 | `search_workflows`, `get_workflow_details`, `list_workflow_tags` |
| Validar, crear, editar y archivar workflows | 4 | `validate_workflow`, `create_workflow_from_code`, `update_workflow`, `archive_workflow` |
| Publicar y despublicar workflows | 2 | `publish_workflow`, `unpublish_workflow` |
| Preparar datos, probar y ejecutar | 3 | `prepare_workflow_pin_data`, `test_workflow`, `execute_workflow` |
| Consultar ejecuciones | 2 | `search_workflow_executions`, `get_workflow_execution` |
| Consultar, comparar y restaurar versiones | 4 | `get_workflow_history`, `get_workflow_version`, `get_workflow_versions_diff`, `restore_workflow_version` |
| Descubrir nodos, parámetros, uso y recursos | 4 | `search_nodes`, `get_node_types`, `get_node_usage`, `explore_node_resources` |
| Validar nodos e instalar paquetes comunitarios | 2 | `validate_node_config`, `install_community_node` |
| Consultar el SDK y buenas prácticas | 2 | `get_workflow_sdk_reference`, `get_workflow_best_practices` |
| Buscar proyectos y organizar carpetas | 5 | `search_projects`, `search_folders`, `create_folder`, `update_folder`, `move_workflows_to_folder` |
| Consultar referencias, editar descripciones y listar servicios | 3 | `list_credentials`, `update_credential_description`, `list_n8n_gateway_services` |
| Buscar, crear y renombrar tablas | 3 | `search_data_tables`, `create_data_table`, `rename_data_table` |
| Leer e insertar filas y administrar columnas | 5 | `get_data_table_rows`, `add_data_table_rows`, `add_data_table_column`, `rename_data_table_column`, `delete_data_table_column` |
| Consultar agentes, documentación y recursos | 4 | `search_agents`, `get_agent`, `get_agent_builder_reference`, `discover_agent_assets` |
| Crear, editar, validar, probar y eliminar agentes | 5 | `create_agent`, `mutate_agent`, `validate_agent`, `call_agent`, `delete_agent` |
| Gestionar publicaciones y versiones de agentes | 4 | `publish_agent`, `unpublish_agent`, `list_agent_versions`, `revert_agent` |
| Consultar sesiones y gestionar integraciones de agentes | 4 | `list_agent_sessions`, `get_agent_session`, `update_agent_integration`, `verify_agent_mcp_server` |
| Gestionar instrucciones reutilizables | 5 | `search_n8n_skills`, `get_skill`, `create_skill`, `update_skill`, `delete_skill` |
| Consultar y administrar preferencias | 4 | `get_user_preferences`, `save_user_preference`, `update_user_preference`, `undo_user_preference` |
