# Clientes y trabajos

Entra como superadmin y elige **Administración → Clientes y trabajos**. Cada cuenta administra su propia cartera en `/administracion/clientes`. Los colaboradores de negocios y los demás superadmins no ven los registros de otra cuenta.

1. En **Nuevo trabajo**, selecciona un cliente o registra uno. Puedes guardar un prospecto con la cotización vacía. Desde **Clientes** puedes editar sus datos, ver sus trabajos y registrar otro.
2. Elige el paquete con su modalidad y agrega servicios del catálogo o conceptos libres. Revisa los importes en MXN. Los precios fijos se sugieren y los rangos requieren que escribas el precio acordado. Los totales únicos y mensuales se muestran por separado.
3. Revisa el alcance, las condiciones de pago y la vigencia opcional. **Notas privadas** es solo para seguimiento interno. Guarda y abre **Ver PDF** para revisar la cotización. **Descargar PDF** genera el archivo en el navegador.
4. En **Compartir**, pulsa **Crear liga pública** para habilitar la consulta sin cuenta. Puedes copiar la dirección o abrir WhatsApp para elegir el destinatario. Para compartir fuera del equipo, genera la liga desde el dominio publicado.
5. En **Ver liga** puedes revocar el acceso. La vigencia incluye el día indicado hasta el fin del día en Ciudad de México. Sin fecha, la liga permanece activa hasta que se desactive, cambie la cotización o se elimine el trabajo. Los archivos ya descargados permanecen en manos del destinatario.

Cada trabajo conserva una cotización con folio propio. Al modificar sus datos públicos o reasignar el trabajo, la liga se desactiva y se requiere crear otra. Cambiar solo el estado o las notas privadas mantiene el enlace. Los cambios del catálogo no modifican los conceptos ni los precios guardados. Si corriges el nombre del cliente, vuelve a guardar el trabajo para actualizar el destinatario de su cotización.

La migración crea `quote_clients` y `client_jobs` en la conexión de Laravel. Las cantidades se almacenan en centavos. Se usa el catálogo existente y no se crean clientes de ejemplo. Las cotizaciones no registran ventas ni movimientos de efectivo.

Para validar, ejecuta `php vendor/bin/phpunit --filter ClientJobTest`. Para la prueba de navegador inicia `php tests/serve-browser-tests.php` y ejecuta `node tests/browser-jobs.cjs` en otra terminal. El servidor aislado utiliza el puerto 18080.

## Cotizador de proyectos

Desde **Cotizar proyecto** en la portada o en `/cotizador`, elige categoría, paquete y modalidad, revisa los adicionales y abre el resumen. Puedes guardar un borrador o emitir el documento y descargar su PDF. **Mis cotizaciones** pertenece a la cuenta activa. Para visitantes, el acceso dura lo que dure la sesión del navegador. Iniciar sesión cambia al historial de la cuenta.

Solo se aceptan cotizaciones formales vigentes. Si hay importes pendientes, rangos, un alcance abierto o un diagnóstico pagado por comprobar, se emite una estimación. El diagnóstico declarado debe estar en el rango del catálogo y reduce una sola vez el saldo del desarrollo. El sistema no procesa pagos. La gestión y la compra o renovación del dominio quedan fuera del cargo de conexión.

Cada emisión conserva sus partidas y condiciones en `interactive_quotes`. La vigencia incluye el último día en Ciudad de México. Si el mes de destino es más corto se usa su último día. Al vencer o cancelar, **Generar nueva versión** recupera las selecciones compatibles y consulta las tarifas actuales. Editar un borrador también recalcula la propuesta.

Como superadmin, abre **Administración → Cotizador** en `/administracion/cotizador`. Elige el paquete y su modalidad, luego selecciona los servicios del catálogo. Cada concepto se admite una vez por propuesta. Las cantidades están habilitadas solo para conceptos que admiten varias unidades. Se mantienen las condiciones automáticas y los ajustes previos de `quote_settings`. **Vigencia** permite modificar el plazo general para nuevas emisiones sin perder la tabla en curso.

El descuento por renglón puede ser un porcentaje o un importe fijo en MXN. Se aplica sobre el total de las unidades y se redondea al centavo. En cargos recurrentes se aplica en cada periodo. Para rangos, el porcentaje se aplica a ambos extremos y el descuento fijo no puede superar el mínimo. Los importes pendientes, los conceptos gratuitos y el abono del diagnóstico no admiten descuentos. La ruta pública no admite descuentos de visitantes.

Usa **Agregar propuesta** para comparar hasta diez alternativas. Cada una puede tener un paquete, modalidad y servicios diferentes. Los totales se presentan por propuesta y periodicidad. **Guardar borrador** permite retomar el trabajo y **Emitir cotización** conserva el desglose y las condiciones bajo un folio. Pulsa **Descargar PDF** en el documento para obtener todas las alternativas. Solo se puede aceptar una propuesta formal vigente.

Se reutilizan los campos JSON de `interactive_quotes`. Para la tabla administrativa, `selection.proposals` guarda las selecciones y descuentos y `snapshot.proposals` contiene los cálculos de cada opción. La aceptación se registra en `selection.acceptedProposal` con numeración desde 1. El asistente público y los documentos anteriores mantienen su estructura original. La tabla de propuestas no requiere migraciones adicionales.

La migración se instala con `php artisan migrate`. En una instalación que ya tenga catálogo no se necesita recargar datos. Ejecuta `php artisan test --filter=InteractiveQuoteTest` y, con el servidor aislado descrito arriba, `node tests/browser-calculator.cjs`.
