(() => {
    'use strict';
    const context=window.JauSession?.workspace;
    async function request(path,data,method='GET'){
        const response=await fetch(path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||'',...(context?{'X-Workspace-Owner':String(context.ownerId)}:{})},...(method==='GET'?{}:{body:JSON.stringify(data)})});
        let result;try{result=await response.json();}catch{throw new Error('No se pudo confirmar la respuesta del servidor. Actualiza antes de reintentar.');}
        if(!response.ok){const error=new Error(Object.values(result.errors||{}).flat()[0]||result.message||'No se pudo completar la operación.');error.status=response.status;if(response.status===401)location.assign('/login');throw error;}
        return result;
    }
    document.addEventListener('change',async ev=>{
        if(ev.target.id!=='workspace-owner')return;
        ev.target.disabled=true;
        try{await request('/api/workspaces/select',{ownerId:Number(ev.target.value)},'POST');location.reload();}
        catch(error){ev.target.value=String(context.ownerId);ev.target.disabled=false;window.JauBusiness?.toast(error.message);}
    });
    window.JauWorkspaceAPI={request};
})();
