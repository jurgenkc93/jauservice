# Transferencia para ChatGPT y Elías Vértice · 2.5.3

30 de diciembre de 2026 · JauService · Revisión local para aceptación artística

[Informe y guía operativa](../docs/JAUSERVICE_ESTUDIO_FASE_02_5_3.md) · [Antes y después](../docs/capturas/estudio-253/comparativa.png) · [Mosaico original de referencia](JauService_Roadmap.html#visual) · [Registro de avances](JAUSERVICE_AVANCES_ROADMAP.md) · [Transferencia anterior](JAUSERVICE_TRANSFERENCIA_2_5_2.md)

## Punto de partida

La referencia local de main y origin/main era `5d71c0f`. Se mantuvo la implementación de 2.5.2. El titular confirmó en producción la generación individual de OpenAI con `gpt-image-2.5-flare` a 1024 × 1536 en «Presencia digital para negocios locales · C01», parrilla «C01 · Piloto OpenAI · 12 publicaciones», P01A. Según su descripción, había una computadora sobre madera y una taza de café. No se descargaron el original privado ni la publicación. Coste real, aprobación del piloto habilitante y ejecución alojada del lote requieren evidencia separada.

La plantilla dibujaba una segunda computadora aun cuando ya había una fotografía y la recortaba en una banda de alrededor del 43 % de la altura. El nuevo montaje híbrido conserva la fotografía como fondo completo. En el ensayo de florería, las cinco versiones dejan visible la pantalla. La imagen de prueba procede del mosaico de Elías y tiene un entorno extendido localmente. El precio es un marcador de prueba. El ejercicio verifica comportamiento gráfico y queda pendiente la aceptación de la escena real.

## Para Elías y el titular

1. Con una copia local autorizada de P01A y su exportación anterior, comparar encuadre y saliencia a 4:5. Preservar el archivo y el registro aprobados. Evitar nuevas generaciones durante la comparación.
2. Revisar si el portátil, la taza y el entorno quedan libres de otra ilustración, titulares y cápsulas. Probar titular superior y degradado. Reservar editorial lateral para un fondo con espacio negativo real. Corregir foco o zoom antes de considerar una regeneración.
3. Confirmar logo, fuentes, contraste, CTA y condiciones en teléfono y escritorio. Usar exclusivamente precios y promociones del catálogo autorizado. Revisar los textos integrados en píxeles si se autoriza el modo creativo.
4. Evaluar el conjunto de cuatro filas de tres. Variar luz, personas, producto y punto focal según la estrategia. La referencia de una oferta por fila exige una oferta aplicable. Registrar la variante elegida o el motivo de rechazo. Elevar preferencias a memoria solo con aprobación.
5. Clasificar cada observación como ajuste de capa, problema de fotografía o revisión del concepto. Los dos primeros pueden requerir acciones distintas. Solicitar otra imagen únicamente cuando la corrección local no alcance y el titular autorice el gasto.

## Para ChatGPT y desarrollo

- `ArtDirection` prepara brief, intención y prompt, y valida antes de enviar. `Composition` valida el contrato de capas. `DesignEditor` crea alternativas locales y registra revisiones de dirección. `public/js/composition.js` ejecuta Canvas. El camino compatible de `public/js/creative.js` conserva la representación histórica aprobada.
- La política de marca precede a identidad, catálogo, campaña, parrilla, publicación, lámina, variante e instrucción. Las revisiones del brief indican piezas pendientes. Adoptar desde la pieza o crear otra variante de una aprobada. Las alternativas de composición comparten el archivo y conservan la traza original.
- Repetir el banco offline con `node tests/composition-art.cjs`. En SQLite pasaron 303 pruebas con 6042 aserciones. En MySQL pasaron 39 del estudio, con una omisión específica de SQLite. Los dos escenarios de navegador probaron permisos, concurrencia, conservación de archivo y alternativas locales.
- No hay nueva migración, variable de entorno ni JSON de n8n. Conservar el contrato de 2.5.2, la validación del piloto individual y el consentimiento previo. No se desplegó ni se activó ningún proveedor.
- A futuro, comprobar el peso de los JSON y el uso de Canvas en parrillas grandes. El foco se estima por contraste. La interpretación de lenguaje natural es limitada. La revisión semántica de imágenes y el editor de múltiples láminas siguen pendientes.

## Siguiente etapa

La fase 2.6 trata de agentes especializados. Dante Valerio dirige estrategia, Elías Vértice arte y composición, Community Manager narrativa y redacción, el generador ejecuta instrucciones autorizadas, el motor organiza capas, el Analista valida y el Supervisor señala incoherencias. El usuario mantiene la decisión final. El mapa de responsabilidades queda preparado en esta entrega. Definir permisos ejecutables, propuestas y evidencia por agente antes de su activación. No asumir autorización para publicar, operar en producción ni gastar saldo.
