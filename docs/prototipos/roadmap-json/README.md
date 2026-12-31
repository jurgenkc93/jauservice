# Roadmaps con JSON y ayuda de IA

La función se encuentra dentro de **Negocios y trabajos → Ver negocio → Roadmaps**. Usa el negocio y espacio seleccionados. Los cambios siguen siendo simulaciones en la pestaña. **Descarga el JSON para conservar el plan antes de cerrarla.** No crea tareas reales en el Kanban.

## Primera prueba

1. Abre **Importar JSON · IA** en el listado. Carga [01-roadmap.json](01-roadmap.json), pega su contenido o pulsa **Plan completo**.
2. Pulsa **Revisar cambios**. Verifica el nombre, los plazos y los vínculos. Pulsa **Crear roadmap**. Se incorpora como inactivo. Puedes activarlo después para verlo en la ficha.
3. En la tarjeta de **Lanzamiento editorial** o dentro de su Gantt, abre **JSON e IA**. Pulsa **Ver y exportar** para ver los identificadores o descargar una copia completa.
4. En **Importar JSON**, carga el ejemplo 02 y pulsa **Revisar cambios**. Aplica la propuesta y repite con 03 y 04. Los botones de ejemplo en esta pantalla se generan con datos del roadmap seleccionado.
5. **Volver al JSON** permite corregir la propuesta sin aplicarla. Las eliminaciones requieren marcar una casilla adicional. Revisa las advertencias sobre fechas y tareas sin actividad.

[Revisión de una edición](revision.png) · [Confirmación en móvil](quitar-movil.png) · [Instrucciones para IA](asistente.png)

## Ejemplos descargables

Los archivos 02 a 07 usan el nombre y los identificadores del 01. El 07 elimina todo el plan de prueba si confirmas. Se recomienda exportar primero.

| Archivo | Resultado al aplicarlo en orden |
| --- | --- |
| [01 · Plan completo](01-roadmap.json) | Un hito, dos actividades y dos tareas |
| [02 · Agregar tarea](02-agregar-tarea.json) | Vincula t3 a la actividad a1 e incorpora sus fechas |
| [03 · Editar tarea](03-editar-tarea.json) | Cambia el nombre de t3 y la marca terminada |
| [04 · Quitar tarea](04-quitar-tarea.json) | Elimina t3 y sus vínculos |
| [05 · Ampliar el plan](05-ampliar-roadmap.json) | Cambia el fin del plan y un responsable. Añade un hito, una actividad y una tarea |
| [06 · Quitar actividad e hito](06-quitar-actividad-hito.json) | Retira a3 y h2. La tarea t4 queda disponible para vincularla de nuevo |
| [07 · Eliminar plan](07-eliminar-plan.json) | Elimina el roadmap seleccionado y sus tareas simuladas. Si estaba activo, retira el resumen del negocio |

## Trabajar con ChatGPT u otra IA

Abre **Ayuda con IA**. Escribe el objetivo y las restricciones. Para cambios sobre un plan existente puedes marcar **Incluir el plan actual y sus identificadores**. Por defecto, ese contenido queda fuera de las instrucciones. Revisa los nombres, tareas y responsables antes de compartirlos.

Pulsa **Copiar instrucciones** y pégalas en el asistente que elijas. Cuando recibas la respuesta, vuelve a **Pegar respuesta**, pega el JSON y revisa la propuesta. JauService genera las instrucciones y valida el documento localmente. La consulta al asistente es manual. No se han conectado proveedores ni se transmiten los datos automáticamente.

Una petición útil para el primer ejemplo sería

> Añade una actividad para revisar accesibilidad del 15 al 20 de enero de 2027 en el pilar Comunicación. Vincúlala al hito h1. Crea tareas para comprobar contraste y navegación por teclado. Respeta los responsables actuales y no elimines tareas.

## Formato v1

Se admite un solo objeto JSON en UTF-8, pegado, dentro de un bloque de código Markdown o en un archivo .json o .txt de hasta 1 MB. Cada grupo admite hasta 500 elementos. Usa comillas dobles, números enteros en el avance y fechas reales AAAA-MM-DD. Evita comentarios y comas finales.

- **crear** usa `version`, `modo`, `roadmap` y los grupos opcionales `hitos`, `actividades`, `tareas`. También es el formato de exportación. Para importar una copia en el mismo negocio, dale otro nombre.
- **cambios** usa `version`, `modo`, `destino` y uno o varios bloques `agregar`, `editar` y `quitar`. El destino debe coincidir con el nombre exacto del plan seleccionado. Para renombrar el plan utiliza su nombre anterior en destino y el nuevo en `editar.roadmap.nombre`.
- **eliminar** requiere `version`, `modo` y `destino`. La activación y desactivación se controlan siempre en la interfaz.
- Cada elemento tiene un `id` único en el plan, de hasta 40 caracteres. Empieza por una letra y utiliza letras sin acentos, números, guion o guion bajo. Conserva los identificadores al editar. Para planes creados desde el Gantt, obtén los id desde **Ver y exportar**.
- El bloque `agregar` usa filas nuevas. El bloque `editar` requiere el id y los campos que cambian. El bloque `quitar` recibe listas de id. Una operación por identificador y documento. Si una entrada es inválida, se rechaza el documento completo.

| Elemento | Datos necesarios al crear | Opciones |
| --- | --- | --- |
| roadmap | nombre, inicio, fin | Nombre de hasta 75 caracteres |
| hitos | id, nombre, fecha | pilar, area, responsable, cumplido como true o false |
| actividades | id, nombre, inicio, fin | pilar, area, responsable, hito por id o null, avance manual de 0 a 100 |
| tareas | id, nombre, actividades como lista de id | inicio, fin, etiqueta, prioridad, estado, avance |

Una tarea con varias actividades conserva una sola identidad. Si omites sus fechas al crearla toma las de la primera actividad. Para dejar una tarea sin actividad se necesita una lista vacía y fechas propias. Al editar `actividades` en una tarea se sustituye la lista completa de vínculos. Quitar un hito libera sus actividades y quitar una actividad conserva las tareas. Quitar una tarea sí la retira de todas sus actividades.

Prioridades admitidas **Alta**, **Media** y **Baja**. Los estados son **Por hacer**, **En curso**, **En revisión** y **Terminada**. El avance 100 corresponde a Terminada. Una actividad con tareas muestra el promedio de sus avances. Los hitos y actividades deben quedar dentro del periodo del roadmap. Puedes ampliar ese periodo en el mismo documento de cambios.

## Ejemplo de edición mínima

```json
{
  "version": 1,
  "modo": "cambios",
  "destino": "Lanzamiento editorial",
  "editar": {
    "tareas": [
      {"id": "t1", "estado": "En revisión", "avance": 80}
    ]
  }
}
```

El documento no incluye credenciales, propietario, rutas privadas, configuración de proveedores ni el estado activo de la empresa. El archivo exportado contiene los textos del plan y debe manejarse como información del negocio.
