(function(global){
    const session=global.JauSession||{},esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let revision=session.revision,saved=JSON.stringify(session.people||[]),pending=false;
    // Capture pre-server browser data before normal saves update the account cache.
    const accountKey=session.user?'jauservice-user-'+session.user.id:null;
    if(accountKey){
        try{const raw=localStorage.getItem(accountKey);if(raw&&!localStorage.getItem(accountKey+'-legacy'))localStorage.setItem(accountKey+'-legacy',raw);}catch{}
    }
    function importOptions(){
        const keys=['raices-demo-v1',...(accountKey?[accountKey+'-legacy']:[])];
        return keys.filter(key=>{try{return JSON.parse(localStorage.getItem(key))?.people?.length;}catch{return false;}});
    }
    function importDialog(){
        const keys=importOptions();if(!keys.length)throw new Error('No hay familiares locales para importar.');
        global.JauFamily.modal('Importar desde este navegador',`<form id="family-import" class="business-form"><label class="field">Origen<select class="form-select" name="source">${keys.map(key=>`<option value="${esc(key)}">${key==='raices-demo-v1'?'Árbol de la demostración (incluye personas ficticias)':'Árbol anterior de mi cuenta'}</option>`).join('')}</select></label><label><input type="checkbox" name="reuseExisting"> Vincular recuerdos a personas que ya existen con el mismo identificador y nombre (solo para la copia anterior de mi cuenta).</label><p>Se copiarán personas, vínculos, historias y archivos disponibles a este árbol. Los originales del navegador se conservan. Repetir la importación omite lo que ya se importó y permite reintentar archivos pendientes.</p><button class="btn button">Importar al árbol actual</button><p role="status"></p></form>`);
    }
    async function importBrowser(key,progress,reuseExisting=false){
        const previous=JSON.parse(localStorage.getItem(key)||'null');
        if(!previous?.people?.length)throw new Error('No hay familiares locales para importar.');
        const identityKey='jauservice-import-source-'+key;
        let source=localStorage.getItem(identityKey);if(!source){source=crypto.randomUUID();localStorage.setItem(identityKey,source);}
        const people=previous.people.map(p=>{
            const q={...p,mother:Number(p.mother||0),father:Number(p.father||0),spouses:(p.spouses||[]).map(Number)};
            if(p.parent&&!p.mother&&!p.father)q.legacyParent=Number(p.parent);
            delete q.parent;return q;
        });
        progress.textContent='Importando personas y vínculos…';
        const result=await request('/api/trees/'+session.treeId+'/import',{source,people,reuseExisting:key!=='raices-demo-v1'&&reuseExisting});
        revision=result.revision;saved=JSON.stringify(result.people);global.JauFamily.replacePeople(result.people);
        const store=await import('./person-store.js');
        const dbName=key==='raices-demo-v1'?'jauservice-memories':`jauservice-memories-${session.user.id}-${session.treeId}`;
        let profiles=[];const failures=[];let stories=0,documents=0,images=0;
        try{profiles=await store.readBrowserProfiles(dbName);}catch(e){failures.push('No se pudieron leer los archivos del navegador: '+e.message);}
        for(const original of profiles){
            const target=result.mapping[original.id];
            if(!target){if(original.stories?.length||original.documents?.length)failures.push(`Recuerdos de persona ${original.id}: sin persona de origen.`);continue;}
            progress.textContent=`Importando recuerdos de la persona ${original.id}…`;
            try{
                const current=await store.readProfile(target);
                const prefix=source.replaceAll('-','').slice(0,16)+'-';
                const incomingStories=(original.stories||[]).map(s=>({...s,id:prefix+s.id,images:(s.images||[]).map(i=>({...i,id:prefix+i.id}))}));
                const incomingDocuments=(original.documents||[]).map(d=>({...d,id:prefix+d.id}));
                const addedStories=incomingStories.filter(s=>!current.stories.some(c=>c.id===s.id));
                const addedDocs=incomingDocuments.filter(d=>!current.documents.some(c=>c.id===d.id));
                if(!addedStories.length&&!addedDocs.length)continue;
                await store.saveRemoteProfile(target,{revision:current.revision,stories:addedStories,documents:addedDocs},true);
                stories+=addedStories.length;documents+=addedDocs.length;images+=addedStories.reduce((n,s)=>n+s.images.length,0);
            }catch(e){failures.push(`Persona ${original.id}: ${e.message}`);}
        }
        const legacy=people.filter(p=>p.legacyParent&&!p.mother&&!p.father).length;
        if(legacy)failures.push(`${legacy} vínculos antiguos se conservaron como legacyParent; falta identificar madre o padre.`);
        global.JauFamily.modal('Resultado de la importación',`<p>${result.imported} personas nuevas; ${result.skipped} ya importadas. ${stories} historias, ${images} imágenes y ${documents} documentos nuevos.</p><p>Los datos originales siguen en este navegador. Los registros ya importados conservan sus ediciones en el servidor.</p>${failures.length?`<p>Pendiente (puedes reintentar):</p><ul>${failures.map(f=>`<li>${esc(f)}</li>`).join('')}</ul>`:'<p>No quedaron archivos pendientes entre los perfiles encontrados.</p>'}`);
        return result;
    }
    async function request(path,data,method='POST'){
        const response=await fetch(path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},...(method==='GET'?{}:{body:JSON.stringify(data||{})})});
        const result=await response.json();if(!response.ok)throw new Error(Object.values(result.errors||{}).flat()[0]||result.message||'No se pudo completar la operación.');return result;
    }
    async function persist(people){
        if(!session.user||JSON.stringify(people)===saved)return;
        if(pending)throw new Error('Espera a que termine el guardado anterior.');pending=true;
        try{const result=await request('/api/trees/'+session.treeId,{people,revision},'PUT');revision=result.revision;saved=JSON.stringify(people);}finally{pending=false;}
    }
    async function refresh(){
        if(!session.user)return;
        if(pending)throw new Error('Hay un guardado en curso.');
        const result=await request('/api/trees/'+session.treeId,null,'GET');
        if(result.revision!==revision){revision=result.revision;saved=JSON.stringify(result.people);global.JauFamily.replacePeople(result.people);}
    }
    const token=()=>location.pathname.match(/\/invitaciones\/([A-Za-z0-9]{64})/)?.[1];
    function controls(){
        if(!session.user)return '<p class="notice">Crea una cuenta o inicia sesión para invitar usuarios y colaborar en un árbol compartido. <a href="/login" data-go="login">Entrar o registrarme →</a></p>';
        return `<div class="collaboration-controls"><span>Árbol compartido</span><select class="form-select" id="shared-tree" aria-label="Árbol familiar">${session.trees.map(t=>`<option value="${t.id}" ${t.id===session.treeId?'selected':''}>${esc(t.name)}</option>`).join('')}</select><button class="btn button secondary" data-collaborate="refresh">Actualizar árbol</button><button class="btn button secondary" data-collaborate="invite">Invitar colaborador</button><button class="btn button secondary" data-collaborate="import">Importar familiares de este navegador</button></div>`;
    }
    function login(){
        if(session.user)return `<section class="card login-card"><h1>${esc(session.user.name)}</h1><p>${esc(session.user.email)}</p>${token()?'<p>Te han invitado a colaborar en otro árbol.</p><button class="btn button" data-collaborate="accept">Aceptar invitación</button>':''}${session.user.canFinance?'<a class="btn button secondary" href="/" data-go="inicio">Vista general</a>':''}<a class="btn button secondary" href="/familia" data-go="familia">Mi árbol familiar</a><button class="btn button secondary" data-collaborate="logout">Cerrar sesión</button></section><section class="card login-card"><h2>Configuración de cuenta</h2><details class="account-register"><summary>Cambiar contraseña</summary><form id="account-password-form" class="business-form"><label class="field">Contraseña actual<input class="form-control" type="password" name="current_password" required maxlength="128" autocomplete="current-password"></label><label class="field">Nueva contraseña<input class="form-control" type="password" name="password" required minlength="10" maxlength="128" autocomplete="new-password"></label><label class="field">Confirmar nueva contraseña<input class="form-control" type="password" name="password_confirmation" required minlength="10" maxlength="128" autocomplete="new-password"></label><p>Usa al menos 10 caracteres, con mayúsculas, minúsculas y números. La nueva contraseña debe ser distinta de la actual. Se cerrarán las demás sesiones y conservarás esta.</p><p id="account-password-status" role="status" aria-live="polite"></p><button class="btn button" type="submit">Guardar contraseña</button></form></details></section>${global.JauAccount?.view()||''}`;
        return `<section class="card login-card"><h1>Comparte tu historia familiar</h1><p>${token()?'Inicia sesión o regístrate con el correo de la invitación.':'Crea tu cuenta e invita a tu familia a completar el árbol.'}</p><form id="account-login" class="business-form"><h2>Iniciar sesión</h2><label class="field">Correo<input class="form-control" name="email" type="email" required maxlength="254" autocomplete="email"></label><label class="field">Contraseña<input class="form-control" name="password" type="password" required maxlength="128" autocomplete="current-password"></label><button class="btn button">Entrar</button></form><details class="account-register"><summary>Crear cuenta</summary><form id="account-register" class="business-form"><label class="field">Nombre(s) y apellidos<input class="form-control" name="name" required maxlength="100" autocomplete="name"></label><label class="field">Correo<input class="form-control" name="email" type="email" required maxlength="254" autocomplete="email"></label><label class="field">Contraseña (10–128 caracteres, mayúsculas, minúsculas y números)<input class="form-control" name="password" type="password" required minlength="10" maxlength="128" autocomplete="new-password"></label><label class="field">Confirmar contraseña<input class="form-control" name="password_confirmation" type="password" required minlength="10" maxlength="128" autocomplete="new-password"></label><button class="btn button">Crear mi cuenta</button></form></details></section>`;
    }
    function invite(person){
        const api=global.JauFamily;
        if(!session.user){api.toast('Inicia sesión para invitar a colaborar.');return;}
        if(person&&global.JauDates.isDeceased(person)){api.toast('Los perfiles históricos no se vinculan a cuentas de acceso.');return;}
        api.modal('Invitar al árbol familiar',`<form id="family-invite" class="business-form"><input name="personId" type="hidden" value="${person?.id||''}"><label class="field">Correo del usuario<input class="form-control" name="email" type="email" required value="${esc(person?.email||'')}"></label><p class="form-note">Podrá agregar familiares y editar este árbol. La invitación vence en 7 días y solo podrá aceptarse con este correo.</p><button class="btn button">Crear invitación</button></form>`);
    }
    global.JauCollab={persist,refresh,controls,login,invite,get savedPeople(){return JSON.parse(saved);}};
    document.addEventListener('submit',async event=>{
        if(event.target.id==='account-password-form'){
            event.preventDefault();const form=event.target;if(form.dataset.submitting)return;form.dataset.submitting='1';
            const button=form.querySelector('button'),status=form.querySelector('#account-password-status');button.disabled=true;status.textContent='Guardando…';
            try{
                const result=await request('/api/account/password',Object.fromEntries(new FormData(form)),'PUT');
                document.querySelector('meta[name="csrf-token"]').content=result.csrfToken;
                form.reset();status.textContent=result.message;global.dispatchEvent(new Event('account-updated'));
            }catch(error){status.textContent=error.message;form.elements.current_password.value='';}
            finally{delete form.dataset.submitting;button.disabled=false;}
            return;
        }

        if(event.target.id==='family-import'){
            event.preventDefault();const form=event.target,button=form.querySelector('button');button.disabled=true;
            try{await importBrowser(form.elements.source.value,form.querySelector('[role="status"]'),form.elements.reuseExisting.checked);}catch(e){global.JauFamily.toast(e.message);}finally{button.disabled=false;}return;
        }
        const form=event.target;if(!['account-login','account-register','family-invite'].includes(form.id))return;event.preventDefault();const button=form.querySelector('button');button.disabled=true;
        try{
            const data=Object.fromEntries(new FormData(form));
            if(form.id==='family-invite'){
                const result=await request('/api/trees/'+session.treeId+'/invitations',{email:data.email,...(data.personId?{personId:Number(data.personId)}:{})});
                global.JauFamily.modal('Invitación creada',`<p>${esc(result.message)}</p><label class="field">Enlace de invitación<input class="form-control" id="invitation-url" readonly value="${esc(result.url)}"></label><button class="btn button" data-collaborate="copy">Copiar enlace</button>`);
            }else{const result=await request('/api/'+(form.id==='account-register'?'register':'login'),data);location.assign(token()?location.pathname:(result.redirect||'/familia'));}
        }catch(error){global.JauFamily.toast(error.message);}finally{button.disabled=false;}
    });
    document.addEventListener('change',async event=>{if(event.target.id!=='shared-tree')return;try{await request('/api/trees/'+Number(event.target.value)+'/select');location.assign('/familia');}catch(e){global.JauFamily.toast(e.message);}});
    document.addEventListener('click',async event=>{
        const button=event.target.closest('[data-collaborate]');if(!button)return;event.preventDefault();button.disabled=true;
        try{
            switch(button.dataset.collaborate){
                case 'invite':invite();break;
                case 'refresh':await refresh();global.JauFamily.toast('Árbol actualizado.');break;
                case 'logout':await request('/api/logout');location.assign('/login');break;
                case 'accept':await request('/api/invitations/'+token()+'/accept');location.assign('/familia');break;
                case 'copy':{const input=document.querySelector('#invitation-url');try{await navigator.clipboard.writeText(input.value);global.JauFamily.toast('Enlace copiado.');}catch{input.select();global.JauFamily.toast('Copia el enlace seleccionado.');}break;}
                case 'import':{
                    importDialog();break;
                }
            }
        }catch(error){global.JauFamily.toast(error.message);}finally{button.disabled=false;}
    });
    if(session.user)setInterval(()=>{if(!pending&&!document.querySelector('dialog[open]')&&global.JauFamily&&JSON.stringify(global.JauFamily.getPeople())===saved)refresh().catch(()=>{});},30000);
})(globalThis);
