# Roadmap y tareas · Propuesta de experiencia

[Abrir el prototipo en el navegador](roadmap.html) · [Vista general](roadmap.png) · [Hito](roadmap-hito.png) · [Tareas de una actividad](roadmap-tareas.png) · [Móvil](roadmap-movil.png)

El diseño propone una vista de planeación por negocio o trabajo junto al [tablero de tareas existente](../task-board.md). El prototipo HTML se abre directamente, sin iniciar Laravel. Los ejemplos de fechas parten de la semana actual y los nombres e indicadores son ilustrativos. Al recargar se descartan las ediciones. No hay conexión a datos reales.

## Cómo probar la propuesta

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

## Reglas propuestas para integrar más adelante

- Mantener la relación entre actividad y tarea separada de las tareas madre y sus subtareas. Así se conserva la jerarquía actual. Una tarea compartida entre actividades conserva una sola identidad. La cifra general cuenta tareas únicas.
- Proponer el proyecto, las fechas y una etiqueta al crear la tarea. Abrir el editor actual para el resto de los campos. Al vincular una tarea existente se conservan sus fechas, estado, autoría, comentarios y subtareas. La lista del prototipo es una simulación simplificada.
- Reutilizar los permisos del espacio y proyecto. Solo ofrecer tareas visibles del mismo negocio y estados configurados por el propietario. El responsable de la actividad no cambia la autoría, los permisos ni la asignación de las tareas. En el diseño se admiten nombres de ejemplo. En una futura integración convendría seleccionar colaboradores autorizados y permitir «Sin asignar».
- Proponer avance manual mientras no hay tareas vinculadas. Con tareas, usar el promedio simple de sus avances directos. El último porcentaje se conserva al desvincular la última tarea. El avance del roadmap da igual peso a las actividades filtradas, aunque compartan tareas. Los hitos se confirman por separado.
- Mover una actividad conserva las fechas de las tareas y de su hito. El signo de exclamación señala conflictos para revisión. El prototipo amplía el horizonte del plan cuando un elemento se mueve fuera de este. Se impide acortar el intervalo general si deja elementos fuera.
- El prototipo permite simular varias planificaciones separadas. Para una integración real, consultar las tareas del proyecto permitidas desde el tablero, con independencia del roadmap que las originó.

El alcance de esta entrega se limita al diseño y sus capturas. No se modificaron las rutas, permisos, vistas de la aplicación, tareas, base de datos ni migraciones.
