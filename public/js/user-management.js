(function(global){
    'use strict';
    const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const roleName=role=>({superadmin:'Superadmin',admin:'Administrador',trusted:'Persona de confianza',user:'Usuario'})[role]||'Usuario';
    let users=[],page=1,lastPage=1,search='',generation=0,busy=false,timer;
    const api=()=>global.JauBusiness;
    async function request(path,data,method='GET'){
        const response=await fetch(path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},...(method==='GET'?{}:{body:JSON.stringify(data)})});
        let result;try{result=await response.json();}catch{throw new Error('El servidor no respondió correctamente. Actualiza antes de reintentar.');}
        if(!response.ok){
            if(response.status===401)location.assign('/login');
            throw new Error(Object.values(result.errors||{}).flat()[0]||result.message||'No se pudo completar la operación.');
        }
        return result;
    }
    async function load(){
        const token=++generation;
        try{
            const result=await request('/api/users?'+new URLSearchParams({page,search}));
            const root=document.querySelector('#user-results');if(!root||token!==generation)return;
            users=result.users;page=result.page;lastPage=result.lastPage;
            if(page>lastPage){page=lastPage;return load();}
            root.innerHTML=`<div class="users-list-meta"><p>${result.total} usuarios</p><span>Página ${page} de ${lastPage}</span></div><div class="table-wrap users-table-wrap"><table class="users-table"><thead><tr><th>Usuario</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>${users.length?users.map(user=>`<tr><td data-label="Usuario" class="users-name"><strong>${esc(user.name)}</strong>${user.id===global.JauSession.user.id?'<small>Tu cuenta</small>':''}</td><td data-label="Correo">${esc(user.email)}</td><td data-label="Rol"><span class="user-role user-role-${user.role}">${roleName(user.role)}</span></td><td data-label="Estado"><span class="user-state ${user.isBlocked?'is-blocked':''}">${user.isBlocked?'Bloqueado':'Activo'}</span></td><td data-label="Acciones"><div class="users-row-actions">${user.role==='superadmin'?'<span class="users-protected">Cuenta protegida</span>'+(user.id===global.JauSession.user.id?'<a class="btn button secondary" href="/login" data-go="login">Mi cuenta</a>':''):`<button class="btn button secondary" data-user-action="edit" data-user-id="${user.id}">Editar</button>${user.id===global.JauSession.user.id?'':`<button class="btn button secondary" data-user-action="status" data-user-id="${user.id}">${user.isBlocked?'Desbloquear':'Bloquear'}</button><button class="btn button secondary users-delete" data-user-action="delete" data-user-id="${user.id}">Eliminar</button>`}`}</div></td></tr>`).join(''):'<tr><td colspan="5" class="empty">No hay usuarios con esta búsqueda.</td></tr>'}</tbody></table></div><div class="users-pagination"><button class="btn button secondary" data-user-page="${page-1}" ${page<=1?'disabled':''}>Anterior</button><span>${page} / ${lastPage}</span><button class="btn button secondary" data-user-page="${page+1}" ${page>=lastPage?'disabled':''}>Siguiente</button></div>`;
        }catch(error){const root=document.querySelector('#user-results');if(root&&token===generation){root.innerHTML='<p role="alert"></p><button class="btn button secondary" data-user-reload>Reintentar</button>';root.querySelector('[role=alert]').textContent=error.message;}}
    }
    function view(){
        setTimeout(load,0);
        return `<section class="users-page"><section class="page-heading"><div><span class="eyebrow">ADMINISTRACIÓN</span><h1>Usuarios</h1><p>Crea cuentas, administra sus permisos y controla su acceso.</p></div><button class="btn button" data-user-action="create">＋ Crear usuario</button></section><section class="card users-card"><div class="toolbar users-toolbar"><label class="field">Buscar por nombre o correo<input class="form-control" id="user-search" maxlength="100" value="${esc(search)}"></label></div><div id="user-results" aria-live="polite">Cargando usuarios…</div></section></section>`;
    }
    const passwordField=(label,name,required=false)=>`<label class="field">${label}<input class="form-control" type="password" name="${name}" ${required?'required':''} maxlength="128" autocomplete="${name==='current_password'?'current-password':'new-password'}"></label>`;
    function dialog(action,user){
        if(user?.role==='superadmin'){api().toast('Esta cuenta está protegida. Usa Mi cuenta para editar tus propios datos.');return;}
        const edit=action==='edit',create=action==='create',account=create||edit;
        const title={create:'Crear usuario',edit:'Editar usuario',status:user?.isBlocked?'Desbloquear usuario':'Bloquear usuario',delete:'Eliminar usuario'}[action];
        const own=user?.id===global.JauSession.user.id;
        api().modal(title,`<form id="user-management-form" class="business-form">${account?`<label class="field">Nombre<input class="form-control" name="name" required maxlength="100" value="${esc(user?.name)}" autocomplete="name"></label><label class="field">Correo<input class="form-control" name="email" type="email" required maxlength="254" value="${esc(user?.email)}" autocomplete="email"></label><label class="field">Rol<select class="form-select" name="role" ${own?'disabled':''}><option value="user" ${!user||user.role==='user'?'selected':''}>Usuario · árbol familiar</option><option value="trusted" ${user?.role==='trusted'?'selected':''}>Persona de confianza · negocios y finanzas</option><option value="admin" ${user?.isAdmin?'selected':''}>Administrador · usuarios y finanzas</option></select></label><p>${edit?'Deja la nueva contraseña vacía para conservar la actual. ':''}La contraseña debe tener entre 10 y 128 caracteres, mayúsculas, minúsculas y números.</p>${passwordField(create?'Contraseña':'Nueva contraseña','password',create)}${passwordField('Confirmar contraseña','password_confirmation',create)}`:`<p><strong>${esc(user.name)}</strong> · ${esc(user.email)}</p><p>${action==='delete'?'La cuenta desaparecerá de la lista y perderá el acceso. Sus registros se conservarán para proteger los árboles compartidos y los historiales.':user.isBlocked?'Podrá iniciar sesión de nuevo; las sesiones anteriores seguirán revocadas.':'Se impedirá el inicio de sesión y se revocarán las sesiones abiertas.'}</p>`}<hr>${passwordField('Tu contraseña de administrador','current_password',true)}<p role="alert" id="user-form-error"></p><button class="btn button" type="submit">${title}</button></form>`);
        const modal=document.querySelector('#modal');modal.classList.add('users-dialog');modal.addEventListener('close',()=>modal.classList.remove('users-dialog'),{once:true});
        const form=document.querySelector('#user-management-form');form.dataset.userOperation=action;if(user){form.dataset.user=String(user.id);form.dataset.revision=String(user.revision);}
    }
    document.addEventListener('click',event=>{
        const button=event.target.closest('[data-user-action]');
        if(button){const user=users.find(user=>user.id===Number(button.dataset.userId));if(button.dataset.userAction==='create'||user)dialog(button.dataset.userAction,user);}
        const pager=event.target.closest('[data-user-page]');if(pager){page=Number(pager.dataset.userPage);load();}
        if(event.target.closest('[data-user-reload]'))load();
    });
    document.addEventListener('input',event=>{if(event.target.id==='user-search'){search=event.target.value;page=1;clearTimeout(timer);timer=setTimeout(load,350);}});
    document.addEventListener('submit',async event=>{
        const form=event.target;if(form.id!=='user-management-form')return;event.preventDefault();if(busy)return;busy=true;
        const dialog=document.querySelector('#modal'),buttons=[...dialog.querySelectorAll('button')],cancel=event=>event.preventDefault();
        buttons.forEach(button=>button.disabled=true);dialog.addEventListener('cancel',cancel);
        const action=form.dataset.userOperation,id=Number(form.dataset.user),revision=Number(form.dataset.revision);
        const data={current_password:form.elements.current_password.value};
        if(action!=='create')data.revision=revision;
        let method='POST',path='/api/users';
        if(action==='create'||action==='edit')Object.assign(data,{name:form.elements.name.value,email:form.elements.email.value,role:form.elements.role.value,...(form.elements.password.value?{password:form.elements.password.value,password_confirmation:form.elements.password_confirmation.value}:{})});
        if(action==='edit'){method='PUT';path+='/'+id;}
        if(action==='status'){method='PATCH';path+='/'+id+'/status';data.isBlocked=!users.find(user=>user.id===id).isBlocked;}
        if(action==='delete'){method='DELETE';path+='/'+id;}
        try{
            const result=await request(path,data,method);
            form.reset();dialog.close();document.querySelector('#modal-body').innerHTML='';
            if(result.user?.id===global.JauSession.user.id)location.reload();else{await load();api().toast(({create:'Usuario creado.',edit:'Cambios guardados.',status:data.isBlocked?'Usuario bloqueado.':'Usuario desbloqueado.',delete:'Usuario eliminado.'})[action]);}
        }catch(error){document.querySelector('#user-form-error').textContent=error.message;form.elements.current_password.value='';}
        finally{busy=false;buttons.forEach(button=>button.disabled=false);dialog.removeEventListener('cancel',cancel);}
    });
    global.JauUsers={view};
})(window);
