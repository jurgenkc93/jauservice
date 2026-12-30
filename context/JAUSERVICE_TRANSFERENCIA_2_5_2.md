# Transferencia a ChatGPT y Elías Vértice · JauService

**30 de diciembre de 2026 · Fase 2.5, revisión 2.5.2.** El titular reporta pruebas reales con OpenAI, JauService y n8n alojado en Hostinger. Este corte se limitó al repositorio local y entornos temporales. Ninguna validación local autoriza gasto, publicación, despliegue o cambio de credenciales.

[Guía de operación y resultados](../docs/JAUSERVICE_ESTUDIO_FASE_02_5_2.md) · [Roadmap](JauService_Roadmap.html#ruta) · [Referencia de Elías](JauService_Roadmap.html#visual) · [Reglas conceptuales](../resources/creative/mosaico-editorial-v1.json)

## Para ChatGPT

Partir de la base local `95e33cc` y los cambios de esta entrega. Laravel 12 y MySQL siguen a cargo de marcas, autorizaciones, estrategia, catálogo, control de coste, idempotencia, versiones y archivos. La interfaz muestra el estado de generación por separado de la aprobación. El usuario elige una imagen o una selección y autoriza la estimación. El proveedor inicial de imagen es OpenAI. Para texto solo se dispone de Gemini y preparación local. Las preferencias se guardan por marca y se pueden ajustar por variante. No existe sustitución de pago automática.

La [plantilla JS-MKT-002-Estudio](../docs/n8n/JS-MKT-002-Estudio.json) se entrega inactiva para importar por separado. El flujo recoge un trabajo autorizado cada dos minutos, registra el envío y devuelve el resultado. La conexión de marca funciona en parrillas sin acceso dedicado. JS-MKT-001 sigue reservado al piloto y diagnóstico. JS-INT-001 mantiene su función de identidad. Si el envío es incierto, conciliar antes de repetir. La credencial de acceso a JauService se revela una sola vez y las claves de proveedor permanecen en n8n. No adjuntar claves, comprobantes completos ni respuestas reales al siguiente chat.

La planificación consulta el historial permitido de la marca y clasifica coincidencias textuales. En la prueba local, dos parrillas de doce con la misma estrategia tuvieron cero prompts y situaciones en común. Esto no mide la similitud de imágenes reales. Las 298 pruebas SQLite y 34 pruebas aplicables del módulo en MySQL pasaron. El contrato de n8n se simuló fuera del servidor. Confirmar por separado la versión alojada, las migraciones, la autorización del piloto individual, los límites y el estado de cualquier trabajo previo. Evitar generar otra imagen solo para reconstruir evidencia.

## Para Elías Vértice

1. Abrir el mosaico conceptual de doce. Preparar dos parrillas de doce con una variante por pieza bajo una misma estrategia. Usar **Explorar una nueva dirección creativa** en la segunda. Comparar primero los bocetos y los prompts en **Análisis**. Reservar cualquier prueba pagada para una autorización posterior.
2. Revisar cada fila de tres. Buscar una pieza de oferta con precio válido y dos de apoyo cuando el catálogo lo permita. Donde falten precio o condiciones, pedir verificación y dejar la oferta sin aprobar. El mosaico orienta el criterio visual y nunca autoriza cifras.
3. Verificar qué cambia entre conceptos mediante la situación de negocio, acción del personaje, protagonista, beneficio y demostración. Un cambio de fondo, color o encuadre por sí solo cuenta como variación del mismo concepto. Revisar luz, paleta, mockups, escala de producto, espacios para el original del logo, legibilidad móvil y contraste.
4. Registrar por pieza la variante, versión, observación, cambio concreto y decisión. Solicitar una alternativa individual cuando una imagen falle. Conservar las aprobadas. Las correcciones solo pasan a preferencias permanentes tras aprobación del titular.

## Próximos hitos

- **Cierre 2.5.2**. Revisar doce piezas con el titular. Validar por separado el piloto 2.4 y la recogida automática alojada 2.5, incluidos coste, duplicados, avisos y conciliación. Verificar que la conexión usada por la parrilla corresponda al flujo correcto.
- **2.5.3**. La ficha ya identifica capas previstas, referencias, dirección y situación. Faltan el compositor editable por capas, la recuperación creativa avanzada y la evaluación visual sobre imágenes reales.
- **2.6**. Especializar a Dante Valerio en estrategia, Community Manager en planificación y copy, Elías en dirección y composición y Analista en revisión comercial y visual. Los roles y prompts actuales son la base. Aún no se han desplegado agentes independientes.
