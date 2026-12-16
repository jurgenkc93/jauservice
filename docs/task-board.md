# Tareas y colaboradores

`/tareas` y `/colaboradores` requieren iniciar sesión. Las tareas, subtareas, comentarios y accesos se guardan en la conexión activa de Laravel (SQLite local o MySQL en producción). No se cargan ejemplos ni se importan automáticamente los datos del prototipo visual anterior.

## Espacios y permisos

Cada cuenta conserva su espacio propio. El selector **Espacio** de la cabecera permite abrir los proyectos que otra persona le haya compartido. La selección se guarda en la sesión; las solicitudes identifican además el propietario y el servidor limita todos los resultados a los proyectos autorizados.

El propietario selecciona un negocio o trabajo en **Colaboradores** y utiliza **Invitar colaborador**, buscando una cuenta existente por su correo completo. La misma lista y los controles de invitación y revocación están dentro de **Ver negocio / trabajo → Colaboradores**. El acceso es inmediato, sin envío de correo ni aceptación. Si la otra persona ya tenía una sesión abierta, basta con actualizar la página para que aparezcan los proyectos compartidos en la cabecera.

Los colaboradores solo pueden consultar el negocio o trabajo asignado, sus productos, ventas, movimientos, cortes, imágenes y tareas asociadas. Pueden crear tareas dentro de ese proyecto y agregar comentarios. Cada tarea la editan su autor y el propietario; el propietario es quien modifica finanzas y administra los accesos. Otros proyectos y las tareas sin proyecto permanecen privados. La autoría de una tarea no permite recuperarla o moverla después de perder acceso a su proyecto.

El árbol familiar, sus recuerdos y documentos mantienen exclusivamente sus permisos de colaboración familiar. Invitar a un negocio nunca concede acceso a la familia. Tampoco se comparten proyectos de terceros a los que tenga acceso el propietario.

Los roles actuales (Usuario, Persona de confianza, Administrador y Superadmin) se muestran como información. Agregar colaboradores no modifica roles. La edición de roles conserva las restricciones del módulo Usuarios y sus API: solo Administrador y Superadmin, con las protecciones existentes de cuentas Superadmin.

**Quitar acceso** revoca las siguientes lecturas y escrituras únicamente del proyecto seleccionado. Los permisos de otros negocios no cambian. Cuando deja de haber proyectos compartidos de un propietario, desaparece su opción del selector al recargar. Las tareas y comentarios históricos se conservan. Las cuentas bloqueadas o eliminadas no pueden acceder y no se pueden agregar como colaboradores activos.

## Tablero

- El tablero abre en **Todas las tareas**. En el espacio seleccionado, Kanban y Gantt muestran las tareas y subtareas de todos los autores de cada proyecto al que tienes acceso. Cada tarea indica quién la creó. Las tareas sin proyecto solo aparecen en el espacio de su propietario.
- En el detalle del negocio o en **Colaboradores**, **Ver tareas del proyecto** abre el tablero filtrado por ese negocio. **Ver sus tareas** añade el filtro por autor. Al crear una tarea se preselecciona el proyecto filtrado.
- **Mis tareas** filtra por tu cuenta. **Tareas creadas por** permite elegir otra persona. **Todas las tareas** quita el filtro de autor y conserva el proyecto seleccionado. **Limpiar filtros** restablece el tablero completo. Estos filtros no cambian la identidad de quien guarda o comenta.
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

La migración `2026_12_20_000000_scope_collaborators_to_businesses` agrega `business_collaborators`, con una membresía única por proyecto y usuario. Convierte cada acceso general anterior en accesos a los proyectos existentes de ese propietario. No concede permisos para proyectos futuros ni para familia. La tabla anterior se conserva como archivo y ya no autoriza acceso; nuevas invitaciones y revocaciones operan únicamente sobre la tabla por proyecto.

Pruebas de permisos, aislamiento y persistencia: `php artisan test --filter=WorkspaceTasksTest`. Suite completa: `php artisan test`.

Para probar la interfaz con una base desechable, inicia `php tests/serve-browser-tests.php` y ejecuta `node tests/task-board.cjs`. Se verifican recarga desde base de datos, arrastres Kanban/Gantt, ambos extremos, comentarios, dos cuentas, subtareas, conflictos de edición, acceso a contenido compartido en ambos sentidos, revocación, filtros y ancho móvil. Las capturas se generan en `tmp/responsive-review/task-board/*-live.png`. El servidor de pruebas usa el puerto 18080 y nunca la base local del usuario.

### Revisión de migraciones y pantallas

`php tests/workspace-migrations.php` crea SQLite en memoria y comprueba instalación, actualización desde el esquema anterior con usuarios/proyectos/tareas/subtareas/comentarios, conservación de registros, permisos migrados sin duplicados, proyectos futuros privados, revocaciones, rollback con datos y reaplicación. Para MySQL usa `--mysql` con `TEST_DB_*` apuntando a una base dedicada **vacía** cuyo nombre termine en `_test` o `_testing`; el script rechaza una base ya poblada. La prueba de ciclo de migraciones SQLite está incluida en CI.

El `down()` de tareas desvincula las referencias padre/hija justo antes de eliminar sus tablas: SQLite aplica la restricción autorreferenciada también durante `DROP TABLE`. Esa operación solo ocurre al revertir toda la función de tareas; el arranque y las migraciones normales no modifican las relaciones existentes.

Con el servidor de navegador aislado, `node tests/workspace-responsive.cjs` comprueba 11 vistas en 320, 360, 390, 650, 768, 1024, 1280 y 1600 px. Incluye nombres, correos, títulos y etiquetas extensos, formularios, invitaciones, colaboradores, negocios, movimientos, familia, Kanban y Gantt. Verifica desbordamiento de página, ancho útil de nombres y contenedores. El desplazamiento interior de tablas, tableros y árbol interactivo es intencional. Genera capturas y `tmp/responsive-review/report.json`.

`node tests/workspace-touch.cjs` usa emulación táctil a 390 px y comprueba que cambiar una columna y estirar una barra de Gantt guarda los cambios sin abrir detalles por accidente. Ambas pruebas usan cuentas y datos temporales, sin tocar la base local normal.
