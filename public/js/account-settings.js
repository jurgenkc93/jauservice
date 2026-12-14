(function(global){
    'use strict';
    const esc=value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let account,generation=0,busy=false;
    const zones=['UTC','America/Mexico_City','America/Monterrey','America/Cancun','America/Tijuana','America/Bogota','America/Lima','America/New_York','America/Los_Angeles','Europe/Madrid'];
    const password=()=>'<label class="field">Contraseña actual<input class="form-control" name="current_password" type="password" required maxlength="128" autocomplete="current-password"></label>';
    async function request(path,data,method='GET'){
        const response=await fetch(path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},...(method==='GET'?{}:{body:JSON.stringify(data)})});
        let result;try{result=await response.json();}catch{throw new Error('No se pudo recibir la respuesta. Actualiza la configuración antes de reintentar.');}
        if(!response.ok)throw new Error(Object.values(result.errors||{}).flat()[0]||result.message||'No se pudo guardar la configuración.');
        return result;
    }
    async function load(){
        const token=++generation;
        try{
            const [data,activity]=await Promise.all([request('/api/account'),request('/api/account/sessions')]);
            const root=document.querySelector('#account-settings-root');if(!root||token!==generation)return;
            account=data.user;
            const options=[...new Set([...zones,account.timezone])];
            root.innerHTML=`<section class="card login-card"><h2>Datos de mi cuenta</h2><p>Rol: ${account.role==='superadmin'?'Superadmin':account.role==='admin'?'Administrador':account.role==='trusted'?'Persona de confianza':'Usuario'}</p><form id="account-profile-form" class="business-form"><label class="field">Nombre<input class="form-control" name="name" required maxlength="100" autocomplete="name" value="${esc(account.name)}"></label><label class="field">Correo de acceso<input class="form-control" name="email" type="email" required maxlength="254" autocomplete="email" value="${esc(account.email)}"></label><p>Cambiar el correo cerrará las demás sesiones. Los nombres de tus perfiles familiares se conservan.</p>${password()}<p role="status" aria-live="polite"></p><button class="btn button">Guardar datos</button></form></section><section class="card login-card"><h2>Preferencias</h2><form id="account-preferences-form" class="business-form"><label class="field">Formato de fechas y números<select class="form-select" name="locale"><option value="es-MX" ${account.locale==='es-MX'?'selected':''}>Español (México)</option><option value="en-US" ${account.locale==='en-US'?'selected':''}>English (United States)</option></select></label><label class="field">Zona horaria<select class="form-select" name="timezone">${options.map(zone=>`<option value="${esc(zone)}" ${zone===account.timezone?'selected':''}>${esc(zone)}</option>`).join('')}</select></label><p>La zona determina el día actual y la hora de actividad. Las fechas familiares conservan el día registrado y los importes siguen en pesos mexicanos.</p><p role="status" aria-live="polite"></p><button class="btn button">Guardar preferencias</button></form></section><section class="card login-card"><h2>Sesiones recientes</h2>${activity.canListSessions?`<ul class="account-sessions">${activity.sessions.map(session=>`<li><strong>${session.current?'Esta sesión':'Otra sesión'}</strong><p>${esc(session.device)}</p><small>${esc(session.ip||'IP no disponible')} · ${esc(new Date(session.lastSeen).toLocaleString(account.locale,{timeZone:account.timezone}))}</small></li>`).join('')||'<li>No hay sesiones recientes para mostrar.</li>'}</ul>`:'<p>El detalle de dispositivos no está disponible. Puedes cerrar las otras sesiones.</p>'}<button class="btn button secondary" data-account-refresh>Actualizar sesiones</button><form id="account-sessions-form" class="business-form"><p>Cierra las demás sesiones de tu cuenta y conserva esta. Tendrán que iniciar sesión nuevamente.</p>${password()}<p role="status" aria-live="polite"></p><button class="btn button">Cerrar otras sesiones</button></form></section>`;
        }catch(error){const root=document.querySelector('#account-settings-root');if(root&&token===generation){root.innerHTML='<p role="alert"></p><button class="btn button secondary" data-account-refresh>Reintentar</button>';root.querySelector('[role=alert]').textContent=error.message;}}
    }
    function view(){setTimeout(load,0);return '<div id="account-settings-root" aria-live="polite"><p>Cargando configuración…</p></div>';}
    document.addEventListener('click',event=>{if(event.target.closest('[data-account-refresh]')&&!busy)load();});
    document.addEventListener('submit',async event=>{
        const form=event.target;
        const paths={'account-profile-form':['/api/account/profile','PUT'],'account-preferences-form':['/api/account/preferences','PUT'],'account-sessions-form':['/api/account/sessions/revoke','POST']};
        if(!paths[form.id])return;event.preventDefault();if(busy||!account)return;busy=true;
        const button=form.querySelector('button'),status=form.querySelector('[role=status]');button.disabled=true;status.textContent='Guardando…';
        try{
            const [path,method]=paths[form.id],result=await request(path,{...Object.fromEntries(new FormData(form)),revision:account.revision},method);
            document.querySelector('meta[name="csrf-token"]').content=result.csrfToken;
            if(form.id==='account-sessions-form'){account=result.user;form.reset();await load();global.JauFamily.toast('Las demás sesiones se cerraron.');}
            else location.reload();
        }catch(error){status.textContent=error.message;if(form.elements.current_password)form.elements.current_password.value='';}
        finally{busy=false;button.disabled=false;}
    });
    global.addEventListener('account-updated',()=>{if(document.querySelector('#account-settings-root'))load();});
    global.JauAccount={view};
})(window);
