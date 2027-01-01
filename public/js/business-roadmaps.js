// Local design preview. The tab owns these examples. Never send them to the workspace API.
(() => {
    'use strict';

    const day = 86400000;
    const iso = n => new Date(n * day).toISOString().slice(0, 10);
    const date = n => new Date(n * day).toLocaleDateString('es-MX', {
        day:'numeric', month:'short', year:'numeric', timeZone:'UTC',
    }).replaceAll('.', '');
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
    const average = list => list.length ? Math.round(list.reduce((a,b) => a+b,0)/list.length) : 0;
    const cache = new Map();

    function state(business) {
        const session = window.JauSession;
        const key = ['jau.roadmaps.preview.v1',session.user.id,session.workspace.ownerId,business.id].join(':');
        if (!cache.has(key)) {
            let data = {plans:[], featured:null};
            let temporary = false;
            try {
                const saved = JSON.parse(sessionStorage.getItem(key));
                if (saved && Array.isArray(saved.plans) && saved.plans.every(validPlan)) data = saved;
            } catch { temporary = true; }
            cache.set(key, {key, data, temporary});
        }
        return cache.get(key);
    }

    function validPlan(plan) {
        const validDay = n => Number.isInteger(n) && Math.abs(n) < 3000000;
        const percent = n => Number.isInteger(n) && n >= 0 && n <= 100;
        const validRow = r => r && Number.isSafeInteger(r.id) && typeof r.name === 'string'
            && validDay(r.start) && validDay(r.end) && percent(r.pct);
        return plan && Number.isSafeInteger(plan.id) && typeof plan.name === 'string'
            && validDay(plan.start) && validDay(plan.end) && Array.isArray(plan.tasks)
            && plan.tasks.every(validRow) && Array.isArray(plan.items)
            && plan.items.every(i => validRow(i) && ['pillar','area','owner'].every(k => typeof i[k] === 'string' && i[k])
                && Array.isArray(i.links) && i.links.every(id => plan.tasks.some(t => t.id === id)));
    }

    function stats(plan) {
        const activities = plan.items.filter(i => !i.milestone);
        const milestones = plan.items.filter(i => i.milestone).sort((a,b) => a.start-b.start);
        const tasks = new Map(plan.tasks.map(t => [t.id, t.pct]));
        const progress = average(activities.map(i => i.links.length ? average(i.links.map(id => tasks.get(id))) : i.pct));
        const finished = milestones.filter(i => i.pct === 100).length;
        return {activities:activities.length, milestones:milestones.length, finished, progress,
            next:milestones.find(i => i.pct !== 100), tasks:new Set(activities.flatMap(i => i.links)).size};
    }

    function access(b) {
        return `<a class="btn button secondary" href="${window.JauBusiness.businessesUrl}/${b.id}/roadmaps" data-roadmaps="${b.id}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18M7 6h9m-5 5h10M7 16h6"/></svg> Roadmaps</a>`;
    }

    function preview(b, plan) {
        if (!plan.items.length) return '';
        const items = plan.items.slice().sort((x,y) => x.start-y.start);
        const duration = plan.end-plan.start+1;
        const rows = items.slice(0,4).map(i => {
            const offset = (i.start-plan.start+(i.milestone?0.5:0))*100/duration;
            const size = (i.end-i.start+1)*100/duration;
            return `<button type="button" data-roadmaps="${b.id}" data-gantt="${plan.id}" data-item="${i.id}">
                <span>${esc(i.name)}</span>
                <span class="rm-time" aria-hidden="true">
                    <i class="${i.milestone?'rm-point':'rm-bar'}" style="left:${offset}%;width:${size}%"></i>
                </span>
                <span>${i.milestone?'Hito · '+date(i.start):date(i.start)+' – '+date(i.end)}</span>
            </button>`;
        }).join('');
        return `<div class="rm-preview"><b>Cronograma${items.length>4?' · Primeros 4 de '+items.length:''}</b>${rows}</div>`;
    }

    function summary(b) {
        const {plans,featured} = state(b).data;
        const plan = plans.find(p => p.id === featured);
        if (!plan) return '';
        const s = stats(plan);
        return `<section class="card rm-summary" aria-label="Roadmap activo">
            <div class="card-head"><div><span class="eyebrow">Roadmap activo · Diseño local</span>
                <h2>${esc(plan.name)}</h2><p>${date(plan.start)} – ${date(plan.end)}</p></div>
                <div class="business-actions"><button class="btn button secondary" data-roadmaps="${b.id}">Administrar roadmaps</button>
                <button class="btn button" data-roadmaps="${b.id}" data-gantt="${plan.id}">Abrir Gantt</button></div>
            </div>
            <div class="rm-metrics">
                <div><b>Avance · ${s.progress}%</b><progress value="${s.progress}" max="100" aria-label="Avance del roadmap"></progress></div>
                <div><b>${s.activities} ${s.activities===1?'actividad':'actividades'} · ${s.tasks} ${s.tasks===1?'tarea':'tareas'}</b><span>Hitos alcanzados · ${s.finished} de ${s.milestones}</span></div>
                <div><b>${s.next ? 'Siguiente hito · '+date(s.next.start) : s.milestones ? 'Hitos completados' : 'Sin hitos programados'}</b><span>${s.next ? esc(s.next.name) : ''}</span></div>
            </div>
            ${preview(b,plan)}
        </section>`;
    }

    function overview(b) {
        return `<div data-roadmap-overview="${b.id}">${summary(b)}</div>`;
    }

    function mount(host, b, directId, itemId) {
        const store = state(b);
        const {data} = store;
        const find = id => data.plans.find(p => p.id === Number(id));
        const panel = document.createElement('section');
        panel.id = 'roadmaps-window';
        panel.setAttribute('aria-label','Roadmaps de '+b.name);
        host.replaceChildren(panel);
        let selectedId = Number(directId) || data.featured || data.plans[0]?.id;
        const btn = (label, action, id='', cls='') => `<button type="button" class="rm-btn ${cls}" data-rm="${action}" data-id="${id}">${label}</button>`;
        const warning = () => store.temporary
            ? 'Almacenamiento de pestaña no disponible. Los cambios se perderán al recargar.'
            : 'Diseño local · Los cambios solo se conservan en esta pestaña. No se crean tareas reales.';

        function save() {
            try {
                sessionStorage.setItem(store.key,JSON.stringify(data));
                store.temporary = false;
            } catch { store.temporary = true; }
            const output = document.querySelector('[data-roadmap-overview="'+b.id+'"]');
            if (output) output.innerHTML = summary(b);
            renderSidebar();
            const note = panel.querySelector('.rm-note');
            if (note) note.textContent = warning();
        }

        panel.className = 'rm-page';
        panel.innerHTML = `<div class="rm-head"><div class="rm-project"><span>${esc(b.name)}</span><h2>Roadmaps</h2></div>
            <div class="rm-row">${btn('Crear roadmap','new','','main')}${btn('Importar JSON · IA','json')}${btn('Volver al negocio','exit')}</div></div>
            <div class="rm-layout"><aside class="rm-sidebar" aria-label="Roadmaps del negocio"><h3>Todos los roadmaps</h3><div class="rm-plan-list"></div></aside>
            <div class="rm-content" aria-live="polite"></div></div><div class="rm-note" role="status">${warning()}</div>`;
        const content = panel.querySelector('.rm-content');

        function renderSidebar() {
            const plans = data.plans.slice().sort((x,y) => Number(y.id===data.featured)-Number(x.id===data.featured));
            panel.querySelector('.rm-plan-list').innerHTML = plans.map(p => {
                const s = stats(p);
                return `<button type="button" class="rm-plan-choice" data-rm="gantt" data-id="${p.id}" aria-current="${p.id===selectedId}">
                    <strong>${esc(p.name)}</strong><span>${p.id===data.featured?'Activo':'Inactivo'} · ${s.progress}%</span>
                    <small>${s.activities} actividades · ${s.milestones} hitos</small></button>`;
            }).join('') || '<p>No hay roadmaps todavía.</p>';
        }

        function page(body, mode='planner') {
            panel.className = 'rm-page rm-'+mode;
            content.innerHTML = (mode==='edit'||mode==='json' ? '<div class="rm-section-back">'+btn('← Volver al seleccionado','list')+'</div>' : '') + body;
        }

        function list() {
            const selected = find(selectedId) || find(data.featured) || data.plans[0];
            if (selected) return gantt(selected);
            selectedId = null;
            page('<div class="rm-empty"><h3>Aún no hay roadmaps</h3><p>Crea un plan para organizar actividades, fechas e hitos.</p>'+btn('Crear roadmap','new','','main')+'</div>');
            renderSidebar();
        }

        function jsonPanel(p) {
            const json = window.JauRoadmapJSON;
            const pretty = value => JSON.stringify(value,null,2);
            const full = p ? json.snapshot(p) : null;
            const source = JSON.stringify(p);
            const sample = json.example(p);
            const examples = p ? {Agregar:sample} : {'Plan completo':sample};
            if (p) {
                const type = ['tareas','actividades','hitos'].find(k=>full[k].length);
                if (type) {
                    const {id,nombre} = full[type][0];
                    const edit = {version:1,modo:'cambios',destino:p.name};
                    examples.Editar={...edit,editar:{[type]:[{id,nombre:nombre.slice(0,67)+' revisado'}]}};
                    examples.Quitar={...edit,quitar:{[type]:[id]}};
                }
            }
            page(`<div class="rm-main rm-io">
                <h3>${p?'JSON de «'+esc(p.name)+'»':'Importar un roadmap nuevo'}</h3>
                <p>${p?'Aplica cambios sobre este plan. Los campos omitidos se conservan.':'El plan se creará inactivo en este negocio. Para cambiar un plan existente, abre JSON e IA en su tarjeta.'}</p>
                <div class="rm-row rm-tabs">
                    ${btn('Importar JSON','input')}${btn('Ayuda con IA','ai')}${p?btn('Ver y exportar','export'):''}
                </div>
                <section data-pane="input">
                    <div class="rm-row rm-files">
                        <label class="rm-btn">Cargar archivo<input aria-label="Cargar archivo JSON o TXT" type="file" accept=".json,.txt,application/json,text/plain" data-file></label>
                        <span>JSON o TXT · Máximo 1 MB</span>
                    </div>
                    <label>Texto JSON<textarea rows="10" data-source spellcheck="false" placeholder="Pega el JSON aquí o usa un ejemplo"></textarea></label>
                    <div class="rm-row"><span>Ejemplos</span>${Object.keys(examples).map((k,n)=>btn(k,'sample',n)).join('')}</div>
                    <p class="rm-error" data-error role="alert"></p>
                    <div class="rm-row">${btn('Revisar cambios','preview','','main')}${btn('Cancelar','list')}</div>
                </section>
                <section data-pane="ai" hidden>
                    <p>Describe tu objetivo, revisa las instrucciones y cópialas a ChatGPT o a tu asistente. Pega su respuesta en Importar JSON. Esta herramienta no envía datos a una IA.</p>
                    <label>¿Qué necesitas planificar?<textarea data-request rows="3" maxlength="2500" placeholder="${p?'Agrega dos tareas a la primera actividad y conserva las fechas.':'Planifica un lanzamiento de seis semanas a partir del 5 de abril de 2027.'}"></textarea></label>
                    ${p?'<label class="rm-check"><input type="checkbox" data-include> Incluir el plan actual y sus identificadores</label><p>Puede contener nombres, responsables y tareas. Revisa el texto antes de compartirlo.</p>':''}
                    <label>Instrucciones para IA<textarea data-prompt readonly rows="8"></textarea></label>
                    <div class="rm-row">${btn('Copiar instrucciones','copy','','main')}${btn('Pegar respuesta','input')}</div>
                </section>
                ${p?`<section data-pane="export" hidden><p>Descarga el plan para conservarlo al cerrar la pestaña o consulta sus identificadores para pedir cambios. Usa Importar JSON en el listado para restaurarlo como un plan nuevo.</p>
                    <label>Roadmap completo<textarea data-export readonly rows="12"></textarea></label>
                    <div class="rm-row">${btn('Descargar JSON','download','','main')}${btn('Copiar JSON','copy')}</div></section>`:''}
                <section data-pane="review" hidden></section>
                <p data-result role="status"></p>
            </div>`, 'json');

            const root=panel.querySelector('.rm-io');
            const get=selector=>root.querySelector(selector);
            const sourceField=get('[data-source]');
            const feedback=get('[data-result]');
            const error=get('[data-error]');
            const review=get('[data-pane=review]');
            const request=get('[data-request]');
            const include=get('[data-include]');
            let pending=null;
            let upload=0;
            const writePrompt=()=>{
                get('[data-prompt]').value=json.prompt(request.value,p,!!include?.checked);
            };
            request.oninput=writePrompt;
            if(include)include.onchange=writePrompt;
            writePrompt();
            if(p)get('[data-export]').value=pretty(full);
            function tab(name) {
                feedback.textContent='';
                for(const node of root.querySelectorAll('[data-pane]')) node.hidden=node.dataset.pane!==name;
                for(const node of root.querySelectorAll('.rm-tabs button')) node.setAttribute('aria-pressed',String(node.dataset.rm===name));
                panel.scrollTop=0;
                if(name!=='review')pending=null;
                if(name==='input')sourceField.focus({preventScroll:true});
            }
            function loadSource(text) {
                if(sourceField.value.trim() && sourceField.value!==text && !window.confirm('¿Sustituir el texto actual del editor?'))return;
                sourceField.value=text;
                error.textContent='';
                sourceField.focus();
            }
            get('[data-file]').onchange=async event=>{
                const file=event.target.files[0];
                event.target.value='';
                if(!file)return;
                const current=++upload;
                if(file.size>json.MAX_BYTES){error.textContent='El archivo supera 1 MB.';return}
                try {
                    const contents=await file.text();
                    if(current===upload&&root.isConnected)loadSource(contents);
                } catch {error.textContent='No se pudo leer el archivo. Usa texto UTF-8.'}
            };
            sourceField.oninput=()=>{upload++;error.textContent=''};
            const showValue=v=>esc(Array.isArray(v)?v.join(', ')||'Sin vínculos':v===true?'Sí':v===false?'No':v??'Sin asignar');
            function previewJSON() {
                upload++;
                error.textContent='';
                const proposal=json.prepare(sourceField.value,p);
                const {changes,warnings,plan}=proposal;
                if(plan&&data.plans.some(other=>other!==p&&other.name.toLowerCase()===plan.name.toLowerCase())){
                    throw new Error('Ya hay un roadmap con ese nombre. Dale otro nombre o abre el original y usa el modo cambios.');
                }
                const destructive=changes.some(c=>c.operation==='Quitar');
                const labels={hitos:'Hito',actividades:'Actividad',tareas:'Tarea',roadmap:'Roadmap'};
                const rows=changes.map(c=>{
                    const values=c.keys.map(k=>{
                        const from=c.oldRow?showValue(c.oldRow[k]):'';
                        const to=c.newRow?showValue(c.newRow[k]):'';
                        return '<div><b>'+esc(k)+'</b> · '+(c.operation==='Editar'?from+' → '+to:from||to)+'</div>';
                    }).join('');
                    return `<details ${changes.length<=6?'open':''}><summary><b>${c.operation}</b> · ${labels[c.type]} ${esc(c.id)} · ${esc(c.name)}</summary>${values}</details>`;
                }).join('');
                const counts=['Agregar','Editar','Quitar'].map(k=>k+' '+changes.filter(c=>c.operation===k).length).join(' · ');
                const s=plan&&stats(plan);
                review.innerHTML=`<h3>${esc(plan?.name??p.name)}</h3>
                    <p>${counts}</p>
                    ${plan?`<p>Resultado · ${s.progress}% de avance · ${s.tasks} tareas vinculadas · ${s.finished}/${s.milestones} hitos</p>`:''}
                    ${warnings.length?`<div class="rm-warnings">${warnings.map(w=>'<div>'+esc(w)+'</div>').join('')}</div>`:''}
                    ${rows}
                    ${destructive?'<label class="rm-check"><input type="checkbox" data-confirm> Confirmo que quiero quitar los elementos indicados.</label>':''}
                    <div class="rm-row">${btn(!plan?'Eliminar roadmap':p?'Aplicar cambios':'Crear roadmap','apply','',!plan?'danger':'main')}${btn('Volver al JSON','input')}</div>`;
                pending=proposal;
                if(destructive){
                    const confirm=get('[data-confirm]'),apply=get('[data-rm=apply]');
                    apply.disabled=true;
                    confirm.onchange=()=>{apply.disabled=!confirm.checked};
                }
                tab('review');
            }
            root.addEventListener('click', async event=>{
                const button=event.target.closest('button[data-rm]');
                if(!button)return;
                const action=button.dataset.rm;
                if(action==='list')return;
                event.stopPropagation();
                switch(action){
                    case 'input':case 'ai':case 'export':tab(action);break;
                    case 'sample':upload++;loadSource(pretty(Object.values(examples)[Number(button.dataset.id)]));break;
                    case 'copy':{
                        const field=button.closest('section').querySelector('textarea[readonly]');
                        try{
                            await navigator.clipboard.writeText(field.value);
                            feedback.textContent='Texto copiado.';
                        }catch{
                            field.focus();field.select();
                            feedback.textContent='Seleccioné el texto. Usa la opción Copiar del navegador.';
                        }
                        break;
                    }
                    case 'download':{
                        const a=document.createElement('a');
                        a.href=URL.createObjectURL(new Blob([pretty(full)],{type:'application/json'}));
                        a.download='roadmap-'+p.id+'.json';
                        a.click();
                        setTimeout(()=>URL.revokeObjectURL(a.href),30000);
                        break;
                    }
                    case 'preview':
                        try{previewJSON()}catch(e){error.textContent=e.message}
                        break;
                    case 'apply':{
                        if(!pending||review.hidden||get('[data-confirm]')?.checked===false)return;
                        if(p&&(find(p.id)!==p||JSON.stringify(p)!==source)){
                            feedback.textContent='El plan cambió. Vuelve a abrirlo y revisa el JSON.';
                            return;
                        }
                        const {plan}=pending;
                        pending=null;
                        if(!plan) return removePlan(p);
                        if(p)Object.assign(p,plan);
                        else {
                            const imported = {...plan,id:Math.max(0,...data.plans.map(x=>x.id))+1};
                            data.plans.push(imported);
                            selectedId = imported.id;
                        }
                        save();
                        list();
                        break;
                    }
                }
            });
            tab('input');
        }

        function editor(p) {
            const now = new Date();
            const today = Date.UTC(now.getFullYear(),now.getMonth(),now.getDate()) / day;
            const current = find(data.featured);
            const on = !!p && p===current;
            page(`<form class="rm-main">
                <div class="rm-split"><h3>${p?'Editar':'Nuevo'} roadmap</h3><div class="rm-row"><button class="rm-btn main" type="submit">${p?'Guardar cambios':'Crear roadmap'}</button>${btn('Cancelar','list')}</div></div>
                <label>Nombre del roadmap<input type="text" name="title" maxlength="75" required value="${esc(p?.name)}" placeholder="Ej. Lanzamiento del trimestre"></label>
                <div class="rm-dates"><label>Inicio<input type="date" required name="start" value="${iso(p?.start??today)}" min="1900-01-01" max="9999-12-31"></label>
                <label>Fin<input type="date" required name="end" value="${iso(p?.end??today+89)}" min="1900-01-01" max="9999-12-31"></label></div>
                <label class="rm-check"><input type="checkbox" name="featured" ${on?'checked':''}> Activar y mostrar en la vista general</label>
                <p>${current&&!on?'Si lo activas, se desactivará «'+esc(current.name)+'».':'Puedes cambiar el estado más adelante.'}</p>
                <p class="rm-error" role="alert"></p>
            </form>`,'edit');
            const form=panel.querySelector('form');
            form.elements.title.focus();
            form.onsubmit = event => {
                event.preventDefault();
                const values = new FormData(form);
                const name = values.get('title').trim();
                const start = form.elements.start.valueAsNumber / day;
                const end = form.elements.end.valueAsNumber / day;
                const featured = values.has('featured');
                const error = msg => panel.querySelector('.rm-error').textContent = msg;
                if (!name) return error('Escribe el nombre del roadmap.');
                if (data.plans.some(other=>other!==p && other.name.toLowerCase()===name.toLowerCase()))return error('Ya existe un roadmap con ese nombre en este negocio.');
                if (end<start) return error('La fecha final debe ser igual o posterior al inicio.');
                if (p?.items.some(i=>i.start<start||i.end>end)) return error('Incluye las fechas de todas las actividades e hitos.');
                const apply = () => {
                    const target = p || {id:Math.max(0,...data.plans.map(x=>x.id))+1,items:[],tasks:[]};
                    Object.assign(target,{name,start,end});
                    if (!p) data.plans.push(target);
                    if (featured) data.featured = target.id;
                    else if (on) data.featured = null;
                    selectedId = target.id;
                    save();
                    list();
                };
                if (featured && current && !on) {
                    confirmChange('Cambiar roadmap activo',swap(name,current.name),'Activar',apply);
                } else apply();
            };
        }

        function swap(name, previous) {
            return '«'+name+'» se mostrará en la ficha. «'+previous+'» quedará inactivo y conservará sus actividades.';
        }

        function confirmChange(title, message, label, yes, danger=false) {
            const question = document.createElement('dialog');
            question.className='rm-main';
            question.setAttribute('closedby','any');
            question.setAttribute('aria-label',title);
            question.innerHTML = `<h3>${esc(title)}</h3><p>${esc(message)}</p><div class="rm-row">
                ${btn(label,'yes','',danger?'danger':'main')}${btn('Cancelar','no')}</div>`;
            panel.append(question);
            question.onclose=()=>question.remove();
            question.querySelector('[data-rm=yes]').onclick=()=>{
                question.close();
                yes();
            };
            const cancel=question.querySelector('[data-rm=no]');
            cancel.autofocus=true;
            cancel.onclick=()=>question.close();
            question.showModal();
        }

        function removePlan(p) {
            data.plans=data.plans.filter(other=>other!==p);
            if(data.featured===p.id)data.featured=null;
            save();
            list();
        }

        function confirmRemovePlan(p) {
            const s=stats(p);
            const message='Se eliminará «'+p.name+'» de esta pestaña. Incluye actividades ('+s.activities+
                '), hitos ('+s.milestones+') y todas las tareas simuladas ('+p.tasks.length+'), incluso las que no tienen actividad.'+
                (p.id===data.featured?' La ficha quedará sin roadmap activo.':'')+' Esta acción no se puede deshacer.';
            confirmChange('Eliminar roadmap',message,'Eliminar roadmap',()=>removePlan(p),true);
        }

        function gantt(p, selectedItem) {
            selectedId = p.id;
            const url = new URL(location.href);
            url.searchParams.set('roadmap', p.id);
            url.searchParams.delete('item');
            history.replaceState({},'',url);
            // Keep the page and sidebar mounted; only replace the selected plan content.
            page(`<div class="rm-selected-actions"><span class="rm-badge">${p.id===data.featured?'Roadmap activo':'Roadmap inactivo'}</span>
                <div class="rm-row">${btn('Editar roadmap','edit',p.id)}${btn('JSON e IA','json',p.id)}${btn(p.id===data.featured?'Desactivar':'Activar','toggle',p.id)}</div></div><div class="rm-canvas"></div>`,'planner');
            panel.querySelectorAll('.rm-plan-choice').forEach(button=>button.setAttribute('aria-current',String(Number(button.dataset.id)===selectedId)));
            const host = content.querySelector('.rm-canvas');
            let previous = JSON.stringify(p);
            window.JauRoadmapPlanner(host,{
                plan:p,
                project:b.name,
                itemId:selectedItem,
                requestDelete:()=>confirmRemovePlan(p),
                changed() {
                    const next = JSON.stringify(p);
                    if (next===previous) return;
                    previous=next;
                    save();
                },
            });
        }

        panel.addEventListener('click', event => {
            const target=event.target.closest('[data-rm]');
            if (!target) return;
            const p=find(target.dataset.id);
            const on=p && p.id===data.featured;
            switch(target.dataset.rm) {
                case 'exit': window.JauBusiness.open(b.id); break;
                case 'list': list(); break;
                case 'new': editor(); break;
                case 'json': jsonPanel(p); break;
                case 'edit': editor(p); break;
                case 'gantt': if(p)gantt(p); break;
                case 'toggle': {
                    const current=find(data.featured);
                    const set=()=>{ data.featured=on?null:p.id; save(); list(); };
                    if(!on && current) confirmChange('Cambiar roadmap activo',swap(p.name,current.name),'Activar',set);
                    else set();
                    break;
                }
                case 'delete':
                    confirmRemovePlan(p);
                    break;
            }
        });

        renderSidebar();
        if (find(directId)) gantt(find(directId),itemId);
        else list();
    }

    document.addEventListener('click', event => {
        const target = event.target.closest('[data-roadmaps]');
        if (!target || event.button!==0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const b = window.JauBusiness.getState().businesses.find(p => p.id === Number(target.dataset.roadmaps));
        if (b) { event.preventDefault(); window.JauBusiness.openRoadmaps(b.id,target.dataset.gantt,target.dataset.item); }
    });
    window.JauRoadmaps = {access,overview,mount,
        render(businessId) {
            const b = window.JauBusiness.getState().businesses.find(p=>p.id===Number(businessId));
            if(!b)return '<section class="card empty"><h1>Negocio no encontrado</h1></section>';
            return '<div data-roadmaps-page></div>';
        },
        start(businessId) {
            const b = window.JauBusiness.getState().businesses.find(p=>p.id===Number(businessId));
            const host = document.querySelector('[data-roadmaps-page]');
            if(b&&host) {
                const query = new URLSearchParams(location.search);
                mount(host,b,query.get('roadmap'),query.get('item'));
            }
        }
    };
})();
