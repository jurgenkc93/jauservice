# Estudio creativo 2.5.3 · Composición y dirección artística

30 de diciembre de 2026 · Implementación local sobre `5d71c0f` · Aceptación de C01 pendiente

[Avances](../context/JAUSERVICE_AVANCES_ROADMAP.md) · [Roadmap y mosaico de Elías](../context/JauService_Roadmap.html#visual) · [Transferencia](../context/JAUSERVICE_TRANSFERENCIA_2_5_3.md) · [Base de 2.5.2](JAUSERVICE_ESTUDIO_FASE_02_5_2.md)

## 1. Diagnóstico técnico

El titular confirmó una fotografía real de P01A para «Presencia digital para negocios locales · C01», parrilla «C01 · Piloto OpenAI · 12 publicaciones». Informó del modelo `gpt-image-2.5-flare` y una imagen de 1024 × 1536. Esta revisión usó el código local y el mosaico incluido en el roadmap. No se consultaron imágenes privadas, cobros, credenciales ni ejecuciones de producción.

El origen de la superposición estaba en `public/js/creative.js`. Al recibir una foto, el camino con `card.layout` la recortaba en una franja de 580 o 586 píxeles de los 1350 disponibles, cerca del 43 % de la altura. El dibujo del dispositivo se ejecutaba después, al detectar un dispositivo en el plan, incluso cuando había una foto. Se mantenían los paneles del boceto. El camino anterior también protegía grandes zonas con color. La estructura venía de un conjunto reducido de distribuciones en GridPlanner. El proveedor ya entregaba una fotografía vertical. El recorte y la ilustración se añadían durante el montaje local.

Se revisaron también los adaptadores y la construcción de instrucciones. OpenAI conserva la petición vertical de 1024 × 1536 y la calidad configurada. Gemini conserva la proporción 4:5. El formato de publicación y la zona segura se resuelven en Canvas. Este corte no cambia proveedor, coste, calidad contratada ni interfaz de n8n.

## 2. Recorrido y arquitectura

1. Al preparar una parrilla se genera el brief maestro con contexto autorizado. El usuario puede consultarlo, solicitar una propuesta independiente o aprobarlo. Se mantiene el recorrido de captura mínima.
2. Abrir una publicación permite alternar entre boceto, original, diseño final y comparación. El boceto usa los campos gráficos de la primera versión cuando existe. Se omiten importes históricos y se distingue una reconstrucción cuando la variante ya nació con imagen. Las versiones anteriores se consultan desde el historial mediante vista previa antes de recuperar.
3. **Cambiar composición y ajustar encuadre** ofrece vista previa, formato, tipografía, márgenes, foco, zoom y controles de capa opcionales. **Guardar diseño sin gasto** crea una versión local. Para conservar intacta una aprobada, crear una variante a partir del original.
4. **Editar textos** permite corregir la redacción. Para actualizar un importe, modificar primero la fuente autorizada y solicitar «Mantén el diseño y cambia únicamente el precio». Se revisa la propuesta antes de aplicar. El catálogo conserva autoridad sobre moneda, importe, términos y vigencia.
5. La nueva imagen o una redacción externa pasan por la vista previa del gasto, consentimiento y cola de 2.5.2. Cambiar la modalidad gráfica por sí solo no inicia una petición. No hay publicación automática.

| Operación | Archivo y versiones | Consumo |
| --- | --- | --- |
| Encuadre, composición, textos locales y formato | Nueva versión sobre el archivo privado | Ninguno |
| Una a tres alternativas de composición | Variantes independientes con una referencia al mismo archivo, hasta cuatro por pieza contando las existentes | Ninguno |
| Nuevo boceto o variante de concepto | Parte del contexto de la pieza. Se puede solicitar una foto aparte | Ninguno al crear |
| Generar texto o imagen y regenerar | Solicitud independiente con autorización previa y trazabilidad | Externo según adaptador y presupuesto |
| Creativa completa | Requiere generar un nuevo original para incorporar titular y apoyo en los píxeles. Se comprueban manualmente los textos y el producto | Externo solo al autorizar la generación |

### A–C · Imagen y capas

- `template` conserva los bocetos y la plantilla clásica 4:5. Las aprobaciones antiguas sin configuración mantienen la presentación histórica. Una plantilla nueva evita ilustrar otro dispositivo sobre una fotografía.
- `hybrid` es la selección inicial para fotografía salvo preferencia o restricción de marca. El original se escala proporcionalmente. Un muestreo de bordes de 32 × 40 estima la región de interés. El usuario puede corregir horizontal, vertical y zoom. Se emplean degradados locales, jerarquía de textos y logo original cuando está disponible.
- `generative` es opcional. El prompt solicita el anuncio y la tipografía principal. El logo, las condiciones, los importes y la llamada se mantienen deterministas. La traza distingue una imagen generativa de una fotografía previa. Se exige confirmación humana adicional para aprobar. El texto integrado en píxeles requiere una fuente limpia para poder sustituirlo sin regenerar.
- Las doce disposiciones son `full_bleed`, `editorial_left`, `editorial_right`, `hero_bottom`, `hero_top`, `price_focus`, `product_showcase`, `lifestyle`, `device_showcase`, `minimal`, `dark_premium` y `light_commercial`. Se alternan según precio, producto, dispositivo, función e historial. La regla editorial de una oferta y dos complementos se subordina al plan y al catálogo.
- Las capas son base, foto, recorte, contraste, decoración, mockup de boceto, logo, titular, apoyo, precio, CTA y condiciones. La geometría se expresa en porcentajes. Las propiedades aplicables incluyen visibilidad, dimensiones, posición, escala, opacidad, giro, alineación, color, prioridad, bloqueo y ajuste del texto. Hay límites de orden y de visibilidad para proteger información obligatoria. Los controles fotográficos se aplican a la composición con foto. La plantilla clásica conserva su propia geometría.

### D–F · Referencias, dirección y memoria

`creative_campaigns.brief.master` contiene esquema, versión, aprobación, concepto, objetivo, arte, luz, paleta, fuentes, personas, producto, mockups, distribución, ritmo, referencias, prohibiciones, variación, continuidad y aceptación. Las revisiones aceptadas conservan el brief previo en `master_history`. Una parrilla antigua se abre sin escritura. Se incorpora la dirección al adoptar el diseño o autorizar una generación compatible. Los trabajos en curso impiden sustituir el brief.

Cada elemento de `cards` contiene `intent` y `composition`. `execution` conserva la instrucción, huella, identidad, campaña, estrategia, brief, intención, referencias, proveedor, modelo y composición de la solicitud. Al recibir una imagen se registra `original` con dimensiones, fecha y procedencia. La conciliación usa el trabajo de origen. Los diseños locales comparten la ruta del disco privado del servidor. Las vistas reciben URL autorizadas por marca, titular, parrilla, variante y versión. Los archivos previos y sus aprobaciones se conservan en el historial.

Se reutilizan `marketing_campaigns`, `creative_campaigns`, `creative_post_versions`, `creative_jobs`, `creative_batches`, las políticas, recursos, preferencias, catálogo y configuración creativa de marca. Las propuestas temporales están asociadas a usuario y revisión. Una aprobación guarda composición y alcance comercial. Un rechazo registra motivo, fotografía, paleta y referencias. Una sugerencia necesita aprobación separada para convertirse en memoria permanente y puede archivarse.

El orden de autoridad es política → identidad → catálogo → estrategia → brief → publicación → lámina → variante → instrucción compatible. La intención conserva posición, vecinas, producto, función y mensaje. La solicitud de una sola pieza utiliza el mismo contexto que el lote. Cambiar la dirección marca las piezas anteriores para revisión. La adopción es individual. Las aprobadas se conservan al aprobar un nuevo brief.

El contrato de `Composition::patch` acepta solo claves y rangos permitidos, fuentes y colores autorizados. Se aplica al editor y a las instrucciones locales. Ejemplo de propuesta compatible con esquema 1 para una foto híbrida

```json
{"mode":"hybrid","preset":"editorial_left","layers":{"crop":{"x":68,"y":54,"scale":1.1},"logo":{"scale":0.7}}}
```

Las instrucciones no reciben control de archivos, políticas, campaña, modelo, aprobaciones ni precios. «Reduce el tamaño del logotipo», «Coloca el precio en la parte inferior» y «Genera tres composiciones con esta misma fotografía» se resuelven localmente cuando son aplicables. Para otra dirección se puede proponer «Luz cálida y dirección aspiracional» o «Actualizar» en el brief. El intérprete reconoce expresiones acotadas.

La supervisión previa verifica contexto, modalidad, restricciones reconocidas, autorización, vigencia comercial y referencias. Tras la entrega se comprueban archivo, dimensiones y metadatos. El análisis de la parrilla señala dirección pendiente, proximidad de escenas, repetición, color y tipografía. Canvas avisa de cruces, tamaño y contraste por muestreo. Las alertas orientan la revisión humana. El mapa de roles de ArtDirection prepara la fase 2.6. Ningún agente actúa o aprueba por su cuenta.

## 3. Evidencia visual

![Antes y cinco alternativas sobre el mismo recurso](capturas/estudio-253/comparativa.png)

[Fuente simulada](capturas/estudio-253/fuente-simulada.png) · [Antes reproducido](capturas/estudio-253/antes.png) · [Titular](capturas/estudio-253/titular.png) · [Degradado](capturas/estudio-253/degradado.png) · [Precio](capturas/estudio-253/precio.png) · [Editorial](capturas/estudio-253/editorial.png) · [Minimalista](capturas/estudio-253/minimalista.png)

[Comparador de escritorio](capturas/estudio-253/comparar-1440.png) · [Comparador móvil](capturas/estudio-253/comparar-390.png)

El banco de pruebas recorta el portátil de la florería del mosaico incluido y extiende el entorno en Canvas a 1024 × 1536. El fotograma anterior reproduce el comportamiento histórico con la misma fuente. La cápsula usa un marcador de demostración sin importe. La referencia aporta criterios visuales, nunca hechos comerciales.

En la revisión visual del montaje anterior, el dibujo tapa buena parte de la pantalla y las bandas recortan el entorno. En los cinco PNG nuevos la foto llena el lienzo y aparece un solo portátil. El titular superior conserva la luz de la escena y la opción con degradado da más contraste. La editorial deja el texto a la izquierda y sombrea levemente el extremo de la pantalla. Se redujo esa sombra y se suavizó la prolongación de la mesa tras la primera inspección. La minimalista favorece titulares cortos. El recorte ampliado pierde detalle, especialmente en la pantalla. En móvil la comparación reduce el tamaño del texto, por lo que conviene abrir cada vista para la revisión fina.

## 4. Verificación local

| Comprobación | Resultado |
| --- | --- |
| PHPUnit completo, SQLite aislado | 303 pruebas y 6042 aserciones correctas |
| CreativeCampaignTest, MySQL temporal 8.4.13 | 39 correctas, 1308 aserciones, una prueba omitida exclusiva de SQLite |
| tests/browser-creative.cjs | Dos cuentas, otra marca, móvil, escritorio, campañas, cuatro parrillas, 24 propuestas, aprobación, edición, PNG y TXT |
| tests/browser-batches.cjs | Dos procesos y proveedores simulados, una reserva concurrente, entrega, conciliación, cancelación parcial, comparación a 390 y 1440 px, variante local y descarga idéntica byte a byte |
| tests/composition-art.cjs | Original intacto, seis PNG distintos a 1080 × 1350, cinco híbridas a cobertura geométrica del 100 %, sin ilustración, tres formatos, modalidades y advertencia ante cruce provocado. Cero solicitudes HTTP externas |

Los cinco casos nuevos de CompositionStudio cubren doce intenciones con un concepto, edición y aprobación independientes del brief, conflicto de instrucciones, actualización desde catálogo y posterior cambio de fotografía, parrilla anterior, alternativas sobre una aprobada, restauración, regeneración de una pieza, trazabilidad e independencia de memoria. Los escenarios de proveedores usan respuestas simuladas y bases desechables. El banco visual se reproduce con `node tests/composition-art.cjs` desde la raíz, con Playwright Core y Chrome ya disponibles. `TEST_CHROME` permite señalar otro ejecutable local. Los ensayos de navegador requieren los servidores aislados de `tests/serve-browser-tests.php`. Nunca apuntar las pruebas a una base con datos operativos.

## 5. Inventario de cambios

| Área | Archivos |
| --- | --- |
| app/Services/Creative | Nuevos ArtDirection.php, Composition.php, DesignEditor.php. Ajustados BatchAuthorization.php, BatchQueue.php, CreativeHistory.php, CreativeRevision.php, Dispatch.php, GridPlanner.php y Studio.php |
| app/Http/Controllers | CreativeCampaignController.php, CreativeJobController.php y EditorialController.php |
| public | js/composition.js nuevo, js/creative.js y css/creative.css |
| resources/views/marketing/creative | Nuevos design.blade.php y direction.blade.php. Ajustados base.blade.php, board.blade.php, order.blade.php y show.blade.php |
| tests | Feature/Concerns/CompositionStudio.php, Feature/CreativeCampaignTest.php, browser-batches.cjs y composition-art.cjs |
| Documentación | Esta guía, las diez imágenes de capturas/estudio-253, context/JAUSERVICE_AVANCES_ROADMAP.md, context/JauService_Roadmap.html y context/JAUSERVICE_TRANSFERENCIA_2_5_3.md |

## 6. Despliegue futuro sujeto a autorización

1. Confirmar versión instalada, copias recuperables de la base y originales, espacio y trabajos abiertos. Esperar a que concluyan las solicitudes activas. Validar previamente en un entorno aislado con proveedores simulados.
2. Comprobar con `php artisan migrate:status` las dependencias de [2.5.2](JAUSERVICE_ESTUDIO_FASE_02_5_2.md#4-migración), incluida `2027_01_11_000000_create_creative_brand_settings.php`. Esta entrega añade **cero migraciones, variables de entorno, servicios, paquetes de ejecución o workflows**. Si falta un requisito anterior, revisar su procedimiento por separado.
3. Publicar en una misma revisión los servicios, controladores, vistas, CSS y JS. Cargar composition.js antes de creative.js. Renovar cachés de vistas y de archivos estáticos según el procedimiento del entorno. Verificar que las fuentes de la marca estén disponibles en el navegador y que el logotipo original tenga permiso de uso local.
4. Probar una parrilla histórica y una nueva, permisos de otra cuenta, revisión del brief, coste, PNG, descarga original y restauración. Comparar una copia autorizada de C01 en local sin alterar la publicación. Revisar con el titular y Elías las doce piezas y las condiciones vigentes.
5. Conservar los controles de piloto, autorización y presupuesto existentes. JS-INT-001, JS-MKT-001 y JS-MKT-002 conservan el contrato. No importar JSON ni rotar accesos por este cambio. Cualquier prueba real requiere autorización y coste independientes.
6. Si la aceptación falla, detener nuevas solicitudes desde el procedimiento operativo y volver a la revisión previa de código y estáticos tras revisar los trabajos en curso. Conservar base, historial y archivos. El compositor anterior no interpreta las nuevas capas. Evitar editar esas piezas desde una revisión antigua.

## 7. Límites y pendientes

El muestreo local estima contraste y saliencia. La comprobación de caras, productos, fidelidad de logotipos, texto incrustado, restricciones semánticas y calidad artística corresponde a personas. La tipografía depende de disponibilidad y licencia. No existe análisis multimodal, editor completo de carruseles ni agentes ejecutándose. Se reserva el contexto de lámina inicial y se preparan las responsabilidades para 2.6. Las referencias privadas no se envían como archivos a los proveedores. Las publicaciones anteriores pueden carecer de prompt original, fecha o coste conciliado. La preparación de la modalidad generativa funciona con el contrato de imagen actual, pendiente de evaluación artística por proveedor. No se consultó ni modificó producción, no se consumió saldo y no se ejecutaron flujos reales.
