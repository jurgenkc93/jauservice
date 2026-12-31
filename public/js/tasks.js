/* Tasks are loaded and saved through the authenticated workspace API. */
(() => {
    'use strict';
    const e = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const board = window.JauSession?.taskBoard;
    let statuses = board?.statuses || [], workflowRevision = board?.workflowRevision || 0;
    const statusFor = name => statuses.find(s=>s.name===name);
    const done = task => statusFor(task.status)?.kind==='done';
    const initialStatus = () => (statuses.find(s=>s.kind==='pending') || statuses.find(s=>s.kind!=='done')).name;
    const statusOptions = () => statuses.map(s=>s.name);
    const normalize = value => String(value).trim().normalize('NFD').replace(/\p{Mn}/gu,'').toLowerCase();
    const owner = window.JauSession?.workspace?.isOwner === true;
    const priorities = ['Alta','Media','Baja'];
    // The task board follows the browser's calendar, independent of the account timezone.
    function today(){
        const now=new Date();
        return `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}-${String(now.getDate()).padStart(2,'0')}`;
    }
    const add = (day,n) => {const d=new Date(day+'T12:00:00Z');d.setUTCDate(d.getUTCDate()+n);return d.toISOString().slice(0,10);};
    const days = (a,b) => Math.round((new Date(b+'T12:00:00Z')-new Date(a+'T12:00:00Z'))/86400000);
    const short = d => new Intl.DateTimeFormat('es-MX',{day:'numeric',month:'short',timeZone:'UTC'}).format(new Date(d+'T12:00:00Z'));
    const {locale='es-MX'}=window.JauSession?.user||{};
    const clockTime=new Intl.DateTimeFormat(locale,{hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23',timeZoneName:'short'});
    const clockDate=new Intl.DateTimeFormat(locale,{dateStyle:'full'});
    let clockTimer;
    function syncClock(){
        clearTimeout(clockTimer);
        const clock=document.querySelector('#task-clock');
        if(!clock||document.hidden)return;
        const now=new Date(),date=clockDate.format(now);
        clock.dateTime=now.toISOString();
        clock.querySelector('strong').textContent=clockTime.format(now);
        const label=clock.querySelector('.task-clock-date');
        if(label.textContent!==date){
            if(label.textContent&&!gesture)update();
            label.textContent=date;
        }
        clockTimer=setTimeout(syncClock,1000-now.getMilliseconds());
    }
    document.addEventListener('visibilitychange',syncClock);
    let projects=[], tasks=board?.tasks||[], mode='kanban', offset=0, scale=28, selected=null;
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
    const parentTitles = t => t.parents.map(id=>tasks.find(p=>p.id===id)?.title).join(' · ');
    const children = t => tasks.filter(c=>c.parents.includes(t.id));
    const late = t => t.end<today()&&!done(t);
    function matches(t){
        const f=filters;
        return (!f.q||normalize([t.id,t.title,t.description,...t.tags,project(t.business)?.name,parentTitles(t)].join(' ')).includes(normalize(f.q)))
            && (!f.business||String(t.business)===f.business) && (!f.type||project(t.business)?.type===f.type)
            && (!f.status||t.status===f.status) && (!f.priority||t.priority===f.priority)
            && (!f.tags?.length||t.tags.some(tag=>f.tags.includes(normalize(tag))))
            && (!f.level||(f.level==='parent'?!t.parent:!!t.parent))
            && (!f.parent?.length||t.parents.some(id=>f.parent.includes(id))||f.parent.includes(t.id))
            && (!f.from||t.end>=f.from) && (!f.to||t.start<=f.to)
            && (!f.timing||(f.timing==='late'?late(t):f.timing==='done'?done(t):!late(t)&&!done(t)))
            && (!f.progress||(f.progress==='zero'?t.progress===0:f.progress==='done'?t.progress===100:t.progress>0&&t.progress<100));
    }
    const option=(v,label,value)=>`<option value="${e(v)}" ${String(v)===String(value)?'selected':''}>${e(label)}</option>`;
    function select(key,label,values){return `<label>${label}<select data-task-filter="${key}">${option('','Todas las opciones',filters[key])}${values.map(v=>option(Array.isArray(v)?v[0]:v,Array.isArray(v)?v[1]:v,filters[key])).join('')}</select></label>`;}
    function tagChoices(){
        const labels = new Map();
        for(const task of tasks)for(const tag of task.tags){
            if(!labels.has(normalize(tag)))labels.set(normalize(tag),tag);
        }
        return [...labels].map(([id,label])=>({id,label})).sort((a,b)=>a.label.localeCompare(b.label,'es'));
    }
    function parentChoices(exclude,business){
        return tasks.filter(t=>!t.parent&&t.id!==exclude&&(business===undefined||t.business===business)).map(t=>({
            id:t.id, label:t.title, detail:project(t.business)?.name||'Sin proyecto asignado'
        }));
    }
    function picker(key,label,placeholder,editor=false){
        const id='task-'+(editor?'edit-':'filter-')+key;
        return `<div class="task-picker ${editor&&key==='tags'?'task-form-wide':''}" data-task-picker="${key}">
            <label for="${id}">${label}</label>
            <div class="task-picker-box"><div class="task-choices"></div>
                <input type="text" id="${id}" role="combobox" autocomplete="off" aria-autocomplete="list" aria-expanded="false" aria-controls="${id}-options"
                    placeholder="${placeholder}" ${editor&&key==='tags'?'maxlength="40"':''}>
            </div>
            <ul role="listbox" id="${id}-options" aria-label="${label}" hidden></ul>
        </div>`;
    }

    function bindPicker(root,{choices,values,create=false,onChange}){
        const input=root.querySelector('input'), list=root.querySelector('ul'), chips=root.querySelector('.task-choices');
        const key=root.dataset.taskPicker;
        const field=root.closest('form')?key:null;
        let options=[], active=-1;
        list.setAttribute('aria-multiselectable','true');

        function paint(){
            const labels=new Map(choices(values).map(o=>[o.id,o.label]));
            chips.innerHTML=values.map((value,i)=>{
                const label=labels.get(value)??value;
                return `<span class="task-choice"><span>${e(label)}</span>
                    <button type="button" data-remove="${i}" aria-label="Quitar ${e(label)}">×</button></span>
                    ${field?`<input type="hidden" name="${field}" value="${e(value)}">`:''}`;
            }).join('');
        }
        function close(){
            list.hidden=true;
            input.setAttribute('aria-expanded','false');
            input.removeAttribute('aria-activedescendant');
            active=-1;
        }
        function highlight(index){
            list.children[active]?.classList.remove('is-active');
            active=index;
            const row=list.children[index];
            row.classList.add('is-active');
            input.setAttribute('aria-activedescendant',row.id);
            row.scrollIntoView({block:'nearest'});
        }
        function open(){
            const term=normalize(input.value), selected=new Set(values.map(normalize));
            active=-1;
            input.removeAttribute('aria-activedescendant');
            options=choices(values).filter(o=>normalize(o.label+' '+(o.detail||'')).includes(term));
            if(create){
                for(const value of values){
                    if(normalize(value).includes(term)&&!options.some(o=>normalize(o.id)===normalize(value)))options.push({id:value,label:value});
                }
                if(term&&!options.some(o=>normalize(o.id)===term)){
                    options.push({id:input.value.trim(),label:'Crear «'+input.value.trim()+'»'});
                }
            }
            list.innerHTML=options.map((o,i)=>`<li role="option" id="${input.id}-option-${i}" data-index="${i}" aria-selected="${selected.has(normalize(o.id))}">
                <span>${e(o.label)}${o.detail?`<small>${e(o.detail)}</small>`:''}</span></li>`).join('')
                ||'<li role="presentation">Sin coincidencias</li>';
            list.hidden=false;
            list.scrollTop=0;
            input.setAttribute('aria-expanded','true');
        }
        function change(next){
            values=next;
            input.value='';
            onChange?.(values);
            paint();
            input.focus();
            open();
        }
        function choose(index){
            const item=options[index];if(!item)return;
            const found=values.findIndex(v=>normalize(v)===normalize(item.id));
            if(found>=0)change(values.filter((_,i)=>i!==found));
            else change([...values,item.id]);
        }
        input.addEventListener('focus',open);
        input.addEventListener('click',open);
        input.addEventListener('input',open);
        input.addEventListener('blur',()=>{
            close();
            if(!create)input.value='';
        });
        input.addEventListener('keydown',ev=>{
            if(ev.isComposing)return;
            if(ev.key==='Escape'&&!list.hidden){
                ev.preventDefault();ev.stopPropagation();input.value='';close();
            }else if(ev.key==='ArrowDown'||ev.key==='ArrowUp'){
                ev.preventDefault();
                if(list.hidden)open();
                const n=options.length;
                if(n)highlight(ev.key==='ArrowDown'?(active+1)%n:active<=0?n-1:active-1);
            }else if(ev.key==='Enter'&&!list.hidden){
                ev.preventDefault();
                if(active<0&&!input.value.trim()){close();return;}
                const exact=options.findIndex(o=>normalize(o.label)===normalize(input.value));
                const index=active>=0?active:Math.max(0,exact);
                if(active<0&&options[index]&&values.some(v=>normalize(v)===normalize(options[index].id))){
                    input.value='';close();return;
                }
                choose(index);
            }else if(ev.key==='Backspace'&&!input.value&&values.length){
                ev.preventDefault();change(values.slice(0,-1));
            }
        });
        list.addEventListener('pointerdown',ev=>ev.preventDefault());
        list.addEventListener('click',ev=>{
            const row=ev.target.closest('[data-index]');
            if(row)choose(Number(row.dataset.index));
        });
        chips.addEventListener('click',ev=>{
            const button=ev.target.closest('[data-remove]');
            if(button)change(values.filter((_,i)=>i!==Number(button.dataset.remove)));
        });
        paint();
        return function clear(){
            values=[];
            input.value='';
            close();
            paint();
        };
    }

    function render(businesses){
        projects=businesses;
        queueMicrotask(()=>{
            syncClock();
            const root=document.querySelector('.task-filters');
            if(!root)return;
            for(const key of ['tags','parent']){
                bindPicker(root.querySelector('[data-task-picker="'+key+'"]'), {
                    choices:key==='tags'?tagChoices:()=>parentChoices(),
                    values:filters[key]||[],
                    onChange:values=>{if(values.length)filters[key]=values;else delete filters[key];update();}
                });
            }
        });
        return `<section class="task-workspace"><div class="page-heading"><div><span class="eyebrow">PLANIFICA · ORGANIZA · AVANZA</span><h1>Seguimiento de tareas</h1>
        <time id="task-clock" title="${e(clockTime.resolvedOptions().timeZone)}" aria-live="off">
            <span class="task-clock-hour"><svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg><strong></strong></span>
            <span class="task-clock-date"></span>
        </time></div><div class="business-actions"><button class="btn button secondary" data-task-refresh>Actualizar tareas</button><button class="btn button" data-task-new>＋ Nueva tarea</button></div></div>
        ${personalBar()}<div id="task-summary"></div><section class="task-panel"><div class="task-toolbar"><div class="task-tabs" role="group" aria-label="Vista del tablero"><button data-task-view="kanban" aria-pressed="${mode==='kanban'}">▥ Kanban</button><button data-task-view="gantt" aria-pressed="${mode==='gantt'}">▤ Gantt</button></div>${owner?'<button type="button" class="task-manage" data-task-statuses>Administrar estados</button>':''}</div>
        <div class="task-filters"><label class="task-search">Buscar en las tareas<input type="search" data-task-filter="q" value="${e(filters.q)}" placeholder="Título, texto, código, etiqueta o tarea madre…"></label>${select('business','Negocio o trabajo',projects.map(p=>[p.id,p.name]))}${select('status','Estado',statusOptions())}${select('priority','Prioridad',priorities)}
        <details ${Object.keys(filters).some(k=>!['q','business','status','priority'].includes(k))?'open':''}><summary>Más filtros <span>Tipo, jerarquía y fechas</span></summary><div class="task-filter-extra">${select('type','Tipo de proyecto',[...new Set(projects.map(p=>p.type))])}${picker('tags','Etiquetas','Buscar etiquetas…')}${select('level','Jerarquía',[['parent','Solo tareas madre'],['child','Solo tareas hijas']])}${picker('parent','Tarea madre','Buscar tareas madre…')}${select('timing','Vencimiento',[['late','Vencidas'],['active','En plazo'],['done','Finalizadas']])}${select('progress','Avance',[['zero','Sin iniciar · 0%'],['partial','En progreso · 1–99%'],['done','Completo · 100%']])}<label>Desde<input type="date" data-task-filter="from" value="${e(filters.from)}"></label><label>Hasta<input type="date" data-task-filter="to" value="${e(filters.to)}"></label></div><p>Las fechas filtran tareas que se cruzan con el intervalo seleccionado.</p></details></div>
        <p class="task-drag-help">${mode==='kanban'?'Arrastra las tarjetas entre columnas. En pantalla táctil usa el asa ⠿.':'Arrastra el centro de una barra para moverla; estira sus extremos para ajustar inicio y fin. Cada celda equivale a un día.'}</p><div id="task-drag-status" class="task-drag-status" role="status" aria-live="polite"></div><div class="task-resultbar"><span id="task-count" role="status"></span><button data-task-reset>Limpiar filtros ↺</button></div><div id="task-results"></div></section><p class="task-footnote">Selecciona una tarjeta o una barra para ver y editar sus detalles. Cada subtarea tiene su propio estado y fechas.</p></section>`;
    }
    function card(t){const cs=children(t);return `<button class="task-card ${t.parent?'task-child':''}" data-task-open="${t.id}" ${t.canEdit?'data-task-drag="kanban"':''} title="${t.canEdit?'Arrastra a otra columna para cambiar el estado':'Ver detalles y comentarios'}"><div class="task-card-top"><span class="task-drag-handle" data-task-grip aria-hidden="true">⠿</span><span>${e(t.id)} · ${t.parent?'↳ Subtarea':'Tarea madre'}</span><span class="task-priority p-${priorities.indexOf(t.priority)}">${e(t.priority)}</span></div><h3>${e(t.title)}</h3><p>${e(project(t.business)?.name||'Sin proyecto asignado')}</p>${t.parent?`<div class="task-parent-name">↳ ${e(parentTitles(t))}</div>`:''}<div class="task-tag-list">${t.tags.map(tag=>`<span class="task-tags">${e(tag)}</span>`).join('')}</div><div class="task-progress"><span style="width:${t.progress}%"></span></div><div class="task-card-meta"><span>${t.progress}% ${cs.length?'· '+cs.filter(done).length+'/'+cs.length+' subtareas':''}</span><span class="${late(t)?'task-late':''}">${late(t)?'⚑ ':''}${short(t.end)}</span></div><div class="task-comment-count"><span class="task-author">Por ${e(t.author)}</span>◌ ${(t.comments||[]).length} comentarios</div></button>`;}
    function kanban(rows){
        return `<div class="task-kanban">${statuses.map((s,i)=>{
            const list=rows.filter(t=>t.status===s.name);
            return `<section class="task-column" data-task-drop="${i}"><header><span class="task-dot tone-${tone(s)}"></span><h2>${e(s.name)}</h2><span>${list.length}</span></header>
                <div class="task-column-body">${list.map(card).join('')||'<div class="task-column-empty">Sin tareas en este estado</div>'}</div>
                <button class="task-add" data-task-new data-task-status="${e(s.name)}">＋ Agregar tarea</button></section>`;
        }).join('')}</div>`;
    }
    const tone = s => s.kind==='done'?3:(s.id-1)%6;
    function gantt(rows){
        const start=add(today(),offset-7), end=add(start,scale-1), width=scale*38;
        const included=new Set(rows.map(t=>t.id));
        const ordered=[];
        tasks.filter(t=>!t.parent&&(!filters.parent?.length||filters.parent.includes(t.id))).forEach(t=>{
            const kids=children(t).filter(c=>included.has(c.id));
            if(!included.has(t.id)&&!kids.length)return;
            ordered.push({...t,context:!included.has(t.id)});
            if(!collapsed.has(t.id))ordered.push(...kids);
        });
        const ticks=Array.from({length:scale},(_,i)=>add(start,i));
        return `<div class="task-gantt-tools"><div><button data-task-shift="-${scale}" aria-label="Período anterior">←</button><button data-task-today>Hoy</button><button data-task-shift="${scale}" aria-label="Período siguiente">→</button><strong>${short(start)} – ${short(end)} ${end.slice(0,4)}</strong></div><label>Escala <select id="task-scale"><option value="14" ${scale===14?'selected':''}>2 semanas</option><option value="28" ${scale===28?'selected':''}>4 semanas</option><option value="56" ${scale===56?'selected':''}>8 semanas</option></select></label></div><div class="task-gantt-scroll"><div class="task-gantt" style="--timeline:${width}px"><div class="task-gantt-label task-gantt-head">Tarea / avance</div><div class="task-gantt-days">${ticks.map(d=>`<div class="${d===today()?'is-today':''} ${[0,6].includes(new Date(d+'T12:00:00Z').getUTCDay())?'is-weekend':''}"><small>${new Intl.DateTimeFormat('es',{weekday:'short',timeZone:'UTC'}).format(new Date(d+'T12:00:00Z'))}</small>${short(d)}</div>`).join('')}</div>${ordered.map(t=>{const left=Math.max(0,days(start,t.start)),right=Math.min(scale,days(start,t.end)+1), visible=right>left;return `<div class="task-gantt-label ${t.parent?'task-gantt-child':''} ${t.context?'task-context':''}"><div>${!t.parent&&children(t).length?`<button data-task-collapse="${t.id}" aria-label="${collapsed.has(t.id)?'Expandir':'Contraer'} subtareas" aria-expanded="${!collapsed.has(t.id)}">${collapsed.has(t.id)?'▸':'▾'}</button>`:'<span>↳</span>'}<button data-task-open="${t.id}"><strong>${e(t.title)}</strong><small title="Por ${e(t.author)}">${t.progress}%${t.context?' · Contexto':''}${t.parents.length>1?' · '+t.parents.length+' madres':''} · ${e(t.author)}</small></button></div></div><div class="task-gantt-track">${ticks.map(d=>`<span class="${d===today()?'is-today':''} ${[0,6].includes(new Date(d+'T12:00:00Z').getUTCDay())?'is-weekend':''}"></span>`).join('')}${visible?`<button class="task-gantt-bar bar-${tone(statusFor(t.status))} ${t.parent?'is-child':''}" style="left:${left*38+3}px;width:${(right-left)*38-6}px" ${t.canEdit?'data-task-drag="gantt"':''} data-task-open="${t.id}" title="${e(t.status)}" aria-describedby="task-gantt-help" aria-label="${e(t.title)}, ${e(t.status)}, ${short(t.start)} a ${short(t.end)}, ${t.progress}%"><span style="width:${t.progress}%"></span>${t.canEdit&&t.start>=start?'<i class="task-resize task-resize-start" data-task-resize="start" aria-hidden="true"></i>':''}${t.canEdit&&t.end<=end?'<i class="task-resize task-resize-end" data-task-resize="end" aria-hidden="true"></i>':''}<b>${e(t.title)} · ${t.progress}%</b></button>`:`<button class="task-outside" data-task-open="${t.id}">Fuera del período ${t.end<start?'←':'→'}</button>`}</div>`;}).join('')}</div></div><p id="task-gantt-help" class="task-drag-help">Con la barra enfocada: flechas para mover; Mayús + flechas para ajustar el fin; Alt + flechas para ajustar el inicio. Escape cancela el arrastre. Cada tarea y subtarea se mueve por separado.</p><div class="task-gantt-legend">${statuses.map(s=>`<span><i class="bar-${tone(s)}"></i>${e(s.name)}</span>`).join('')}<span>│ Hoy</span><span>Madres atenuadas: contexto de subtareas filtradas</span></div>`;
    }
    function update(){
        const root=document.querySelector('.task-workspace');if(!root)return;
        const rows=tasks.filter(t=>(!authorId||t.createdBy===authorId)&&matches(t)), complete=rows.filter(done).length;
        root.querySelector('#task-summary').innerHTML=`<div class="task-metrics">${[['Tareas visibles',rows.length,'Según tus filtros'],['En proceso',rows.filter(t=>statusFor(t.status)?.kind==='active').length,'Trabajo en movimiento'],['Vencidas',rows.filter(late).length,'Pendientes de atención'],['Avance promedio',(rows.length?Math.round(rows.reduce((n,t)=>n+t.progress,0)/rows.length):0)+'%',complete===1?'1 tarea terminada':complete+' tareas terminadas']].map(([label,value,note])=>`<div><span>${label}</span><strong>${value}</strong><small>${note}</small></div>`).join('')}</div>`;
        root.querySelector('#task-count').textContent=`${rows.length} de ${tasks.length} tareas · ${rows.filter(t=>!t.parent).length} madres · ${rows.filter(t=>t.parent).length} hijas`;
        root.querySelector('#task-results').innerHTML=filters.from&&filters.to&&filters.from>filters.to?'<div class="task-empty">Revisa el intervalo: la fecha inicial debe ser anterior a la final.</div>':!rows.length&&(tasks.length||mode!=='kanban')?'<div class="task-empty"><h2>No hay tareas con estos filtros</h2><p>Ajusta la búsqueda o limpia los filtros para ver el tablero.</p></div>':mode==='kanban'?kanban(rows):gantt(rows);
    }
    function repaint(){const root=document.querySelector('.task-workspace');if(root){root.outerHTML=render(projects);update();}}
    function applyBoard(result){
        const statusId=statusFor(filters.status)?.id;
        const changed=workflowRevision!==result.workflowRevision;
        tasks=result.tasks;
        statuses=result.statuses;
        workflowRevision=result.workflowRevision;
        if(changed&&statusId)filters.status=statuses.find(s=>s.id===statusId)?.name||'';
        if(changed||filters.parent?.length||filters.tags?.length){
            for(const key of ['tags','parent']){
                if(!filters[key]?.length)continue;
                const valid=new Set((key==='tags'?tagChoices():parentChoices()).map(o=>o.id));
                filters[key]=filters[key].filter(id=>valid.has(id));
                if(!filters[key].length)delete filters[key];
            }
            repaint();
        }else update();
    }
    async function refresh(){
        if(pending||gesture)return;pending=true;
        try{
            const previous=personalBar();
            applyBoard(await window.JauWorkspaceAPI.request('/api/workspace-tasks'));
            if(authorId&&!tasks.some(t=>t.createdBy===authorId)&&!collaboration()?.people().some(p=>p.id===authorId)){authorId='';update();}
            const bar=document.querySelector('.task-personal-bar');
            if(bar&&previous!==personalBar())bar.outerHTML=personalBar();
            announce('Tareas actualizadas.');
        }
        catch(error){announce(error.message);}finally{pending=false;}
    }
    async function persistTask(data,isNew=false){
        if(pending)throw new Error('Espera a que termine el guardado actual.');pending=true;announce('Guardando tarea…');
        const payload=Object.fromEntries(['id','title','description','business','parents','status','priority','tags','start','end','progress','revision'].map(k=>[k,data[k]]));
        if(data.descriptionHtml!=null){
            payload.descriptionHtml=data.descriptionHtml;
            delete payload.description;
        }
        payload.business=payload.business||null;
        try{
            const result=await window.JauWorkspaceAPI.request('/api/workspace-tasks'+(isNew?'':'/'+data.id),payload,isNew?'POST':'PUT');
            applyBoard(result);announce('Tarea guardada.');
        }catch(error){
            if(error.status===409){try{applyBoard(await window.JauWorkspaceAPI.request('/api/workspace-tasks'));}catch{}}
            update();announce(error.message);throw error;
        }finally{pending=false;}
    }
    function manageStatuses(){
        const dialog=document.createElement('dialog');
        dialog.id='task-status-dialog';
        dialog.setAttribute('closedby','any');
        dialog.className='task-dialog';
        dialog.setAttribute('aria-labelledby','task-status-title');
        dialog.innerHTML=`<div class="task-dialog-head">
            <div><span class="eyebrow">TABLERO DE TAREAS</span><h2 id="task-status-title"></h2></div>
            <button type="button" data-close aria-label="Cerrar">×</button>
        </div><div class="task-status-body"></div>`;
        const title=dialog.querySelector('h2'), body=dialog.querySelector('.task-status-body');
        const kinds={pending:'Pendiente',active:'En proceso',done:'Finalizado'};
        const count=s=>tasks.filter(t=>t.status===s.name).length;
        let drag=null;
        function list(message='',focusId=null){
            title.textContent='Administrar estados';
            body.innerHTML=`<p>Los estados se comparten entre los proyectos de este espacio. Conserva al menos uno abierto y uno finalizado.</p>
                <p class="task-sort-help" id="task-sort-help">Arrastra desde los puntos o usa las flechas ↑ y ↓. El orden se guarda automáticamente.</p>
                <ol class="task-status-list">${statuses.map(s=>`
                    <li data-status-id="${s.id}">
                        <button type="button" data-status-grip aria-label="Mover ${e(s.name)}" aria-describedby="task-sort-help" aria-keyshortcuts="ArrowUp ArrowDown">
                            <svg width="16" height="20" viewBox="0 0 16 20" fill="currentColor" aria-hidden="true">
                                <circle cx="5" cy="4" r="1.6"/><circle cx="11" cy="4" r="1.6"/>
                                <circle cx="5" cy="10" r="1.6"/><circle cx="11" cy="10" r="1.6"/>
                                <circle cx="5" cy="16" r="1.6"/><circle cx="11" cy="16" r="1.6"/>
                            </svg>
                        </button>
                        <span class="task-dot tone-${tone(s)}"></span>
                        <div><strong>${e(s.name)}</strong><small>${kinds[s.kind]} · ${count(s)} ${count(s)===1?'tarea':'tareas'}</small></div>
                        <button data-edit="${s.id}" aria-label="Editar ${e(s.name)}">Editar</button>
                        <button data-delete="${s.id}" aria-label="Eliminar ${e(s.name)}">Eliminar</button>
                    </li>`).join('')}</ol>
                <div class="task-dialog-actions"><span data-sort-message role="status">${e(message)}</span>
                    <button type="button" class="btn button" data-create>＋ Nuevo estado</button>
                </div>`;
            const grip=body.querySelector(`[data-status-id="${focusId}"] [data-status-grip]`);
            (grip||body.querySelector('[data-create]')).focus({preventScroll:true});
            grip?.scrollIntoView({block:'nearest'});
        }
        function sortMessage(message,failed=false){
            const feedback=body.querySelector('[data-sort-message]');
            feedback.classList.toggle('task-form-error',failed);
            feedback.setAttribute('role',failed?'alert':'status');
            feedback.textContent=message;
        }
        async function saveStatus(status,fields,remove=false){
            pending=true;
            const buttons=dialog.querySelectorAll('button');
            buttons.forEach(b=>b.disabled=true);
            try{
                const path='/api/workspace-task-statuses'+(status?'/'+status.id:'');
                const data={...fields,revision:workflowRevision};
                applyBoard(await window.JauWorkspaceAPI.request(path,data,remove?'DELETE':status?'PUT':'POST'));
            }finally{
                pending=false;
                buttons.forEach(b=>b.disabled=false);
            }
        }
        async function move(row,position){
            const status=statuses.find(s=>s.id===Number(row.dataset.statusId));
            if(position===statuses.indexOf(status)+1)return;
            sortMessage('Guardando orden…');
            try{
                await saveStatus(status,{name:status.name,kind:status.kind,position});
                list(`${status.name} · Posición ${position} de ${statuses.length}`,status.id);
            }catch(error){
                // Rebuild from the last confirmed order if the server rejected the drop.
                list('',status.id);
                sortMessage(error.message,true);
            }
        }
        dialog.addEventListener('keydown',ev=>{
            if(ev.key==='Escape'&&drag){
                ev.preventDefault();
                finishSort(true);
                return;
            }
            if(!ev.target.closest('[data-status-grip]')||!['ArrowUp','ArrowDown'].includes(ev.key))return;
            ev.preventDefault();
            if(drag||pending)return;
            const row=ev.target.closest('li');
            const index=[...row.parentElement.children].indexOf(row);
            const next=index+(ev.key==='ArrowUp'?-1:1);
            if(next>=0&&next<statuses.length)move(row,next+1);
        });
        dialog.addEventListener('pointerdown',ev=>{
            const row=ev.target.closest('[data-status-id]');
            if(!row||pending||drag||!ev.isPrimary||ev.button!==0)return;
            if(!ev.target.closest('[data-status-grip]')&&(ev.pointerType!=='mouse'||ev.target.closest('button')))return;
            const container=row.parentElement, rows=[...container.children], from=rows.indexOf(row);
            rows.splice(from,1);
            // Calculate the gaps without the moving row so different row heights work on mobile.
            let height=0;
            const thresholds=rows.map(item=>{
                const h=item.getBoundingClientRect().height;
                height+=h;
                return height-h/2;
            });
            drag={row,container,rows,from,to:from,thresholds,height,pointer:ev.pointerId,
                start:ev.clientY,y:ev.clientY,offset:ev.clientY-row.getBoundingClientRect().top};
            container.setPointerCapture(ev.pointerId);
            window.addEventListener('blur',cancelSort);
            window.addEventListener('resize',cancelSort);
        });
        function previewSort(){
            const g=drag;
            const y=g.y-g.offset-g.container.getBoundingClientRect().top+g.container.scrollTop;
            const top=Math.max(0,Math.min(g.height,y));
            const to=g.thresholds.filter(mid=>top>mid).length;
            if(g.to!==to){
                g.container.insertBefore(g.row,g.rows[to]||null);
                g.to=to;
            }
            g.row.style.transform=`translateY(${top-g.row.offsetTop}px)`;
        }
        function scrollSort(){
            if(!drag?.active)return;
            const {container,y}=drag;
            const bounds=container.getBoundingClientRect(), previous=container.scrollTop;
            if(y<bounds.top+38)container.scrollTop-=9;
            else if(y>bounds.bottom-38)container.scrollTop+=9;
            if(previous!==container.scrollTop)previewSort();
            drag.frame=requestAnimationFrame(scrollSort);
        }
        dialog.addEventListener('pointermove',ev=>{
            if(drag?.pointer!==ev.pointerId)return;
            drag.y=ev.clientY;
            if(!drag.active){
                if(Math.abs(drag.y-drag.start)<5)return;
                drag.active=true;
                drag.row.classList.add('is-sorting');
                drag.frame=requestAnimationFrame(scrollSort);
            }
            previewSort();
        });
        function cancelSort(){finishSort(true);}
        function finishSort(cancel){
            const g=drag;
            if(!g)return;
            drag=null;
            cancelAnimationFrame(g.frame);
            window.removeEventListener('blur',cancelSort);
            window.removeEventListener('resize',cancelSort);
            if(g.container.hasPointerCapture(g.pointer))g.container.releasePointerCapture(g.pointer);
            if(!g.active)return;
            g.row.classList.remove('is-sorting');
            g.row.style.transform='';
            if(cancel){
                g.container.insertBefore(g.row,g.rows[g.from]||null);
                sortMessage('Movimiento cancelado.');
            }else move(g.row,g.to+1);
        }
        dialog.addEventListener('pointerup',ev=>{
            if(drag?.pointer!==ev.pointerId)return;
            const box=dialog.getBoundingClientRect();
            finishSort(ev.clientX<box.left||ev.clientX>box.right||ev.clientY<box.top||ev.clientY>box.bottom);
        });
        for(const type of ['pointercancel','lostpointercapture']){
            dialog.addEventListener(type,ev=>{
                if(drag?.pointer===ev.pointerId&&ev.target===drag.container)cancelSort();
            });
        }
        function edit(status,remove=false){
            title.textContent=remove?'Eliminar estado':status?'Editar estado':'Nuevo estado';
            const affected=status?count(status):0;
            const position=status?statuses.indexOf(status)+1:statuses.length+1;
            const fields=remove?`
                <p>¿Eliminar el estado <strong>«${e(status.name)}»</strong>?</p>
                ${affected?`<label>Mover ${affected===1?'1 tarea':affected+' tareas'} a
                    <select name="replacement" required><option value="">Selecciona otro estado</option>
                    ${statuses.filter(s=>s!==status).map(s=>option(s.id,s.name)).join('')}</select></label>`:''}`
                :`<label class="task-form-wide">Nombre del estado
                    <input name="name" required maxlength="30" value="${e(status?.name)}" placeholder="Ej. En espera"></label>
                <label>Tipo<select name="kind">${Object.entries(kinds).map(([kind,label])=>option(kind,label,status?.kind||'active')).join('')}</select></label>
                <label>Posición en el tablero<select name="position">
                    ${Array.from({length:statuses.length+(status?0:1)},(_,i)=>option(i+1,i+1,position)).join('')}</select></label>`;
            body.innerHTML=`<form><div class="${remove?'task-status-confirm':'task-form-grid'}">${fields}</div>
                <p class="task-status-hint"></p><p class="task-form-error" role="alert"></p>
                <div class="task-dialog-actions"><button type="button" data-back>Cancelar</button>
                    <button class="btn button ${remove?'task-danger':''}" type="submit">${remove?'Eliminar estado':'Guardar estado'}</button>
                </div></form>`;
            const form=body.querySelector('form');
            function hint(){
                const kind=remove?statuses.find(s=>s.id===Number(form.elements.replacement?.value))?.kind:form.elements.kind.value;
                let text='';
                if(affected&&kind&&kind!==status.kind&&(kind==='done'||status.kind==='done')){
                    text=`El avance de ${affected===1?'esta tarea':affected+' tareas'} cambiará al ${kind==='done'?100:0} %.`;
                }else if(!remove){
                    text='Las tareas en un estado finalizado pasan al 100 % de avance.';
                }
                form.querySelector('.task-status-hint').textContent=text;
            }
            form.addEventListener('change',hint);
            hint();
            form.querySelector('input,select,button').focus();
            form.addEventListener('submit',async ev=>{
                ev.preventDefault();
                if(pending)return;
                try{
                    await saveStatus(status,Object.fromEntries(new FormData(form)),remove);
                    list(remove?'Estado eliminado.':'Estado guardado.');
                }catch(error){
                    form.querySelector('[role="alert"]').textContent=error.message;
                }
            });
        }
        dialog.addEventListener('click',ev=>{
            const d=ev.target.closest('button')?.dataset;
            if(!d||pending||drag)return;
            if('close' in d)dialog.close();
            else if('back' in d)list();
            else if('create' in d)edit();
            else if('edit' in d||'delete' in d)edit(statuses.find(s=>s.id===Number(d.edit||d.delete)),'delete' in d);
        });
        dialog.addEventListener('cancel',ev=>{
            if(pending||drag)ev.preventDefault();
            cancelSort();
        });
        dialog.addEventListener('close',()=>{
            cancelSort();
            dialog.remove();
            document.querySelector('[data-task-statuses]')?.focus({preventScroll:true});
        });
        document.body.append(dialog);
        list();
        dialog.showModal();
    }

    function descriptionEditor(form,task){
        const field=form.querySelector('.task-description');
        const source=field.querySelector('textarea');
        const result=field.querySelector('.task-description-result');
        const toggle=field.querySelector('[data-description-preview]');
        const hint=field.querySelector('.task-description-hint');
        const error=field.querySelector('[role="alert"]');
        const canEdit=task.canEdit!==false;
        // Only the server's filtered HTML is rendered. Older descriptions are literal text.
        if(task.descriptionHtml!=null)result.innerHTML=task.descriptionHtml;
        else result.textContent=task.description;
        if(!canEdit){
            toggle.remove();
            source.remove();
            hint.remove();
            if(!result.textContent&&!result.children.length)result.textContent='Sin descripción';
            return;
        }
        source.defaultValue=task.descriptionHtml??task.description.replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;');
        source.before(document.querySelector('#task-html-format').content.cloneNode(true));
        const toolbar=field.querySelector('.format');
        function preview(on){
            toolbar.hidden=source.hidden=hint.hidden=on;
            result.hidden=!on;
            toggle.textContent=on?'Editar HTML':'Vista previa';
        }
        preview(!!task.descriptionHtml);
        toolbar.addEventListener('click',ev=>{
            const button=ev.target.closest('[data-tag]');
            if(button)window.JauHtmlFormat(source,button.dataset.tag);
        });
        toggle.addEventListener('click',async()=>{
            if(!result.hidden){
                preview(false);
                source.focus();
                return;
            }
            const descriptionHtml=source.value;
            toggle.disabled=true;
            error.textContent='';
            try{
                const response=await window.JauWorkspaceAPI.request('/api/workspace-tasks/preview',{descriptionHtml},'POST');
                if(!form.isConnected||source.value!==descriptionHtml)return;
                result.innerHTML=response.html||'<em>Sin descripción</em>';
                preview(true);
            }catch(err){
                error.textContent=err.message;
            }finally{toggle.disabled=false;}
        });
    }

    function editor(id,status=initialStatus(),parentId=null){
        document.querySelector('#task-dialog')?.remove();
        const existing=tasks.find(t=>t.id===id), mother=tasks.find(t=>t.id===parentId);
        const subtasks=existing&&!existing.parent?children(existing):[];
        const business=mother ? mother.business : filters.business||projects[0]?.id||'';
        const businessOptions=projects.map(p=>[p.id,p.name]);
        if(window.JauSession?.workspace?.isOwner!==false)businessOptions.unshift(['','Sin proyecto asignado']);
        const t=existing||{title:'',business,status,priority:'Media',start:today(),end:add(today(),7),progress:statusFor(status).kind==='done'?100:0,tags:['Operación'],description:'',parents:parentId?[parentId]:[]};selected=existing?.id||null;
        const dialog=document.createElement('dialog');dialog.id='task-dialog';dialog.className='task-dialog';
        dialog.setAttribute('closedby','any');
        const field=(key,label,type='text',extra='')=>`<label>${label}<input name="${key}" type="${type}" value="${e(t[key])}" ${extra}></label>`;
        const sel=(key,label,values)=>`<label>${label}<select name="${key}">${values.map(v=>option(Array.isArray(v)?v[0]:v,Array.isArray(v)?v[1]:v,t[key])).join('')}</select></label>`;
        dialog.innerHTML=`<div class="task-dialog-head">
            <div><span class="eyebrow">PLANIFICACIÓN</span><h2>${existing?'Detalle de tarea':'Nueva tarea'}</h2>
                ${existing?`<span class="task-author">Creada por ${e(t.author)}</span>`:''}</div>
            <button type="button" data-task-close aria-label="Cerrar">×</button>
        </div>
        <form id="task-form">
            <div class="task-form-grid">
                ${field('title','Título','text','required maxlength="120"')}
                ${sel('business','Negocio o trabajo',businessOptions)}
                ${picker('parent','Tarea madre',existing?'Buscar por título…':'Buscar por título o proyecto…',true)}
                ${sel('status','Estado',statusOptions())}
                ${sel('priority','Prioridad',priorities)}
                ${field('start','Inicio','date','required')}
                ${field('end','Fin','date','required')}
                ${field('progress','Avance (%)','number','required min="0" max="100" step="1"')}
                ${picker('tags','Etiquetas','Buscar o crear una etiqueta…',true)}
                <div class="task-form-wide task-description">
                    <div class="task-description-head">
                        <span id="task-description-label">Descripción</span>
                        <button type="button" data-description-preview>Vista previa</button>
                    </div>
                    <textarea name="description" aria-labelledby="task-description-label" maxlength="20000" rows="7" spellcheck="true"
                        placeholder="Escribe la descripción o pega código HTML…"></textarea>
                    <div class="task-description-result" role="region" aria-labelledby="task-description-label"></div>
                    <small class="task-description-hint">Selecciona texto para darle formato. Puedes escribir hasta 1 000 caracteres de texto.</small>
                    <div class="task-form-error" role="alert"></div>
                </div>
            </div>
            <p class="task-form-error" role="alert"></p>
            <p class="task-form-note">Puedes elegir varias tareas madre del mismo proyecto y varias etiquetas. Pulsa Enter para seleccionar una coincidencia o crear una etiqueta.</p>
            <div class="task-dialog-actions">
                ${existing&&!existing.parent?`<button type="button" data-task-sub="${existing.id}">＋ Agregar subtarea</button>`:''}
                <button type="button" data-task-close>Cancelar</button>
                <button class="btn button" type="submit">Guardar tarea</button>
            </div>
        </form>${existing?commentsPanel(existing):''}
        ${existing&&!existing.parent?childrenPanel(subtasks):''}`;
        document.body.append(dialog);dialog.showModal();
        const form=dialog.querySelector('#task-form');
        descriptionEditor(form,t);
        form.dataset.revision=String(existing?.revision||0);form.dataset.clientId=existing?.id||crypto.randomUUID();
        const motherPicker=form.querySelector('[data-task-picker="parent"]');
        const businessField=form.elements.business;
        const clearParents=bindPicker(motherPicker,{
            // Only a new task can inherit its project from the first mother chosen.
            choices:ids=>parentChoices(id,(existing||ids.length)?businessField.value:undefined), values:t.parents,
            onChange:ids=>{
                if(!existing&&ids.length)businessField.value=tasks.find(item=>item.id===ids[0]).business;
            }
        });
        businessField.addEventListener('change',clearParents);
        if(subtasks.length){
            businessField.disabled=true;
            const input=motherPicker.querySelector('input');
            input.disabled=true;
            input.placeholder='Esta tarea ya tiene subtareas';
            form.querySelector('.task-form-note').textContent='Mientras tenga tareas hijas, esta tarea no puede cambiar de negocio o trabajo ni convertirse en subtarea.';
        }
        bindPicker(form.querySelector('[data-task-picker="tags"]'),{
            choices:()=>tagChoices().map(({label})=>({id:label,label})),values:t.tags,create:true
        });
        const progress=form.elements.progress;
        let openProgress=0;
        progress.readOnly=done(t);
        function syncProgress(){
            const closed=statusFor(form.elements.status.value).kind==='done';
            if(closed){
                if(!progress.readOnly)openProgress=progress.value;
                progress.value=100;
            }else if(progress.readOnly)progress.value=openProgress;
            progress.readOnly=closed;
        }
        form.elements.status.addEventListener('change',syncProgress);
        syncProgress();
        if(existing&&!existing.canEdit){form.querySelectorAll('input,select,textarea,.task-choice button,button[type="submit"]').forEach(el=>el.disabled=true);form.querySelector('[type="submit"]').hidden=true;form.querySelector('.task-form-note').textContent='Esta tarea puede editarla su autor o el propietario del espacio. Puedes consultar los detalles, agregar subtareas y comentar.';}

    }
    function childrenPanel(subtasks){
        return `<section class="task-children" aria-labelledby="task-children-title">
            <h3 id="task-children-title">Tareas hijas (${subtasks.length})</h3>
            ${subtasks.length?`<table aria-labelledby="task-children-title">
                <thead><tr><th scope="col">Tarea</th><th scope="col">Estado</th><th scope="col">Avance</th><th scope="col">Fin</th></tr></thead>
                <tbody>${subtasks.map(child=>`<tr>
                    <td><strong>${e(child.title)}</strong><small>Por ${e(child.author)}</small></td>
                    <td>${e(child.status)}</td>
                    <td>${child.progress}%</td>
                    <td class="${late(child)?'task-late':''}"><time datetime="${e(child.end)}">${short(child.end)} ${e(child.end.slice(0,4))}</time></td>
                </tr>`).join('')}</tbody>
            </table>`:'<p>Esta tarea aún no tiene tareas hijas.</p>'}
        </section>`;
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
            g.tip.textContent=column?`Soltar en ${statuses[g.drop].name}`:'Arrastra a una columna';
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
            next={...g.task,status:statuses[g.drop].name};
            if(done(next))next.progress=100;
            else if(done(g.task)&&next.progress===100)next.progress=0;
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
        if(pending&&('taskStatuses'in d||'taskNew'in d||'taskOpen'in d||'taskSub'in d)){announce('Espera a que termine el guardado actual.');return;}
        if('taskStatuses'in d&&owner)manageStatuses();
        if('taskNew'in d)editor(null,d.taskStatus);
        if('taskOpen'in d)editor(d.taskOpen);
        if('taskClose'in d)document.querySelector('#task-dialog')?.close();
        if('taskSub'in d){document.querySelector('#task-dialog')?.close();editor(null,initialStatus(),d.taskSub);}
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
                const result=await window.JauWorkspaceAPI.request('/api/workspace-tasks/'+task.id+'/comments',{id:form.dataset.operation,text},'POST');applyBoard(result);
                const panel=document.createElement('div');panel.innerHTML=commentsPanel(tasks.find(t=>t.id===task.id));
                document.querySelector('.task-comments')?.replaceWith(panel.firstElementChild);announce('Comentario guardado.');
            }catch(error){let p=form.querySelector('[role="alert"]');if(!p){p=document.createElement('p');p.setAttribute('role','alert');form.append(p);}p.textContent=error.message;}
            finally{pending=false;button.disabled=false;}return;
        }
        if(ev.target.id!=='task-form')return;ev.preventDefault();const form=ev.target, fields=new FormData(form), data=Object.fromEntries(fields);
        for(const k of Object.keys(data))data[k]=data[k].trim();
        const error=form.querySelector(':scope > .task-form-error');
        if(pending)return;
        const source=form.elements.description;
        if(!source)return;
        const original=tasks.find(t=>t.id===selected);
        if(original&&form.elements.business.disabled)data.business=original.business;
        if(original&&source.value===source.defaultValue){
            data.description=original.description;
            data.descriptionHtml=original.descriptionHtml;
        }else data.descriptionHtml=data.description;
        data.tags=fields.getAll('tags');
        const typed=form.querySelector('#task-edit-tags').value.trim();
        if(typed&&!data.tags.some(tag=>normalize(tag)===normalize(typed))){
            data.tags.push(tagChoices().find(o=>o.id===normalize(typed))?.label||typed);
        }
        if(!data.title||!data.tags.length){error.textContent='Completa el título y selecciona al menos una etiqueta.';return;}
        if(data.tags.length>20){error.textContent='Selecciona hasta 20 etiquetas por tarea.';return;}
        if(data.end<data.start){error.textContent='La fecha de fin debe ser igual o posterior al inicio.';return;}
        data.parents=fields.getAll('parent');
        const mothers=data.parents.map(id=>tasks.find(t=>t.id===id));
        if(mothers.some(m=>!m||m.parent||m.id===selected)||(mothers.length&&selected&&children({id:selected}).length)){
            error.textContent='Selecciona solo tareas principales sin crear un segundo nivel.';return;
        }
        if(mothers.some(m=>String(m.business)!==data.business)){
            error.textContent='La subtarea y todas sus madres deben pertenecer al mismo negocio o trabajo.';return;
        }
        data.progress=Number(data.progress);
        if(done(data))data.progress=100;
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
