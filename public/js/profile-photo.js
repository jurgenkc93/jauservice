(function(global){
    function cropGeometry(width,height,zoom=1,dx=0,dy=0){
        const size=240,scale=Math.max(size/width,size/height)*zoom;
        const maxX=(width*scale-size)/2,maxY=(height*scale-size)/2;
        dx=Math.max(-maxX,Math.min(maxX,dx));dy=Math.max(-maxY,Math.min(maxY,dy));
        return {scale,dx,dy,sx:(width-size/scale)/2-dx/scale,sy:(height-size/scale)/2-dy/scale,side:size/scale};
    }
    async function open(personId,file){
        const api=global.JauFamily,person=api.getPerson(personId);if(!person)return;
        api.modal('Foto principal',`<form id="portrait-form" class="business-form"><label class="field">Selecciona una imagen<input class="form-control" id="portrait-file" type="file" accept="image/jpeg,image/png,image/webp"></label><p class="form-note">Arrastra la imagen para elegir la zona que aparecerá dentro del círculo. La tarjeta usará una miniatura de 128 × 128 píxeles.</p><canvas id="portrait-canvas" width="280" height="280" aria-label="Vista previa circular de la foto"></canvas><label class="field">Acercar<input id="portrait-zoom" type="range" min="1" max="4" step="0.01" value="1" disabled></label><button class="btn button" type="submit" disabled>Guardar foto principal</button></form>`);
        const form=document.querySelector('#portrait-form'),canvas=form.querySelector('canvas'),ctx=canvas.getContext('2d'),slider=form.querySelector('[type="range"]'),save=form.querySelector('button');
        let image,url,zoom=1,dx=0,dy=0,drag,source;
        function draw(){
            ctx.clearRect(0,0,280,280);if(!image)return;
            const geometry=cropGeometry(image.naturalWidth,image.naturalHeight,zoom,dx,dy);dx=geometry.dx;dy=geometry.dy;
            ctx.drawImage(image,140-image.naturalWidth*geometry.scale/2+dx,140-image.naturalHeight*geometry.scale/2+dy,image.naturalWidth*geometry.scale,image.naturalHeight*geometry.scale);
            ctx.fillStyle='rgba(15,23,42,.65)';ctx.beginPath();ctx.rect(0,0,280,280);ctx.arc(140,140,120,0,Math.PI*2,true);ctx.fill('evenodd');
            ctx.beginPath();ctx.arc(140,140,120,0,Math.PI*2);ctx.strokeStyle='#fff';ctx.lineWidth=2;ctx.stroke();
        }
        async function load(blob){
            if(!['image/jpeg','image/png','image/webp'].includes(blob.type)||blob.size>20*1024*1024)throw new Error('Selecciona JPG, PNG o WebP de hasta 20 MB.');
            const next=URL.createObjectURL(blob),img=new Image();
            try{await new Promise((resolve,reject)=>{img.onload=resolve;img.onerror=()=>reject(new Error('No se pudo abrir la imagen.'));img.src=next;});
                if(img.naturalWidth*img.naturalHeight>40000000)throw new Error('La imagen supera 40 megapíxeles.');
                if(url)URL.revokeObjectURL(url);url=next;image=img;source=blob;zoom=1;dx=dy=0;slider.value='1';slider.disabled=save.disabled=false;draw();
            }catch(error){URL.revokeObjectURL(next);throw error;}
        }
        form.querySelector('[type="file"]').addEventListener('change',event=>{if(event.target.files[0])load(event.target.files[0]).catch(e=>api.toast(e.message));});
        slider.addEventListener('input',()=>{zoom=Number(slider.value);draw();});
        canvas.addEventListener('pointerdown',event=>{if(!image)return;canvas.setPointerCapture(event.pointerId);drag={x:event.clientX,y:event.clientY,dx,dy};});
        canvas.addEventListener('pointermove',event=>{if(!drag)return;const ratio=280/canvas.getBoundingClientRect().width;dx=drag.dx+(event.clientX-drag.x)*ratio;dy=drag.dy+(event.clientY-drag.y)*ratio;draw();});
        canvas.addEventListener('pointerup',()=>drag=null);canvas.addEventListener('pointercancel',()=>drag=null);
        form.addEventListener('submit',async event=>{
            event.preventDefault();if(!image)return;save.disabled=true;
            try{
                const g=cropGeometry(image.naturalWidth,image.naturalHeight,zoom,dx,dy),thumb=document.createElement('canvas');thumb.width=thumb.height=128;
                thumb.getContext('2d').drawImage(image,g.sx,g.sy,g.side,g.side,0,0,128,128);
                const data=thumb.toDataURL('image/jpeg',.85);await api.setPhoto(personId,data);form.closest('dialog').close();api.toast('Foto principal guardada.');
            }catch(error){api.toast(error.message);}finally{save.disabled=false;}
        });
        form.closest('dialog').addEventListener('close',()=>{if(url)URL.revokeObjectURL(url);},{once:true});
        if(file)await load(file);
    }
    global.JauPortrait={open,cropGeometry};
    document.addEventListener('click',async event=>{
        const button=event.target.closest('[data-portrait-id],[data-portrait-image]');if(!button)return;event.preventDefault();
        if(button.dataset.portraitImage){try{const data=await global.PersonDetails?.getImage(button.dataset.portraitImage);if(data)await open(data.personId,data.blob);}catch(e){global.JauFamily.toast(e.message);}}
        else open(Number(button.dataset.portraitId)).catch(e=>global.JauFamily.toast(e.message));
    });
})(globalThis);
