import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { simd } from '../public/vendor/webp/wasm-feature-detect.js';
import encode, { init as initEncode } from '../public/vendor/webp/encode.js';
import decode, { init as initDecode } from '../public/vendor/webp/decode.js';

// ImageData is supplied by the browser in production.
globalThis.ImageData = class { constructor(data, width, height) { this.data = data; this.width = width; this.height = height; } };
const root = new URL('../public/vendor/webp/codec/', import.meta.url);
const encoder = await WebAssembly.compile(await readFile(new URL(await simd() ? 'enc/webp_enc_simd.wasm' : 'enc/webp_enc.wasm', root)));
const decoder = await WebAssembly.compile(await readFile(new URL('dec/webp_dec.wasm', root)));
await initEncode(encoder);
await initDecode(decoder);
const pixels = new Uint8ClampedArray([255, 0, 0, 255, 0, 255, 0, 255, 0, 0, 255, 128, 123, 45, 67, 255]);
const result = await encode({ data: pixels, width: 2, height: 2 }, { lossless: 1, exact: 1, near_lossless: 100, quality: 100, method: 4 });
const restored = await decode(result);
assert.equal(restored.width, 2);
assert.equal(restored.height, 2);
assert.deepEqual(Array.from(restored.data), Array.from(pixels));
console.log('WebP lossless passed: decoded RGB pixels, alpha and dimensions preserved exactly.');
