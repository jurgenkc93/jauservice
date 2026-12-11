# Bibliotecas locales

Estas distribuciones se sirven directamente al navegador. No se necesita instalar paquetes ni compilar para abrir JauService.

- Bootstrap 5.3.9: https://getbootstrap.com/ — CSS y bundle oficial con Popper.
- D3 7.9.0: https://d3js.org/ — distribución minificada, licencia incluida.
- family-chart 0.9.0: https://github.com/donatso/family-chart — distribución UMD y CSS, avisos originales conservados en el archivo.
- @jsquash/webp 1.5.0: https://github.com/jamsinclair/jSquash — módulos y codecs WebAssembly, licencia incluida.
- wasm-feature-detect 1.10.1: https://github.com/GoogleChromeLabs/wasm-feature-detect — módulo ES, licencia incluida.

El módulo encode de WebP apunta al detector local de WebAssembly en lugar de usar un import de paquete. Las versiones están fijadas mediante estos archivos; conservar sus avisos al actualizarlas.
