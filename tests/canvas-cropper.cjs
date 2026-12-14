const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const context=vm.createContext({});vm.runInContext(fs.readFileSync('public/js/canvas-cropper.js','utf8'),context);
const geometry=context.JauCanvasCropper.geometry;
for(const [width,height] of [[4096,100],[100,4096],[1200,800],[300,300]])for(const [fw,fh]of [[560,240],[280,280]])for(const zoom of [1,2,4])for(const dx of [-100000,0,100000]){
 const g=geometry(width,height,fw,fh,zoom,dx,-dx);
 assert.ok(g.sx>=-1e-8&&g.sy>=-1e-8);assert.ok(g.sx+g.sw<=width+1e-8&&g.sy+g.sh<=height+1e-8);assert.ok(Math.abs(g.sw/g.sh-fw/fh)<1e-8);
}
assert.throws(()=>geometry(0,100,100,100));assert.throws(()=>geometry(NaN,100,100,100));
console.log('Canvas crop geometry passed: portrait/landscape, square/rectangular frames, zoom and clamped dragging never select outside the image.');
