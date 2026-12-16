/* Tasks are loaded and saved through the authenticated workspace API. */
(() => {
    'use strict';
    const e = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const statuses = ['Por hacer','En curso','En revisión','Terminada'];
    const priorities = ['Alta','Media','Baja'];
    const today = () => window.JauDates?.today?.() || new Date().toISOString().slice(0,10);
    const add = (day,n) => {const d=new Date(day+'T12:00:00Z');d.setUTCDate(d.getUTCDate()+n);return d.toISOString().slice(0,10);};
    const days = (a,b) => Math.round((new Date(b+'T12:00:00Z')-new Date(a+'T12:00:00Z'))/86400000);
    const short = d => new Intl.DateTimeFormat('es-MX',{day:'numeric',month:'short',timeZone:'UTC'}).format(new Date(d+'T12:00:00Z'));
    const {locale='es-MX',timezone:timeZone}=window.JauSession?.user||{};
    const clockTime=new Intl.DateTimeFormat(locale,{timeZone,hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23',timeZoneName:'short'});
    const clockDate=new Intl.DateTimeFormat(locale,{timeZone,dateStyle:'full'});
    let clockTimer;
    function syncClock(){
        clearTimeout(clockTimer);
        const clock=document.querySelector('#task-clock');
        if(!clock||document.hidden)return;
        const now=new Date(),date=clockDate.format(now);
        clock.dateTime=now.toISOString();
        clock.querySelector('strong').textContent=clockTime.format(now);
        const label=clock.querySelector('.task-clock-date');
        if(label.textContent!==date)label.textContent=date;
        clockTimer=setTimeout(syncClock,1000-now.getMilliseconds());
    }
    document.addEventListener('visibilitychange',syncClock);
    let projects=[], tasks=structuredClone(window.JauSession?.taskBoard?.tasks||[]), mode='kanban', offset=0, scale=28, selected=null;
    let filters={}, authorId='', pending=false;
    const collaboration=()=>window.JauVisualCollaboration;
    const actor=()=>collaboration()?.current()||{id:String(window.JauSession?.user?.id||''),name:window.JauSession?.user?.name||''};
    function personalBar(){
        const users=new Map((collaboration()?.people()||[actor()]).map(person=>[person.id,person.name]));
        // Existing tasks keep their author even after access to a project is revoked.
        for(const task of tasks)if(!users.has(task.createdBy))users.set(task.createdBy,task.author);
        const title=authorId ? 'Tareas de '+users.get(authorId) : 'Tareas del equipo';
        const choices=[option('','Todas las personas',authorId),...[...users].map(([id,name])=>option(id,name,authorId))];
        return `<section class="task-personal-bar">
            <div class="task-personal-copy"><strong>${e(title)}</strong><p>Quienes tienen acceso al negocio o trabajo ven todas sus tareas. Las tareas sin proyecto son privadas.</p></div>
            <label>Tareas creadas por<select id="task-preview-user">${choices.join('')}</select></label>
            <div class="task-scope-buttons" role="group" aria-label="Alcance de tareas">
                <button data-task-scope="all" aria-pressed="${!authorId}">Todas las tareas</button>
                <button data-task-scope="mine" aria-pressed="${authorId===actor().id}">Mis tareas</button>
            </div>
            <a class="task-personal-link" href="${document.querySelector('nav [data-page="colaboradores"]')?.getAttribute('href')||'/colaboradores'}" data-go="colaboradores">Ver colaboradores ↗</a>
        </section>`;
    }
    const collapsed=new Set();
    const project = id => projects.find(p=>String(p.id)===String(id));
    const parent = t => tasks.find(p=>p.id===t.parent);
    const children = t => tasks.filter(c=>c.parent===t.id);
    const late = t => t.end<today()&&t.status!=='Terminada';
    function matches(t){
        const f=filters, text=s=>String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
        return (!f.q||text([t.id,t.title,t.description,t.tags,project(t.business)?.name,parent(t)?.title].join(' ')).includes(text(f.q)))&&(!f.business||String(t.business)===f.business)&&(!f.type||project(t.business)?.type===f.type)&&(!f.status||t.status===f.status)&&(!f.priority||t.priority===f.priority)&&(!f.tags||t.tags===f.tags)&&(!f.level||(f.level==='parent'?!t.parent:!!t.parent))&&(!f.parent||t.parent===f.parent||t.id===f.parent)&&(!f.from||t.end>=f.from)&&(!f.to||t.start<=f.to)&&(!f.timing||(f.timing==='late'?late(t):f.timing==='done'?t.status==='Terminada':!late(t)&&t.status!=='Terminada'))&&(!f.progress||(f.progress==='zero'?t.progress===0:f.progress==='done'?t.progress===100:t.progress>0&&t.progress<100));
    }
    const option=(v,label,value)=>`<option value="${e(v)}" ${String(v)===String(value)?'selected':''}>${e(label)}</option>`;
    function select(key,label,values){return `<label>${label}<select data-task-filter="${key}">${option('','Todas las opciones',filters[key])}${values.map(v=>option(Array.isArray(v)?v[0]:v,Array.isArray(v)?v[1]:v,filters[key])).join('')}</select></label>`;}
    const unique=key=>[...new Set(tasks.map(t=>t[key]))].sort();
    function render(businesses){
        projects=businesses;
        queueMicrotask(syncClock);
        return `<section class="task-workspace"><div class="page-heading"><div><span class="eyebrow">PLANIFICA · ORGANIZA · AVANZA</span><h1>Seguimiento de tareas</h1>
        <time id="task-clock" title="${e(clockTime.resolvedOptions().timeZone)}" aria-live="off">
            <span class="task-clock-hour"><svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg><strong></strong></span>
            <span class="task-clock-date"></span>
        </time></div><div class="business-actions"><button class="btn button secondary" data-task-refresh>Actualizar tareas</button><button class="btn button" data-task-new>＋ Nueva tarea</button></div></div>
        ${personalBar()}<div id="task-summary"></div><section class="task-panel"><div class="task-toolbar"><div class="task-tabs" role="group" aria-label="Vista del tablero"><button data-task-view="kanban" aria-pressed="${mode==='kanban'}">▥ Kanban</button><button data-task-view="gantt" aria-pressed="${mode==='gantt'}">▤ Gantt</button></div><span>Un objetivo. Un nivel de subtareas.</span></div>
        <div class="task-filters"><label class="task-search">Buscar en las tareas<input type="search" data-task-filter="q" value="${e(filters.q)}" placeholder="Título, texto, código, etiqueta o tarea madre…"></label>${select('business','Negocio o trabajo',projects.map(p=>[p.id,p.name]))}${select('status','Estado',statuses)}${select('priority','Prioridad',priorities)}
        <details ${Object.keys(filters).some(k=>!['q','business','status','priority'].includes(k))?'open':''}><summary>Más filtros <span>Tipo, jerarquía y fechas</span></summary><div class="task-filter-extra">${select('type','Tipo de proyecto',[...new Set(projects.map(p=>p.type))])}${select('tags','Etiqueta',unique('tags'))}${select('level','Jerarquía',[['parent','Solo tareas madre'],['child','Solo tareas hijas']])}${select('parent','Tarea madre',tasks.filter(t=>!t.parent).map(t=>[t.id,t.title]))}${select('timing','Vencimiento',[['late','Vencidas'],['active','En plazo'],['done','Finalizadas']])}${select('progress','Avance',[['zero','Sin iniciar · 0%'],['partial','En progreso · 1–99%'],['done','Completo · 100%']])}<label>Desde<input type="date" data-task-filter="from" value="${e(filters.from)}"></label><label>Hasta<input type="date" data-task-filter="to" value="${e(filters.to)}"></label></div><p>Las fechas filtran tareas que se cruzan con el intervalo seleccionado.</p></details></div>
        <p class="task-drag-help">${mode==='kanban'?'Arrastra las tarjetas entre columnas. En pantalla táctil usa el asa ⠿.':'Arrastra el centro de una barra para moverla; estira sus extremos para ajustar inicio y fin. Cada celda equivale a un día.'}</p><div id="task-drag-status" class="task-drag-status" role="status" aria-live="polite"></div><div class="task-resultbar"><span id="task-count" role="status"></span><button data-task-reset>Limpiar filtros ↺</button></div><div id="task-results"></div></section><p class="task-footnote">Selecciona una tarjeta o una barra para ver y editar sus detalles. Cada subtarea tiene su propio estado y fechas.</p></section>`;
    }
    function card(t){const cs=children(t);return `<button class="task-card ${t.parent?'task-child':''}" data-task-open="${t.id}" ${t.canEdit?'data-task-drag="kanban"':''} title="${t.canEdit?'Arrastra a otra columna para cambiar el estado':'Ver detalles y comentarios'}"><div class="task-card-top"><span class="task-drag-handle" data-task-grip aria-hidden="true">⠿</span><span>${e(t.id)} · ${t.parent?'↳ Subtarea':'Tarea madre'}</span><span class="task-priority p-${priorities.indexOf(t.priority)}">${e(t.priority)}</span></div><h3>${e(t.title)}</h3><p>${e(project(t.business)?.name||'Sin proyecto asignado')}</p>${t.parent?`<div class="task-parent-name">↳ ${e(parent(t)?.title)}</div>`:''}<div class="task-tags">${e(t.tags)}</div><div class="task-progress"><span style="width:${t.progress}%"></span></div><div class="task-card-meta"><span>${t.progress}% ${cs.length?'· '+cs.filter(c=>c.status==='Terminada').length+'/'+cs.length+' subtareas':''}</span><span class="${late(t)?'task-late':''}">${late(t)?'⚑ ':''}${short(t.end)}</span></div><div class="task-comment-count"><span class="task-author">Por ${e(t.author)}</span>◌ ${(t.comments||[]).length} comentarios</div></button>`;}
    function kanban(rows){return `<div class="task-kanban">${statuses.map((s,i)=>{const list=rows.filter(t=>t.status===s);return `<section class="task-column column-${i}" data-task-drop="${i}"><header><span class="task-dot"></span><h2>${s}</h2><span>${list.length}</span></header><div class="task-column-body">${list.map(card).join('')||'<div class="task-column-empty">Sin tareas en este estado</div>'}</div><button class="task-add" data-task-new data-task-status="${s}">＋ Agregar tarea</button></section>`;}).join('')}</div>`;}
    function gantt(rows){
        const start=add(today(),offset-7), end=add(start,scale-1), width=scale*38;
        const included=new Set(rows.map(t=>t.id));
        const ordered=[];tasks.filter(t=>!t.parent).forEach(t=>{const kids=children(t).filter(c=>included.has(c.id));if(included.has(t.id)||kids.length){ordered.push({...t,context:!included.has(t.id)});if(!collapsed.has(t.id))ordered.push(...kids);}});
        const ticks=Array.from({length:scale},(_,i)=>add(start,i));
        return `<div class="task-gantt-tools"><div><button data-task-shift="-${scale}" aria-label="Período anterior">←</button><button data-task-today>Hoy</button><button data-task-shift="${scale}" aria-label="Período siguiente">→</button><strong>${short(start)} – ${short(end)} ${end.slice(0,4)}</strong></div><label>Escala <select id="task-scale"><option value="14" ${scale===14?'selected':''}>2 semanas</option><option value="28" ${scale===28?'selected':''}>4 semanas</option><option value="56" ${scale===56?'selected':''}>8 semanas</option></select></label></div><div class="task-gantt-scroll"><div class="task-gantt" style="--timeline:${width}px"><div class="task-gantt-label task-gantt-head">Tarea / avance</div><div class="task-gantt-days">${ticks.map(d=>`<div class="${d===today()?'is-today':''} ${[0,6].includes(new Date(d+'T12:00:00Z').getUTCDay())?'is-weekend':''}"><small>${new Intl.DateTimeFormat('es',{weekday:'short',timeZone:'UTC'}).format(new Date(d+'T12:00:00Z'))}</small>${short(d)}</div>`).join('')}</div>${ordered.map(t=>{const left=Math.max(0,days(start,t.start)),right=Math.min(scale,days(start,t.end)+1), visible=right>left;return `<div class="task-gantt-label ${t.parent?'task-gantt-child':''} ${t.context?'task-context':''}"><div>${!t.parent&&children(t).length?`<button data-task-collapse="${t.id}" aria-label="${collapsed.has(t.id)?'Expandir':'Contraer'} subtareas" aria-expanded="${!collapsed.has(t.id)}">${collapsed.has(t.id)?'▸':'▾'}</button>`:'<span>↳</span>'}<button data-task-open="${t.id}"><strong>${e(t.title)}</strong><small title="Por ${e(t.author)}">${t.progress}%${t.context?' · Contexto':''} · ${e(t.author)}</small></button></div></div><div class="task-gantt-track">${ticks.map(d=>`<span class="${d===today()?'is-today':''} ${[0,6].includes(new Date(d+'T12:00:00Z').getUTCDay())?'is-weekend':''}"></span>`).join('')}${visible?`<button class="task-gantt-bar bar-${statuses.indexOf(t.status)} ${t.parent?'is-child':''}" style="left:${left*38+3}px;width:${(right-left)*38-6}px" ${t.canEdit?'data-task-drag="gantt"':''} data-task-open="${t.id}" aria-describedby="task-gantt-help" aria-label="${e(t.title)}, ${short(t.start)} a ${short(t.end)}, ${t.progress}%"><span style="width:${t.progress}%"></span>${t.canEdit&&t.start>=start?'<i class="task-resize task-resize-start" data-task-resize="start" aria-hidden="true"></i>':''}${t.canEdit&&t.end<=end?'<i class="task-resize task-resize-end" data-task-resize="end" aria-hidden="true"></i>':''}<b>${e(t.title)} · ${t.progress}%</b></button>`:`<button class="task-outside" data-task-open="${t.id}">Fuera del período ${t.end<start?'←':'→'}</button>`}</div>`;}).join('')}</div></div><p id="task-gantt-help" class="task-drag-help">Con la barra enfocada: flechas para mover; Mayús + flechas para ajustar el fin; Alt + flechas para ajustar el inicio. Escape cancela el arrastre. Cada tarea y subtarea se mueve por separado.</p><div class="task-gantt-legend">${statuses.map((s,i)=>`<span><i class="bar-${i}"></i>${s}</span>`).join('')}<span>│ Hoy</span><span>Madres atenuadas: contexto de subtareas filtradas</span></div>`;
    }
    function update(){
        const root=document.querySelector('.task-workspace');if(!root)return;
        const rows=tasks.filter(t=>(!authorId||t.createdBy===authorId)&&matches(t)), complete=rows.filter(t=>t.status==='Terminada').length;
        root.querySelector('#task-summary').innerHTML=`<div class="task-metrics">${[['Tareas visibles',rows.length,'Según tus filtros'],['En curso',rows.filter(t=>t.status==='En curso').length,'Trabajo en movimiento'],['Vencidas',rows.filter(late).length,'Pendientes de atención'],['Avance promedio',(rows.length?Math.round(rows.reduce((n,t)=>n+t.progress,0)/rows.length):0)+'%',complete+' tareas terminadas']].map(([label,value,note])=>`<div><span>${label}</span><strong>${value}</strong><small>${note}</small></div>`).join('')}</div>`;
        root.querySelector('#task-count').textContent=`${rows.length} de ${tasks.length} tareas · ${rows.filter(t=>!t.parent).length} madres · ${rows.filter(t=>t.parent).length} hijas`;
        root.querySelector('#task-results').innerHTML=filters.from&&filters.to&&filters.from>filters.to?'<div class="task-empty">Revisa el intervalo: la fecha inicial debe ser anterior a la final.</div>':!rows.length?'<div class="task-empty"><h2>No hay tareas con estos filtros</h2><p>Ajusta la búsqueda o limpia los filtros para ver el tablero.</p></div>':mode==='kanban'?kanban(rows):gantt(rows);
    }
    function repaint(){const root=document.querySelector('.task-workspace');if(root){root.outerHTML=render(projects);update();}}
    async function refresh(){
        if(pending||gesture)return;pending=true;
        try{
            const previous=personalBar();
            tasks=(await window.JauWorkspaceAPI.request('/api/workspace-tasks')).tasks;
            if(authorId&&!tasks.some(t=>t.createdBy===authorId)&&!collaboration()?.people().some(p=>p.id===authorId))authorId='';
            const bar=document.querySelector('.task-personal-bar');
            if(bar&&previous!==personalBar())bar.outerHTML=personalBar();
            update();announce('Tareas actualizadas.');
        }
        catch(error){announce(error.message);}finally{pending=false;}
    }
    async function persistTask(data,isNew=false){
        if(pending)throw new Error('Espera a que termine el guardado actual.');pending=true;announce('Guardando tarea…');
        const payload=Object.fromEntries(['id','title','description','business','parent','status','priority','tags','start','end','progress','revision'].map(k=>[k,data[k]]));
        payload.business=payload.business||null;payload.parent=payload.parent||null;
        try{
            const result=await window.JauWorkspaceAPI.request('/api/workspace-tasks'+(isNew?'':'/'+data.id),payload,isNew?'POST':'PUT');
            tasks=result.tasks;update();announce('Tarea guardada.');
        }catch(error){
            if(error.status===409){try{tasks=(await window.JauWorkspaceAPI.request('/api/workspace-tasks')).tasks;}catch{}}
            update();announce(error.message);throw error;
        }finally{pending=false;}
    }
    function editor(id,status='Por hacer',parentId=null){
        document.querySelector('#task-dialog')?.remove();
        const existing=tasks.find(t=>t.id===id), mother=tasks.find(t=>t.id===parentId);
        const business=mother ? mother.business : filters.business||projects[0]?.id||'';
        const businessOptions=projects.map(p=>[p.id,p.name]);
        if(window.JauSession?.workspace?.isOwner!==false)businessOptions.unshift(['','Sin proyecto asignado']);
        const t=existing||{title:'',business,status,priority:'Media',start:today(),end:add(today(),7),progress:0,tags:'Operación',description:'',parent:parentId};selected=existing?.id||null;
        const dialog=document.createElement('dialog');dialog.id='task-dialog';dialog.className='task-dialog';
        const field=(key,label,type='text',extra='')=>`<label>${label}<input name="${key}" type="${type}" value="${e(t[key])}" ${extra}></label>`;
        const sel=(key,label,values)=>`<label>${label}<select name="${key}">${values.map(v=>option(Array.isArray(v)?v[0]:v,Array.isArray(v)?v[1]:v,t[key])).join('')}</select></label>`;
        dialog.innerHTML=`<div class="task-dialog-head"><div><span class="eyebrow">PLANIFICACIÓN</span><h2>${existing?'Detalle de tarea':'Nueva tarea'}</h2>${existing?`<span class="task-author">Creada por ${e(t.author)}</span>`:''}</div><button type="button" data-task-close aria-label="Cerrar">×</button></div><form id="task-form"><div class="task-form-grid">${field('title','Título','text','required maxlength="120"')}${sel('business','Negocio o trabajo',businessOptions)}${sel('parent','Tarea madre',[['','Ninguna · tarea principal'],...tasks.filter(p=>!p.parent&&p.id!==id&&!children(existing||{}).length).map(p=>[p.id,p.title])])}${sel('status','Estado',statuses)}${sel('priority','Prioridad',priorities)}${field('start','Inicio','date','required')}${field('end','Fin','date','required')}${field('progress','Avance (%)','number','required min="0" max="100" step="1"')}${field('tags','Etiqueta','text','required maxlength="40"')}<label class="task-form-wide">Descripción<textarea name="description" maxlength="1000" rows="3">${e(t.description)}</textarea></label></div><p class="task-form-error" role="alert"></p><p class="task-form-note">Un solo nivel: las subtareas no pueden tener hijas.</p><div class="task-dialog-actions">${existing&&!existing.parent?`<button type="button" data-task-sub="${existing.id}">＋ Agregar subtarea</button>`:''}<button type="button" data-task-close>Cancelar</button><button class="btn button" type="submit">Guardar tarea</button></div></form>${existing?commentsPanel(existing):''}`;
        document.body.append(dialog);dialog.showModal();
        const form=dialog.querySelector('#task-form');
        form.dataset.revision=String(existing?.revision||0);form.dataset.clientId=existing?.id||crypto.randomUUID();
        if(existing&&!existing.canEdit){form.querySelectorAll('input,select,textarea,button[type="submit"]').forEach(el=>el.disabled=true);form.querySelector('[type="submit"]').hidden=true;form.querySelector('.task-form-note').textContent='Esta tarea puede editarla su autor o el propietario del espacio. Puedes consultar los detalles, agregar subtareas y comentar.';}
        dialog.querySelector('[name="parent"]').addEventListener('change',ev=>{const p=tasks.find(t=>t.id===ev.target.value);if(p)dialog.querySelector('[name="business"]').value=p.business;});
    }
    function commentsPanel(t){
        return `<section class="task-comments"><h3>Comentarios</h3><div class="task-comment-list">${(t.comments||[]).map(c=>`<article><strong>${e(c.author)}</strong><time>${e(new Date(c.at).toLocaleString('es-MX'))}</time><p>${e(c.text)}</p></article>`).join('')||'<p>Aún no hay comentarios.</p>'}</div><form id="task-comment-form" data-task-id="${e(t.id)}"><label>Agregar comentario<textarea name="comment" required maxlength="2000" rows="3" placeholder="Escribe una actualización..."></textarea></label><button type="submit" class="btn button">Comentar</button></form></section>`;
    }
    let gesture=null, suppressClick=false;
    const announce=text=>{const el=document.querySelector('#task-drag-status');if(el)el.textContent=text;};
    function datesFor(g,delta){
        let start=g.start,end=g.end;
        if(g.action==='start')start=add(start,Math.min(delta,days(start,end)));
        else if(g.action==='end')end=add(end,Math.max(delta,-days(start,end)));
        else {start=add(start,delta);end=add(end,delta);}
        return {start,end};
    }
    function dateMessage(t){return `${t.title}: ${short(t.start)} ${t.start.slice(0,4)} – ${short(t.end)} ${t.end.slice(0,4)} · ${days(t.start,t.end)+1} días` ;}
    function paintGesture(){
        const g=gesture;if(!g?.active)return;
        if(g.kind==='kanban'){
            g.ghost.style.left=(g.x+12)+'px';g.ghost.style.top=(g.y+12)+'px';
            const column=document.elementFromPoint(g.x,g.y)?.closest('[data-task-drop]');
            document.querySelectorAll('.task-drop-active').forEach(el=>el.classList.remove('task-drop-active'));
            column?.classList.add('task-drop-active');g.drop=column?Number(column.dataset.taskDrop):null;
            g.tip.textContent=column?`Soltar en ${statuses[g.drop]}`:'Arrastra a una columna';
        }else{
            const delta=Math.round((g.x-g.originX+g.scroller.scrollLeft-g.scrollLeft)/38);
            g.dates=datesFor(g,delta);
            const first=add(today(),offset-7), left=Math.max(0,days(first,g.dates.start)),right=Math.min(scale,days(first,g.dates.end)+1);
            g.element.style.left=(left*38+3)+'px';g.element.style.width=Math.max(1,(right-left)*38-6)+'px';
            g.tip.textContent=dateMessage({...g.task,...g.dates});
        }
        g.tip.style.left=Math.min(Math.max(8,g.x+12),Math.max(8,innerWidth-g.tip.offsetWidth-12))+'px';
        g.tip.style.top=Math.min(g.y+20,innerHeight-g.tip.offsetHeight-8)+'px';
    }
    function autoScroll(){
        const g=gesture;if(!g?.active)return;
        const rect=g.scroller.getBoundingClientRect(), inset=g.kind==='gantt'?(innerWidth<=650?220:285):0;
        const speed=g.x>rect.right-45?12:g.x<rect.left+inset+35?-12:0;
        if(speed){g.scroller.scrollLeft+=speed;paintGesture();}
        if(g.kind==='kanban'&&g.y>innerHeight-55)window.scrollBy(0,10);
        if(g.kind==='kanban'&&g.y<70)window.scrollBy(0,-10);
        g.frame=requestAnimationFrame(autoScroll);
    }
    function finishGesture(cancel=false){
        const g=gesture;if(!g)return;
        gesture=null;cancelAnimationFrame(g.frame);
        g.ghost?.remove();g.tip?.remove();g.element.classList.remove('task-is-dragging');
        document.querySelectorAll('.task-drop-active').forEach(el=>el.classList.remove('task-drop-active'));
        if(g.element.hasPointerCapture(g.pointerId))g.element.releasePointerCapture(g.pointerId);
        if(!g.active)return;
        suppressClick=true;setTimeout(()=>{suppressClick=false;},0);
        let message='Movimiento cancelado.',next=null;
        if(!cancel&&g.kind==='kanban'&&g.drop!==null){
            next={...g.task,status:statuses[g.drop]};
            if(next.status==='Terminada')next.progress=100;
            else if(g.task.status==='Terminada'&&next.progress===100)next.progress=0;
            message=`${next.title}: ${next.status}.`;
        }else if(!cancel&&g.kind==='gantt'){
            next={...g.task,...g.dates};message=dateMessage(next);
        }
        update();if(next)persistTask(next).then(()=>announce(message)).catch(()=>{});else announce(message);
    }
    document.addEventListener('pointerdown',ev=>{
        const el=ev.target.closest('[data-task-drag]');if(!el||ev.button!==0||gesture||pending)return;
        if(el.dataset.taskDrag==='kanban'&&ev.pointerType!=='mouse'&&!ev.target.closest('[data-task-grip]'))return;
        const task=tasks.find(t=>t.id===el.dataset.taskOpen);if(!task)return;
        gesture={element:el,task,kind:el.dataset.taskDrag,pointerId:ev.pointerId,originX:ev.clientX,originY:ev.clientY,x:ev.clientX,y:ev.clientY,start:task.start,end:task.end,dates:{start:task.start,end:task.end},action:ev.target.closest('[data-task-resize]')?.dataset.taskResize||'move',active:false,drop:null};
        gesture.scroller=el.closest('.task-gantt-scroll,.task-kanban');gesture.scrollLeft=gesture.scroller.scrollLeft;
        el.setPointerCapture(ev.pointerId);
    });
    document.addEventListener('pointermove',ev=>{
        const g=gesture;if(!g||ev.pointerId!==g.pointerId)return;
        g.x=ev.clientX;g.y=ev.clientY;
        if(!g.active&&Math.hypot(g.x-g.originX,g.y-g.originY)<6)return;
        ev.preventDefault();
        if(!g.active){
            g.active=true;g.element.classList.add('task-is-dragging');
            g.tip=document.createElement('div');g.tip.className='task-drag-tooltip';document.body.append(g.tip);
            if(g.kind==='kanban'){g.ghost=g.element.cloneNode(true);g.ghost.className='task-card task-drag-ghost';g.ghost.style.width=g.element.offsetWidth+'px';g.ghost.setAttribute('aria-hidden','true');g.ghost.removeAttribute('data-task-drag');document.body.append(g.ghost);}
            g.frame=requestAnimationFrame(autoScroll);
        }
        paintGesture();
    },{passive:false});
    document.addEventListener('pointerup',ev=>{if(gesture?.pointerId===ev.pointerId)finishGesture();});
    document.addEventListener('pointercancel',()=>finishGesture(true));
    document.addEventListener('lostpointercapture',()=>{if(gesture)finishGesture(true);});
    window.addEventListener('blur',()=>finishGesture(true));
    document.addEventListener('keydown',ev=>{
        if(ev.key==='Escape'&&gesture){ev.preventDefault();finishGesture(true);return;}
        const bar=ev.target.closest('[data-task-drag="gantt"]');
        if(!bar||!['ArrowLeft','ArrowRight'].includes(ev.key)||gesture||pending)return;
        ev.preventDefault();const task=tasks.find(t=>t.id===bar.dataset.taskOpen);
        const next={...task,...datesFor({start:task.start,end:task.end,action:ev.altKey?'start':ev.shiftKey?'end':'move'},ev.key==='ArrowRight'?1:-1)};
        persistTask(next).then(()=>{document.querySelector(`.task-gantt-bar[data-task-open="${task.id}"]`)?.focus();announce(dateMessage(next));}).catch(()=>{});
    });
    document.addEventListener('click',ev=>{if(suppressClick&&ev.target.closest('[data-task-open]')){ev.preventDefault();ev.stopImmediatePropagation();}},true);
    document.addEventListener('click',ev=>{
        const b=ev.target.closest('button');if(!b)return;const d=b.dataset;
        if('taskRefresh'in d){refresh();return;}
        if(pending&&('taskNew'in d||'taskOpen'in d||'taskSub'in d)){announce('Espera a que termine el guardado actual.');return;}
        if('taskNew'in d)editor(null,d.taskStatus);
        if('taskOpen'in d)editor(d.taskOpen);
        if('taskClose'in d)document.querySelector('#task-dialog')?.close();
        if('taskSub'in d){document.querySelector('#task-dialog')?.close();editor(null,'Por hacer',d.taskSub);}
        if('taskView'in d){mode=d.taskView;repaint();}
        if('taskScope'in d){authorId=d.taskScope==='mine'?actor().id:'';repaint();}
        if('taskReset'in d){filters={};authorId='';collapsed.clear();repaint();}
        if('taskShift'in d){offset+=Number(d.taskShift);update();}
        if('taskToday'in d){offset=0;update();}
        if('taskCollapse'in d){collapsed.has(d.taskCollapse)?collapsed.delete(d.taskCollapse):collapsed.add(d.taskCollapse);update();}
    });
    document.addEventListener('input',ev=>{if(ev.target.matches('[data-task-filter]')){filters[ev.target.dataset.taskFilter]=ev.target.value;update();}});
    document.addEventListener('change',ev=>{
        if(ev.target.id==='task-scale'){scale=Number(ev.target.value);update();}
        if(ev.target.id==='task-preview-user'){authorId=ev.target.value;repaint();}
    });
    // A normal navigation opens the shared board. Only "Ver sus tareas" requests an author.
    document.addEventListener('click',ev=>{
        const link=ev.target.closest('[data-go="tareas"]');
        if(!link)return;
        authorId=link.dataset.collabTasks||'';
        filters=link.dataset.collabBusiness?{business:link.dataset.collabBusiness}:{};
        collapsed.clear();
        refresh();
    });
    document.addEventListener('submit',async ev=>{
        if(ev.target.id==='task-comment-form'){
            ev.preventDefault();const form=ev.target, task=tasks.find(t=>t.id===form.dataset.taskId), text=form.elements.comment.value.trim();
            if(!task||!text||pending)return;
            pending=true;const button=form.querySelector('button');button.disabled=true;form.dataset.operation||=crypto.randomUUID();
            try{
                const result=await window.JauWorkspaceAPI.request('/api/workspace-tasks/'+task.id+'/comments',{id:form.dataset.operation,text},'POST');tasks=result.tasks;
                const panel=document.createElement('div');panel.innerHTML=commentsPanel(tasks.find(t=>t.id===task.id));
                document.querySelector('.task-comments')?.replaceWith(panel.firstElementChild);update();announce('Comentario guardado.');
            }catch(error){let p=form.querySelector('[role="alert"]');if(!p){p=document.createElement('p');p.setAttribute('role','alert');form.append(p);}p.textContent=error.message;}
            finally{pending=false;button.disabled=false;}return;
        }
        if(ev.target.id!=='task-form')return;ev.preventDefault();const form=ev.target, data=Object.fromEntries(new FormData(form));
        for(const k of Object.keys(data))data[k]=data[k].trim();
        const error=form.querySelector('.task-form-error'), mother=tasks.find(t=>t.id===data.parent);
        if(pending)return;
        if(!data.title||!data.tags){error.textContent='Completa el t\u00edtulo y la etiqueta.';return;}
        if(data.end<data.start){error.textContent='La fecha de fin debe ser igual o posterior al inicio.';return;}
        if(data.parent&&(!mother||mother.parent||mother.id===selected||(selected&&children({id:selected}).length))){error.textContent='Selecciona una tarea principal sin crear un segundo nivel.';return;}
        if(mother&&String(mother.business)!==data.business){error.textContent='La subtarea debe pertenecer al mismo negocio o trabajo que su madre.';return;}
        data.progress=Number(data.progress);data.parent=data.parent||null;
        if(data.status==='Terminada')data.progress=100;
        data.id=form.dataset.clientId;data.revision=Number(form.dataset.revision);
        const buttons=[...form.querySelectorAll('button')];buttons.forEach(b=>b.disabled=true);
        try{await persistTask(data,!selected);document.querySelector('#task-dialog').close();if(!selected&&authorId!==actor().id)authorId='';repaint();}
        catch(err){error.textContent=err.message;}finally{buttons.forEach(b=>b.disabled=false);}
    });
    // The host renders synchronously; update only after its DOM is attached.
    const observer=new MutationObserver(()=>{if(document.querySelector('.task-workspace')&&!document.querySelector('#task-results').childElementCount)update();});
    observer.observe(document.documentElement,{childList:true,subtree:true});
    setInterval(()=>{if(document.visibilityState==='visible'&&document.querySelector('.task-workspace')&&!document.querySelector('dialog[open]'))refresh();},30000);
    window.JauTasks={render};
})();
