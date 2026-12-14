(function(global){
    'use strict';
    function geometry(width,height,frameWidth,frameHeight,zoom=1,dx=0,dy=0){
        if(![width,height,frameWidth,frameHeight,zoom,dx,dy].every(Number.isFinite)||Math.min(width,height,frameWidth,frameHeight)<=0)throw new Error('Las dimensiones del recorte no son válidas.');
        zoom=Math.max(1,Math.min(4,zoom));
        const scale=Math.max(frameWidth/width,frameHeight/height)*zoom;
        const maxX=Math.max(0,(width*scale-frameWidth)/2),maxY=Math.max(0,(height*scale-frameHeight)/2);
        dx=Math.max(-maxX,Math.min(maxX,dx));dy=Math.max(-maxY,Math.min(maxY,dy));
        return {scale,dx,dy,zoom,sx:(width-frameWidth/scale)/2-dx/scale,sy:(height-frameHeight/scale)/2-dy/scale,sw:frameWidth/scale,sh:frameHeight/scale};
    }
    function create(canvas,{maxBytes=5*1024*1024,maxDimension=4096}={}){
        const ctx=canvas.getContext('2d');let image,url,zoom=1,dx=0,dy=0,drag,sequence=0,destroyed=false;
        const listeners=[];
        const on=(name,handler)=>{canvas.addEventListener(name,handler);listeners.push([name,handler]);};
        function paint(){
            ctx.clearRect(0,0,canvas.width,canvas.height);if(!image)return;
            const g=geometry(image.naturalWidth,image.naturalHeight,canvas.width,canvas.height,zoom,dx,dy);dx=g.dx;dy=g.dy;
            ctx.drawImage(image,g.sx,g.sy,g.sw,g.sh,0,0,canvas.width,canvas.height);
            ctx.strokeStyle='rgba(255,255,255,.65)';ctx.lineWidth=1;
            for(const fraction of [1/3,2/3]){ctx.beginPath();ctx.moveTo(canvas.width*fraction,0);ctx.lineTo(canvas.width*fraction,canvas.height);ctx.stroke();ctx.beginPath();ctx.moveTo(0,canvas.height*fraction);ctx.lineTo(canvas.width,canvas.height*fraction);ctx.stroke();}
        }
        function reset(){zoom=1;dx=dy=0;drag=null;paint();}
        async function load(file){
            const ticket=++sequence;
            if(!['image/jpeg','image/png','image/webp'].includes(file?.type)||file.size>maxBytes)throw new Error('Selecciona una imagen JPG, PNG o WebP dentro del tamaño permitido.');
            const next=URL.createObjectURL(file),candidate=new Image();
            try{
                await new Promise((resolve,reject)=>{candidate.onload=resolve;candidate.onerror=()=>reject(new Error('No se pudo abrir esta imagen.'));candidate.src=next;});
                if(candidate.naturalWidth>maxDimension||candidate.naturalHeight>maxDimension)throw new Error('La imagen supera las dimensiones permitidas.');
                if(ticket!==sequence||destroyed){URL.revokeObjectURL(next);return false;}
                if(url)URL.revokeObjectURL(url);url=next;image=candidate;reset();return true;
            }catch(error){URL.revokeObjectURL(next);throw error;}
        }
        on('pointerdown',event=>{if(!image)return;canvas.setPointerCapture(event.pointerId);drag={id:event.pointerId,x:event.clientX,y:event.clientY,dx,dy};});
        on('pointermove',event=>{if(!drag||event.pointerId!==drag.id)return;const box=canvas.getBoundingClientRect();dx=drag.dx+(event.clientX-drag.x)*canvas.width/box.width;dy=drag.dy+(event.clientY-drag.y)*canvas.height/box.height;paint();});
        const end=()=>{drag=null;};on('pointerup',end);on('pointercancel',end);on('lostpointercapture',end);
        on('keydown',event=>{if(!image||!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key))return;event.preventDefault();const step=event.shiftKey?20:5;dx+=event.key==='ArrowLeft'?-step:event.key==='ArrowRight'?step:0;dy+=event.key==='ArrowUp'?-step:event.key==='ArrowDown'?step:0;paint();});
        return {
            load,reset,setZoom(value){zoom=Math.max(1,Math.min(4,Number(value)||1));paint();},
            async file(width,height){
                if(!image||destroyed)throw new Error('Selecciona una imagen antes de guardar.');
                if(![width,height].every(value=>Number.isInteger(value)&&value>0&&value<=4096)||Math.abs(width/height-canvas.width/canvas.height)>0.001)throw new Error('El tamaño de salida no coincide con el área de recorte.');
                const g=geometry(image.naturalWidth,image.naturalHeight,canvas.width,canvas.height,zoom,dx,dy),output=document.createElement('canvas');output.width=width;output.height=height;
                output.getContext('2d').drawImage(image,g.sx,g.sy,g.sw,g.sh,0,0,width,height);
                const blob=await new Promise(resolve=>output.toBlob(resolve,'image/png'));
                if(!blob)throw new Error('No se pudo preparar la imagen recortada.');
                return new File([blob],'imagen-recortada.png',{type:'image/png'});
            },
            destroy(){destroyed=true;sequence++;if(url)URL.revokeObjectURL(url);url=null;image=null;drag=null;listeners.forEach(([name,handler])=>canvas.removeEventListener(name,handler));},
        };
    }
    global.JauCanvasCropper={geometry,create};
})(globalThis);
