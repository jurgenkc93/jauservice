'use strict';
const $ = s => document.querySelector(s);
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const money = n => new Intl.NumberFormat('es-MX',{style:'currency',currency:'MXN',maximumFractionDigits:0}).format(n);
const seed = {
 people:[
 {id:1,name:'Antonio García',relation:'Abuelo',birth:'1940-04-12',death:'2019-08-21',place:'Guadalajara, Jalisco',occupation:'Carpintero',notes:'Nos enseñó el valor de trabajar con las manos y de reunirnos siempre en familia.',parent:0},
 {id:2,name:'Elena Martínez',relation:'Abuela',birth:'1943-09-18',death:'',place:'Guadalajara, Jalisco',occupation:'Comerciante',notes:'La memoria de nuestra familia. Le encanta compartir sus recetas y las historias de su infancia.',parent:0},
 {id:3,name:'Roberto García',relation:'Padre',birth:'1967-02-10',death:'',place:'Zapopan, Jalisco',occupation:'Ingeniero',notes:'Siempre tiene un consejo y una solución para todo.',parent:1},
 {id:4,name:'Laura Hernández',relation:'Madre',birth:'1970-06-23',death:'',place:'Tepatitlán, Jalisco',occupation:'Docente',notes:'Apasionada por enseñar y cuidar su jardín.',parent:1},
 {id:5,name:'Jorge García',relation:'Yo',birth:'1994-11-05',death:'',place:'Guadalajara, Jalisco',occupation:'Emprendedor',notes:'Construyendo proyectos y guardando nuestra historia.',parent:3},
 {id:6,name:'Sofía García',relation:'Hermana',birth:'1998-03-14',death:'',place:'Guadalajara, Jalisco',occupation:'Diseñadora',notes:'La creatividad de la familia.',parent:3},
 {id:7,name:'Mateo García',relation:'Hijo',birth:'2025-10-08',death:'',place:'Zapopan, Jalisco',occupation:'',notes:'El integrante más pequeño de la familia.',parent:5}],
 businesses:[{id:1,name:'Café de la Esquina',type:'Negocio',description:'Cafetería y pequeños momentos para compartir.',icon:'☕'},{id:2,name:'Servicios de tecnología',type:'Trabajo independiente',description:'Desarrollo web, soporte y soluciones digitales.',icon:'⌘'},{id:3,name:'Taller de carpintería',type:'Negocio',description:'Muebles a medida y proyectos en madera.',icon:'▧'}],
 movements:[{id:1,date:'2026-12-03',concept:'Ventas del día',business:1,type:'income',amount:3250,category:'Ventas',method:'Efectivo',notes:''},{id:2,date:'2026-12-03',concept:'Compra de insumos',business:1,type:'expense',amount:850,category:'Materiales',method:'Transferencia',notes:'Café y leche'},{id:3,date:'2026-12-02',concept:'Diseño de sitio web',business:2,type:'income',amount:8500,category:'Servicios',method:'Transferencia',notes:''},{id:4,date:'2026-12-02',concept:'Entrega de mesa de comedor',business:3,type:'income',amount:7200,category:'Ventas',method:'Transferencia',notes:''},{id:5,date:'2026-12-01',concept:'Madera y herramientas',business:3,type:'expense',amount:2800,category:'Materiales',method:'Tarjeta',notes:''},{id:6,date:'2026-12-01',concept:'Ventas de cafetería',business:1,type:'income',amount:5400,category:'Ventas',method:'Efectivo',notes:''},{id:7,date:'2026-12-01',concept:'Licencias de software',business:2,type:'expense',amount:650,category:'Servicios',method:'Tarjeta',notes:''}]
};
// Keep the existing browser demo while upgrading family relationships.
const familyDefaults = [
    {sex:'Masculino',mother:0,father:0,spouses:[2]}, {sex:'Femenino',mother:0,father:0,spouses:[1]},
    {sex:'Masculino',mother:2,father:1,spouses:[4]}, {sex:'Femenino',mother:0,father:0,spouses:[3]},
    {sex:'Masculino',mother:4,father:3}, {sex:'Femenino',mother:4,father:3},
    {sex:'Masculino',mother:0,father:5}
];
if(window.JauFamilyDemo)seed.people=structuredClone(window.JauFamilyDemo.people);
else seed.people.forEach((p,i)=>{Object.assign(p,familyDefaults[i]);delete p.parent});
function upgradeFamily(people) {
    return people.map(p=>{
        const example=seed.people.find(s=>s.id===p.id&&s.name===p.name);
        const upgraded={...p,spouses:p.spouses??example?.spouses??[],sex:p.sex??example?.sex??'Sin especificar',mother:Number(p.mother??example?.mother??0),father:Number(p.father??example?.father??0)};
        if (p.parent&&!example&&!p.mother&&!p.father) upgraded.legacyParent=Number(p.parent);
        delete upgraded.parent;
        return upgraded;
    });
}
let state;try{state=JSON.parse(localStorage.getItem('raices-demo-v1')) || structuredClone(seed)}catch{state=structuredClone(seed)}
state.people=upgradeFamily(state.people);
if(window.JauFamilyDemo&&state.demoFamilyVersion!==window.JauFamilyDemo.version){
    // Upgrade only known fictitious people; retain every custom record and its files.
    for(const example of window.JauFamilyDemo.people){
        const existing=state.people.find(p=>p.id===example.id);
        if(!existing)state.people.push(structuredClone(example));
        else if(existing.name===example.name){
            existing.mother=example.mother;existing.father=example.father;
            existing.spouses=[...new Set([...(existing.spouses||[]),...example.spouses])];
            existing.partnerLabels={...example.partnerLabels,...existing.partnerLabels};
            if(existing.id===7)existing.birth=example.birth;
        }
    }
    state.demoFamilyVersion=window.JauFamilyDemo.version;
    try{localStorage.setItem('raices-demo-v1',JSON.stringify(state))}catch{}
}
function generationDepth(person, seen=new Set()) {
    if(seen.has(person.id)) return 0;
    const branch=new Set(seen);branch.add(person.id);
    const parents=[person.mother,person.father,person.legacyParent].filter(Boolean).map(id=>state.people.find(p=>p.id===id)).filter(Boolean);
    return parents.length?1+Math.max(...parents.map(p=>generationDepth(p,branch))):0;
}
let view='inicio', familyMode='tree', search='', status='', businessFilter='',typeFilter='',monthFilter='2026-12';
const paths = Object.fromEntries([...document.querySelectorAll('nav a')].map(a=>[a.dataset.page,a.getAttribute('href')]));
paths.login=$('.login-link').getAttribute('href');
const totals = (items=state.movements) => {const income=items.filter(m=>m.type==='income').reduce((s,m)=>s+m.amount,0),expense=items.filter(m=>m.type==='expense').reduce((s,m)=>s+m.amount,0);return {income,expense,balance:income-expense}};
const currentMovements=()=>state.movements.filter(m=>!monthFilter || m.date.startsWith(monthFilter));
const businessName=id=>state.businesses.find(b=>b.id===Number(id))?.name || 'Sin negocio';
const initials=name=>name.split(' ').slice(0,2).map(n=>n[0]).join('');
const date=d=>d?new Date(d+'T12:00:00').toLocaleDateString('es-MX',{day:'numeric',month:'short',year:'numeric'}):'—';
const avatar=(p,i=0)=>`<span class="avatar ${({'Masculino':'sex-male','Femenino':'sex-female','Intersexual':'sex-intersex'})[p.sex]||'sex-unknown'}" title="${esc(p.sex||'Sexo sin registrar')}" aria-label="${esc(p.sex||'Sexo sin registrar')}">${esc(initials(p.name))}</span>`;
const badge=p=>p.death?'<span class="mourning-tag" role="img" aria-label="Fallecido/a" title="Fallecido/a"></span>':'';
const link=(page,text)=>`<a class="text-link" href="${paths[page]}" data-go="${page}">${text} ↗</a>`;
const heading=(tag,title,sub,action='')=>`<section class="page-heading"><div><span class="eyebrow">${tag}</span><h1>${title}</h1><p>${sub}</p></div>${action}</section>`;
const stat=(label,value,sub,icon)=>`<div class="stat"><div class="stat-top">${label}<span class="stat-icon">${icon}</span></div><div class="stat-value">${value}</div><div class="stat-sub">${sub}</div></div>`;
function financialStats(){const t=totals(currentMovements());return `<div class="stats">${stat('Ingresos del período',money(t.income),'Entradas de todos tus proyectos','↙')}${stat('Gastos del período',money(t.expense),'Salidas registradas','↗')}${stat('Balance del período',money(t.balance),'Ingresos menos gastos','◫')}${stat('Proyectos activos',state.businesses.length,'Negocios y trabajos propios','▦')}</div>`}
function table(items){return `<div class="table-wrap"><table><thead><tr><th>CONCEPTO / FECHA</th><th>NEGOCIO O TRABAJO</th><th>TIPO</th><th>MONTO</th><th>MÉTODO</th></tr></thead><tbody>${items.length?items.map(m=>`<tr><td><strong>${esc(m.concept)}</strong><small>${date(m.date)} · ${esc(m.category)}</small></td><td>${esc(businessName(m.business))}</td><td><span class="badge ${m.type==='expense'?'orange':''}">${m.type==='income'?'↙ Ingreso':'↗ Gasto'}</span></td><td class="${m.type==='income'?'positive':'negative'}">${m.type==='income'?'+':'−'} ${money(m.amount)}</td><td>${esc(m.method)}</td></tr>`).join(''):'<tr><td colspan="5" class="empty">No hay movimientos con estos filtros.</td></tr>'}</tbody></table></div>`}
function dashboard(){const t=totals(state.movements.filter(m=>m.date.startsWith('2026-12')));return heading('FAMILIA, HISTORIA Y NUEVOS PROYECTOS','Todo lo importante, en un lugar.','Un vistazo a tu familia y a lo que estás construyendo.',`<div class="date-pill">▦ &nbsp; Diciembre de 2026 · datos de ejemplo</div>`)+`<section class="hero"><div class="hero-copy"><span class="eyebrow">TUS RAÍCES, TU HISTORIA</span><h2>Las mejores historias empiezan en familia.</h2><p>Conserva los recuerdos, conecta generaciones y dale un lugar a cada persona que forma parte de tu vida.</p><a class="hero-link" href="${paths.familia}" data-go="familia">Explorar mi árbol familiar &nbsp; →</a></div><div class="plant" aria-hidden="true">❧</div></section><div class="stats">${stat('Miembros de la familia',state.people.length,`<b>${state.people.filter(p=>!p.death).length} con vida</b> · ${state.people.filter(p=>p.death).length} en memoria`,'♧')}${stat('Negocios y trabajos',state.businesses.length,'Proyectos que siguen creciendo','▦')}${stat('Ingresos de diciembre',money(t.income),'Suma de entradas registradas','↙')}${stat('Balance de diciembre',money(t.balance),`Gastos: ${money(t.expense)}`,'◫')}</div><div class="dashboard-grid"><section class="card"><div class="card-head"><div><h2>Personas que son hogar</h2><p>Cada generación tiene algo que contar.</p></div>${link('familia','Ver familia')}</div><div class="family-preview">${state.people.slice(0,3).map((p,i)=>`<button class="person-row" data-person="${p.id}">${avatar(p,i)}<span class="person-copy"><strong>${esc(p.name)}</strong><small>${esc(p.relation)} · ${p.birth.slice(0,4)}${p.death?' – '+p.death.slice(0,4):''}</small></span></button>`).join('')}</div><div class="event-box"><span class="event-icon">♧</span><div><strong>Una historia que sigue creciendo</strong><p>Explora ${state.people.length} perfiles y sus recuerdos familiares.</p></div></div></section><section class="card"><div class="card-head"><div><h2>Lo que estás construyendo</h2><p>Tus negocios y trabajos, a simple vista.</p></div>${link('negocios','Ver todos')}</div><div class="business-list">${state.businesses.slice(0,3).map(b=>{const t=totals(currentMovements().filter(m=>m.business===b.id));return `<div class="business-row"><span class="business-icon">${b.icon}</span><span class="person-copy"><strong>${esc(b.name)}</strong><small>${esc(b.type)}</small></span><div class="business-amount"><strong>${money(t.balance)}</strong><small>balance de diciembre</small></div></div>`}).join('')}</div><div class="card-bottom"><span>Todo suma a tus próximos pasos.</span><strong>${state.businesses.length} proyectos activos</strong></div></section></div><section class="card movements-card"><div class="card-head"><div><h2>Últimos movimientos</h2><p>Un poco más de claridad en tus números.</p></div>${link('movimientos','Ver movimientos')}</div>${table([...state.movements].sort((a,b)=>b.date.localeCompare(a.date)||b.id-a.id).slice(0,4))}</section>`}
function personCard(p,i){const isSelf=String(p.relation||'').trim().toLocaleLowerCase('es')==='yo';return `<button class="tree-person${isSelf?' tree-person-self':''}" data-person="${p.id}"${isSelf?' aria-label="'+esc(p.name)+', yo, punto de partida del árbol familiar"':''}>${badge(p)}${isSelf?'<span class="self-marker">◎ Punto de partida</span>':''}${avatar(p,i)}<strong>${esc(p.name)}</strong><small>${esc(p.relation)} · ${p.birth.slice(0,4)}${p.death?' – '+p.death.slice(0,4):''}</small>${badge(p)}</button>`}
function family(){return heading('NUESTRA HISTORIA','Mi familia','Personas, recuerdos y vínculos que nos conectan.',`<button class="btn button" data-action="person">＋ Agregar familiar</button>`)+`<div class="toolbar"><div class="tabs"><button data-mode="tree" class="${familyMode==='tree'?'selected':''}">♧ Árbol familiar</button><button data-mode="list" class="${familyMode==='list'?'selected':''}">▦ Personas</button></div><input class="form-control" id="family-search" ${familyMode==='tree'?'hidden':''} aria-label="Buscar familiar" placeholder="Buscar por nombre o parentesco…" value="${esc(search)}"><select class="form-select" id="family-status" ${familyMode==='tree'?'hidden':''} aria-label="Estado de familiares"><option value="">Todos los estados</option value="alive" ${status==='alive'?'selected':''}>Con vida</option><option value="dead" ${status==='dead'?'selected':''}>En memoria</option></select></div><div id="family-results">${familyResults()}</div>`}
function familyResults(){
    const people=state.people.filter(p=>(p.name+' '+p.relation).toLocaleLowerCase('es').includes(search.toLocaleLowerCase('es'))&&(!status||(status==='dead'?p.death:!p.death)));
    if(!people.length)return '<div class="card empty">No se encontraron familiares.</div>';
    if(familyMode==='list'||search||status)return `<div class="people-grid">${people.map(personCard).join('')}</div>`;
    const max=Math.max(...people.map(p=>generationDepth(p)));
    return `<section class="card"><div class="card-head"><div><h2>Mi árbol familiar</h2><p>${people.length} personas · ${max+1} generaciones · Explora las conexiones con family-chart.</p></div><span class="badge">Árbol interactivo</span></div><div id="family-chart-host"><div class="empty">Cargando el árbol interactivo…</div></div></section>`;
}
function refreshFamilyChart(){window.FamilyTreeChart?.mount()}
window.addEventListener('family-chart-ready',()=>{if(view==='familia')refreshFamilyChart()});

function businesses(){return heading('MIS FINANZAS','Negocios y trabajos','Un espacio para cada proyecto y una visión de todos tus números.',`<button class="btn button" data-action="business">＋ Nuevo proyecto</button>`)+`<div class="notice">◈ &nbsp; Área prevista para el administrador. En esta maqueta el acceso es público y los importes son de ejemplo.</div>`+financialStats()+`<div class="business-grid">${state.businesses.map(b=>{const t=totals(currentMovements().filter(m=>m.business===b.id));return `<article class="card business-card"><div class="business-icon">${b.icon}</div><span class="badge">${esc(b.type)}</span><h2 style="margin-top:14px">${esc(b.name)}</h2><p>${esc(b.description)}</p><div class="business-values"><div>Ingresos<strong>${money(t.income)}</strong></div><div>Gastos<strong>${money(t.expense)}</strong></div></div><div class="card-bottom" style="margin-top:18px;padding:14px 0">Balance <strong>${money(t.balance)}</strong></div><button class="btn button secondary" data-business="${b.id}">Ver movimientos →</button></article>`}).join('')}</div>`}
function movements(){return heading('MIS FINANZAS','Movimientos','Registra lo que entra, entiende lo que sale.',`<button class="btn button" data-action="movement">＋ Registrar movimiento</button>`)+financialStats()+`<div class="toolbar"><input class="form-control" id="movement-search" aria-label="Buscar movimiento" placeholder="Buscar concepto…" value="${esc(search)}"><select class="form-select" id="business-filter" aria-label="Filtrar por proyecto"><option value="">Todos los proyectos</option>${state.businesses.map(b=>`<option value="${b.id}" ${String(b.id)===businessFilter?'selected':''}>${esc(b.name)}</option>`).join('')}</select><select class="form-select" id="type-filter" aria-label="Filtrar por tipo"><option value="">Ingresos y gastos</option><option value="income" ${typeFilter==='income'?'selected':''}>Ingresos</option><option value="expense" ${typeFilter==='expense'?'selected':''}>Gastos</option></select><input class="form-control" id="month-filter" aria-label="Período" type="month" value="${monthFilter}" style="flex:0;min-width:150px"></div><section class="card"><div class="card-head"><div><h2>Historial de movimientos</h2><p>Importes en pesos mexicanos (MXN).</p></div><button class="btn button secondary" data-action="export">↓ Exportar CSV</button></div><div id="movement-results">${movementResults()}</div></section>`}
function filteredMovements(){return currentMovements().filter(m=>(!businessFilter||m.business===Number(businessFilter))&&(!typeFilter||m.type===typeFilter)&&m.concept.toLocaleLowerCase('es').includes(search.toLocaleLowerCase('es'))).sort((a,b)=>b.date.localeCompare(a.date)||b.id-a.id)}
function movementResults(){const items=filteredMovements(),t=totals(items);return table(items)+`<div class="card-bottom"><span>${items.length} movimientos encontrados</span><strong>Balance de esta selección: ${money(t.balance)}</strong></div>`}
function login(){return `<section class="card login-card"><span class="eyebrow">BIENVENIDO A RAÍCES</span><h1>Tu espacio, de nuevo.</h1><p>Así se verá el acceso del administrador. La autenticación se implementará en la siguiente etapa.</p><form id="login-form"><label class="field">Correo electrónico<input class="form-control" name="email" type="email" autocomplete="username" placeholder="tu@correo.com" required></label><label class="field">Contraseña<input class="form-control" name="password" type="password" autocomplete="current-password" placeholder="Tu contraseña" required minlength="8"></label><button class="btn button">Vista previa del acceso →</button></form><p class="form-note">Esta pantalla no valida credenciales ni crea una sesión. No ingreses contraseñas reales.</p><a class="text-link" href="${paths.inicio}" data-go="inicio">← Volver al espacio público</a></section>`}
let detailPersonId=0;
const personUrl=id=>`${paths.familia}/${Number(id)}`;
function personDetailLink(id,label='Ver detalle de la persona') { return `<a class="btn button secondary ui-15" data-detail="${id}" href="${personUrl(id)}">${esc(label)} ↗</a>`; }
function render(){const titles={inicio:'Vista general',familia:'Mi familia',negocios:'Negocios y trabajos',movimientos:'Movimientos',login:'Acceso',persona:'Detalle de la persona'};$('#breadcrumb').textContent=titles[view];document.querySelectorAll('nav a').forEach(a=>a.classList.toggle('active',a.dataset.page===(view==='persona'?'familia':view)));if(view==='persona'){window.FamilyTreeChart?.destroy();if(window.PersonDetails)window.PersonDetails.render(detailPersonId);else $('#app').innerHTML='<div class="card empty">Cargando detalle de la persona…</div>';return}window.PersonDetails?.leave();$('#app').innerHTML=({inicio:dashboard,familia:family,negocios:businesses,movimientos:movements,login}[view])();refreshFamilyChart()}
function navigate(page,push=true){view=page;search='';if(push)history.pushState({},'',paths[page]);render();window.scrollTo(0,0)}
function syncPath(){const pathname=location.pathname.replace(/\/$/,'');const familyPath=new URL(paths.familia,location.origin).pathname;const suffix=pathname.startsWith(familyPath+'/')?pathname.slice(familyPath.length+1):'';if(/^\d+$/.test(suffix)){detailPersonId=Number(suffix);view='persona'}else view=Object.keys(paths).find(k=>new URL(paths[k],location.origin).pathname.replace(/\/$/,'')===pathname)||'inicio';render()}
function openPerson(id){$('#modal').close();detailPersonId=Number(id);view='persona';history.pushState({},'',personUrl(id));render();window.scrollTo(0,0)}
window.addEventListener('person-details-ready',()=>{if(view==='persona')render()});
window.addEventListener('popstate',syncPath);
function modal(title,html){$('#modal-title').textContent=title;$('#modal-body').innerHTML=html;$('#modal').showModal()}
function toast(text){$('#toast').textContent=text;$('#toast').style.display='block';clearTimeout(window.toastTimer);window.toastTimer=setTimeout(()=>$('#toast').style.display='none',4000)}
function save(){try{localStorage.setItem('raices-demo-v1',JSON.stringify(state));toast('Guardado en la demostración de este navegador.')}catch{toast('Datos agregados en esta sesión. El navegador no permite guardarlos.')}$('#modal').close();render()}
function showPerson(id) {
    const p=state.people.find(p=>p.id===id);
    const name=id=>{const person=state.people.find(x=>x.id===id);return person?`<a class="text-link" data-detail="${id}" href="${personUrl(id)}">${esc(person.name)} ↗</a>`:'Sin registrar'};
    modal(p.name,`<div class="profile-head">${avatar(p)}<div><h2>${esc(p.relation)}</h2><p>${badge(p)}</p></div></div><dl class="profile-details"><div><dt>Nacimiento</dt><dd>${date(p.birth)}</dd></div>${p.death?'<div><dt>Fallecimiento</dt><dd>'+date(p.death)+'</dd></div>':''}<div><dt>Sexo</dt><dd>${esc(p.sex)}</dd></div><div><dt>Lugar de origen</dt><dd>${esc(p.place)||'Sin registrar'}</dd></div><div><dt>Madre</dt><dd>${name(p.mother)}</dd></div><div><dt>Padre</dt><dd>${name(p.father)}</dd></div><div><dt>Ocupación</dt><dd>${esc(p.occupation)||'Sin registrar'}</dd></div>${p.legacyParent?'<div><dt>Referencia anterior</dt><dd>'+name(p.legacyParent)+'</dd></div>':''}</dl><div class="profile-note"><span class="eyebrow">SU HISTORIA</span><p style="margin-top:9px">${esc(p.notes)||'Aún no hay recuerdos registrados.'}</p></div><div class="profile-note"><span class="eyebrow">CORREO ELECTRÓNICO</span><p>${esc(p.email)||'Sin registrar'}</p></div>${personDetailLink(p.id,'Ver historias, imágenes y documentos')}`);
}
const field=(label,name,type='text',extra='')=>`<label class="field">${label}<input class="form-control" name="${name}" type="${type}" ${extra}></label>`;
const formEnd='<p class="form-note">Datos de prueba guardados únicamente en este navegador.</p><button class="btn button">Guardar en la demo →</button></form>';
const normalizeName=value=>String(value).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('es').trim();
function parentMatches(query) {
    const needle=normalizeName(query);
    return state.people.filter(p=>normalizeName(p.name).includes(needle));
}
function parentPicker(key,label) {
    return `<div class="field parent-picker" data-parent-picker="${key}"><label for="${key}-search">${label} <span class="ui-67 ui-76">(opcional)</span></label><div class="position-relative"><input id="${key}-search" class="form-control ui-77" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="${key}-options" autocomplete="off" placeholder="Escribe un nombre…"><input type="hidden" name="${key}" value="0"><button class="parent-clear" type="button" aria-label="Quitar selección de ${label.toLowerCase()}" hidden>×</button></div><ul id="${key}-options" class="parent-options" role="listbox" aria-label="Opciones de ${label.toLowerCase()}" hidden></ul></div>`;
}
function initParentPickers() {
    document.querySelectorAll('[data-parent-picker]').forEach(root=>{
        const key=root.dataset.parentPicker;
        const input=root.querySelector('[role="combobox"]');
        const hidden=root.querySelector('input[type="hidden"]');
        const list=root.querySelector('[role="listbox"]');
        const clear=root.querySelector('.parent-clear');
        let matches=[],active=-1;
        function close(){list.hidden=true;input.setAttribute('aria-expanded','false');input.removeAttribute('aria-activedescendant');active=-1}
        function highlight(index){
            active=index;
            list.querySelectorAll('[role="option"]').forEach((option,i)=>{
                option.classList.toggle('is-highlighted',i===active);
                option.setAttribute('aria-selected',String(i===active));
                if(i===active){input.setAttribute('aria-activedescendant',option.id);option.scrollIntoView({block:'nearest'})}
            });
        }
        function open(query){
            matches=parentMatches(query);active=-1;
            list.innerHTML=matches.length?matches.map((p,i)=>`<li role="option" id="${key}-option-${p.id}" data-index="${i}" aria-selected="false"><span class="d-block fw-semibold ui-78">${esc(p.name)}</span><span class="d-block ui-7 ui-67 ui-68">Parentesco: ${esc(p.relation)||'Sin registrar'}</span></li>`).join(''):'<li role="presentation" class="parent-no-results">Sin coincidencias por nombre</li>';
            list.hidden=false;input.setAttribute('aria-expanded','true');input.removeAttribute('aria-activedescendant');
        }
        function select(index){
            const person=matches[index];if(!person)return;
            hidden.value=String(person.id);input.value=person.name;clear.hidden=false;close();
        }
        input.addEventListener('focus',()=>open(hidden.value!=='0'?'':input.value));
        input.addEventListener('input',()=>{hidden.value='0';clear.hidden=!input.value;open(input.value)});
        input.addEventListener('keydown',event=>{
            if(['ArrowDown','ArrowUp'].includes(event.key)){
                event.preventDefault();if(list.hidden)open(input.value);
                if(matches.length)highlight(active<0?(event.key==='ArrowDown'?0:matches.length-1):(active+(event.key==='ArrowDown'?1:-1)+matches.length)%matches.length);
            }else if(event.key==='Enter'){
                event.preventDefault();if(!list.hidden&&active>=0)select(active);
            }else if(event.key==='Escape'&&!list.hidden){event.preventDefault();event.stopPropagation();close()}
        });
        list.addEventListener('pointerdown',event=>event.preventDefault());
        list.addEventListener('click',event=>{const option=event.target.closest('[data-index]');if(option)select(Number(option.dataset.index))});
        input.addEventListener('blur',()=>{
            // An unselected typed name must never be silently stored as a parent.
            input.value=state.people.find(p=>p.id===Number(hidden.value))?.name||'';
            clear.hidden=hidden.value==='0';close();
        });
        clear.addEventListener('click',()=>{hidden.value='0';input.value='';clear.hidden=true;input.focus();open('')});
    });
}
function validateFamily(data) {
    if(data.email&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email))return 'Escribe un correo electrónico válido.';
    if(!['Femenino','Masculino','Intersexual'].includes(data.sex))return 'Selecciona el sexo del familiar.';
    const mother=Number(data.mother||0),father=Number(data.father||0);
    if(data.spouse&&data.spouse!=='0'&&!state.people.some(p=>p.id===Number(data.spouse)))return 'Selecciona un cónyuge de la lista.';
    if(Number(data.spouse)&&(Number(data.spouse)===mother||Number(data.spouse)===father))return 'El cónyuge debe ser distinto de la madre y el padre.';
    if(![mother,father].every(id=>Number.isSafeInteger(id)&&id>=0))return 'Selecciona a una persona de la lista de familiares.';
    if(mother&&mother===father)return 'Madre y padre deben ser personas diferentes.';
    for(const id of [mother,father]){
        if(!id)continue;
        const person=state.people.find(p=>p.id===id);
        if(!person)return 'Selecciona a una persona de la lista de familiares.';
        if(person.birth&&data.birth&&person.birth>=data.birth)return 'La madre y el padre deben haber nacido antes que el familiar.';
    }
    return '';
}
function personForm() {
    modal('Agregar familiar',`<form id="person-form" class="business-form"><div class="form-grid">${field('Nombre(s)','givenNames','text','required maxlength="100"')}${field('Apellido paterno (opcional)','paternalSurname','text','maxlength="80"')}${field('Apellido materno (opcional)','maternalSurname','text','maxlength="80"')}<p class="form-note full">Puedes escribir apellidos compuestos u otros apellidos en el segundo campo de apellidos (materno). No se dividirán automáticamente los nombres existentes.</p>${field('Correo electrónico (opcional)','email','email','maxlength="254" placeholder="familiar@correo.com"')}<label class="field full">Sexo<select class="form-select" name="sex" required><option value="">Seleccionar sexo</option><option>Femenino</option><option>Masculino</option><option>Intersexual</option></select></label>${field('Fecha de nacimiento','birth','date','required max="'+new Date().toISOString().slice(0,10)+'"')}${field('Fallecimiento (opcional)','death','date')}${field('Lugar de origen','place','text','maxlength="120"')}${field('Ocupación','occupation','text','maxlength="80"')}${parentPicker('mother','Madre')}${parentPicker('father','Padre')}<div class="full ui-82">${parentPicker('spouse','Cónyuge')}</div><p class="form-note full ui-82">Puedes dejar madre y padre sin registrar. Busca por nombre; el parentesco se muestra solo como referencia.</p><label class="field full">Historia y recuerdos<textarea class="form-control" name="notes" maxlength="1500" placeholder="Lo que te gustaría conservar de esta persona…"></textarea></label></div>${formEnd}`);
    initParentPickers();
}
function businessForm(){modal('Nuevo negocio o trabajo',`<form id="business-form" class="business-form">${field('Nombre del proyecto','name','text','required maxlength="80"')}<label class="field">Tipo<select class="form-select" name="type"><option>Negocio</option><option>Trabajo independiente</option><option>Proyecto personal</option></select></label><label class="field">Descripción<textarea class="form-control" name="description" required maxlength="300"></textarea></label>${formEnd}`)}
function movementForm(){modal('Registrar movimiento',`<form id="movement-form" class="business-form"><div class="form-grid"><label class="field">Tipo<select class="form-select" name="type"><option value="income">Ingreso / entrada</option><option value="expense">Gasto / salida</option></select></label>${field('Importe (MXN)','amount','number','required min="0.01" max="999999999" step="0.01"')}<label class="field full">Negocio o trabajo<select class="form-select" name="business" required>${state.businesses.map(b=>`<option value="${b.id}" ${String(b.id)===businessFilter?'selected':''}>${esc(b.name)}</option>`).join('')}</select></label>${field('Concepto','concept','text','required maxlength="100"')}${field('Fecha','date','date','required value="'+new Date().toISOString().slice(0,10)+'"')}<label class="field">Categoría<select class="form-select" name="category"><option>Ventas</option><option>Servicios</option><option>Materiales</option><option>Renta</option><option>Transporte</option><option>Otros</option></select></label><label class="field">Método de pago<select class="form-select" name="method"><option>Efectivo</option><option>Transferencia</option><option>Tarjeta</option></select></label><label class="field full">Notas<textarea class="form-control" name="notes" maxlength="500"></textarea></label></div>${formEnd}`)}
function exportCsv(){const quote=v=>'"'+String(v).replace(/^[=+@\-]/,"'").replace(/"/g,'""')+'"';const rows=[['Fecha','Concepto','Proyecto','Tipo','Importe MXN','Categoría','Método'],...filteredMovements().map(m=>[m.date,m.concept,businessName(m.business),m.type==='income'?'Ingreso':'Gasto',m.amount,m.category,m.method])];const url=URL.createObjectURL(new Blob(['\uFEFF'+rows.map(r=>r.map(quote).join(',')).join('\r\n')],{type:'text/csv;charset=utf-8'}));const a=document.createElement('a');a.href=url;a.download='raices-movimientos-demo.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000)}
document.addEventListener('click',e=>{const go=e.target.closest('[data-go]');if(go){e.preventDefault();navigate(go.dataset.go)}const person=e.target.closest('[data-person]');if(person)showPerson(Number(person.dataset.person));const action=e.target.closest('[data-action]');if(action)({person:personForm,business:businessForm,movement:movementForm,export:exportCsv}[action.dataset.action])();const mode=e.target.closest('[data-mode]');if(mode){familyMode=mode.dataset.mode;search='';status='';render()}const b=e.target.closest('[data-business]');if(b){businessFilter=b.dataset.business;navigate('movimientos')}});
document.addEventListener('input',e=>{if(e.target.id==='family-search'){search=e.target.value;$('#family-results').innerHTML=familyResults();refreshFamilyChart()}if(e.target.id==='movement-search'){search=e.target.value;$('#movement-results').innerHTML=movementResults()}});
document.addEventListener('change',e=>{if(e.target.id==='family-status'){status=e.target.value;$('#family-results').innerHTML=familyResults();refreshFamilyChart()}if(e.target.id==='business-filter'){businessFilter=e.target.value;$('#movement-results').innerHTML=movementResults()}if(e.target.id==='type-filter'){typeFilter=e.target.value;$('#movement-results').innerHTML=movementResults()}if(e.target.id==='month-filter'){monthFilter=e.target.value;render()}});
document.addEventListener('submit',e=>{if(!['login-form','person-form','business-form','movement-form'].includes(e.target.id))return;e.preventDefault();const data=Object.fromEntries(new FormData(e.target));Object.keys(data).forEach(k=>data[k]=data[k].trim());if(e.target.id==='login-form'){e.target.reset();toast('Vista previa: la autenticación aún no está implementada.');return}if(e.target.id==='person-form'){const prepared=prepareRelative(data,state.people,window.JauKinships||[]);if(prepared.error)return toast(prepared.error);Object.assign(data,prepared.person);if(data.death&&data.death<data.birth)return toast('El fallecimiento debe ser posterior al nacimiento.');const error=validateFamily(data);if(error)return toast(error);const added={...data,spouses:Number(data.spouse)?[Number(data.spouse)]:[],mother:Number(data.mother||0),father:Number(data.father||0),id:Date.now()};const linkError=linkRelative(added,state.people,window.JauKinships||[]);if(linkError)return toast(linkError);state.people.push(added)}if(e.target.id==='business-form'){if(!data.name||!data.description)return toast('Completa el nombre y descripción.');state.businesses.push({...data,id:Date.now(),icon:'▦'})}if(e.target.id==='movement-form'){if(!data.concept||!Number.isFinite(Number(data.amount))||Number(data.amount)<=0)return toast('Revisa el concepto y el importe.');state.movements.push({...data,id:Date.now(),amount:Number(data.amount),business:Number(data.business)});monthFilter=data.date.slice(0,7)}save()});
window.JauFamily = {
    getPerson:id=>state.people.find(p=>p.id===Number(id)),
    familyUrl:paths.familia, personUrl, openPerson, modal, toast, showPerson,
    getPeople:()=>state.people,
    isDetail:id=>view==='persona'&&detailPersonId===Number(id),
    saveEmail(id,email){
        if(email&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))throw new Error('Escribe un correo electrónico válido.');
        const person=state.people.find(p=>p.id===Number(id));
        if(!person)throw new Error('No se encontró a la persona.');
        const previous=person.email;person.email=email;
        try{localStorage.setItem('raices-demo-v1',JSON.stringify(state))}catch{person.email=previous;throw new Error('No se pudo guardar el correo. Revisa el almacenamiento del navegador.');}
    }
};
syncPath();

