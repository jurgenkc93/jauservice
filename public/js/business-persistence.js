(function(global){
    'use strict';
    const keys=['businesses','products','movements','sales','closings'];
    const session=global.JauSession||{};
    let revision=session.business?.revision||0,pending=false;
    const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const pick=state=>Object.fromEntries(keys.map(k=>[k,state[k]||[]]));
    async function request(path,data,method='POST'){
        const r=await fetch(path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json',
            'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,...(session.workspace?{'X-Workspace-Owner':String(session.workspace.ownerId)}:{})},...(method==='GET'?{}:{body:JSON.stringify(data)})});
        let value;try{value=await r.json();}catch{throw new Error('El servidor no devolvió una respuesta válida. Actualiza antes de reintentar.');}
        if(!r.ok){const e=new Error(Object.values(value.errors||{}).flat()[0]||value.message||'No se pudo guardar el negocio.');e.status=r.status;throw e;}
        return value;
    }
    async function refresh(){
        if(pending)throw new Error('Espera a que termine el guardado actual.');
        const state=await request('/api/business-workspace',null,'GET');revision=state.revision;global.JauBusiness.replaceFinancial(state);return state;
    }
    async function persist(next){
        if(pending)throw new Error('Hay otro guardado de negocios en curso.');pending=true;
        const data={state:pick(next),revision,operationId:crypto.randomUUID()};
        try{
            let result;
            try{result=await request('/api/business-workspace',data,'PUT');}
            catch(e){if(e.status)throw e;result=await request('/api/business-workspace',data,'PUT');}
            revision=result.revision;return result;
        }finally{pending=false;}
    }
    function sources(){
        const candidates=['jauservice-finance-legacy-'+session.user.id,'jauservice-user-'+session.user.id+'-legacy','raices-demo-v1'];
        return candidates.filter(key=>{try{return JSON.parse(localStorage.getItem(key))?.businesses?.length;}catch{return false;}});
    }
    function dialog(){
        const options=sources();if(!options.length)throw new Error('No hay negocios de este navegador para importar.');
        global.JauBusiness.modal('Importar negocios del navegador',`<form id="business-import-form" class="business-form"><label class="field">Origen<select class="form-select" name="source">${options.map(key=>`<option value="${esc(key)}">${key==='raices-demo-v1'?'Demostración pública (incluye datos ficticios)':key.startsWith('jauservice-finance')?'Copia financiera anterior de mi cuenta':'Copia anterior del espacio de mi cuenta'}</option>`).join('')}</select></label><p>Se copiarán negocios, productos, ventas, movimientos y cortes a tu cuenta. Los originales se conservan. Los negocios con datos incompletos se mostrarán como pendientes; repetir desde el mismo origen omite lo ya importado.</p><button class="btn button">Importar a mi cuenta</button></form>`);
    }
    function controls(){
        if(session.workspace&&!session.workspace.isOwner)return '<div class="notice">Espacio compartido: consulta de negocios y finanzas.</div><button class="btn button secondary" data-business-sync="refresh">Actualizar negocios</button>';
        if(!session.user)return '<div class="notice">Demostración local: los negocios se guardan en este navegador. <a href="/login" data-go="login">Inicia sesión para guardarlos en tu cuenta.</a></div>';
        return '<div class="notice">Tus negocios son privados y se guardan en tu cuenta, disponibles desde otros dispositivos.</div><div class="business-actions"><button class="btn button secondary" data-business-sync="refresh">Actualizar negocios</button><button class="btn button secondary" data-business-sync="import">Importar negocios de este navegador</button></div>';
    }
    async function uploadImage(id,file){
        if(pending)throw new Error('Espera a que termine el guardado actual.');pending=true;
        try{
            const body=new FormData();body.append('image',file);body.append('revision',revision);
            const response=await fetch('/api/businesses/'+id+'/image',{method:'POST',credentials:'same-origin',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body});
            let result;try{result=await response.json();}catch{throw new Error('No se pudo recibir la respuesta. Actualiza los negocios antes de reintentar.');}
            if(!response.ok)throw new Error(Object.values(result.errors||{}).flat()[0]||result.message||'No se pudo subir la imagen.');
            revision=result.revision;return result;
        }finally{pending=false;}
    }
    global.JauBusinessSync={persist,refresh,controls,uploadImage};
    document.addEventListener('click',async event=>{
        const button=event.target.closest('[data-business-sync]');if(!button)return;event.preventDefault();button.disabled=true;
        try{if(button.dataset.businessSync==='refresh'){await refresh();global.JauBusiness.toast('Negocios actualizados.');}else dialog();}
        catch(e){global.JauBusiness.toast(e.message);}finally{button.disabled=false;}
    });
    document.addEventListener('submit',async event=>{
        const form=event.target;if(form.id!=='business-import-form')return;event.preventDefault();
        if(form.dataset.submitting==='1')return;form.dataset.submitting='1';const button=form.querySelector('button');button.disabled=true;
        try{
            if(pending)throw new Error('Espera a que termine el guardado actual.');
            const key=form.elements.source.value,raw=JSON.parse(localStorage.getItem(key)||'null');
            if(!raw?.businesses?.length)throw new Error('El origen no tiene negocios.');
            const identity='jauservice-business-import-source-'+key;
            let source=localStorage.getItem(identity);if(!source){source=crypto.randomUUID();localStorage.setItem(identity,source);}
            pending=true;
            const result=await request('/api/business-workspace/import',{source,state:pick(raw)});
            revision=result.state.revision;global.JauBusiness.replaceFinancial(result.state);
            const names={businesses:'negocios',products:'productos',movements:'movimientos',sales:'ventas',closings:'cortes'};
            global.JauBusiness.modal('Resultado de importación de negocios',`<ul>${keys.map(k=>`<li>${result.imported[k]} ${names[k]} nuevos; ${result.skipped[k]} ya importados.</li>`).join('')}</ul><p>Los originales del navegador se conservan. Los registros ya importados mantienen las ediciones del servidor.</p>${result.pending.length?'<p>Pendientes:</p><ul>'+result.pending.map(p=>`<li>${esc(p.business)}: ${esc(p.message)}</li>`).join('')+'</ul>':'<p>No quedaron registros pendientes.</p>'}`);
        }catch(e){global.JauBusiness.toast(e.message);delete form.dataset.submitting;}finally{pending=false;button.disabled=false;}
    });
})(globalThis);
