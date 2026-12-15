(() => {
    'use strict';
    const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const roleName=role=>({user:'Usuario',trusted:'Persona de confianza',admin:'Administrador',superadmin:'Superadmin'})[role]||'Usuario';
    const account=window.JauSession?.user;
    const context=window.JauSession?.workspace||{};
    const self={id:String(account?.id||''),name:account?.name||'',email:account?.email||'',role:account?.role||'user'};
    let members=context.members||[],viewer=self.id,search='',notice='',snapshot={},candidate=null,pending=false;
    const request=(...args)=>window.JauWorkspaceAPI.request(...args);
    const people=()=>members;
    const current=()=>self;
    const viewing=()=>members.find(p=>p.id===viewer)||self;
    const emit=()=>window.dispatchEvent(new CustomEvent('jau-visual-collaboration'));
    function setViewer(id){if(members.some(p=>p.id===id)){viewer=id;emit();}}
    function rows(){
        const text=v=>String(v).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
        return members.filter(p=>text([p.name,p.email,roleName(p.role)].join(' ')).includes(text(search))).map(p=>`<article class="collab-member"><span class="avatar">${esc(p.name.split(' ').slice(0,2).map(n=>n[0]).join(''))}</span><div class="collab-member-name"><strong>${esc(p.name)}${p.id===self.id?' · Tú':''}${String(context.ownerId)===p.id?' · Propietario':''}</strong><small>${esc(p.email)}</small></div><span class="collab-role">${esc(roleName(p.role))}</span><span class="collab-access">● Acceso activo<small>Todo el espacio</small></span><div class="collab-member-actions"><button class="btn button secondary" data-collab-tasks="${p.id}">Ver sus tareas</button>${context.isOwner&&String(context.ownerId)!==p.id?`<button class="collab-remove" data-collab-remove="${p.id}">Quitar acceso</button>`:''}</div></article>`).join('')||'<p class="empty">No hay personas con esta búsqueda.</p>';
    }
    function render(state){
        if(state)snapshot=state;
        return `<section class="collaborators-page"><div class="page-heading"><div><span class="eyebrow">UN ESPACIO PARA COLABORAR</span><h1>Colaboradores</h1><p>Vistas personales de tareas y acceso al contenido completo.</p></div><div class="business-actions"><button class="btn button secondary" data-collab-refresh>Actualizar</button>${context.isOwner?'<button class="btn button" data-collab-add>＋ Agregar colaborador</button>':''}</div></div>
        <div class="collab-overview"><section><span class="eyebrow">ACCESO DIRECTO</span><h2>Contenido compartido, sin invitaciones</h2><p>Los colaboradores pueden consultar todo el espacio, crear sus tareas y comentar. Cada tarea la editan su autor y el propietario. El propietario administra los accesos y los datos del espacio.</p><div class="collab-content-tags">${['Familia','Negocios y trabajos','Productos y ventas','Movimientos y cortes','Tareas y comentarios'].map(t=>`<span>✓ ${t}</span>`).join('')}</div><p class="collab-admin-note">Cada persona conserva su rol. Solo Administrador y Superadmin pueden editar roles desde Usuarios.</p></section><aside><strong>${members.length}</strong><span>personas con acceso</span><p>${snapshot.businesses?.length||0} negocios y trabajos<br>${snapshot.movements?.length||0} movimientos<br>Kanban y Gantt compartidos</p></aside></div><section class="card collab-members-panel"><div class="card-head"><div><h2>Personas en este espacio</h2><p>Acceso inmediato · rol de consulta</p></div></div><div class="collab-search"><label>Buscar colaborador<input type="search" id="collab-search" value="${esc(search)}" placeholder="Nombre, correo o rol"></label></div><p id="collab-notice" class="collab-notice" role="status">${esc(notice)}</p><div id="collab-members">${rows()}</div></section></section>`;
    }
    function repaint(){const root=document.querySelector('.collaborators-page');if(root)root.outerHTML=render();}
    async function refresh(){const result=await request('/api/workspace-collaborators');members=result.members;context.members=members;emit();repaint();}
    function addDialog(){
        candidate=null;document.querySelector('#collab-dialog')?.remove();
        const d=document.createElement('dialog');d.id='collab-dialog';d.className='task-dialog';
        d.innerHTML=`<div class="task-dialog-head"><div><span class="eyebrow">ACCESO INMEDIATO</span><h2>Agregar colaborador</h2></div><button data-collab-close aria-label="Cerrar">×</button></div><p class="collab-dialog-copy">Busca una cuenta existente por su correo completo. Al agregarla tendrá acceso inmediato a todo el espacio, sin invitación ni aprobación.</p><form id="collab-lookup-form"><label class="collab-directory-search">Correo electrónico<input type="email" name="email" required maxlength="254" autocomplete="off"></label><button class="btn button secondary" type="submit">Buscar cuenta</button></form><div id="collab-candidate" class="collab-directory"></div><p id="collab-form-error" role="alert"></p><p class="task-form-note">El rol actual se conserva y solo se puede editar desde Usuarios.</p>`;
        document.body.append(d);d.showModal();
    }
    document.addEventListener('submit',async ev=>{
        if(ev.target.id!=='collab-lookup-form')return;ev.preventDefault();if(pending)return;
        pending=true;const form=ev.target,button=form.querySelector('button');button.disabled=true;candidate=null;
        document.querySelector('#collab-candidate').innerHTML='';document.querySelector('#collab-form-error').textContent='';
        try{candidate=(await request('/api/workspace-collaborators/lookup',{email:form.elements.email.value.trim()},'POST')).user;
            const exists=members.some(m=>m.id===candidate.id);
            document.querySelector('#collab-candidate').innerHTML=`<article><div><strong>${esc(candidate.name)}</strong><small>${esc(candidate.email)}</small><span class="collab-role">${esc(roleName(candidate.role))}</span></div>${exists?'<span>Ya tiene acceso</span>':`<button class="btn button" data-collab-confirm="${candidate.id}">Agregar</button>`}</article>`;
        }catch(error){document.querySelector('#collab-form-error').textContent=error.message;}finally{pending=false;button.disabled=false;}
    });
    document.addEventListener('click',async ev=>{
        const b=ev.target.closest('button');if(!b)return;const d=b.dataset;
        if('collabAdd'in d&&context.isOwner)addDialog();
        if('collabClose'in d)document.querySelector('#collab-dialog')?.close();
        if(d.collabTasks){setViewer(d.collabTasks);document.querySelector('[data-go="tareas"]')?.click();}
        if(!('collabRefresh'in d||d.collabConfirm||d.collabRemove)||pending)return;
        pending=true;b.disabled=true;
        try{
            if(d.collabConfirm&&candidate&&candidate.id===d.collabConfirm){const result=await request('/api/workspace-collaborators',{userId:Number(candidate.id)},'POST');members=result.members;context.members=members;notice=`${candidate.name} tiene acceso inmediato a todo el espacio.`;document.querySelector('#collab-dialog')?.close();emit();repaint();}
            else if(d.collabRemove){const result=await request('/api/workspace-collaborators/'+d.collabRemove,{},'DELETE');members=result.members;context.members=members;notice='Se quitó el acceso al espacio. Sus tareas y comentarios se conservan.';if(!members.some(p=>p.id===viewer))viewer=self.id;emit();repaint();}
            else await refresh();
        }catch(error){const target=document.querySelector('#collab-dialog[open] #collab-form-error')||document.querySelector('#collab-notice');if(target)target.textContent=error.message;}finally{pending=false;b.disabled=false;}
    });
    document.addEventListener('input',ev=>{if(ev.target.id==='collab-search'){search=ev.target.value;document.querySelector('#collab-members').innerHTML=rows();}});
    window.JauVisualCollaboration={render,people,current,viewing,setViewer,roleName,refresh};
})();
