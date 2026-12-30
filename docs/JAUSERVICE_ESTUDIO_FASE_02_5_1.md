# Estudio creativo · Revisión intermedia 2.5.1

[Captura del Feed con doce bocetos de prueba sin precios](capturas/estudio-251-mosaico.png). La captura muestra el recorrido local con datos de prueba y una instrucción explícita de omitir precios.

## Recorrido del titular

1. En Marketing, abre una marca activa y elige **Nueva campaña**. Indica nombre, objetivo y periodo. Las indicaciones son opcionales. **Preparar estrategia** consulta el contexto permitido, sin solicitar servicios externos.
2. Revisa la propuesta y los productos disponibles. Puedes modificar el público, propuesta, estrategia, indicador, CTA, distribución y canales. La dirección automática interpreta las indicaciones o propone una mezcla. Elige por separado el número de publicaciones y de una a cuatro variantes iniciales por publicación. El formulario propone una. El total se actualiza antes de guardar. La comparación de proveedores usa dos variantes con el mismo prompt. Las parrillas anteriores conservan A y B. La capacidad local predeterminada es 60, ajustable con `CREATIVE_GRID_CAPACITY`. Los topes de llamadas y gasto siguen siendo independientes.
3. **Aceptar estrategia y preparar parrilla** guarda los borradores. Abre la campaña para ver sus parrillas, fechas, canales y totales. Usa **Crear parrilla** en la campaña o **Añadir otra parrilla** en el menú. El nombre automático incluye número y fecha. En cada parrilla, el nombre de la campaña enlaza a la lista. La campaña conserva el periodo y la estrategia. Una nueva revisión de la estrategia se aplica a futuras parrillas y conserva los borradores anteriores. No se cambia mientras haya trabajos activos.
4. **Feed** presenta la selección actual o A como vista inicial. Usa las flechas o arrastra para ordenar. La fecha sigue a la pieza. Abre una miniatura para revisar las variantes disponibles. **Publicaciones** incluye el editor, la selección, las versiones, el prompt y las descargas. Elegir una variante no consume presupuesto.
5. **Comparación** muestra composiciones comerciales, aspiracionales, demostrativas y mixtas sobre el mismo contenido. **Análisis** indica distribución, escenas repetidas, presencia de logotipo y paleta, ajuste tipográfico y bloqueos comerciales. La revisión humana sigue siendo necesaria para el contexto, el mensaje, los derechos y la legibilidad de la imagen final.
6. Usa **Solicitar cambios en la parrilla** o **Editar o solicitar cambios**. El editor local reconoce indicaciones concretas sobre fondos claros u oscuros, variedad cromática, panadería, tienda, teléfono, computadora, énfasis en el precio y enfoque comercial. Admite también un titular o CTA literal tras el nombre del campo y dos puntos. Comprueba el antes y el después. Aplicar crea una nueva versión. Descartar conserva el original. Restaurar una versión antigua requiere revisar y aceptar otra propuesta. Un nuevo escenario puede requerir un nuevo fondo, que queda como boceto hasta su autorización.
7. Los cambios colectivos excluyen aprobadas, pendientes y variantes con cargos inciertos. Para sustituir una aprobada se requiere confirmación individual. **Proponer como preferencia** requiere permiso de retroalimentación y crea una propuesta pendiente en el panel existente. Solo las preferencias aprobadas y vigentes influyen en nuevas planificaciones.

## Otra imagen para una publicación

En **Feed**, pulsa **＋ Variante B** debajo de la imagen. También puedes abrir **Publicaciones** y crear una alternativa desde una variante concreta. Se conserva el texto, el producto, la fecha y el destino de la propuesta de origen. El nuevo boceto tiene su propio historial y queda por revisar. No modifica la selección ni la aprobación anterior. Cada publicación admite hasta cuatro variantes.

Si están habilitados los lotes y la credencial de la parrilla está vigente, **Revisar generación de P05B · 1 imagen** abre la vista previa solo para esa variante. Comprueba el prompt y el importe antes de autorizar. El piloto manual conserva su propia opción **Solicitud real para esta variante**. Ningún boceto genera una reserva al crearlo.

En una parrilla de doce publicaciones con una imagen por pieza, añadir una B a la quinta deja doce publicaciones y trece propuestas. Elegir B para el feed es una decisión aparte. Si A estaba aprobada, hay que confirmar la sustitución.

## Catálogo y referencias

En **Productos o servicios protagonistas** puedes elegir las fuentes ya autorizadas. Al revisar o editar la estrategia, **Usar inventario** permite seleccionar varios productos del propio negocio. Requiere permisos de uso local y comercial, moneda y confirmación. Se vinculan a la marca al guardar. Si trabajas sin inventario, escribe un producto o servicio por línea en el campo opcional sin precio. Estos nombres orientan los textos y las escenas. Para mostrar cifras o promociones sigue siendo necesaria una fuente comercial autorizada.

En **Catálogo y promociones** vincula únicamente fuentes verificadas, confirmando la moneda. El titular puede seleccionar productos de su propio proyecto. Las familias públicas de servicios requieren también el permiso de administración del catálogo. La recuperación automática de datos comerciales exige los permisos local y comercial. El sistema conserva las modalidades, el precio de presentación, el alcance, las restricciones y los adicionales. No importa descuentos de cotizaciones privadas.

Guarda las condiciones de una promoción y apruébalas en una segunda acción. Vincula la promoción a la pieza desde el editor. Se valida la marca, la referencia, su huella y la vigencia tanto hoy como en la fecha de publicación. Las cifras en el texto se contrastan con datos completos. La capa de precio usa el importe autorizado. Las afirmaciones fuera del vocabulario reconocido requieren revisión humana. Tras un cambio de catálogo, revisa el producto y guarda la ficha antes de volver a aprobar.

La [referencia conceptual](../resources/creative/mosaico-editorial-v1.json) define escenarios y distribución editorial. El archivo gráfico aprobado no estaba en el repositorio. Cuando esté disponible, corresponde incorporarlo como referencia de la marca con los derechos pertinentes. Las referencias autorizadas aparecen en el resumen de estrategia. Para componer con fotografías e ilustraciones se necesitan derechos independientes de uso local. Los originales se mantienen privados.

## Límites y operación

La planificación inicial utiliza reglas locales y los contextos autorizados. Los modelos externos conservan la autorización por trabajo o lote. En textos de parrillas nuevas con permiso visual se admite una propuesta de dirección A–D, sujeta a revisión. No se ejecutan agentes especializados de fase 2.6. La memoria semántica sigue simulada. No hay publicación automática.

La [migración aditiva](../database/migrations/2027_01_10_000000_expand_creative_studio.php) crea `creative_posts`, `creative_post_versions`, `brand_catalogs` y `catalog_promotions`. Reconstruye el orden inicial de las parrillas existentes sin modificar sus UUID, tarjetas o trabajos. El historial comienza con la versión disponible al actualizar. No se pueden reconstruir versiones que ya se habían sobrescrito. Eliminar las tablas nuevas descartaría historial, orden y vínculos comerciales. Resguardar esos datos antes de cualquier reversión de esquema.

La revisión se probó en entornos desechables. El despliegue, la migración de bases de trabajo y la activación de proveedores requieren una decisión posterior. Se mantienen los límites y la aceptación del piloto de la [fase 2.5](JAUSERVICE_LOTES_FASE_02_5.md).

## Pruebas

- [Pruebas del estudio](../tests/Feature/Concerns/EditorialStudio.php) y [lotes](../tests/Feature/Concerns/CreativeBatches.php) dentro de CreativeCampaignTest.
- [Recorrido en navegador](../tests/browser-creative.cjs) con la aplicación aislada de tests/serve-browser-tests.php.
- [Ciclo de migración](../tests/workspace-migrations.php) para SQLite y MySQL desechables.
- [Concurrencia](../tests/browser-batches.cjs) y [saldo compartido](../tests/browser-batch-budget.cjs) con servicios ficticios.

## Resultados de la revisión local

| Comprobación | Resultado |
|---|---|
| PHPUnit con SQLite en memoria | 288 correctas y 5 385 aserciones |
| PHPUnit con MySQL 8.4.13 temporal | 287 correctas, una exclusiva de SQLite omitida y 5 380 aserciones |
| Migración y reversión con datos anteriores | Correctas en SQLite y MySQL |
| Chrome en escritorio y móvil | Feed con doce publicaciones, comparación de cuatro direcciones, cambios revisables, orden, restauración, aprobación y exportaciones |
| Dos procesos y presupuesto compartido | Una reserva por trabajo y una única confirmación cuando el saldo solo cubre una parrilla |
| JS-INT-001, JS-MKT-001 y JS-MKT-002 | Contratos locales verificados con respuestas ficticias |

El primer entorno MySQL de prueba impidió crear los triggers de historial por la configuración del registro binario. Se repitió el ciclo con una instancia efímera separada, sin registro binario y sin conceder privilegios globales al usuario de la aplicación. Ninguna de estas pruebas modifica la configuración de bases de trabajo.
