# JauService · Avances de automatización multimarca

**Actualización local del 29 de diciembre de 2026** · [Fase 2.5](../docs/JAUSERVICE_LOTES_FASE_02_5.md) sobre los cambios locales 2.3.1 de `ccc74f2` · [Auditoría de n8n](JAUSERVICE_AUDITORIA_N8N_MCP.md) · [Entrega 2.3](../docs/JAUSERVICE_PARRILLA_FASE_02_3.md)

### Revisión intermedia 2.5.1 · Estudio creativo

[Guía de uso y validación local](../docs/JAUSERVICE_ESTUDIO_FASE_02_5_1.md). Las campañas nuevas solicitan nombre, objetivo y periodo. La planificación inicial y las correcciones compatibles se resuelven localmente. La fase 2.6 se reserva para los agentes especializados. El piloto real 2.4 mantiene su aceptación independiente.

### Campañas y parrillas

Una campaña reúne la estrategia de la marca y puede tener varias parrillas independientes. Cada parrilla tiene nombre, canal, piezas y propuestas propias. Las parrillas históricas conservan las fechas opcionales. Las nuevas distribuyen las fechas dentro del periodo, sin activar publicaciones. La [migración de agrupación](../database/migrations/2027_01_08_000000_group_creative_grids.php) conserva los enlaces y las propuestas anteriores.

En **Marketing y Automatización**, abre una marca activa. Su menú lateral muestra primero **Campañas** en violeta. Al elegir una aparecen sus **Parrillas** en verde. **Añadir otra parrilla** reutiliza la estrategia. La opción **Ver todas las parrillas** reúne las de esa marca e indica la campaña de cada una. Ambos listados se paginan por separado.

La ficha empresarial, el editor, los paneles de gestión, la campaña, la parrilla y la revisión del lote comparten la barra superior y el lateral de la marca. En móvil se abre con **Menú de marca**. El acceso sigue limitado al titular para campañas y parrillas.

[Campaña abierta](../docs/capturas/marca-campanas-1440.png) · [Parrilla al desplazarse](../docs/capturas/marca-parrilla-1440.png) · [Menú en móvil](../docs/capturas/marca-parrillas-390.png)

La revisión local de navegación pasó las 282 pruebas de PHP con SQLite y cuatro recorridos de Chrome. Se comprobaron la ficha, los filtros por campaña, la persistencia de ambos menús y la autorización de lotes con dos parrillas sobre MySQL temporal y proveedores simulados.

### Lotes de parrilla · 2.5

El titular puede revisar y autorizar una selección, solo las faltantes, un reintento seguro o una regeneración individual. La credencial pertenece a la **parrilla**. La vista previa separa imágenes y textos. El avance distingue tareas terminadas de archivos recibidos y conserva reservas inciertas hasta conciliarlas. Los avisos de cierre se consultan en el lateral de la marca al abrir una campaña o ver todas las parrillas. Las propuestas siguen bajo revisión humana.

[JS-MKT-002 en n8n](https://n8n-kc.jauservice.com/workflow/aCKjEWxM2vey05NE) se creó por MCP como borrador inactivo, sin publicar ni ejecutar. Sus 11 nodos y 11 conexiones coinciden con la [plantilla](../docs/n8n/JS-MKT-002-Lotes.json). No se asignaron credenciales. El horario y la rama alternativa de OpenAI quedaron apagados.

### Próxima validación

**El siguiente hito es validar una sola imagen desde Hostinger con presupuesto confirmado.** La campaña «Que te encuentren y te escriban» completó el recorrido local desde la solicitud hasta la aprobación y las descargas con proveedores simulados. El borrador JS-MKT-001 quedó creado e inactivo en n8n. Quedan pendientes el despliegue, las credenciales y la prueba real. El piloto de lectura JS-INT-001 sigue intacto y conserva su propio proceso de aceptación.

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
| [2.5 · Lotes](../docs/JAUSERVICE_LOTES_FASE_02_5.md) | Autorización por versión, topes por marca y proveedor, sondeo de cola, conciliación y aviso interno. | Probado con simulaciones. Sin despliegue |
| [2.5.1 · Estudio creativo](../docs/JAUSERVICE_ESTUDIO_FASE_02_5_1.md) | Planificación local, parrillas configurables, cuatro vistas, revisiones y verificación comercial por marca. | Local, sin despliegue |
| 2.6 · Agentes especializados | Dante Valerio, Community Manager, Elías Vértice y Analista. | Pendiente |
| [JS-MKT-001](../docs/n8n/JS-MKT-001-Parrilla.json) | Nueve nodos y nueve conexiones verificados por MCP. Programación y guardado de ejecuciones desactivados. Sin credenciales asignadas. | Borrador remoto inactivo y sin ejecutar |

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

**Cotizaciones.** La revisión `09e2b19` fijó el orden de los campos públicos en [ClientJob](../app/Models/ClientJob.php) y agregó [pruebas de regresión](../tests/Feature/ClientJobTest.php). La suite completa de la fase 2.3 pasó en MySQL 8.4.13, incluido el caso histórico de revocación del enlace.

**Despliegue.** Las migraciones de campañas, agrupación y lotes se probaron solo en bases desechables. El estado de las bases de trabajo y de producción requiere verificación antes de desplegar.

## Próximas decisiones y criterios de cierre

### 1. Aceptar la primera imagen real

- [x] Probar el brief con seis bocetos, edición, aprobación individual y descargas.
- [x] Crear y comprobar el borrador remoto independiente sin activar proveedores.
- [ ] Cotejar Express Plus con el catálogo vigente. La galería de P03 carece de respaldo en el catálogo base y bloquea la aprobación. Confirmar también el logotipo autorizado.
- [ ] Desplegar la aplicación y verificar el volumen privado de marcas, la cuota de API y las credenciales creativas separadas en n8n.
- [ ] Autorizar una imagen P01A con el límite de una solicitud. Comprobar resultado y gasto siguiendo la [guía de activación](../docs/JAUSERVICE_PARRILLA_FASE_02_3.md).
- [x] Verificar las colas automáticas con proveedores simulados y dos procesos concurrentes en MySQL.
- [ ] Tras aceptar 2.4, registrar el UUID del trabajo piloto, tarifas y límites mensuales por marca y proveedor. Sin ellos se bloquea la autorización automática.
- [ ] Verificar credencial por parrilla, retención efectiva y origen alojado. Ensayar una sola variante y confirmar el coste antes de habilitar el sondeo.
- [ ] Autorizar por separado solo las faltantes. Con P01A ya generada, el lote de imágenes debe contener cinco variantes.

### 2. Aceptar la lectura de una marca

- [ ] Confirmar el estado del esquema en el entorno del piloto y los cuatro controles de guardado descritos en la [auditoría](JAUSERVICE_AUDITORIA_N8N_MCP.md#retencion).
- [ ] Revisar la identidad, la marca, las políticas y la proyección con el titular. Registrar la revisión aprobada sin copiar el contenido sensible.
- [ ] En una prueba autorizada, cotejar el resumen de n8n con la vista previa de la misma marca y revisión. Seguir los [criterios de aceptación](JAUSERVICE_AUDITORIA_N8N_MCP.md#aceptacion).
- [ ] Comprobar que otra marca sin concesión y la marca piloto tras revocar su acceso quedan bloqueadas. Documentar el resultado de cada caso.

### 3. Definir la primera consulta comercial

Tras aceptar el piloto, delimitar una lectura comercial con permisos propios, catálogo vigente como fuente de precios y revisión del titular antes de cualquier comunicación. El objetivo operativo es que la consulta alojada funcione con la PC personal apagada.

### 4. Evaluar calendario y publicación

La fase 2.5 llega hasta la revisión y descarga del resultado. Siguen pendientes el calendario, publicación, medición y seguimiento de conversaciones. La ficha comercial conserva la palabra clave y pregunta inicial para una decisión posterior sobre CRM y atención comercial. No hay respuestas automáticas.

## Referencias de trabajo

Las especificaciones originales de [memoria 2.1](JauService_Codex_Fase_2_1.md) e [integración 2.2](JauService_Codex_Fase_2_2.md) conservan los requisitos de partida. Los informes técnicos de las fases están en `docs/`. Para continuar el piloto se conservan la [plantilla en context](JS-INT-001-Verificar-contexto.json) y la [referencia del proyecto](../docs/n8n/JS-INT-001-Verificar-contexto.json), idénticas al cierre de esta revisión.
