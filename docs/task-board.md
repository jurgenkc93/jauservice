# Tareas y colaboradores

`/tareas` y `/colaboradores` requieren iniciar sesión. Las tareas, subtareas, comentarios y accesos se guardan en la conexión activa de Laravel (SQLite local o MySQL en producción). No se cargan ejemplos ni se importan automáticamente los datos del prototipo visual anterior.

## Espacios y permisos

Cada cuenta conserva su espacio propio. El selector **Espacio** de la cabecera permite abrir aquellos que otra persona le haya compartido. La selección se guarda en la sesión; las solicitudes de tareas y negocios identifican además el propietario para evitar confundir cuentas entre pestañas.

El propietario busca una cuenta existente por su correo completo en **Colaboradores → Agregar colaborador**. Al agregarla, esa cuenta puede abrir el espacio sin correo, invitación ni aceptación. Si ya tenía una sesión abierta, basta con actualizar la página para que aparezca el espacio en la cabecera.

Los colaboradores pueden consultar los negocios, productos, ventas, movimientos, cortes, imágenes, árboles propios del propietario, recuerdos, documentos y todas las tareas. Pueden crear sus tareas y agregar comentarios. Cada tarea la editan su autor y el propietario; el propietario es quien modifica finanzas y administra los accesos. Las colaboraciones existentes en árboles familiares conservan sus permisos originales. Compartir un espacio no comparte a su vez los espacios de terceros a los que tenga acceso el propietario.

Los roles actuales (Usuario, Persona de confianza, Administrador y Superadmin) se muestran como información. Agregar colaboradores no modifica roles. La edición de roles conserva las restricciones del módulo Usuarios y sus API: solo Administrador y Superadmin, con las protecciones existentes de cuentas Superadmin.

**Quitar acceso** revoca las siguientes lecturas y escrituras del espacio y elimina su opción del selector al recargar. Las tareas y los comentarios de esa persona se conservan. Las cuentas bloqueadas o eliminadas no pueden acceder y no se pueden agregar como colaboradores activos.

## Tablero

- **Mis tareas** muestra las creadas por la cuenta actual; **Todas las tareas** incluye el espacio completo. **Tareas creadas por** filtra por una persona sin cambiar la identidad de quien guarda o comenta.
- **Kanban** presenta Por hacer, En curso, En revisión y Terminada. Arrastrar a otra columna guarda el nuevo estado. Terminar lleva el avance al 100%; reabrir desde Terminada lo restablece al 0%.
- **Gantt** tiene períodos de 2, 4 y 8 semanas. Mover la barra cambia ambas fechas conservando duración. Estirar un extremo cambia inicio o fin con precisión de un día y duración mínima de un día. Madre e hijas se mueven independientemente. Escape cancela sin guardar. Las tareas que solo sirven como contexto de una hija filtrada se identifican como Contexto.
- **Teclado en Gantt:** flechas mueven un día, Mayús + flechas ajusta el fin y Alt + flechas ajusta el inicio. Las fechas y el estado también se pueden modificar desde el detalle.
- **Jerarquía:** solo un nivel de subtareas y mismo negocio entre madre e hija. Una tarea con hijas no se puede convertir en hija ni trasladar a otro negocio. El avance es individual.
- **Comentarios:** solo existen después de crear la tarea. Autor y fecha se asignan en el servidor; el texto se muestra escapado. No hay campo de responsable.
- **Filtros:** texto sin distinguir acentos, proyecto, tipo, estado, prioridad, etiqueta, madre/hija, tarea madre, vencimiento, avance y fechas que se cruzan con el intervalo elegido.

El tablero se actualiza manualmente con **Actualizar tareas** y cada 30 segundos mientras esté visible y sin un detalle o arrastre abierto. El servidor controla versiones por tarea: un cambio simultáneo responde 409 y exige revisar los datos actuales. La aplicación no sobrescribe silenciosamente un cambio de otra sesión. Los arrastres se confirman con el servidor; un error restaura la visualización sin afirmar que se guardó.

## Instalación y verificación

Aplicar la migración aditiva, sin eliminar registros existentes:

```powershell
& C:/xampp/php/php.exe artisan migrate --force
```

La migración `2026_12_19_000000_create_workspace_tasks` agrega `workspace_collaborators`, `workspace_tasks` y `workspace_task_comments` con claves foráneas e identificadores únicos. Los comentarios usan un UUID de operación para evitar duplicados al reintentar. Las tareas nuevas también usan UUID; repetir una creación ya confirmada responde 409 y permite actualizar sin duplicarla.

Pruebas de permisos, aislamiento y persistencia: `php artisan test --filter=WorkspaceTasksTest`. Suite completa: `php artisan test`.

Para probar la interfaz con una base desechable, inicia `php tests/serve-browser-tests.php` y ejecuta `node tests/task-board.cjs`. Se verifican recarga desde base de datos, arrastres Kanban/Gantt, ambos extremos, comentarios, dos cuentas, subtareas, conflictos de edición, acceso a contenido compartido, revocación, filtros y ancho móvil. Las capturas se generan en `tmp/task-board/*-live.png`. El servidor de pruebas usa el puerto 18080 y nunca la base local del usuario.
