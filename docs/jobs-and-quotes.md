# Trabajos y cotizaciones

Un trabajo es el seguimiento operativo de un cliente; una cotización es el documento comercial emitido desde el cotizador. No son el mismo registro.

En **Nuevo trabajo**, elige ligar una cotización existente o generar una nueva. La segunda opción abre el cotizador en otra pestaña: emite la cotización, vuelve al trabajo y selecciona la propuesta. La lista se actualiza al regresar y también dispone de un botón de actualización. Solo se vinculan cotizaciones propias emitidas vigentes o aceptadas y propuestas formales con importes definidos. Cuando ya se aceptó una propuesta, debe elegirse esa misma. Los comparativos no se suman entre sí.

Los conceptos, descuentos, condiciones y vigencia vinculados proceden del documento guardado, no de importes enviados por el navegador. Los cambios de precios del catálogo no recalculan esa cotización. El historial del cotizador muestra los títulos de los trabajos vinculados. Los trabajos anteriores de captura manual no se convierten automáticamente en cotizaciones del cotizador.

La captura manual sigue disponible para prospectos y trabajos independientes. Permite descuentos por concepto, en pesos o porcentaje; el servidor valida que no superen el importe ni el 100 %. El descuento por porcentaje se redondea a centavos en cada concepto. El formulario, la tabla, la vista de cotización y el PDF muestran el descuento y el importe final, separados por periodo de cobro.

La tabla ofrece **Ver PDF**, **Descargar PDF** y **Eliminar trabajo**. La descarga se genera directamente en el navegador usando la biblioteca local existente, sin abrir otra pestaña. Eliminar un trabajo revoca su liga de cotización de trabajo y conserva la cotización del cotizador vinculada. **Eliminar cliente** solo está permitido cuando no tiene trabajos; primero hay que reasignarlos o eliminarlos. Ambas eliminaciones requieren confirmación y la revisión actual del registro y respetan el aislamiento por propietario.

El despliegue debe aplicar la migración `2027_01_04_000000_link_jobs_to_quotes`, que agrega dos columnas sin borrar registros. No se requiere una carga inicial de datos ni `migrate:fresh`.
