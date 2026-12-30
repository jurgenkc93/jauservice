# JauService · Avances de automatización multimarca

**30 de diciembre de 2026 · Fase 2.5 en curso · 2.5.3 implementada en local, pendiente de aceptación artística con P01A**

### Corte actual · Composición gráfica y dirección compartida

[Informe, pruebas y despliegue futuro](../docs/JAUSERVICE_ESTUDIO_FASE_02_5_3.md) · [Comparación de cinco diseños](../docs/capturas/estudio-253/comparativa.png) · [Transferencia para ChatGPT y Elías Vértice](JAUSERVICE_TRANSFERENCIA_2_5_3.md)

- El estado inicial de main coincidía con la referencia local origin/main en `5d71c0f`. Se mantuvieron los mecanismos de 2.5.2. El titular confirma la generación individual real con OpenAI en C01. La validación del piloto presupuestario y la conciliación se comprueban por separado.
- A–C. Vista de original, boceto, arte y comparación. Composición híbrida a lienzo completo, plantilla compatible y modalidad generativa opcional. Doce disposiciones, capas y formatos 4:5, 1:1 y 9:16. Sin cambios en los originales privados.
- D. Hasta tres alternativas adicionales por publicación que tenga espacios disponibles. Comparten el archivo y mantienen las aprobaciones. Restauración por propuesta y correcciones de precio desde catálogo.
- E–F. Brief maestro versionado, intención por pieza, contexto de vecinas, trazabilidad y supervisión local. Instrucciones acotadas y memoria de decisiones por marca. El aprendizaje permanente exige aprobación. La autoridad de los agentes está prevista para 2.6.
- SQLite pasó 303 pruebas. En MySQL 8.4.13 pasaron 39 del estudio y se omitió una exclusiva de SQLite. Navegador con datos aislados. Cinco PNG de 1080 × 1350 y comprobación del original byte por byte. Ensayo realizado con un recorte de la florería del mosaico y entorno extendido localmente.
- Siguiente hito. Revisar una copia local autorizada de P01A y la exportación correspondiente. Aceptar la composición y el ritmo conjunto con Elías y el titular antes de ampliar la prueba real. Sin despliegue, migración nueva, saldo consumido, publicación ni cambios en n8n.

### Corte anterior · 2.5.2 · Experiencia de usuario y automatización

[Entrega 2.5.2](../docs/JAUSERVICE_ESTUDIO_FASE_02_5_2.md) · [Transferencia para ChatGPT y Elías Vértice](JAUSERVICE_TRANSFERENCIA_2_5_2.md) · [JSON independiente e inactivo](../docs/n8n/JS-MKT-002-Estudio.json)

- Al iniciar, main y la referencia local origin/main coincidían en `95e33cc`. El titular informa de pruebas reales de OpenAI. Este corte no consultó la infraestructura alojada. Los datos de ramas, credenciales y pilotos de las secciones anteriores son históricos.
- Se separaron generación y aprobación, se incorporaron preferencias y topes por marca, se habilitó el recorrido de autorización individual y múltiple con recogida automática opcional, y se añadió seguimiento en el feed. La nueva conexión compartida respeta la prioridad de la dedicada. Se conserva JS-MKT-001 para diagnóstico y el requisito de piloto por proveedor.
- La planificación rota situaciones y mide similitud local. Seis direcciones artísticas y hasta cuatro variantes por publicación. Una inicial por defecto. En la simulación de dos parrillas consecutivas de doce no hubo prompts ni situaciones en común.
- SQLite pasó 298 pruebas y 5 815 aserciones. MySQL 8.4.13 pasó 34 pruebas del módulo con una exclusiva de SQLite omitida. Pasaron ambos ciclos de migración, navegador en escritorio y móvil, dos procesos compitiendo por el último saldo y los contratos offline de n8n.
- Falta aceptar el resultado artístico, verificar el piloto individual y sus cobros, y validar en alojamiento la importación independiente, el sondeo, el retorno y los límites. Una migración nueva, sin variables adicionales. Sin cambios remotos, consumo de proveedor ni publicación en esta revisión.
- El siguiente desarrollo previsto es 2.5.3 para composición por capas y memoria avanzada. Los agentes especializados quedan en 2.6.

## Registro histórico al 29 de diciembre de 2026

[Roadmap visual y plan comercial](JauService_Roadmap.html) · [Guía del estudio](../docs/JAUSERVICE_ESTUDIO_FASE_02_5_1.md) · [Lotes](../docs/JAUSERVICE_LOTES_FASE_02_5.md) · [Auditoría de lectura](JAUSERVICE_AUDITORIA_N8N_MCP.md)

### Corte de la revisión intermedia

El [mapa de entregas](JauService_Roadmap.html#ruta) identifica **2.5.1** con el diagnóstico y **2.5.2** con el estudio y el catálogo. La guía y la captura conservan su numeración histórica 2.5.1. Ambas documentan la implementación del commit local `2543a70` («ajustes de 2.5.2»). Se contabiliza una sola entrega. Falta la aceptación visual y comercial del titular.

- **En paralelo** quedan la primera imagen real de 2.4 y la validación alojada del lote de 2.5. Ninguna se acredita con las simulaciones.
- **Siguiente revisión creativa** · Cotejar la parrilla de doce piezas con la referencia y registrar las diferencias antes de ampliar composición y memoria en 2.5.3. Los agentes especializados corresponden a 2.6.
- **Alcance del corte** · Se revisaron el repositorio local, el HTML y los borradores de n8n por MCP. El HTML previo registra visibilidad de campañas y lotes en producción, y una migración posterior cancelada en Coolify. No se verificaron la aplicación alojada ni su esquema. El commit local y la referencia `455b617` de `origin/main` divergen desde `e10f614`. Conciliar ambas ramas y comprobar la versión instalada antes de preparar un despliegue.

### Estudio y catálogo · 2.5.2

**Ajuste local de navegación y variantes.** La campaña muestra sus parrillas y permite crear otra. Cada parrilla enlaza a su campaña y guarda de una a cuatro variantes por publicación, con una inicial por defecto en el formulario. Se pueden añadir alternativas por publicación sin modificar las demás. La generación de una imagen se revisa y autoriza por separado. En la revisión de estrategia se puede vincular inventario del negocio con confirmación y moneda, o indicar productos y servicios sin precio. Se reutilizan la estrategia, el detalle de la parrilla y los vínculos comerciales existentes. La revisión de variantes independientes pasó las 294 pruebas con SQLite en memoria. En MySQL 8.4.13 se ejecutaron las pruebas del estudio con 30 correctas y una exclusiva de SQLite omitida. Las cifras de la tabla histórica corresponden al corte anterior.

| Recorrido | Evidencia local | Pendiente de aceptación |
| --- | --- | --- |
| Creación asistida | [Planificador](../app/Services/Creative/GridPlanner.php) con nombre, objetivo y periodo, indicaciones opcionales y estrategia editable. Aplica reglas y contexto permitido por marca. | Revisar con la marca real los productos vinculados y la estrategia sugerida. |
| Parrilla configurable | [Pruebas](../tests/Feature/Concerns/EditorialStudio.php) con 3, 6, 9, 12, 15, 18 y 19 publicaciones. La capacidad operativa predeterminada es 60 y se configura con `CREATIVE_GRID_CAPACITY`. | Confirmar distribución y fechas. La capacidad editorial es independiente del límite de gasto. |
| Revisión | [Feed, Publicaciones, Comparación y Análisis](../resources/views/marketing/creative/board.blade.php). Publicaciones permite elegir entre las variantes de cada pieza. Comparación muestra cuatro direcciones artísticas de la misma estrategia mediante bocetos. | Revisar legibilidad, variedad y coherencia de los artes finales. El análisis local aplica reglas. |
| Cambios y memoria | [Editor](../app/Services/Creative/CreativeRevision.php) con instrucciones reconocidas, vista previa, versiones y restauración. El cambio colectivo excluye aprobadas, pendientes y cargos inciertos. | Comprobar con el titular las correcciones. Convertirlas en preferencias permanentes requiere aprobación. |
| Catálogo | [Validador](../app/Services/Creative/CommercialValidator.php) por marca, fuente, moneda, huella y vigencia. Bloquea promociones sin respaldo, sin aprobación o vencidas. | Verificar alcance, plazos, adicionales y afirmaciones que requieran criterio humano. |

**Referencia de Elías Vértice.** El [mosaico incrustado en el HTML](JauService_Roadmap.html#mosaico) ya está disponible para la revisión documental. Muestra una oferta y dos complementarias por fila, con el precio en las columnas 1, 2, 3 y 3. El [recurso conceptual](../resources/creative/mosaico-editorial-v1.json) guía la planificación y la rotación predeterminada es 1, 2, 3 y 1. La posición es adaptable. La [captura local de doce bocetos](../docs/capturas/estudio-251-mosaico.png) omite precios por indicación de prueba. Queda por comprobar el resultado con catálogo vigente y asociar la imagen a la marca con derechos autorizados. Los importes y promesas del mosaico carecen de autoridad comercial.

La [migración del estudio](../database/migrations/2027_01_10_000000_expand_creative_studio.php) añade `creative_posts`, `creative_post_versions`, `brand_catalogs` y `catalog_promotions`. Reutiliza las campañas y parrillas existentes. El historial parte de la versión disponible al migrar.

### Campañas y parrillas

Una campaña reúne la estrategia de la marca y puede tener varias parrillas independientes. Cada parrilla tiene nombre, canal, piezas y propuestas propias. Las parrillas históricas conservan las fechas opcionales. Las nuevas distribuyen las fechas dentro del periodo, sin activar publicaciones. La [migración de agrupación](../database/migrations/2027_01_08_000000_group_creative_grids.php) conserva los enlaces y las propuestas anteriores.

En **Marketing y Automatización**, abre una marca activa. Su menú lateral muestra primero **Campañas** en violeta. Al elegir una aparecen sus **Parrillas** en verde. **Añadir otra parrilla** reutiliza la estrategia. La opción **Ver todas las parrillas** reúne las de esa marca e indica la campaña de cada una. Ambos listados se paginan por separado.

La ficha empresarial, el editor, los paneles de gestión, la campaña, la parrilla y la revisión del lote comparten la barra superior y el lateral de la marca. En móvil se abre con **Menú de marca**. El acceso sigue limitado al titular para campañas y parrillas.

[Campaña abierta](../docs/capturas/marca-campanas-1440.png) · [Parrilla al desplazarse](../docs/capturas/marca-parrilla-1440.png) · [Menú en móvil](../docs/capturas/marca-parrillas-390.png)

En la revisión anterior de navegación se comprobaron la ficha, los filtros por campaña, la persistencia de ambos menús y la autorización de lotes con dos parrillas sobre MySQL temporal y proveedores simulados.

### Lotes de parrilla · 2.5

El titular puede revisar y autorizar una selección, solo las faltantes, un reintento seguro o una regeneración individual. La credencial pertenece a la **parrilla**. La vista previa separa imágenes y textos. El avance distingue tareas terminadas de archivos recibidos y conserva reservas inciertas hasta conciliarlas. Los avisos de cierre se consultan en el lateral de la marca al abrir una campaña o ver todas las parrillas. Las propuestas siguen bajo revisión humana.

### Verificación de n8n · 29 de diciembre

Los tres borradores están inactivos y sin versión publicada. Coinciden con las plantillas en nombres, tipos y estado de nodos y conexiones. Se repitieron los tres contratos locales con respuestas ficticias. La inspección remota fue de solo lectura y no comprueba vigencia de credenciales, ejecución previa ni conectividad real.

| Flujo | Nodos / conexiones | Configuración observada |
| --- | ---: | --- |
| [JS-INT-001](../docs/n8n/JS-INT-001-Verificar-contexto.json) | 6 / 5 | Dos consultas con referencia de autenticación. Retención efectiva pendiente de confirmar. |
| [JS-MKT-001](https://n8n-kc.jauservice.com/workflow/PKkaPJBC7HgrIvWo) · [plantilla](../docs/n8n/JS-MKT-001-Parrilla.json) | 9 / 9 | Referencias de credencial en reserva y Gemini. Horario apagado. |
| [JS-MKT-002](https://n8n-kc.jauservice.com/workflow/aCKjEWxM2vey05NE) · [plantilla](../docs/n8n/JS-MKT-002-Lotes.json) | 11 / 11 | Sin credenciales asignadas. Sondeo y alternativa de OpenAI apagados. |

Ambos flujos de marketing declaran desactivado el guardado de ejecuciones manuales, progreso, éxitos y errores.

### Próxima validación

**El siguiente hito operativo es validar una sola imagen desde Hostinger con presupuesto confirmado.** La campaña «Que te encuentren y te escriban» completó el recorrido local desde la solicitud hasta la aprobación y las descargas con proveedores simulados. JS-INT-001 conserva su propio proceso de aceptación.

[Vista de escritorio](../docs/capturas/parrilla-1440.png) · [Vista móvil](../docs/capturas/parrilla-390.png) · [Seis propuestas simuladas con textos y prompts](../docs/capturas/JauService-Parrilla-Simulada.zip)

## Avance por etapa

La secuencia sigue las recomendaciones del [diagnóstico multimarca, sección 10](JAUSERVICIO_CONTEXTO_AUTOMATIZACION_MULTIMARCA.md#seccion-10) y las fases que se entregaron después. El diagnóstico describe el punto de partida. Los informes enlazados documentan la implementación y las pruebas locales de cada etapa.

| Etapa y detalle técnico | Resultado comprobado | Estado |
| --- | --- | --- |
| [1 · Marcas](../docs/JAUSERVICE_MARKETING_FASE_01.md) | El titular puede gestionar varias marcas por negocio, su identidad, públicos, lineamientos, recursos privados y colaboradores desde Marketing o desde el negocio. | Implementada y probada en local |
| [1.1 · Historial y permisos](../docs/JAUSERVICE_MARKETING_FASE_01_1.md) | Se pueden comparar y restaurar versiones, revisar preferencias, registrar derechos de uso de originales y limitar los datos según finalidad y destino. | Implementada y probada en local |
| [2.1 · Memoria empresarial](../docs/JAUSERVICE_MEMORIA_FASE_02_1.md) | El panel permite revisar altas, cambios y retiradas. El índice local guarda referencias y huellas y vuelve a comprobar permisos y vigencia antes de usar una fuente. | Simulación local verificada |
| [2.2 · Integración de lectura](../docs/JAUSERVICE_INTEGRACION_N8N_FASE_02_2.md) | El titular administra identidades técnicas, concede acceso por marca, revisa el contenido, aprueba y revoca. La API expone dos consultas GET. | API probada en local y workflow localizado en n8n |
| [2.2.1 · Contexto autorizado](../docs/JAUSERVICE_CONTEXTO_FASE_02_2_1.md) | La vista previa explica inclusiones, omisiones y listas parciales. Se afinó el filtro de texto y se estabilizó el orden de los campos visuales en MySQL. Se conserva el esquema 1.0. | Pruebas dirigidas correctas en ambos motores |
| [Piloto JS-INT-001](JAUSERVICE_AUDITORIA_N8N_MCP.md) | El borrador remoto conserva los seis nodos y las cinco conexiones de la plantilla. Se asignaron los valores del piloto y una referencia de autenticación compartida. | Inspeccionado por MCP. Aceptación real pendiente |
| [2.3 · Parrilla comercial](../docs/JAUSERVICE_PARRILLA_FASE_02_3.md) | Campaña editable, comparación A/B, revisión, corrección, regeneración individual, aprobación por versión y exportación PNG y TXT. Cuatro roles y API creativa independiente. | Recorrido simulado verificado en escritorio y móvil |
| 2.3.1 · Campañas y parrillas | Estrategia compartida, parrillas independientes y navegación lateral por marca. | Local |
| 2.4 · Primera imagen real | Falta el comprobante de proveedor y la aceptación del titular. | **Pendiente** |
| [2.5 · Lotes](../docs/JAUSERVICE_LOTES_FASE_02_5.md) | Autorización por versión, topes por marca y proveedor, sondeo de cola, conciliación y aviso interno. | Simulación verificada. Aceptación alojada pendiente |
| 2.5.1 · Diagnóstico | Revisión creativa y técnica de captura, catálogo, parrillas y funciones reutilizables. | Realizado. Dio paso al estudio local |
| [2.5.2 · Estudio y catálogo](../docs/JAUSERVICE_ESTUDIO_FASE_02_5_1.md) | Planificación local, parrillas configurables, cuatro vistas, versiones y verificación comercial por marca. | Implementada y probada en local. Pendiente de aceptación |
| 2.5.3 · Composición y memoria | Base parcial de capas, recursos, versiones y preferencias. Faltan biblioteca contextual, comparación de artes finales y validación de reutilización por marca. | Propuesta pendiente de aprobación |
| 2.6 · Agentes especializados | Dante Valerio para estrategia, Community Manager para planificación y redacción, Elías Vértice para arte y Analista para validación. | Prevista. Los roles actuales aún no operan como agentes especializados |
| 2.7–2.8 · Calendario y redes | Programación, publicación aprobada y seguimiento por canal. | Previstas |
| 3.0–3.2 · Atención y ventas | Conversaciones, calificación, cotización revisada y seguimiento. | Previstas |

## Cómo funciona hoy

1. **Identidad de marca.** Laravel resuelve titular → proyecto → marca. El identificador de negocio de la interfaz solo tiene sentido dentro de la cuenta. La integración usa el UUID de marca. La colaboración financiera y los permisos creativos se administran por separado.
2. **Conocimiento autorizado.** Una preferencia requiere aprobación y vigencia. La memoria local se separa por marca, actor, finalidad y destino. Una retirada impide usar la fuente aunque siga pendiente la limpieza del índice. La memoria vectorial y la inferencia siguen fuera de esta entrega.
3. **Acceso externo.** La identidad técnica necesita una concesión vigente para esa marca, finalidad y operación. JauService comprueba titularidad, políticas y aprobación en cada lectura. Leer identidad visual, generar imágenes y utilizar originales son permisos independientes.
4. **Revisión humana.** En **Marketing y Automatización → Integraciones → conexión → Accesos por marca → Vista previa**, el titular puede cotejar el resumen con el JSON. Si cambia la huella del contenido sujeto a revisión, la API exige una nueva aprobación. Los motivos de exclusión quedan en el panel.
5. **Verificación manual.** n8n consulta primero la identidad y después el contexto. El resumen final muestra estado, UUID de marca, revisión y tres conteos. Los nodos intermedios reciben más información que el resumen.
6. **Parrilla comercial.** En Marketing → marca → Campañas → Parrillas, el titular elige una propuesta por pieza. La salida a un proveedor exige una autorización propia, revisión del prompt y confirmación de gasto. La aprobación editorial se mantiene separada de cualquier publicación.

## Evidencia de las entregas

Resultados históricos de las suites completas documentadas en cada fase. Cada fila corresponde a una revisión diferente. Las cantidades indican pruebas superadas sobre el total y no se suman entre fases.

| Fase | SQLite | MySQL | Evidencia específica |
| --- | ---: | ---: | --- |
| 1 | 151/151 | 151/151 | 8 pruebas de marketing |
| 1.1 | 161/161 | 161/161 | 15 pruebas de marketing |
| 2.1 | 175/175 | 174/175 | 9/9 de memoria en cada motor |
| 2.2 | 183/183 | 182/183 | 8/8 de lectura en cada motor y pruebas del panel con datos ficticios |
| 2.2.1 | 258/258 | 257/258 | 80/80 de lectura y filtrado en cada motor. Panel revisado a 360 y 1280 px |
| 2.3 | 266/266 | 266/266 | 4 827 comprobaciones por motor. Migraciones reversibles, pruebas de proveedor simulado y doce descargas desde Chrome |
| 2.5 | 282/282 | 281 correctas, 1 omitida | 5 160 y 5 155 comprobaciones. La prueba exclusiva de SQLite se omite en MySQL. El ciclo de migraciones se verificó por separado en ambos motores. |
| [2.5.2 · Estudio](../docs/JAUSERVICE_ESTUDIO_FASE_02_5_1.md) | 288/288 | 287 correctas, 1 exclusiva de SQLite omitida | 5 385 y 5 380 comprobaciones. Chrome en escritorio y móvil, restauración de versiones, exportaciones, concurrencia y saldo compartido. |

**Cotizaciones.** La revisión `09e2b19` fijó el orden de los campos públicos en [ClientJob](../app/Models/ClientJob.php) y agregó [pruebas de regresión](../tests/Feature/ClientJobTest.php). La suite completa de la fase 2.3 pasó en MySQL 8.4.13, incluido el caso histórico de revocación del enlace.

**Despliegue.** Las pruebas documentadas de migración y reversión de campañas, agrupación, lotes y estudio se hicieron en bases desechables. Verificar el estado de las bases de trabajo y producción antes de desplegar.

## Próximas decisiones y criterios de cierre

### 1. Revisar el estudio 2.5.2 y delimitar 2.5.3

- [x] Preparar doce publicaciones, comparar A–D y A/B, reordenar, modificar y restaurar una pieza en local.
- [x] Comprobar con datos de prueba el aislamiento por marca, la caducidad de promociones y la protección de aprobadas.
- [ ] Revisar cuatro filas con catálogo validado. Verificar una oferta y dos complementarias por fila, contraste, legibilidad móvil, variedad de escenas, logotipo y condiciones.
- [ ] Registrar las correcciones aceptadas y decidir el alcance de la biblioteca de referencias, capas y memoria de 2.5.3 antes de avanzar a los agentes.

### 2. Aceptar la primera imagen y después el lote

- [x] Probar el brief con seis bocetos, edición, aprobación individual y descargas.
- [x] Crear y comprobar el borrador remoto independiente sin activar proveedores.
- [ ] Cotejar Express Plus con el catálogo vigente. La galería de P03 carece de respaldo en el catálogo base y bloquea la aprobación. Confirmar también el logotipo autorizado.
- [ ] Confirmar versión alojada, migraciones aplicadas, volumen privado de marcas, cuota de API y vigencia de las credenciales creativas en n8n.
- [ ] Autorizar una imagen P01A con el límite de una solicitud. Comprobar resultado y gasto siguiendo la [guía de activación](../docs/JAUSERVICE_PARRILLA_FASE_02_3.md).
- [x] Verificar las colas automáticas con proveedores simulados y dos procesos concurrentes en MySQL.
- [ ] Tras aceptar 2.4, registrar el UUID del trabajo piloto, tarifas y límites mensuales por marca y proveedor. Sin ellos se bloquea la autorización automática.
- [ ] Verificar credencial por parrilla, retención efectiva y origen alojado. Ensayar una sola variante y confirmar el coste antes de habilitar el sondeo.
- [ ] Autorizar por separado solo las faltantes. Las cinco restantes corresponden exclusivamente al piloto de tres piezas con dos variantes y P01A ya generada.

### 3. Aceptar la lectura de una marca

- [ ] Confirmar el estado del esquema en el entorno del piloto y los cuatro controles de guardado descritos en la [auditoría](JAUSERVICE_AUDITORIA_N8N_MCP.md#retencion).
- [ ] Revisar la identidad, la marca, las políticas y la proyección con el titular. Registrar la revisión aprobada sin copiar el contenido sensible.
- [ ] En una prueba autorizada, cotejar el resumen de n8n con la vista previa de la misma marca y revisión. Seguir los [criterios de aceptación](JAUSERVICE_AUDITORIA_N8N_MCP.md#aceptacion).
- [ ] Comprobar que otra marca sin concesión y la marca piloto tras revocar su acceso quedan bloqueadas. Documentar el resultado de cada caso.

### 4. Delimitar la consulta comercial externa

El estudio ya consulta el catálogo autorizado en local. Tras aceptar el piloto de lectura, definir el alcance externo con permisos propios y revisión del titular antes de cualquier comunicación. El objetivo operativo es que la consulta alojada funcione con la PC personal apagada.

### 5. Evaluar calendario y publicación

La fase 2.5 llega hasta la revisión y descarga del resultado. Siguen pendientes el calendario, publicación, medición y seguimiento de conversaciones. La ficha comercial conserva la palabra clave y pregunta inicial para una decisión posterior sobre CRM y atención comercial. No hay respuestas automáticas.

El [plan comercial](JauService_Roadmap.html#ventas) cubre 90 días del 22 de diciembre de 2026 al 21 de marzo de 2027. Se comprobaron 42 bloques que suman 38 horas y tres ciclos que suman 2 350 MXN de pauta condicional y 650 MXN de reserva. El máximo previsto de 3 000 MXN es independiente del presupuesto de proveedores en USD. Las fechas, metas e importes son de planificación. No acreditan publicaciones, gastos ni ventas.

## Referencias de trabajo

Las especificaciones originales de [memoria 2.1](JauService_Codex_Fase_2_1.md) e [integración 2.2](JauService_Codex_Fase_2_2.md) conservan los requisitos de partida. Los informes técnicos de las fases están en `docs/`. Para continuar el piloto se conservan la [plantilla en context](JS-INT-001-Verificar-contexto.json) y la [referencia del proyecto](../docs/n8n/JS-INT-001-Verificar-contexto.json), idénticas al cierre de esta revisión.
