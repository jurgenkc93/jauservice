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
        return `<button type="button" class="btn button secondary" data-roadmaps="${b.id}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18M7 6h9m-5 5h10M7 16h6"/></svg> Roadmaps</button>`;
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

    function open(b, directId, itemId) {
        const store = state(b);
        const {data} = store;
        const find = id => data.plans.find(p => p.id === Number(id));
        const panel = document.createElement('dialog');
        panel.id = 'roadmaps-window';
        panel.setAttribute('aria-label','Roadmaps de '+b.name);
        document.body.append(panel);
        panel.addEventListener('close', () => panel.remove(), {once:true});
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
            const note = panel.querySelector('.rm-note');
            if (note) note.textContent = warning();
        }

        function page(content, mode='list') {
            panel.className = 'rm-'+mode;
            panel.innerHTML = `<div class="rm-head">
                <div class="rm-row">${mode==='list' ? '' : btn('← Roadmaps','list')}
                <div class="rm-project"><span>${esc(b.name)}</span><h2>${mode==='planner'?'Planeación':'Roadmaps'}</h2></div></div>
                ${btn('Volver al negocio','exit')}
            </div>${content}<div class="rm-note" role="status">${warning()}</div>`;
            panel.scrollTop = 0;
            panel.querySelector('button').focus({preventScroll:true});
        }

        function list() {
            const plans = data.plans.slice().sort((x,y) => Number(y.id===data.featured)-Number(x.id===data.featured));
            const cards = plans.map(p => {
                const on = p.id === data.featured;
                const s = stats(p);
                return `<article class="rm-plan ${on?'is-active':''}">
                    <div class="rm-split"><h3>${esc(p.name)}</h3><span class="rm-badge">${on?'Activo':'Inactivo'}</span></div>
                    <p>${date(p.start)} – ${date(p.end)}</p>
                    <div class="rm-split"><span>${s.activities} ${s.activities===1?'actividad':'actividades'} · Hitos ${s.finished}/${s.milestones} · ${s.tasks} ${s.tasks===1?'tarea':'tareas'}</span>
                    <b>${s.progress}%</b></div><progress max="100" value="${s.progress}" aria-label="Avance"></progress>
                    <div class="rm-row">${btn('Abrir Gantt','gantt',p.id,'main')}${btn('Editar','edit',p.id)}
                    ${btn(on?'Desactivar':'Activar','toggle',p.id)}${btn('Eliminar','delete',p.id,'danger')}</div>
                </article>`;
            }).join('');
            page(`<div class="rm-main"><div class="rm-split"><div><h3>Planes del negocio</h3>
                <p>Solo el roadmap activo aparece en la vista general.</p></div>${btn('＋ Nuevo roadmap','new','','main')}</div>
                ${cards || '<div class="rm-empty"><h3>Aún no hay roadmaps</h3><p>Crea un plan para organizar actividades, fechas e hitos.</p></div>'}</div>`);
        }

        function editor(p) {
            const now = new Date();
            const today = Date.UTC(now.getFullYear(),now.getMonth(),now.getDate()) / day;
            const current = find(data.featured);
            const on = !!p && p===current;
            page(`<form class="rm-main">
                <h3>${p?'Editar':'Nuevo'} roadmap</h3>
                <label>Nombre del roadmap<input type="text" name="title" maxlength="75" required value="${esc(p?.name)}" placeholder="Ej. Lanzamiento del trimestre"></label>
                <div class="rm-dates"><label>Inicio<input type="date" required name="start" value="${iso(p?.start??today)}" min="1900-01-01" max="9999-12-31"></label>
                <label>Fin<input type="date" required name="end" value="${iso(p?.end??today+89)}" min="1900-01-01" max="9999-12-31"></label></div>
                <label class="rm-check"><input type="checkbox" name="featured" ${on?'checked':''}> Activar y mostrar en la vista general</label>
                <p>${current&&!on?'Si lo activas, se desactivará «'+esc(current.name)+'».':'Puedes cambiar el estado más adelante.'}</p>
                <p class="rm-error" role="alert"></p>
                <div class="rm-row"><button class="rm-btn main" type="submit">${p?'Guardar cambios':'Crear roadmap'}</button>${btn('Cancelar','list')}</div>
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
                if (end<start) return error('La fecha final debe ser igual o posterior al inicio.');
                if (p?.items.some(i=>i.start<start||i.end>end)) return error('Incluye las fechas de todas las actividades e hitos.');
                const apply = () => {
                    const target = p || {id:Math.max(0,...data.plans.map(x=>x.id))+1,items:[],tasks:[]};
                    Object.assign(target,{name,start,end});
                    if (!p) data.plans.push(target);
                    if (featured) data.featured = target.id;
                    else if (on) data.featured = null;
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
            const form = panel.querySelector('form');
            const question = document.createElement('div');
            question.className='rm-main';
            question.innerHTML = `<h3>${esc(title)}</h3><p>${esc(message)}</p><div class="rm-row">
                ${btn(label,'yes','',danger?'danger':'main')}${btn('Cancelar','no')}</div>`;
            panel.querySelector('.rm-main').hidden=true;
            panel.querySelector('.rm-note').before(question);
            question.querySelector('[data-rm=yes]').onclick=yes;
            const cancel=question.querySelector('[data-rm=no]');
            cancel.onclick=()=>{
                question.remove();
                panel.querySelector('.rm-main').hidden=false;
                if (form) form.elements.title.focus();
            };
            cancel.focus();
        }

        function gantt(p) {
            page('<div class="rm-canvas"></div>','planner');
            const host = panel.querySelector('.rm-canvas');
            let previous = JSON.stringify(p);
            window.JauRoadmapPlanner(host,{
                plan:p,
                project:b.name,
                itemId,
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
                case 'exit': panel.close(); break;
                case 'list': list(); break;
                case 'new': editor(); break;
                case 'edit': editor(p); break;
                case 'gantt': gantt(p); break;
                case 'toggle': {
                    const current=find(data.featured);
                    const set=()=>{ data.featured=on?null:p.id; save(); list(); };
                    if(!on && current) confirmChange('Cambiar roadmap activo',swap(p.name,current.name),'Activar',set);
                    else set();
                    break;
                }
                case 'delete':
                    confirmChange('Eliminar roadmap','Se quitará «'+p.name+'» con sus actividades y tareas simuladas de esta pestaña.'+
                        (on?' La ficha quedará sin roadmap activo.':''),'Eliminar',()=>{
                        data.plans=data.plans.filter(other=>other!==p);
                        if(on)data.featured=null;
                        save();
                        list();
                    },true);
                    break;
            }
        });

        panel.showModal();
        if (find(directId)) gantt(find(directId));
        else list();
    }

    document.addEventListener('click', event => {
        const target = event.target.closest('[data-roadmaps]');
        if (!target || document.getElementById('roadmaps-window')) return;
        const b = window.JauBusiness.getState().businesses.find(p => p.id === Number(target.dataset.roadmaps));
        if (b) open(b,target.dataset.gantt,target.dataset.item);
    });
    window.JauRoadmaps = {access,overview};
})();
