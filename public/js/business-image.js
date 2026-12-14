(function(){
    'use strict';
    let preview;
    const release=()=>{if(preview)URL.revokeObjectURL(preview);preview=null;};
    document.addEventListener('click',event=>{
        const button=event.target.closest('[data-business-image]');if(!button)return;
        window.JauBusiness.modal('Imagen del negocio',`<form id="business-image-form" class="business-form"><input type="hidden" name="business" value="${Number(button.dataset.businessImage)}"><label class="field">Imagen<input class="form-control" name="image" type="file" accept="image/jpeg,image/png,image/webp" required></label><p>JPG, PNG o WebP. Máximo 5 MB y 4096 × 4096 píxeles.</p><img id="business-image-preview" class="business-cover" alt="Vista previa de la imagen seleccionada" hidden><button class="btn button">Guardar imagen</button></form>`);
        const dialog=document.querySelector('#modal');
        dialog.addEventListener('close',release,{once:true});
    });
    document.addEventListener('change',event=>{
        if(event.target.form?.id!=='business-image-form'||event.target.name!=='image')return;
        release();const file=event.target.files[0],img=document.querySelector('#business-image-preview');img.hidden=!file;
        if(file){preview=URL.createObjectURL(file);img.src=preview;}
    });
    document.addEventListener('submit',async event=>{
        const form=event.target;if(form.id!=='business-image-form')return;event.preventDefault();if(form.dataset.busy)return;
        const dialog=document.querySelector('#modal'),buttons=[...dialog.querySelectorAll('button')];
        form.dataset.busy='1';buttons.forEach(b=>b.disabled=true);
        const prevent=event=>event.preventDefault();dialog.addEventListener('cancel',prevent);
        try{const result=await window.JauBusinessSync.uploadImage(Number(form.elements.business.value),form.elements.image.files[0]);window.JauBusiness.replaceFinancial(result);dialog.close();window.JauBusiness.toast('Imagen guardada en tu cuenta.');}
        catch(error){window.JauBusiness.toast(error.message);}
        finally{delete form.dataset.busy;buttons.forEach(b=>b.disabled=false);dialog.removeEventListener('cancel',prevent);}
    });
})();
