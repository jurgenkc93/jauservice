# JauService 2.5 · Procesamiento automático de parrillas por lotes

**29 de diciembre de 2026 · Implementación local sobre 2.3.1.** La fase 2.4 sigue pendiente de aceptación. Se probaron proveedores ficticios y bases desechables. No se desplegó, no se tocó Coolify ni se usaron bases de trabajo, servicios facturables, correos o publicaciones. La única creación remota fue el [borrador inactivo JS-MKT-002](https://n8n-kc.jauservice.com/workflow/aCKjEWxM2vey05NE).

[Especificación](../context/JauService_Codex_Fase_2_5.md) · [Roadmap](../context/JAUSERVICE_AVANCES_ROADMAP.md) · [Piloto manual](JAUSERVICE_PARRILLA_FASE_02_3.md) · [Plantilla importable](n8n/JS-MKT-002-Lotes.json)

## Uso del panel

1. Desde Marketing abre la marca, selecciona una campaña en el [lateral de la ficha](capturas/marca-campanas-1440.png) y abre una de sus parrillas. En móvil pulsa **Menú de marca**. La barra superior y el lateral siguen disponibles durante la revisión del lote. Cada parrilla conserva su UUID, periodo, fechas, canales, originales y versiones. Elegir una variante editorial no la encola.
2. Abre **Generación por lotes**. Elige **Imágenes** o **Textos**. Marca variantes o usa **Revisar todas las faltantes**. Una P01A con imagen deja cinco imágenes pendientes en una parrilla completa. No se solicita redacción adicional. Una aprobación, un resultado del tipo pedido, un trabajo en curso o un cobro incierto impiden incluir la variante por defecto.
3. Para reemplazar una versión, marca una sola variante y elige **Regenerar una marcada**. Confirma expresamente la sustitución y la retirada de su aprobación. No se puede reemplazar una variante en curso ni sin conciliar. **Regenerar boceto** permanece como operación local independiente.
4. Revisa marca, campaña, parrilla, prompts, versiones, intentos, modelo, proveedor, solicitudes y reservas por variante, pieza y lote. Las causas de bloqueo aparecen en la vista previa. Una vista previa caduca en 15 minutos. Si cambió el alcance, el saldo o la revisión, vuelve a abrir la parrilla y revísala de nuevo.
5. Autoriza una vez. Cada lote autorizado vence a las 24 horas o al vencer la credencial, lo que ocurra primero. La cola opera en el alojamiento cuando el flujo esté habilitado. El navegador consulta el avance cada 15 segundos mientras quedan pendientes y la pestaña está visible. La consulta no llama a proveedores. **Actualizar parrilla** carga los resultados para revisión y descarga.
6. El progreso muestra tareas terminadas, imágenes, textos, errores, cancelaciones y casos por conciliar. Revisa cada propuesta y descarga éxitos parciales. El compositor de 1080 × 1350, la validación del catálogo, el logotipo autorizado y la aprobación humana por versión siguen vigentes. Un fallo conserva la propuesta previa con aviso de error. Un boceto permanece identificado como simulado.
7. **Avisos de lotes** en la barra lateral reúne los cinco cierres recientes dentro del alcance seleccionado. Los demás se conservan en la parrilla. Cada lote guarda un único resumen al cerrar, con enlace reconstruido al abrir el panel. La conciliación posterior actualiza los importes y estados sin emitir otro aviso.

| Evidencia ficticia | Escritorio | Móvil |
| --- | --- | --- |
| Revisión previa | [1440 px](capturas/fase-25-lotes-1440.png) | [390 px](capturas/fase-25-lotes-390.png) |
| Cierre parcial | [1440 px](capturas/fase-25-avance-1440.png) | [390 px](capturas/fase-25-avance-390.png) |

## Persistencia y permisos

La [agrupación 2.3.1](../database/migrations/2027_01_08_000000_group_creative_grids.php) conserva el nombre histórico `creative_campaigns` para la **parrilla**. `marketing_campaigns` agrupa varias parrillas. `creative_jobs.campaign_id` referencia la parrilla. El secreto creativo y el identificador de servicio permanecen en esa fila, con vigencia de siete días. La identidad técnica de lectura no sirve para esta cola.

La [migración 2.5](../database/migrations/2027_01_09_000000_add_creative_batches.php) crea `creative_batches` y amplía `creative_jobs` con huella de alcance, mes, intento, reservas de ejecución, envío, liberación y comprobante. Conserva los datos manuales y la unicidad previa de parrilla, variante y versión. Los trabajos con `scope_hash` nulo siguen en el protocolo manual. No se transforma una reserva previa en un trabajo automático. Los originales y resultados se mantienen en el disco privado de marcas.

[BatchAuthorization](../app/Services/Creative/BatchAuthorization.php) recalcula una vista previa firmada por el servidor. Su UUID actúa como clave de idempotencia. [BatchQueue](../app/Services/Creative/BatchQueue.php) valida de nuevo titular, marca, servicio, campaña, versión, autorización, políticas, modelo, tarifa, datos del brief, alcance y logotipo. Se bloquea la marca antes de la parrilla y se comprueban los estados dentro de transacciones. [Budget](../app/Services/Creative/Budget.php) contabiliza todas las parrillas de la marca por proveedor. El mes corresponde a la zona horaria de la marca, con reserva en America/Mexico_City si falta una zona válida. Los importes conocidos previos sin mes se incluyen según su fecha de creación. Un cambio de mes impide iniciar trabajos del mes anterior. La devolución de un envío ya registrado conserva el mes de reserva.

## Rutas

Las acciones del titular requieren sesión, permiso sobre marca activa y CSRF en los POST. La base es `/marketing/{brand}/parrilla/{campaign}`, donde `campaign` sigue siendo el UUID de la parrilla.

| Método y sufijo | Función |
| --- | --- |
| POST `/lotes/previa` | Selección, faltantes, regeneración o reintento, sin reservar fondos |
| GET `/lotes/previa` | Vuelta al formulario si la vista previa ya no es válida |
| POST `/lotes` | Confirmar, cancelar pendientes o registrar conciliación con evidencia |
| GET `/lotes` | Actualizar vencimientos y devolver el fragmento HTML de avance |

La API creativa acepta POST JSON y Bearer exclusivo de la parrilla. Conserva la limitación de 40 peticiones por minuto del grupo y usa respuestas privadas sin caché.

| Ruta | Contrato |
| --- | --- |
| `/api/creative/claim` | Piloto JS-MKT-001 por UUID manual. No reclama trabajos de lote. Se conserva la solicitud individual, incluida su aceptación explícita de tarifa desconocida. La acción antigua de lote completo se sustituyó por la vista previa para evitar eludir los límites. |
| `/api/creative/next` | Acepta `{"providers":["gemini"]}`. Devuelve `empty`, `busy` o `reserved` con `job`, `brand` y `lease`. Selecciona un trabajo de la concesión sin UUID fijo. |
| `/api/creative/send` | Recibe los tres identificadores. Solo una transición reservado → enviado entrega proveedor, modelo, tipo y cuerpo. No se reintenta esta transición. |
| `/api/creative/result` | Recibe los identificadores y `status`. Para `ok`, entrega `image` en base64 o `copy` estructurado. Para un fallo del proveedor automático, `uncertain`. Una devolución repetida no reprocesa el resultado. La versión antigua no sobrescribe una posterior. |

## Presupuesto y configuración segura

Los valores iniciales de [config/creative.php](../config/creative.php) y [.env.example](../.env.example) no habilitan pagos. No se modificaron los límites de ningún entorno de trabajo o producción.

| Variable | Valor y uso |
| --- | --- |
| `CREATIVE_ENABLED` y `CREATIVE_BATCHES_ENABLED` | Ambos en `false`. El segundo controla la autorización automática y exige además evidencia manual por proveedor. |
| `CREATIVE_GEMINI_READY` y `CREATIVE_OPENAI_READY` | Ambos en `false`. Habilitar solo destinos verificados. |
| `CREATIVE_GEMINI_IMAGE`, `CREATIVE_GEMINI_TEXT`, `CREATIVE_OPENAI_IMAGE` | Mantienen los modelos de 2.3. Verificar disponibilidad, precio y cuota antes de activar. |
| `CREATIVE_GEMINI_CENTS`, `CREATIVE_TEXT_CENTS`, `CREATIVE_OPENAI_CENTS` | Sin tarifa por defecto. Enteros positivos en centavos USD por llamada. La redacción comparte el límite mensual de Gemini. |
| `CREATIVE_MAX_CALLS`, `CREATIVE_MAX_USD_CENTS` | Una llamada y cero centavos por defecto. Hasta seis variantes por parrilla. El importe conocido debe caber en el tope y coincidir con el confirmado. |
| `CREATIVE_BRAND_LIMITS` | JSON vacío por defecto. Cada clave de primer nivel es el UUID de la marca y cada segunda clave es `gemini` u `openai`. Los campos son `monthly_cents` entero y `pilot_job` del ensayo aceptado. |

Ejemplo deliberadamente bloqueado, sin credenciales ni atribución de presupuesto real.

```dotenv
CREATIVE_BATCHES_ENABLED=false
CREATIVE_BRAND_LIMITS='{"UUID_MARCA":{"gemini":{"monthly_cents":0,"pilot_job":""}}}'
```

El piloto aceptado debe ser un trabajo manual de imagen completado en un lote de una sola solicitud, del mismo titular, marca y proveedor. El responsable debe verificar visualmente el archivo y el cobro antes de registrar el UUID en la configuración. La aplicación no puede certificar la factura del proveedor. Ninguna simulación cambia estos valores. Sin cuota mensual, tarifa, piloto, políticas o acceso vigente no se puede autorizar el lote. La excepción manual por tarifa desconocida no aporta una cifra al control mensual. Verificar esos importes también en el proveedor. Configurar límites de cuenta y frecuencia de sondeo según las cuotas compartidas entre colas.

Los estimados y reservas son controles internos. Los pendientes y éxitos no conciliados mantienen su reserva. Cancelar antes del envío libera el importe. Para informar un coste real, el titular confirma el comprobante, el cierre y el importe en centavos. Se guarda una huella de la referencia. El documento debe conservarse aparte. Un cargo confirmado sustituye la reserva por el importe real y un cero confirmado acredita ausencia de cargo. No se infiere un importe real de una respuesta HTTP.

## n8n y activación manual pendiente

MCP encontró el piloto JS-MKT-001 inactivo con nueve nodos. Se validaron las once configuraciones nuevas y el grafo SDK antes de crear JS-MKT-002. La lectura posterior confirmó una sola coincidencia, once nodos, once conexiones, parámetros y cableado iguales a la plantilla, `active=false`, sin versión publicada ni credenciales asociadas. JS-INT-001 y JS-MKT-001 quedaron intactos. No se ejecutó ningún flujo remoto.

En el borrador nuevo MCP devolvió `saveDataSuccessExecution=none`, `saveDataErrorExecution=none`, `saveManualExecutions=false` y `saveExecutionProgress=false`. Esto no verifica los registros del host, el proxy, los proveedores, la persistencia efectiva del motor ni lo visible durante una sesión manual. No fijar datos en el editor. No registrar cuerpos, imágenes, cabeceras o secretos. La [auditoría de lectura](../context/JAUSERVICE_AUDITORIA_N8N_MCP.md) continúa siendo independiente.

1. En una ventana de despliegue autorizada, respaldar la base y el disco de marcas, verificar las migraciones de 2.3, 2.3.1 y 2.5, el volumen persistente privado, el certificado y el límite del proxy para resultados de hasta 8,5 MB. Validar primero en un entorno aislado.
2. Mantener apagados los lotes y completar **2.4** con una sola imagen P01A y presupuesto aprobado mediante el piloto manual. Revisar catálogo, permisos, logotipo, imagen recibida y evidencia de cobro. Registrar el UUID del trabajo aceptado en la regla de la marca. No usar el UUID de la campaña o de la parrilla.
3. En el borrador existente, sustituir el dominio bloqueado de **Configurar cola** por el origen HTTPS autorizado sin ruta. Conservar destinos fijos, certificados válidos y redirecciones deshabilitadas. No importar otra copia del mismo borrador salvo recuperación.
4. Desde la parrilla, emitir el acceso creativo y copiarlo una sola vez a una credencial privada de n8n de tipo `httpTemplatedCustomAuth` con cabecera `Authorization` y esquema Bearer. Asociarla únicamente a **Reservar siguiente**, **Registrar envío** y **Entregar el mismo resultado**. Usar una credencial distinta con cabecera `x-goog-api-key` únicamente en Gemini. No introducir secretos en el JSON, Git, prompts ni logs.
5. El piloto solo solicita Gemini. Para OpenAI se requiere su propia validación, cuota, credencial Bearer en el nodo alternativo, habilitar ese nodo y añadir `openai` al arreglo de proveedores. No hay sustitución automática. Para otra parrilla, preparar una instancia separada del flujo con la credencial exclusiva de esa parrilla y ajustar cuotas. Nunca reutilizar el token de otra marca. Para renovar, detener el sondeo, resolver envíos, revocar, emitir acceso nuevo, actualizar los tres nodos y volver a autorizar los pendientes cancelados.
6. Verificar la retención efectiva, configurar tarifas y límites aprobados, habilitar solo el proveedor validado y los dos interruptores. Con autorización de gasto independiente, probar primero una variante desde el disparador manual de JS-MKT-002. Revisar entrega, avance, reserva, factura y aprobación editorial. Solo después autorizar las faltantes y, si se decide operar en automático, habilitar y publicar el único disparador periódico de n8n. Su intervalo inicial es de diez minutos, un trabajo por ejecución. Laravel no agrega otro programador. El despliegue alojado y el funcionamiento con la PC apagada siguen por comprobar.

## Desactivación y recuperación

- Detener el sondeo. Cancelar las tareas pendientes y resolver los envíos antes de apagar los interruptores o revocar la credencial. Una revocación urgente bloquea devoluciones e identifica como inciertos los envíos pendientes. Conservar base y volumen.
- Una reserva sin envío vence en tres minutos. Puede recuperarse hasta tres veces contando la inicial. Los fallos seguros permiten una nueva revisión y autorización con hasta tres intentos por secuencia. Si se pierde la respuesta al registrar el envío, asumir que pudo salir. No repetir la llamada.
- El proveedor no tiene reintento automático. El nodo de entrega puede intentar hasta tres veces con el mismo resultado, a intervalos de tres segundos. Si la respuesta es ambigua, se pierde la entrega o vencen diez minutos tras registrar el envío, conservar la reserva. Los vencimientos se comprueban al consultar el avance o pedir otro trabajo. Sin ninguna consulta no hay proceso en segundo plano que cierre estados.
- Para conciliar, usar el UUID mostrado en la parrilla y el comprobante del destino. Si no consta el importe, mantener el caso bloqueado. Una devolución tardía no restaura un trabajo cerrado. Tras confirmar ausencia de cobro se puede autorizar un reintento seguro. Si hubo cargo, revisarlo antes de decidir una nueva generación. La conciliación es definitiva en el panel.
- Para revertir, suspender los dos flujos, cerrar todos los pendientes y exportar la trazabilidad antes de revertir código o esquema. El rollback de 2.5 retira la tabla y las columnas nuevas. No restaura créditos ni cancela servicios externos. No dejar trabajos automáticos pendientes al volver a una versión anterior.

## Verificación sin gasto

| Prueba | Resultado local |
| --- | --- |
| PHPUnit SQLite en memoria | 282 correctas, 5 160 comprobaciones |
| PHPUnit MySQL 8.4.13 temporal | 281 correctas, 5 155 comprobaciones y una omitida por estar diseñada para SQLite en memoria |
| Migraciones en ambos motores | Instalación, repetición, reversión y reaplicación. Se conservaron los campos previos de una parrilla con aprobación y un trabajo manual reservado. |
| Concurrencia MySQL con dos procesos | Una reserva y una respuesta ocupada. Dos devoluciones simultáneas guardaron un solo resultado. Dos parrillas de una campaña compitieron por los últimos 32 centavos ficticios y solo una obtuvo el saldo. |
| Chrome en 1440 y 390 px | Vista previa de seis, actualización del avance, una imagen recibida, una incierta, cuatro cancelaciones, aviso único y descarga parcial de 1080 × 1350. Regresión manual de seis propuestas y doce descargas. |
| Contratos locales | JS-INT-001, JS-MKT-001 y JS-MKT-002. Respuestas simuladas Gemini y OpenAI, texto e imagen, cola vacía u ocupada, fallo, límites y retención. |

Las [pruebas de lotes](../tests/Feature/Concerns/CreativeBatches.php) incluyen seis resultados revisables, cinco faltantes, regeneración individual, revocación, aislamiento, reentrega, caducidad, cambio de mes, cobro incierto y conciliación. Los procesos de prueba se detuvieron al finalizar.

Para repetir, usar un entorno desechable, almacenamiento aislado y sin valores de producción. Ajustar `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` y `DB_URL` vacía para PHPUnit. Para MySQL usar exclusivamente una instancia temporal en loopback, con `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_USERNAME`, `TEST_DB_PASSWORD` y tres esquemas vacíos distintos terminados en `_test`. Cambiar `TEST_DB_DATABASE` antes de cada programa MySQL. La suite puede recrear el esquema indicado.

```sh
php vendor/bin/phpunit --do-not-cache-result
php tests/workspace-migrations.php
node tests/integration-workflow.cjs
node tests/creative-workflow.cjs
node tests/batches-workflow.cjs
php tests/run-mysql.php
php tests/workspace-migrations.php --mysql
php tests/serve-browser-tests.php --mysql --batches
```

Con el último comando activo, ejecutar en otra terminal `node tests/browser-batches.cjs` y después `node tests/browser-batch-budget.cjs` sobre la misma base recién creada. El servidor de pruebas usa 127.0.0.1 en los puertos 18080 y 18081. La prueba crea datos ficticios y no necesita n8n ni credenciales de proveedor. Para la regresión manual, ejecutar `node tests/browser-creative.cjs` con `TEST_CAPTURES` apuntando a una carpeta temporal para no sustituir las capturas históricas. Detener ambos servidores y la instancia MySQL al terminar.
