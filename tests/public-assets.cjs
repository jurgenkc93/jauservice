const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..'),publicRoot=path.join(root,'public');
const blade=['workspace','partials/sidebar','movement-ticket','jobs/index','jobs/quote','welcome','portfolio/page','portfolio/gate','examples/layout','examples/page','calculator/layout','calculator/document','calculator/index','calculator/settings','marketing/layout'].map(view=>fs.readFileSync(path.join(root,'resources/views',view+'.blade.php'),'utf8')).join('\n');
const files=new Set(),external=new Set();
function visit(relative,from='Blade'){
    const normalized=path.posix.normalize(relative.replaceAll('\\','/')).replace(/^\//,'');
    assert.ok(!normalized.startsWith('../'),'Asset escapes public/: '+relative);
    const full=path.join(publicRoot,normalized);
    assert.ok(fs.statSync(full,{throwIfNoEntry:false})?.isFile(),`${from} points to missing public/${normalized}`);
    if(files.has(normalized))return;files.add(normalized);
    if(!/\.(?:css|m?js)$/.test(normalized))return;
    const source=fs.readFileSync(full,'utf8');
    const references=[];
    if(normalized.endsWith('.css'))for(const m of source.matchAll(/url\(\s*(?:['"]([^'"]+)['"]|([^\s)]+))\s*\)/g))references.push(m[1]||m[2]);
    if(/\.m?js$/.test(normalized)){
        for(const re of [/(?:\bfrom\s*|\bimport\s*\(\s*|\bimport\s*)['"](\.[^'"]+)['"]/g,/new\s+URL\(\s*['"](\.[^'"]+)['"]\s*,\s*import\.meta\.url/g]){
            for(const m of source.matchAll(re))references.push(m[1]);
        }
    }
    for(const ref of references){
        if(/^(?:data:|blob:|#)/.test(ref))continue;
        if(/^https?:\/\//.test(ref)){external.add(ref);continue;}
        const resolved=ref.startsWith('/')?ref.slice(1):path.posix.join(path.posix.dirname(normalized),ref.split(/[?#]/)[0]);
        visit(resolved,normalized);
    }
}
for(const m of blade.matchAll(/asset\(['"]([^'"]+)['"]\)/g))visit(m[1]);
// Include the worker and transitive codecs even before a user chooses a photo.
for(const file of fs.readdirSync(path.join(publicRoot,'js')))if(file.endsWith('.js'))visit('js/'+file);
for(const critical of ['js/telemetry.js','js/image-worker.js','css/workspace.css','vendor/webp/codec/enc/webp_enc.wasm','vendor/webp/codec/enc/webp_enc_simd.wasm'])assert.ok(files.has(critical),'Unverified dependency: '+critical);
if(require.main===module)console.log(`Public asset references passed: ${files.size} local CSS/JS/image/WASM dependencies exist under public/. ${external.size} optional external font CSS reference(s).`);
module.exports={files:[...files].sort(),external:[...external]};
