const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const context=vm.createContext({document:{addEventListener(){}}});
vm.runInContext(fs.readFileSync('public/js/profile-photo.js','utf8'),context);
for(const [width,height] of [[4000,3000],[500,4000],[4000,500],[128,128]])for(const zoom of [1,2,4])for(const offset of [-100000,0,100000]){
    const g=context.JauPortrait.cropGeometry(width,height,zoom,offset,-offset);
    assert.ok(g.sx>=-1e-9&&g.sy>=-1e-9,'Crop begins inside the original image');
    assert.ok(g.sx+g.side<=width+1e-9&&g.sy+g.side<=height+1e-9,'Crop ends inside the original image');
    assert.ok(g.side>0);
}
console.log('Portrait crop passed: landscape, portrait and square images, zoom, drag clamping and square source coordinates for circular thumbnails.');
