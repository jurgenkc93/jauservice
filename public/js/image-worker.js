import encode, { init } from '../vendor/webp/encode.js';
const wasm = new URL('../vendor/webp/codec/enc/webp_enc.wasm', import.meta.url).href;
const simdWasm = new URL('../vendor/webp/codec/enc/webp_enc_simd.wasm', import.meta.url).href;
let ready;
self.onmessage = async ({ data: file }) => {
    try {
        ready ||= init(null, { locateFile: name => name.includes('simd') ? simdWasm : wasm });
        await ready;
        const bitmap = await createImageBitmap(file);
        try {
            if (bitmap.width * bitmap.height > 40000000) throw new Error('La imagen supera 40 megapíxeles. Selecciona una versión más pequeña.');
            const canvas = new OffscreenCanvas(bitmap.width, bitmap.height);
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            ctx.drawImage(bitmap, 0, 0);
            const pixels = ctx.getImageData(0, 0, bitmap.width, bitmap.height);
            const encoded = new Blob([await encode(pixels, { lossless: 1, exact: 1, near_lossless: 100, quality: 100, method: 4 })], { type: 'image/webp' });
            // Lossless conversion can enlarge an already optimized JPEG. Never increase its weight.
            const smaller = encoded.size < file.size;
            self.postMessage({ blob: smaller ? encoded : file, name: smaller ? file.name.replace(/\.[^.]+$/, '') + '.webp' : file.name, originalSize: file.size, converted: smaller, width: bitmap.width, height: bitmap.height });
        } finally { bitmap.close(); }
    } catch (error) { self.postMessage({ error: error.message || 'No se pudo convertir la imagen.' }); }
};
