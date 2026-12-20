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
