// Banco visual offline. Solo recursos del proyecto. El mosaico es referencia, nunca catálogo.
const fs=require('node:fs'),assert=require('node:assert/strict'),{chromium}=require('playwright-core');
const directory='docs/capturas/estudio-253';
const data=(p,type)=>'data:'+type+';base64,'+fs.readFileSync(p).toString('base64');
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        const page=await browser.newPage({viewport:{width:1440,height:1200}});
        const requests=[];
        await page.route(/^https?:/,r=>{requests.push(r.request().url());return r.abort()});
        await page.setContent('<style>@font-face{font-family:DM;font-weight:100 1000;src:url('+data('public/fonts/dm-sans-latin-wght-normal.woff2','font/woff2')+')}@font-face{font-family:Fraunces;font-weight:100 1000;src:url('+data('public/fonts/fraunces-latin-wght-normal.woff2','font/woff2')+')}</style>');
        await page.addScriptTag({path:'public/js/composition.js'});
        const outputs=await page.evaluate(async({ref,logo,legacy})=>{
            const load=async src=>{const img=new Image();img.src=src;await img.decode();return img};
            const original=await load(ref),mark=await load(logo);
            const canvas=(w,h)=>Object.assign(document.createElement('canvas'),{width:w,height:h});
            const photo=canvas(1024,1536),p=photo.getContext('2d');
            // Zona sin textos de la florería. Extender el entorno solo dentro de esta prueba.
            p.fillStyle='#c0dce4';p.fillRect(0,0,1024,1536);
            p.save();p.filter='blur(30px)';
            p.drawImage(original,981,3,101,190,-100,-100,1350,1210);p.restore();
            const light=p.createLinearGradient(0,0,870,740);
            light.addColorStop(0,'#d3e9fa');light.addColorStop(.65,'#d3e9facc');light.addColorStop(1,'#d3e9fa00');
            p.fillStyle=light;p.fillRect(0,0,1024,1090);
            const table=p.createLinearGradient(0,1200,0,1536);
            table.addColorStop(0,'#9f6645');table.addColorStop(1,'#d4a47a');
            p.fillStyle=table;p.fillRect(0,1200,1024,336);
            // Continuar la luz del escaparate con la parte floral libre de tipos.
            p.save();p.translate(0,227);
            p.beginPath();p.moveTo(0,573);p.lineTo(194,573);p.lineTo(460,453);p.lineTo(596,400);
            p.lineTo(720,256);p.lineTo(701,0);p.lineTo(1024,0);p.lineTo(1024,573);p.closePath();p.clip();
            p.drawImage(original,727,2,356,197,0,0,1024,573);p.restore();
            const flowers=canvas(1024,800),f=flowers.getContext('2d');
            f.drawImage(original,977,3,106,196,719,221,305,579);
            f.globalCompositeOperation='destination-in';
            const edge=f.createLinearGradient(720,0,898,0);edge.addColorStop(0,'transparent');edge.addColorStop(1,'#fff');
            f.fillStyle=edge;f.fillRect(0,0,1024,800);f.globalCompositeOperation='source-over';
            p.save();p.filter='blur(30px)';p.drawImage(photo,0,0,1024,800,0,0,1024,800);p.restore();
            p.drawImage(flowers,0,0);
            p.fillStyle='#d7eefa';p.fillRect(0,763,560,37);
            p.save();p.filter='blur(21px)';p.drawImage(photo,0,0,1024,800,0,0,1024,800);p.restore();
            const haze=p.createLinearGradient(0,0,0,780);
            haze.addColorStop(0,'#e0f1fc');haze.addColorStop(.66,'#e0f1fc44');haze.addColorStop(1,'#d4edfa00');
            p.fillStyle=haze;p.fillRect(0,0,1024,800);
            const grain=p.createLinearGradient(0,1200,200,1536);
            grain.addColorStop(0,'#e6caaf');grain.addColorStop(.42,'#cea379');grain.addColorStop(1,'#99613c');
            p.fillStyle=grain;p.fillRect(0,1200,1024,336);
            for(let i=0;i<280;i++){
                p.fillStyle=i%2?'#45230c0a':'#ffedda10';
                p.fillRect(512+Math.sin(i*71)*690,1260+i,300+Math.cos(i)*180,1+(i%4));
            }
            p.save();p.filter='blur(12px)';
            p.drawImage(original,730,339,330,15,55,1223,897,76);
            p.restore();
            p.drawImage(original,727,199,356,160,0,800,1024,461);
            const seam=p.createLinearGradient(0,730,0,812);
            seam.addColorStop(0,'#d4edfa00');seam.addColorStop(.82,'#d4edfa');seam.addColorStop(1,'#d4edfa00');
            p.fillStyle=seam;p.fillRect(0,730,533,82);
            p.save();p.filter='blur(8px)';p.drawImage(photo,0,772,1024,27,0,776,1024,28);p.restore();
            const img=await load(photo.toDataURL());
            const palette=['#06264d','#006fb7','#a6d9ee','#ffffff'],cta='Escríbenos';
            const card={titular:'Tu florería, en línea',apoyo:'Muestra tus arreglos en un catálogo digital.',palabra:'FLORES',cta,
                layout:{device:'computadora',tone:1,style:'C'},composition:{schema:1,version:1,preset:'full_bleed',font:'DM',mode:'hybrid',format:'portrait',layers:{},margin:6}};
            const samples=[['antes','template'],['titular','hero_bottom'],['degradado','full_bleed'],['precio','price_focus'],['editorial','editorial_left'],['minimalista','minimal']];
            const files={},views=[];
            await document.fonts.load('800 76px DM');
            await document.fonts.load('800 70px Fraunces');
            const oldRender=Function('navy','blue','sky','ink','board','return ('+legacy+')')(...palette.slice(0,3),s=>s==='#06264d'?'#fff':'#000',{dataset:{cta}});
            const before=photo.toDataURL();
            for(const [name,style] of samples){
                const c=canvas(1080,1350),ctx=c.getContext('2d');
                const piece=structuredClone(card);
                piece.composition.preset=style;
                if(style==='price_focus')piece.price='$ — MXN · DEMO';
                if(style==='minimal')piece.composition.font='Fraunces';
                if(style==='template'){
                    piece.legacy_art=true;
                    oldRender(ctx,piece,'P01A',mark,img);
                }else StudioCanvas.render(ctx,piece,mark,img,palette,cta);
                files[name]={image:c.toDataURL(),width:c.width,height:c.height,...c.dataset};
                views.push(c);
            }
            const board=canvas(1500,1390),b=board.getContext('2d');
            b.fillStyle='#f2f5fa';b.fillRect(0,0,1500,1390);
            b.fillStyle='#092b50';b.font='800 38px DM';b.fillText('JauService    /    Una fotografía, cinco composiciones',48,58);
            const captions=['Antes · plantilla 2.5.2','Titular superior','Degradado','Precio de demostración','Editorial asimétrica','Minimalista'];
            views.forEach((image,i)=>{
                const x=48+(i%3)*478,y=96+Math.floor(i/3)*633;
                b.drawImage(image,x,y,448,560);
                b.font='700 25px DM';b.fillText(captions[i],x,y+596);
            });
            b.font='500 21px DM';b.fillText('Prueba local con el portátil del mosaico de Elías Vértice. Sin oferta comercial ni llamadas a proveedores.',48,1363);
            const checks=[];
            for(const format of ['portrait','square','story']){
                for(const mode of ['hybrid','generative']){
                    const c=canvas(1080,1350);
                    const piece=structuredClone(card);
                    Object.assign(piece.composition,{mode,format,layers:{crop:{scale:1.2,x:30,y:70},shade:{opacity:0.95}}});
                    if(mode==='generative')piece.original={trace:{composition:{mode}}};
                    StudioCanvas.render(c.getContext('2d'),piece,mark,img,palette,cta);
                    checks.push(c.height===StudioCanvas.sizes[format] && c.dataset.mockup==='none');
                }
            }
            const bad=canvas(1080,1350);
            card.composition.layers={subtitle:{x:5,y:10},title:{x:5,y:10}};
            StudioCanvas.render(bad.getContext('2d'),card,mark,img,palette,cta);
            return {files,checks,warning:bad.dataset.warning,unchanged:before===photo.toDataURL(),overview:board.toDataURL(),source:before};
        },{ref:fs.readFileSync('context/JauService_Roadmap.html','utf8').match(/data:image\/webp;base64,[A-Za-z0-9+/=]+/)[0],
            logo:data('public/img/jauservice-logo.png','image/png'),
            legacy:fs.readFileSync('public/js/creative.js','utf8').split('    const ready=Promise.all')[0].split('    function render(ctx,card,slot,logo,image){').map((v,i)=>i?'function render(ctx,card,slot,logo,image){'+v:v)[1]});
        assert.deepEqual(requests,[]);assert(outputs.unchanged);assert(outputs.checks.every(Boolean));assert.match(outputs.warning,/cruce/);
        fs.mkdirSync(directory,{recursive:true});
        const save=(name,src)=>fs.writeFileSync(directory+'/'+name+'.png',Buffer.from(src.split(',')[1],'base64'));
        const hashes=new Set();
        for(const [key,row] of Object.entries(outputs.files)){
            assert.equal(row.width,1080);assert.equal(row.height,1350);
            if(key!=='antes'){assert.equal(row.coverage,'100');assert.equal(row.mockup,'none')}
            else assert.equal(row.mockup,'illustrated');
            console.log(key,row.warning||'OK');save(key,row.image);hashes.add(row.image);
        }
        assert.equal(hashes.size,6);
        save('comparativa',outputs.overview);save('fuente-simulada',outputs.source);
    }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
