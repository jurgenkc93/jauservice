(function(){
    'use strict';
    let dispose;
    document.addEventListener('click',event=>{
        const button=event.target.closest('[data-business-image]');if(!button)return;
        dispose?.();
        const id=Number(button.dataset.businessImage),business=window.JauBusiness.getState().businesses.find(item=>item.id===id);
        if(!business)return;
        window.JauBusiness.modal('Imagen del negocio',`<form id="business-image-form" class="business-form"><label class="field">Cambiar imagen<input class="form-control" name="image" type="file" accept="image/jpeg,image/png,image/webp"></label><p>JPG, PNG o WebP. Máximo 5 MB y 4096 × 4096 píxeles. Arrastra la imagen y ajusta el zoom para elegir el área que se mostrará. Para recuperar zonas descartadas, vuelve a seleccionar el archivo original.</p><canvas id="business-image-preview" class="business-crop-canvas" width="560" height="240" tabindex="0" aria-label="Área seleccionada de la imagen del negocio. Arrastra o usa las flechas para moverla." hidden></canvas><label class="field">Acercar<input name="zoom" type="range" min="1" max="4" step="0.01" value="1" disabled></label><p id="business-image-status" role="status" aria-live="polite">Selecciona una imagen para comenzar.</p><div class="business-actions"><button class="btn button secondary" id="business-image-reset" type="button" disabled>Restablecer encuadre</button><button class="btn button" type="submit" disabled>Guardar área seleccionada</button></div></form>`);
        const form=document.querySelector('#business-image-form'),dialog=form.closest('dialog'),canvas=form.querySelector('canvas'),slider=form.elements.zoom,
            save=form.querySelector('[type=submit]'),reset=form.querySelector('#business-image-reset'),status=form.querySelector('[role=status]'),controller=new AbortController();
        const crop=window.JauCanvasCropper.create(canvas);let selection=0,ready=false,closed=false;
        const cleanup=()=>{if(closed)return;closed=true;controller.abort();crop.destroy();if(dispose===cleanup)dispose=null;};dispose=cleanup;
        dialog.addEventListener('close',cleanup,{once:true});
        function loading(){ready=false;save.disabled=slider.disabled=reset.disabled=true;canvas.hidden=true;status.textContent='Preparando imagen…';}
        async function load(file,ticket=++selection){
            try{const loaded=await crop.load(file);if(closed||ticket!==selection||!loaded)return;
                ready=true;slider.value='1';save.disabled=slider.disabled=reset.disabled=false;canvas.hidden=false;status.textContent='Se guardará únicamente el área visible en el canvas.';
            }catch(error){if(!closed&&ticket===selection){ready=false;status.textContent=error.message;}}
        }
        form.elements.image.addEventListener('change',()=>{const file=form.elements.image.files[0];if(!file)return;loading();load(file);});
        slider.addEventListener('input',()=>crop.setZoom(slider.value));
        reset.addEventListener('click',()=>{crop.reset();slider.value='1';});
        form.addEventListener('submit',async event=>{
            event.preventDefault();if(!ready||form.dataset.busy)return;
            const buttons=[...dialog.querySelectorAll('button')],prevent=event=>event.preventDefault();
            form.dataset.busy='1';form.inert=true;buttons.forEach(item=>item.disabled=true);dialog.addEventListener('cancel',prevent);status.textContent='Guardando imagen…';
            try{const file=await crop.file(1400,600),result=await window.JauBusinessSync.uploadImage(id,file);
                window.JauBusiness.replaceFinancial(result);dialog.close();window.JauBusiness.toast('Imagen recortada guardada en tu cuenta.');
            }catch(error){status.textContent=error.message;}
            finally{delete form.dataset.busy;form.inert=false;buttons.forEach(item=>item.disabled=false);dialog.removeEventListener('cancel',prevent);}
        });
        if(business.imageUrl){
            const ticket=++selection;loading();
            fetch(business.imageUrl,{credentials:'same-origin',signal:controller.signal}).then(response=>{
                if(!response.ok)throw new Error('No se pudo cargar la imagen actual. Selecciona un archivo para reemplazarla.');return response.blob();
            }).then(blob=>{if(!closed&&ticket===selection)return load(blob,ticket);}).catch(error=>{if(!closed&&ticket===selection)status.textContent=error.message;});
        }
    });
})();
