# JauService · Avances de automatización multimarca

**Corte del 27 de diciembre de 2026** · Fase 2.3 sobre `09e2b19` · [Auditoría de n8n](JAUSERVICE_AUDITORIA_N8N_MCP.md) · [Entrega 2.3](../docs/JAUSERVICE_PARRILLA_FASE_02_3.md)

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
| [JS-MKT-001](../docs/n8n/JS-MKT-001-Parrilla.json) | Nueve nodos y nueve conexiones verificados por MCP. Programación y guardado de ejecuciones desactivados. Sin credenciales asignadas. | Borrador remoto inactivo y sin ejecutar |

## Cómo funciona hoy

1. **Identidad de marca.** Laravel resuelve titular → proyecto → marca. El identificador de negocio de la interfaz solo tiene sentido dentro de la cuenta. La integración usa el UUID de marca. La colaboración financiera y los permisos creativos se administran por separado.
2. **Conocimiento autorizado.** Una preferencia requiere aprobación y vigencia. La memoria local se separa por marca, actor, finalidad y destino. Una retirada impide usar la fuente aunque siga pendiente la limpieza del índice. La memoria vectorial y la inferencia siguen fuera de esta entrega.
3. **Acceso externo.** La identidad técnica necesita una concesión vigente para esa marca, finalidad y operación. JauService comprueba titularidad, políticas y aprobación en cada lectura. Leer identidad visual, generar imágenes y utilizar originales son permisos independientes.
4. **Revisión humana.** En **Marketing y Automatización → Integraciones → conexión → Accesos por marca → Vista previa**, el titular puede cotejar el resumen con el JSON. Si cambia la huella del contenido sujeto a revisión, la API exige una nueva aprobación. Los motivos de exclusión quedan en el panel.
5. **Verificación manual.** n8n consulta primero la identidad y después el contexto. El resumen final muestra estado, UUID de marca, revisión y tres conteos. Los nodos intermedios reciben más información que el resumen.
6. **Parrilla comercial.** En Marketing → marca activa → Parrilla comercial, el titular elige una propuesta por pieza. La salida a un proveedor exige una autorización propia, revisión del prompt y confirmación de gasto. La aprobación editorial se mantiene separada de cualquier publicación.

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

**Cotizaciones.** La revisión `09e2b19` fijó el orden de los campos públicos en [ClientJob](../app/Models/ClientJob.php) y agregó [pruebas de regresión](../tests/Feature/ClientJobTest.php). La suite completa de la fase 2.3 pasó en MySQL 8.4.13, incluido el caso histórico de revocación del enlace.

**Despliegue.** La fase 2.3 añade una migración para campañas y trabajos creativos. Se comprobó en bases desechables. El estado de las bases de trabajo y de producción requiere verificación antes de desplegar.

## Próximas decisiones y criterios de cierre

### 1. Aceptar la primera imagen real

- [x] Probar el brief con seis bocetos, edición, aprobación individual y descargas.
- [x] Crear y comprobar el borrador remoto independiente sin activar proveedores.
- [ ] Cotejar Express Plus con el catálogo vigente. La galería de P03 carece de respaldo en el catálogo base y bloquea la aprobación. Confirmar también el logotipo autorizado.
- [ ] Desplegar la aplicación y verificar el volumen privado de marcas, la cuota de API y las credenciales creativas separadas en n8n.
- [ ] Autorizar una imagen P01A con el límite de una solicitud. Comprobar resultado y gasto siguiendo la [guía de activación](../docs/JAUSERVICE_PARRILLA_FASE_02_3.md).
- [ ] Decidir por separado si se autoriza el lote completo. Mantener apagados la programación y los envíos.

### 2. Aceptar la lectura de una marca

- [ ] Confirmar el estado del esquema en el entorno del piloto y los cuatro controles de guardado descritos en la [auditoría](JAUSERVICE_AUDITORIA_N8N_MCP.md#retencion).
- [ ] Revisar la identidad, la marca, las políticas y la proyección con el titular. Registrar la revisión aprobada sin copiar el contenido sensible.
- [ ] En una prueba autorizada, cotejar el resumen de n8n con la vista previa de la misma marca y revisión. Seguir los [criterios de aceptación](JAUSERVICE_AUDITORIA_N8N_MCP.md#aceptacion).
- [ ] Comprobar que otra marca sin concesión y la marca piloto tras revocar su acceso quedan bloqueadas. Documentar el resultado de cada caso.

### 3. Definir la primera consulta comercial

Tras aceptar el piloto, delimitar una lectura comercial con permisos propios, catálogo vigente como fuente de precios y revisión del titular antes de cualquier comunicación. El objetivo operativo es que la consulta alojada funcione con la PC personal apagada.

### 4. Evaluar calendario y publicación

La fase 2.3 llega hasta la descarga. Siguen pendientes el calendario, publicación, medición y seguimiento de conversaciones. La ficha comercial conserva la palabra clave y pregunta inicial para una decisión posterior sobre CRM y atención comercial. No hay respuestas automáticas.

## Referencias de trabajo

Las especificaciones originales de [memoria 2.1](JauService_Codex_Fase_2_1.md) e [integración 2.2](JauService_Codex_Fase_2_2.md) conservan los requisitos de partida. Los informes técnicos de las fases están en `docs/`. Para continuar el piloto se conservan la [plantilla en context](JS-INT-001-Verificar-contexto.json) y la [referencia del proyecto](../docs/n8n/JS-INT-001-Verificar-contexto.json), idénticas al cierre de esta revisión.
