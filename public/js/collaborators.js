(() => {
    'use strict';
    const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const roleName=role=>({user:'Usuario',trusted:'Persona de confianza',admin:'Administrador',superadmin:'Superadmin'})[role]||'Usuario';
    const account=window.JauSession?.user,context=window.JauSession?.workspace||{};
    const self={id:String(account?.id||''),name:account?.name||'',email:account?.email||'',role:account?.role||'user'};
    let members=context.members||[],viewer=self.id,search='',notice='',snapshot={},business='',candidate=null,pending=false;
    const cache=new Map(),loading=new Set(),errors=new Map();
    const request=(...args)=>window.JauWorkspaceAPI.request(...args);
    const projects=()=>window.JauBusiness?.getState()?.businesses||snapshot.businesses||[];
    const project=id=>projects().find(p=>String(p.id)===String(id));
    const current=()=>self, people=()=>members,viewing=()=>members.find(p=>p.id===viewer)||self;
    const emit=()=>window.dispatchEvent(new CustomEvent('jau-visual-collaboration'));
    function setViewer(id){if(members.some(p=>p.id===id)){viewer=id;emit();}}
    function accept(result){
        cache.set(String(result.business),result.members);members=result.allMembers;context.members=members;
        if(!members.some(p=>p.id===viewer))viewer=self.id;emit();
    }
    async function load(id){
        const key=String(id);if(!id||loading.has(key))return;loading.add(key);errors.delete(key);
        try{accept(await request('/api/workspace-collaborators?business='+encodeURIComponent(id)));}
        catch(error){errors.set(key,error.message);}finally{loading.delete(key);repaint();}
    }
    function schedule(id){if(id&&!cache.has(String(id))&&!loading.has(String(id))&&!errors.has(String(id)))setTimeout(()=>load(id),0);}
    function rows(id,query=''){
        const key=String(id),list=cache.get(key);
        if(errors.has(key))return `<p class="empty" role="alert">${esc(errors.get(key))}</p>`;
        if(!list)return '<p class="empty">Cargando colaboradores…</p>';
        const text=v=>String(v).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
        return list.filter(p=>text([p.name,p.email,roleName(p.role)].join(' ')).includes(text(query))).map(p=>`<article class="collab-member"><span class="avatar">${esc(p.name.split(' ').slice(0,2).map(n=>n[0]).join(''))}</span><div class="collab-member-name"><strong>${esc(p.name)}${p.id===self.id?' · Tú':''}${String(context.ownerId)===p.id?' · Propietario':''}</strong><small>${esc(p.email)}</small></div><span class="collab-role">${esc(roleName(p.role))}</span><span class="collab-access">● Acceso activo<small>Este negocio / trabajo</small></span><div class="collab-member-actions"><button class="btn button secondary" data-collab-tasks="${p.id}" data-collab-business="${esc(id)}">Ver sus tareas</button>${context.isOwner&&String(context.ownerId)!==p.id?`<button class="collab-remove" data-collab-remove="${p.id}" data-collab-business="${esc(id)}">Quitar acceso</button>`:''}</div></article>`).join('')||'<p class="empty">No hay personas con esta búsqueda.</p>';
    }
    function actions(id){return `<div class="business-actions"><button class="btn button secondary" data-collab-refresh data-collab-business="${esc(id)}">Actualizar</button>${context.isOwner?`<button class="btn button" data-collab-add data-collab-business="${esc(id)}">＋ Invitar colaborador</button>`:''}</div>`;}
    function businessSection(p){
        schedule(p.id);
        return `<section class="card business-collab-section" data-collab-project="${p.id}"><div class="card-head"><div><h2>Colaboradores de ${esc(p.name)}</h2><p>Acceso a este proyecto y sus tareas · roles de consulta</p></div>${actions(p.id)}</div><p class="collab-notice" role="status">${esc(notice)}</p><div>${rows(p.id)}</div></section>`;
    }
    function render(state){
        if(state)snapshot=state;
        const ps=projects();if(!ps.some(p=>String(p.id)===business))business=String(ps[0]?.id||'');
        const p=project(business);schedule(business);
        return `<section class="collaborators-page"><div class="page-heading"><div><span class="eyebrow">COLABORACIÓN POR PROYECTO</span><h1>Colaboradores</h1><p>Elige un negocio o trabajo para consultar e invitar a sus colaboradores.</p></div>${p?actions(p.id):''}</div>
        <section class="collab-overview"><div><label class="collab-project-picker">Negocio o trabajo<select id="collab-project" ${ps.length?'':'disabled'}>${ps.length?ps.map(p=>`<option value="${p.id}" ${String(p.id)===business?'selected':''}>${esc(p.name)} · ${esc(p.type)}</option>`).join(''):'<option>No hay proyectos disponibles</option>'}</select></label><p>Al agregar una cuenta existente, su acceso es inmediato y queda limitado al negocio o trabajo elegido: productos, ventas, movimientos, cortes, imágenes y tareas asociadas.</p><p class="collab-admin-note">Cada persona conserva su rol. Solo Administrador y Superadmin pueden editarlo desde Usuarios. El acceso al árbol familiar se gestiona por separado.</p>${p?`<a class="text-link" href="${esc((window.JauBusiness?.businessesUrl||'/negocios')+'/'+p.id)}">Ver negocio / trabajo ↗</a>`:''}</div><aside><strong>${cache.get(business)?.length||0}</strong><span>personas en este proyecto</span><p>${esc(p?.name||'Crea primero un negocio o trabajo')}</p></aside></section>
        ${p?`<section class="card collab-members-panel"><div class="card-head"><div><h2>Personas en ${esc(p.name)}</h2><p>El propietario administra los accesos de este proyecto.</p></div></div><div class="collab-search"><label>Buscar colaborador<input type="search" id="collab-search" value="${esc(search)}" placeholder="Nombre, correo o rol"></label></div><p class="collab-notice" role="status">${esc(notice)}</p><div id="collab-members">${rows(business,search)}</div></section>`:'<section class="card empty"><h2>Agrega primero un negocio o trabajo</h2><p>Después podrás invitar colaboradores a ese proyecto.</p></section>'}</section>`;
    }
    function repaint(){
        const root=document.querySelector('.collaborators-page');if(root)root.outerHTML=render();
        document.querySelectorAll('[data-collab-project]').forEach(el=>{const p=project(el.dataset.collabProject);if(p)el.outerHTML=businessSection(p);});
    }
    function addDialog(id){
        const p=project(id);if(!p)return;
        candidate=null;document.querySelector('#collab-dialog')?.remove();
        const d=document.createElement('dialog');d.id='collab-dialog';d.className='task-dialog';d.dataset.collabBusiness=String(id);
        d.innerHTML=`<div class="task-dialog-head"><div><span class="eyebrow">ACCESO DIRECTO AL PROYECTO</span><h2>Invitar colaborador</h2></div><button data-collab-close aria-label="Cerrar">×</button></div><p class="collab-dialog-copy"><strong>${esc(p.name)}</strong><br>Busca una cuenta por su correo completo. Tendrá acceso inmediato a este negocio o trabajo, sin aprobación ni envío de correo.</p><form id="collab-lookup-form"><label class="collab-directory-search">Correo electrónico<input type="email" name="email" required maxlength="254" autocomplete="off"></label><button class="btn button secondary" type="submit">Buscar cuenta</button></form><div id="collab-candidate" class="collab-directory"></div><p id="collab-form-error" role="alert"></p><p class="task-form-note">Su rol se conserva. El permiso no se extiende a otros proyectos ni a la familia.</p>`;
        document.body.append(d);d.showModal();
    }
    document.addEventListener('submit',async ev=>{
        if(ev.target.id!=='collab-lookup-form')return;ev.preventDefault();if(pending)return;
        pending=true;const form=ev.target,button=form.querySelector('button'),id=form.closest('dialog').dataset.collabBusiness;button.disabled=true;candidate=null;
        document.querySelector('#collab-candidate').innerHTML='';document.querySelector('#collab-form-error').textContent='';
        try{candidate=(await request('/api/workspace-collaborators/lookup',{email:form.elements.email.value.trim(),business:Number(id)},'POST')).user;
            const exists=cache.get(id)?.some(m=>m.id===candidate.id);
            document.querySelector('#collab-candidate').innerHTML=`<article><div><strong>${esc(candidate.name)}</strong><small>${esc(candidate.email)}</small><span class="collab-role">${esc(roleName(candidate.role))}</span></div>${exists?'<span>Ya tiene acceso a este proyecto</span>':`<button class="btn button" data-collab-confirm="${candidate.id}" data-collab-business="${esc(id)}">Dar acceso</button>`}</article>`;
        }catch(error){document.querySelector('#collab-form-error').textContent=error.message;}finally{pending=false;button.disabled=false;}
    });
    document.addEventListener('click',async ev=>{
        const b=ev.target.closest('button');if(!b)return;const d=b.dataset,id=d.collabBusiness;
        if('collabAdd'in d&&context.isOwner&&!pending)addDialog(id);
        if('collabClose'in d)document.querySelector('#collab-dialog')?.close();
        if(d.collabTasks){setViewer(d.collabTasks);window.JauTasks?.filterBusiness(id);document.querySelector('[data-go="tareas"]')?.click();}
        if(!('collabRefresh'in d||d.collabConfirm||d.collabRemove)||pending)return;
        pending=true;b.disabled=true;
        try{
            if(d.collabConfirm&&candidate&&candidate.id===d.collabConfirm){accept(await request('/api/workspace-collaborators',{userId:Number(candidate.id),business:Number(id)},'POST'));notice=`${candidate.name} tiene acceso inmediato a ${project(id)?.name||'este proyecto'}.`;document.querySelector('#collab-dialog')?.close();repaint();}
            else if(d.collabRemove){accept(await request('/api/workspace-collaborators/'+d.collabRemove,{business:Number(id)},'DELETE'));notice='Se quitó el acceso a este proyecto. Sus tareas y comentarios se conservan.';repaint();}
            else await load(id);
        }catch(error){notice=error.message;const target=document.querySelector('#collab-dialog[open] #collab-form-error');if(target)target.textContent=error.message;else repaint();}finally{pending=false;b.disabled=false;}
    });
    document.addEventListener('input',ev=>{if(ev.target.id==='collab-search'){search=ev.target.value;document.querySelector('#collab-members').innerHTML=rows(business,search);}});
    document.addEventListener('change',ev=>{if(ev.target.id==='collab-project'){business=ev.target.value;search='';notice='';repaint();}});
    window.JauVisualCollaboration={render,businessSection,people,current,viewing,setViewer,roleName,refresh:()=>load(business)};
})();
