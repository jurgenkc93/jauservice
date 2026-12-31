# Roadmap y tareas · Propuesta de experiencia

[Abrir el prototipo en el navegador](roadmap.html) · [Vista general](roadmap.png) · [Hito](roadmap-hito.png) · [Tareas de una actividad](roadmap-tareas.png) · [Móvil](roadmap-movil.png)

El diseño propone una vista de planeación por negocio o trabajo junto al [tablero de tareas existente](../task-board.md). El prototipo HTML se abre directamente, sin iniciar Laravel. Los ejemplos de fechas parten de la semana actual y los nombres e indicadores son ilustrativos. Al recargar se descartan las ediciones. No hay conexión a datos reales.

## Acceso desde Negocios y trabajos

[Vista del negocio con el plan activo](roadmap-negocio.png) · [Administración de roadmaps](roadmap-administracion.png) · [Resumen móvil](roadmap-negocio-movil.png)

En la aplicación local, con sesión iniciada, abre **Negocios y trabajos → Ver negocio / trabajo → Roadmaps**. El botón se encuentra bajo el nombre del negocio, junto a las acciones de edición e imagen. La vista de administración permite crear, consultar, editar y eliminar roadmaps de prueba. Cada negocio empieza sin planes.

1. Crea un roadmap con nombre y periodo. Marca **Activar y mostrar en la vista general** o utiliza **Activar** en el listado. La activación es manual e independiente de las fechas y el avance.
2. Abre **Gantt** para crear las actividades, hitos y tareas simuladas. Vuelve a la ficha con **Volver al negocio**.
3. Solo el plan activo aparece bajo el resumen financiero. Se muestran periodo, avance, tareas, hitos, siguiente compromiso y las primeras cuatro entradas del cronograma. Pulsa una entrada para editarla o **Abrir Gantt** para revisar todo el plan.
4. Al activar otro se pide confirmar el cambio y se conserva el anterior inactivo. Si se desactiva o elimina el activo, se oculta el resumen. El botón Roadmaps permanece disponible.

El acceso a Roadmaps está disponible en todos los entornos para usuarios con sesión y acceso al negocio. La vista sigue siendo un prototipo. Usa almacenamiento temporal del navegador por pestaña, cuenta, espacio y negocio. Recargar conserva los cambios de la pestaña si el navegador admite `sessionStorage`. Estos planes no se comparten con colaboradores ni se sincronizan. Los datos de ejemplo del HTML independiente no se incorporan a la ficha. Ambos recorridos utilizan el mismo componente de Gantt. La prueba `node tests/business-roadmaps.cjs` utiliza una ficha simulada con los scripts del espacio de trabajo, sin abrir una conexión a la base.

## JSON y ayuda de IA

En **Roadmaps → Importar JSON · IA** se crea un plan nuevo. Para modificar el seleccionado, abre **JSON e IA** desde su tarjeta o su Gantt. Admite archivos JSON y TXT, texto pegado y bloques de código de ChatGPT. La vista previa valida los cambios antes de aplicarlos. Desde **Ver y exportar** se descarga una copia para conservar fuera de la pestaña.

[Guía de importación y siete ejemplos](roadmap-json/README.md) · [Vista previa de cambios](roadmap-json/revision.png) · [Preparar instrucciones para IA](roadmap-json/asistente.png)

## Cómo probar el ejemplo independiente

1. Abre el menú junto al título **Roadmap de producto**. Elige **Nuevo roadmap** para comenzar en blanco o conserva el ejemplo. Define el periodo y el negocio o trabajo.
2. Crea un hito, por ejemplo «Aprobación de la parrilla». Indica la fecha en que debe cumplirse. El rombo abre el detalle, donde se revisan las actividades asociadas y se confirma el cumplimiento.
3. Añade una actividad y elige el hito relacionado cuando corresponda. El botón **+** de un grupo hereda la clasificación. Puedes escribir un pilar, área o responsable nuevo en el ejemplo.
4. Arrastra una barra para moverla, ajusta un extremo o edita las fechas en el detalle. El teclado admite flechas para mover, Alt para ajustar el inicio y Mayús para ajustar el fin. Escape cancela el arrastre.
5. Cambia entre **Gantt** y **Lista**. Agrupa por pilar, área o responsable. Los filtros y la búsqueda acotan la consulta. En móvil, desliza el calendario manteniendo visibles los nombres.
6. Abre el contador de tareas junto a una actividad. Prueba **Crear tarea** o **Vincular existente**. Edita el avance y vuelve al Gantt. Desvincular conserva la tarea disponible para volver a asociarla.

## Qué representa cada elemento

| Elemento | Ejemplo ilustrativo | Decisión de diseño |
| --- | --- | --- |
| Roadmap | Roadmap de producto | Plan y horizonte de un proyecto |
| Pilar | Estudio creativo | Línea estratégica o categoría |
| Área | Marketing | Equipo o función que realiza el trabajo |
| Responsable | Coordinación editorial | Persona o función a cargo del compromiso |
| Hito | Aprobación de la parrilla | Fecha puntual y confirmación explícita |
| Actividad | Diseñar la parrilla editorial | Bloque de trabajo con inicio, fin y avance |
| Tarea | Revisar textos y llamadas a la acción | Unidad operativa que puede continuar en el tablero actual |

El pilar, el área y el responsable son tres maneras de agrupar las mismas actividades. Una actividad puede tener varias tareas o ninguna. En esta propuesta puede contribuir a un hito y un hito puede reunir actividades de distintos pilares. No se exige que todas las actividades tengan hito.

## Eliminar elementos desde Gantt o Lista

Pulsa el fondo fuera de un panel para cancelar sin guardar. Desde el editor de tareas vuelves a la lista de la actividad. Si hay una confirmación sobre el editor, solo se cierra la confirmación.

Cada papelera abre una confirmación. Puedes cancelar o pulsar Escape sin perder lo que estabas editando.

- **Hito**. Las actividades asociadas se conservan y quedan sin hito.
- **Actividad**. Por defecto se conservan todas las tareas. Puedes marcar la casilla para eliminar también las que solo pertenecen a esa actividad. Las compartidas con otras actividades se mantienen.
- **Grupo**. La papelera del pilar, área o responsable muestra las actividades e hitos que coinciden con los filtros. Revisa los nombres antes de confirmar. Solo afecta los elementos enumerados, incluso cuando el grupo está plegado. El responsable y el área son etiquetas del plan.
- **Tarea**. Usa **Tareas del plan** para localizar también las que están sin actividad. **Eliminar tarea** la quita de todo el roadmap. Para quitar solo un vínculo, abre la tarea desde la actividad y pulsa **Desvincular sin borrar la tarea**.
- **Roadmap completo**. En el listado o dentro del plan, pulsa **Eliminar roadmap**. Se incluyen todas las tareas simuladas y los elementos ocultos por filtros. Si estaba activo, la ficha queda sin roadmap hasta que actives otro.

Para guardar una copia antes de borrar, abre **JSON e IA → Ver y exportar** en la ficha del negocio. No se modifica el tablero de tareas reales.

## Reglas propuestas para integrar más adelante

- Mantener la relación entre actividad y tarea separada de las tareas madre y sus subtareas. Así se conserva la jerarquía actual. Una tarea compartida entre actividades conserva una sola identidad. La cifra general cuenta tareas únicas.
- Proponer el proyecto, las fechas y una etiqueta al crear la tarea. Abrir el editor actual para el resto de los campos. Al vincular una tarea existente se conservan sus fechas, estado, autoría, comentarios y subtareas. La lista del prototipo es una simulación simplificada.
- Reutilizar los permisos del espacio y proyecto. Solo ofrecer tareas visibles del mismo negocio y estados configurados por el propietario. El responsable de la actividad no cambia la autoría, los permisos ni la asignación de las tareas. En el diseño se admiten nombres de ejemplo. En una futura integración convendría seleccionar colaboradores autorizados y permitir «Sin asignar».
- Proponer avance manual mientras no hay tareas vinculadas. Con tareas, usar el promedio simple de sus avances directos. El último porcentaje se conserva al desvincular la última tarea. El avance del roadmap da igual peso a las actividades filtradas, aunque compartan tareas. Los hitos se confirman por separado.
- Mover una actividad conserva las fechas de las tareas y de su hito. El signo de exclamación señala conflictos para revisión. El prototipo amplía el horizonte del plan cuando un elemento se mueve fuera de este. Se impide acortar el intervalo general si deja elementos fuera.
- El prototipo permite simular varias planificaciones separadas. Para una integración real, consultar las tareas del proyecto permitidas desde el tablero, con independencia del roadmap que las originó.

La integración en la ficha es una vista de diseño interactiva. Las rutas, permisos, tareas reales y base de datos permanecen intactos. No requiere migraciones.
