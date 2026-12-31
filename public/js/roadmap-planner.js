// Shared by the standalone design and the per-business preview. Keep styles inside the shadow root.
(() => {
'use strict';
const source = document.currentScript;
const style = new URL('../css/roadmap-planner.css?v=dismiss-1', source.src);
const logo = new URL('../img/jauservice-logo.png', source.src);
window.JauRoadmapPlanner = function mount(host, integration = null) {
const root = host.attachShadow({mode:'open'});
const sheet = document.createElement('link');
sheet.rel = 'stylesheet';
sheet.href = style.href;
host.hidden = true;
sheet.onload = sheet.onerror = () => { host.hidden = false; };
root.innerHTML = `
<header class="top"><nav><img  alt="JauService" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><b hidden style="color:#125793">JauService</b><i class="sep"></i><span class="dim wide">Mi espacio</span><span class="wide dim">/</span><b>Planeación</b></nav><div class="row"><span class="demo">Prototipo local</span><button class="plain dim" data-act="reset" title="Restablecer ejemplo"><i data-icon="reset"></i><span class="wide">Restablecer</span></button><button class="square plain" data-act="help" aria-label="Ayuda"><i data-icon="help"></i></button></div></header>
<main class="wrapbox">
<section class="head"><div class="stretch"><div class="row"><h1 class="clip" id="title"></h1><button class="square plain dim" data-act="plan" aria-label="Configurar roadmap o crear otro" title="Configurar roadmap o crear otro"><i data-icon="down"></i></button></div><div class="stats" id="stats"></div></div>
<div class="actions row"><button data-act="milestone"><i data-icon="diamond"></i>Nuevo hito</button><button class="primary" data-act="activity"><i data-icon="plus"></i>Nueva actividad</button></div></section>
<div class="split manage"><button class="plain" data-act="allTasks"><i data-icon="task"></i>Tareas del plan <span id="task-count"></span></button>
<button class="plain danger" data-act="deletePlan"><i data-icon="trash"></i>Eliminar roadmap</button></div>
<div class="board">
<div class="toolbar">
<div class="segment" id="views"><button data-act="gantt"><i data-icon="gantt"></i>Gantt</button><button data-act="list"><i data-icon="list"></i>Lista</button></div><i class="sep"></i>
<label class="drop"><i data-icon="layers"></i><select id="group" aria-label="Agrupar por"><option value="pillar">Por pilar</option><option value="area">Por área</option><option value="owner">Por responsable</option></select><i data-icon="down"></i></label>
<button data-act="filters"><i data-icon="filter"></i><span class="filter-label">Filtros</span></button>
<div class="row range"><button data-act="today">Hoy</button><button class="square plain" data-act="prev" aria-label="Periodo anterior"><i data-icon="prev"></i></button><strong id="period"></strong><button class="square plain" data-act="next" aria-label="Periodo siguiente"><i data-icon="next"></i></button>
<label class="drop"><select aria-label="Escala de tiempo" id="zoom"><option value="2">2 semanas</option><option value="4">4 semanas</option><option value="8" selected>8 semanas</option><option value="13">Trimestre</option></select><i data-icon="down"></i></label></div>
</div>
<div class="tags" id="tags"></div><div id="scroll" tabindex="0" aria-label="Calendario de actividades"></div>
<footer><div class="legend"><span><i class="key"></i>Avance</span><span><i class="diamond" style="--accent:#526676"></i>Hito</span><span><i style="height:15px;width:2px;background:var(--today)"></i>Hoy</span><span><i data-icon="task"></i>Tareas</span></div><span>Arrastra una barra para moverla o ajusta sus extremos para cambiar las fechas.</span></footer>
</div>
<p class="tip">Datos de ejemplo · Los cambios se conservan solo mientras esta página esté abierta. No se crean tareas reales.</p>
</main>
<section id="empty-plan" class="empty" hidden><h2>Sin roadmaps</h2><br><button class="primary" data-act="newPlan">Crear roadmap</button></section>
<dialog id="modal" closedby="any" aria-labelledby="modalTitle"></dialog><div id="toast" role="status"></div>

`;
root.prepend(sheet);
if (integration) {
    host.dataset.integrated = '';
    root.querySelector('.top').remove();
    root.querySelector('[data-act="plan"]').remove();
    root.querySelector('.tip').textContent = 'Diseño local · Las tareas de prueba solo existen en este roadmap.';
} else root.querySelector('.top img').src = logo.href;
const paths={
 trash:'M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7',
 reset:'M3 4v6h6 M3 10a9 9 0 1 1 2 8',help:'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0 M9 9a3 3 0 1 1 5 2c-1 1-2 1-2 3 M12 17h.01',
 down:'M6 9l6 6 6-6',prev:'M15 6l-6 6 6 6',next:'M9 6l6 6-6 6',close:'M6 6l12 12M18 6 6 18',plus:'M12 5v14M5 12h14',diamond:'M12 2l10 10-10 10L2 12Z',
 gantt:'M3 4v16h18M7 6h7v2H7zM11 11h8v2h-8zM7 16h5v1H7z',list:'M9 6h12M9 12h12M9 18h12M3 6h1M3 12h1M3 18h1',layers:'M2 7l10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5',
 filter:'M3 7h4m4 0h10M3 17h10m4 0h4M7 5h4v4H7zM13 15h4v4h-4z',task:'M20 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10M7 11l4 4 10-11',check:'M5 12l5 5L20 7',
 calendar:'M4 5h16v16H4zM8 3v4m8-4v4M4 10h16',art:'M12 2c0 6-4 10-10 10 6 0 10 4 10 10 0-6 4-10 10-10-6 0-10-4-10-10zM19 2v5m-2.5-2.5h5',flow:'M3 3h6v6H3zM15 15h6v6h-6zM9 6h6a3 3 0 0 1 3 3v6M3 18h7m-3-3 3 3-3 3',chart:'M3 3v18h18M7 15l5-5 3 2 6-7m-6 0h6v6',
 link:'M9 15l6-6m-5-3 2-2a5 5 0 0 1 8 8l-2 2M6 10l-2 2a5 5 0 0 0 8 8l2-2',person:'M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0'
};
const $=s=>root.querySelector(s),icon=k=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'+paths[k]+'"/></svg>';
root.querySelectorAll('[data-icon]').forEach(e=>e.outerHTML=icon(e.dataset.icon));
const esc=x=>String(x??'').replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
const day=86400000,now=new Date(),today=Date.UTC(now.getFullYear(),now.getMonth(),now.getDate())/day;
const iso=n=>new Date(n*day).toISOString().slice(0,10),num=s=>Date.parse(s+'T00:00:00Z')/day;
const date=(n,options={day:'numeric',month:'short'})=>new Date(n*day).toLocaleDateString('es-MX',{timeZone:'UTC',...options}).replaceAll('.','');
const monday=n=>n-(n+3)%7,base=monday(today)-14,days=n=>base+n;
const colors=[['#3573d4','#dfeaff','#9fc4ff','#123f84'],['#138774','#d6f2ea','#8cd9c4','#0d544d'],['#8654cb','#efe6ff','#cdb1f7','#56318b'],['#c67e19','#ffedcb','#f6d390','#794414'],['#bd4b7c','#fbe3ee','#efaacb','#7c2b50']];
const names={pillar:'Pilar',area:'Área',owner:'Responsable'},states=['Por hacer','En curso','En revisión','Terminada'];
let seq=0;
const people=integration?[]:['Elías Vértice','Dante Valerio','Community Manager','Titular','Analista'];
const pillars=['Estudio creativo','Automatización','Desarrollo comercial'],areas=['Diseño','Marketing','Operaciones','Ventas'];
const plan=integration?.plan??{name:'Roadmap de producto',project:'JauService',start:base,end:days(55),items:[],tasks:[]};
function demoTask(name,start,end,pct,tag='Diseño'){
 const t={id:++seq,name,start:days(start),end:days(end),pct,tag,priority:'Media',state:states[pct===100?3:pct>0?1:0]};plan.tasks.push(t);return t.id;
}
function demo(name,p,a,o,s,e,pct,links=[]){
 plan.items.push({id:++seq,name,pillar:pillars[p],area:areas[a],owner:people[o],start:days(s),end:days(e??s),milestone:e===null,pct,links});
}
if (!integration) {
demo('Definir dirección visual',0,0,0,1,10,100,[demoTask('Seleccionar las referencias',1,4,100),demoTask('Preparar el brief maestro',5,10,100)]);
demo('Diseñar la parrilla editorial',0,1,2,8,24,0,[demoTask('Distribuir las doce publicaciones',8,12,100,'Marketing'),demoTask('Revisar textos y llamadas a la acción',11,21,75,'Marketing'),demoTask('Comparar composiciones',15,24,50)]);
demo('Validar composiciones',0,0,0,18,29,0);
demo('Aprobación de la parrilla',0,0,3,30,null,0);
demo('Preparar flujo de generación',1,2,4,3,17,0,[demoTask('Revisar permisos del flujo',3,10,100,'Operaciones'),demoTask('Simular entrega de imágenes',11,17,60,'Operaciones')]);
demo('Probar generación por lotes',1,2,4,15,34,20);
demo('Automatización lista',1,2,3,36,null,0);
demo('Definir paquetes y canales',2,3,1,10,23,50,[demoTask('Revisar alcance de paquetes',10,18,100,'Ventas'),demoTask('Asignar canales de contacto',18,23,0,'Ventas')]);
demo('Preparar campaña de lanzamiento',2,1,1,24,40,0);
demo('Medir resultados iniciales',2,3,4,42,54,0);
demo('Lanzamiento',2,1,3,41,null,0);
demoTask('Verificar el catálogo vigente',17,21,0,'Ventas');demoTask('Revisar contraste en móvil',19,22,0);demoTask('Documentar la prueba de entrega',22,25,0,'Operaciones');
for(const i of plan.items.filter(i=>!i.milestone))i.goal=plan.items.find(h=>h.milestone&&h.pillar===i.pillar&&h.start>=i.end)?.id;
} else {
    Object.defineProperty(plan, 'project', {value:integration.project, configurable:true, enumerable:false});
    for (const row of [...plan.items,...plan.tasks]) seq=Math.max(seq,row.id);
}
const plans=[plan];let active=plan,view='gantt',group='pillar',start=base,span=56,filters={},closed=new Set(),timer;
const modal=$('#modal'),scrollBox=$('#scroll');
const item=id=>active?.items.find(i=>i.id===+id),task=id=>active.tasks.find(t=>t.id===+id);
const uniq=arr=>[...new Set(arr)],values=k=>uniq(active.items.map(i=>i[k]).filter(Boolean));
const average=arr=>Math.round(arr.reduce((a,b)=>a+b,0)/(arr.length||1));
const pct=i=>i.links.length?average(i.links.map(n=>task(n).pct)):i.pct;
const progress=n=>'<div class="progress"><i style="width:'+n+'%"></i></div>';
const avatar=n=>{const c=colors[Math.max(0,uniq([...people,...values('owner')]).indexOf(n))%colors.length];return '<span class="avatar" title="'+esc(n)+'" style="--avbg:'+c[1]+';--avfg:'+c[3]+'">'+esc(n.split(/\s+/).map(v=>v[0]).slice(0,2).join('').toUpperCase())+'</span>'};
function tell(msg){clearTimeout(timer);$('#toast').textContent=msg;timer=setTimeout(()=>$('#toast').textContent='',3300)}
const range=(s,e)=>date(s)+(e!==s?' – '+date(e):'');
const field=(key,value)=>'<option value="'+esc(key)+'">'+esc(value)+'</option>';
const button=(label,act,id='',cls='',extra='')=>'<button type="button" class="'+cls+'" data-act="'+act+'" data-id="'+id+'" '+extra+'>'+label+'</button>';
const trash=(act,id,label)=>button(icon('trash'),act,id,'square plain trash','title="'+esc(label)+'" aria-label="'+esc(label)+'"');
function visible(i){
 return Object.entries(filters).every(([k,v])=>!v||(k==='q'?[i.name,...i.links.map(t=>task(t).name)].join(' ').toLowerCase().includes(v.toLowerCase()):k==='kind'?(i.milestone?'Hitos':'Actividades')===v:i[k]===v));
}
const fullRange=(s,e)=>iso(s).slice(0,4)===iso(e).slice(0,4)?range(s,e)+' '+iso(e).slice(0,4):date(s)+' '+iso(s).slice(0,4)+' – '+date(e)+' '+iso(e).slice(0,4);
const offset=n=>(n-start)*100/span;
function portion(s,e){const a=Math.max(s,start),b=Math.min(start+span,e+1);return 'left:'+offset(a)+'%;width:'+Math.max(0,(b-a)*100/span)+'%'}
function axis(){
 let months='',weeks='',n=start;
 while(n<start+span){const d=new Date(n*day);const last=Math.min(start+span,Date.UTC(d.getUTCFullYear(),d.getUTCMonth()+1,1)/day);
 const w=(last-n)*100/span;
 months+='<span style="width:'+w+'%;text-transform:none">'+(last-n<4?'':date(n,{month:w>20&&innerWidth>750?'long':'short',year:innerWidth<750?'2-digit':'numeric'}).replace(/^./,c=>c.toUpperCase()))+'</span>';n=last}
 const cell=span===14?1:7;
 for(let d=start;d<start+span;d+=cell)weeks+='<span class="'+(today>=d&&today<d+cell?'current':'')+'" style="width:'+100*cell/span+'%">'+(cell===1?date(d,innerWidth>750?{weekday:'short',day:'numeric'}:{day:'numeric'}):span>60?date(d):innerWidth<=750?date(d,{day:'numeric'})+' – '+date(d+6,{day:'numeric'}):date(d,{day:'numeric'})+' – '+date(d+6))+'</span>';
 return '<div class="axes"><div class="line"><div class="side"><span class="stretch">Actividades e hitos</span><span class="wide">Resp.</span><span>Tareas</span><span class="trash-space"></span></div><div style="position:relative"><div class="months">'+months+'</div><div class="weeks">'+weeks+'</div>'+todayLine()+'</div></div></div>';
}
function todayLine(){return today>=start&&today<start+span?'<i class="today" style="left:'+offset(today+.5)+'%"></i>':''}
function track(content){return '<div class="track"><div class="weekgrid">'+'<i></i>'.repeat(span/7)+'</div>'+content+todayLine()+'</div>'}
function bar(i){
 const p=pct(i),m=i.milestone;
 if(i.end<start||i.start>=start+span)return button((i.end<start?'← ':'')+date(i.start)+(i.start>=start+span?' →':''),'focus',i.id,'off',i.end<start?'style="left:4px;right:auto"':'');
 const desc=esc(i.name+' · '+range(i.start,i.end)+' · '+p+'%');
 const pos=offset(i.start+.5);
 const tooltip='title="'+desc+'" aria-label="'+desc+'" data-move="'+i.id+'"';
 if(m)return button('<i class="diamond"></i><span>'+(p===100?'✓ ':'')+date(i.start)+'</span>','edit',i.id,'pin '+(pos>85?'flip':''),tooltip+' style="left:'+pos+'%"');
 const narrow=Math.min(i.end,start+span-1)-Math.max(i.start,start)<3;
 return button('<i class="handle left" data-edge="start"></i><span>'+(narrow&&innerWidth<751?'':p+'%')+'</span><i class="handle right" data-edge="end"></i>','edit',i.id,'bar',tooltip+' style="'+portion(i.start,i.end)+';--pct:'+p+'%"');
}
function render(){
 integration?.changed();
 const rows=active.items.filter(visible).sort((a,b)=>a.start-b.start);
 const acts=rows.filter(i=>!i.milestone),hits=rows.filter(i=>i.milestone);
 const percent=average(acts.map(pct)),total=uniq(acts.flatMap(i=>i.links)).length;
 $('#title').textContent=active.name;
 $('#task-count').textContent='('+active.tasks.length+')';
 $('#stats').innerHTML='<span><b>'+esc(active.project)+'</b></span><span>'+icon('calendar')+fullRange(active.start,active.end)+'</span><span>'+icon('gantt')+acts.length+(acts.length===1?' actividad':' actividades')+'</span><span>'+icon('diamond')+hits.length+(hits.length===1?' hito':' hitos')+'</span><span>'+icon('task')+total+(total===1?' tarea':' tareas')+'</span><span>'+progress(percent)+'<b>'+percent+'% de avance</b></span>';
 $('#period').textContent=range(start,start+span-1);
 $('#views').querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.act===view));
 $('#tags').innerHTML=Object.entries(filters).map(([k,v])=>button(esc(v)+icon('close'),'clear',k,'filterOn')).join('');
 $('[data-act="filters"]').classList.toggle('filterOn',!!Object.keys(filters).length);
 const list=view==='list';$('.board').classList.toggle('list-mode',list);$('.range').style.display=list?'none':'';
 const keys=values(group);
 let content=list?'<div class="axes"><div class="line"><div class="side">Actividades e hitos</div><span>Pilar</span><span>Área</span><span>Responsable</span><span>Fechas</span><span>Avance</span></div></div>':axis();
 keys.forEach((key,j)=>{
   const set=rows.filter(i=>i[group]===key);if(!set.length)return;
   const a=set.filter(i=>!i.milestone),rate=average(a.map(pct)),min=Math.min(...set.map(i=>i.start)),max=Math.max(...set.map(i=>i.end));
   const c=colors[j%colors.length],style='--accent:'+c[0]+';--soft:'+c[1]+';--fill:'+c[2]+';--deep:'+c[3];
   const folded=closed.has(key);
   content+='<section style="'+style+'"><div class="line group"><div class="side">'+button(icon(folded?'next':'down'),'fold',j,'square plain','aria-label="Plegar o desplegar '+esc(key)+'" aria-expanded="'+!folded+'"')+button(icon(group==='owner'?'person':group==='area'?'layers':['art','flow','chart'][j]||'layers')+'<span class="clip">'+esc(key)+'</span><b class="count">'+set.length+'</b>','fold',j,'name plain')+'<b class="sm wide" style="color:var(--deep)">'+(a.length?rate+'%':'')+'</b>'+button(icon('plus'),'append',j,'plain square','title="Añadir en '+esc(key)+'" aria-label="Añadir en '+esc(key)+'"')+trash('deleteGroup',j,'Eliminar grupo · '+key)+'</div>'+(list?'':track('<div class="summary" style="'+portion(min,max)+';display:'+(max<start||min>=start+span?'none':'block')+'"></div>'))+'</div>';
   if(!folded)set.forEach(i=>{
     const p=pct(i),symbol=i.milestone?'<i class="diamond"></i>':p===100?icon('check').replace('<svg','<svg class="complete"'):'<i class="ring" style="--pct:'+p+'%"></i>';
     const linked=i.links.map(task),warn=linked.some(t=>t.start<i.start||t.end>i.end);
     const conflict=i.milestone?active.items.some(x=>x.goal===i.id&&(x.end>i.start||p===100&&pct(x)!==100)):item(i.goal)?.start<i.end;
     const conflictMark=conflict?'<b class="alert" title="Revisa la fecha del hito y sus actividades">!</b>':'';
     const tasks=i.milestone?'<span style="width:40px;text-align:center" class="dim">—</span>':button(icon('task')+(i.links.length||'+')+(warn?' !':''),'tasks',i.id,'plain links','title="'+(warn?'Hay tareas fuera del periodo':'Ver o crear tareas')+'" aria-label="Tareas de '+esc(i.name)+'"');
     content+='<div class="line '+(i.milestone?'milestone':'')+'" data-entry="'+i.id+'"><div class="side">'+button(symbol+conflictMark+'<span class="clip">'+esc(i.name)+'</span>','edit',i.id,'plain name','title="'+esc(i.name+' · '+range(i.start,i.end))+'"')+avatar(i.owner)+tasks+trash('deleteItem',i.id,'Eliminar '+(i.milestone?'hito':'actividad')+' · '+i.name)+'</div>';
     content+=list?[i.pillar,i.area,i.owner,range(i.start,i.end),p+'%'].map(x=>'<span class="clip" title="'+esc(x)+'">'+esc(x)+'</span>').join(''):track(bar(i));
     content+='</div>';
   });
   content+='</section>';
 });
 scrollBox.innerHTML=rows.length?'<div class="'+(list?'listed':'timeline')+'" style="--days:'+span+'">'+content+'</div>':'<div class="empty"><h3>'+(active.items.length?'Sin coincidencias':'Tu roadmap está listo')+'</h3><br>'+(active.items.length?button('Limpiar filtros','clearAll'):button('Añadir la primera actividad','activity','','primary'))+'</div>';
}
function center(n){start=monday(n)-7*Math.floor(span/21);render();scrollBox.scrollLeft=Math.max(0,(scrollBox.scrollWidth-parseInt(getComputedStyle(host).getPropertyValue('--labels')))*(n-start)/span-50)}
$('#group').onchange=e=>{group=e.target.value;closed.clear();render()};
$('#zoom').onchange=e=>{const n=today>=start&&today<start+span?today:start+Math.floor(span/2);span=7*Number(e.target.value);center(n)};

const input=(key,label,value='',type='text',attr='')=>'<label>'+label+'<input name="'+key+'" type="'+type+'" value="'+esc(value)+'" '+attr+'></label>';
function select(k,label,options,current,any=false){
 return '<label>'+label+'<select name="'+k+'">'+(any?field('','Todas las opciones'):'')+options.map(o=>'<option '+(current===o?'selected':'')+'>'+esc(o)+'</option>').join('')+'</select></label>';
}
const combo=(k,v)=>input(k,names[k],v,'text','list="l'+k+'" maxlength="40" required')+'<datalist id="l'+k+'">'+uniq([...values(k),...(k==='owner'?people:[])]).map(x=>field(x,x)).join('')+'</datalist>';
function dates(s,e,single=false){return single?input('start','Fecha del hito',iso(s),'date','required'):'<div class="pair">'+input('start','Inicio',iso(s),'date','required')+input('end','Fin',iso(e),'date','required')+'</div>'}
function show(label,body,submit=null,save='Guardar cambios',drawer=true,back=''){
 modal.className=drawer?'drawer':'';
 modal.innerHTML='<div class="modalhead split"><h3 id="modalTitle">'+label+'</h3>'+button(icon('close'),'close','','square plain','aria-label="Cerrar"')+'</div><div class="panel"><form>'+body+'<div id="error" role="alert" class="danger"></div>'+(submit?'<div class="action"><button class="primary">'+save+'</button>'+(back||button('Cancelar','close'))+'</div>':'')+'</form></div>';
 // Nested task forms return to their activity, just like Cancelar or Volver.
 modal.oncancel=event=>{
   const backToTasks=modal.querySelector('.action [data-act="tasks"]');
   if(!backToTasks||event.defaultPrevented)return;
   event.preventDefault();
   backToTasks.click();
 };
 if(!modal.open)modal.showModal();modal.scrollTop=0;
 const form=modal.querySelector('form');
 form.onsubmit=e=>{
   e.preventDefault();if(!submit)return;
   const data=Object.fromEntries(new FormData(form));
   for(const k in data)data[k]=data[k].trim();
   const fail=msg=>$('#error').innerHTML='<p style="margin-top:10px">'+esc(msg)+'</p>';
   if([...form.querySelectorAll('[required]')].some(f=>!f.value.trim()))return fail('Completa los campos necesarios.');
   if(data.start){data.start=num(data.start);data.end=data.end?num(data.end):data.start;if(data.end<data.start)return fail('El fin debe ser igual o posterior al inicio.')}
   submit(data,fail);
 };
}
function resetView(){$('.wrapbox').hidden=false;$('#empty-plan').hidden=true;filters={};closed.clear();scrollBox.scrollTop=0;center(active.start+Math.min(14,active.end-active.start))}
function planEditor(fresh=false){
 const p=fresh?{name:'',project:active?.project??'JauService',start:today,end:today+89}:active;
 show(fresh?'Crear roadmap':'Mis roadmaps','<div class="switch">'+plans.map((it,j)=>button('<span class="clip">'+esc(it.name)+'</span>','choose',j,it===active?'filterOn':'')).join('')+button(icon('plus')+'Nuevo roadmap','newPlan')+'</div><hr>'+input('name','Nombre del roadmap',p.name,'text','required maxlength="75"')+input('project','Negocio o trabajo',p.project,'text','required maxlength="52" '+(fresh?'':'readonly'))+dates(p.start,p.end)+'<p class="note">Cada roadmap de esta demostración conserva sus propias actividades y tareas de ejemplo.</p>',(d,fail)=>{
   if(fresh){active={...d,items:[],tasks:[]};plans.push(active)}
   else{if(active.items.some(i=>i.start<d.start||i.end>d.end))return fail('El intervalo debe incluir los hitos y actividades del roadmap.');Object.assign(active,d)}
   modal.close();resetView();tell('Roadmap actualizado en el prototipo');
 },fresh?'Crear roadmap':'Aplicar cambios',false);
}
const tabs=(i,showTasks)=>'<div class="segment">'+button('Detalles','edit',i.id,'','aria-pressed="'+!showTasks+'"')+button(icon('task')+'Tareas · '+i.links.length,'tasks',i.id,'','aria-pressed="'+showTasks+'"')+'</div>';
function edit(i,m=false,defaults={}){
 const fresh=!i,s=Math.min(active.end,Math.max(active.start,today<start||today>=start+span?start:today));
 i=i||{name:'',start:s,end:Math.min(s+6,active.end),milestone:m,owner:'Sin asignar',pillar:values('pillar')[0]||'Sin pilar',area:values('area')[0]||'Sin área',pct:0,links:[],...defaults};
 m=i.milestone;
 const kind=m?'hito':'actividad';
 const goals=active.items.filter(x=>x.milestone),children=active.items.filter(x=>x.goal===i.id);
 const related=m?(children.length?'<hr><h3>Actividades vinculadas · '+children.length+'</h3>'+children.map(x=>button('<span class="stretch">'+esc(x.name)+'</span>'+pct(x)+'%'+icon('next'),'edit',x.id,'task')).join(''):'<p class="note">Al editar una actividad podrás asociarla con este hito.</p>'):'<label>Hito relacionado (opcional)<select name="goal">'+field('','Sin hito')+goals.map(x=>'<option value="'+x.id+'" '+(i.goal===x.id?'selected':'')+'>'+esc(x.name)+' · '+date(x.start)+'</option>').join('')+'</select></label>';
 const control=m?'<label><input type="checkbox" name="done" '+(i.pct===100?'checked':'')+'> Hito alcanzado</label>':i.links.length?'<p class="note">Avance de '+pct(i)+'% calculado con '+i.links.length+' tareas vinculadas. Las fechas de cada tarea se conservan al mover la actividad.</p>':input('pct','Avance manual (%)',i.pct,'number','min="0" max="100" required')+'<p class="note">Puedes crear o vincular tareas desde esta actividad. Al hacerlo, su avance se calculará con el promedio de esas tareas.</p>';
 show((fresh?(m?'Nuevo ':'Nueva '):'Editar ')+kind,(!fresh&&!m?tabs(i,false):'')+'<small>'+esc(active.project)+' / '+esc(active.name)+'</small>'+input('name',m?'Nombre del hito':'Nombre de la actividad',i.name,'text','required maxlength="100" autofocus')+dates(i.start,i.end,m)+'<div class="pair">'+combo('pillar',i.pillar)+combo('area',i.area)+'</div>'+combo('owner',i.owner)+'<small>Elige una opción o escribe una nueva en el prototipo.</small>'+control+related+'<p id="hitoWarning" hidden class="warn note"></p>'+(!fresh?'<br>'+button(icon('calendar')+'Ubicar en Gantt','focus',i.id,'plain')+button(icon('trash')+'Eliminar '+kind,'deleteItem',i.id,'plain danger'):'')+(!m&&fresh?'<label><input type="checkbox" name="next"> Crear una tarea al terminar</label>':''),(d)=>{
   const next=d.next;delete d.next;if(!m)d.goal=Number(d.goal)||null;d.pct=m?(d.done?100:0):Number(d.pct??i.pct);delete d.done;
   Object.assign(i,d);if(fresh){i.id=++seq;active.items.push(i)}
   expand(i);modal.close();if(!visible(i))filters={};closed.delete(i[group]);reveal(i);if(next)taskEditor(i);else tell('Cambios aplicados al ejemplo');
 },fresh?'Crear '+kind:'Guardar cambios');
 const warn=()=>{
   const msg=$('#hitoWarning'),f=modal.querySelector('form').elements;
   const late=m?children.some(x=>x.end>num(f.start.value)):item(f.goal.value)?.start<num(f.end.value);
   const unfinished=m&&f.done.checked&&children.some(x=>pct(x)<100);
   msg.hidden=!late&&!unfinished;
   msg.textContent=[late?'Hay actividades que terminan después del hito.':'',unfinished?'Aún quedan actividades vinculadas sin terminar.':''].join(' ');
 };
 modal.querySelector('form').oninput=warn;warn();
}
function expand(i){active.start=Math.min(active.start,i.start);active.end=Math.max(active.end,i.end)}
function reveal(i){
 if(view==='gantt'&&(i.start<start||i.start>=start+span))center(i.start);else render();
 const line=$('[data-entry="'+i.id+'"]');if(!line)return;
 line.scrollIntoView({block:'nearest',inline:'nearest'});
 if(line.getBoundingClientRect().top<scrollBox.getBoundingClientRect().top+64)scrollBox.scrollTop-=68;
 if(view==='gantt'&&scrollBox.scrollWidth>scrollBox.clientWidth)scrollBox.scrollLeft=Math.max(0,(scrollBox.scrollWidth-line.querySelector('.side').offsetWidth)*offset(i.start)/100-28);
}
function taskList(i){
 const linked=i.links.map(task);
 const available=active.tasks.filter(t=>!i.links.includes(t.id));
 show('Actividad del roadmap',tabs(i,true)+'<h2>'+esc(i.name)+'</h2><div class="row">'+avatar(i.owner)+'<b>'+esc(i.owner)+'</b> · '+range(i.start,i.end)+'</div><div class="note"><div class="split"><b>'+linked.filter(t=>t.pct===100).length+' de '+linked.length+' terminadas</b>'+progress(pct(i))+pct(i)+'%</div></div><br><div class="row wrap">'+button(icon('plus')+'Crear tarea','newTask',i.id,'primary')+button(icon('link')+'Vincular existente','link',i.id,'',available.length?'':'disabled')+'</div>'+
 (linked.map(t=>'<button type="button" data-act="editTask" data-id="'+i.id+'" data-task="'+t.id+'" class="task">'+icon(t.pct===100?'task':'gantt')+'<span class="stretch">'+esc(t.name)+'<small>'+esc(t.state)+' · '+range(t.start,t.end)+'</small>'+(t.start<i.start||t.end>i.end?'<small class="danger">Fuera del periodo de la actividad</small>':'')+'</span><b>'+t.pct+'%</b>'+icon('next')+'</button>').join('')||'<p class="dim" style="margin-top:16px">Esta actividad todavía no tiene tareas.</p>')+
 '<hr><p class="dim sm">Así se propone conectar la actividad con el tablero de tareas de '+esc(active.project)+'. Se conserva el autor de la tarea. La persona responsable de la actividad puede ser distinta.</p>');
}
function link(i){
 const available=active.tasks.filter(t=>!i.links.includes(t.id));
 show('Vincular tarea existente','<small>'+esc(active.project)+'</small><h2>'+esc(i.name)+'</h2><p class="dim">Selecciona una tarea del mismo proyecto. Si ya pertenece a otra actividad, ambas compartirán su avance.</p>'+available.map(t=>'<label class="task"><input name="ids" type="checkbox" value="'+t.id+'"> '+esc(t.name)+'<small>'+range(t.start,t.end)+' · '+esc(t.state)+'</small></label>').join(''),(d,fail)=>{
   const selected=[...modal.querySelectorAll('[name=ids]:checked')].map(x=>+x.value);if(!selected.length)return fail('Selecciona al menos una tarea.');
   i.links.push(...selected);render();taskList(i);
 },'Vincular',true,button('Volver','tasks',i.id));
}
function taskEditor(i,t){
 const fresh=!t;
 t=t||{name:'',start:i.start,end:i.end,state:states[0],priority:'Media',pct:0,tag:i.area};
 show(fresh?'Crear tarea desde actividad':'Detalle de tarea',button(icon('prev')+'Volver a tareas','tasks',i.id,'plain')+'<div class="note"><b>'+esc(active.project)+'</b> / '+esc(i.name)+'<br>'+range(i.start,i.end)+'</div>'+input('name','Título de la tarea',t.name,'text','required maxlength="120" autofocus')+dates(t.start,t.end)+'<div class="pair">'+select('state','Estado',states,t.state)+select('priority','Prioridad',['Alta','Media','Baja'],t.priority)+'</div><div class="pair">'+input('tag','Etiqueta',t.tag,'text','required maxlength="40"')+input('pct','Avance (%)',t.pct,'number','required min="0" max="100"')+'</div><p class="note">Vista simplificada del tablero actual. El proyecto y las fechas se proponen desde la actividad. La tarea conserva sus propias fechas.</p>'+(!fresh?'<br>'+button('Desvincular sin borrar la tarea','unlink',i.id,'plain','data-task="'+t.id+'"')+button(icon('trash')+'Eliminar tarea','deleteTask',t.id,'plain danger','data-origin="'+i.id+'"'):''),(d,fail)=>{
   d.pct=d.state===states[3]?100:Number(d.pct);
   if(d.pct===100&&d.state!==states[3])return fail('Para el 100% selecciona Terminada.');
   Object.assign(t,d);if(fresh){t.id=++seq;active.tasks.push(t);i.links.push(t.id)}
   render();taskList(i);
 },fresh?'Crear y vincular':'Guardar cambios',true,button('Cancelar','tasks',i.id));
 const status=modal.querySelector('[name=state]'),progressField=modal.querySelector('[name=pct]');
 status.onchange=()=>{if(status.value===states[3])progressField.value=100;else if(progressField.value==='100')progressField.value=0};
}
// Keep the editor mounted so cancelling (including Escape) preserves unsaved fields.
function confirmRemoval(label,subject,details,apply){
 const dialog=document.createElement('dialog');
 dialog.className='remove-confirm';
 dialog.setAttribute('closedby','any');
 dialog.setAttribute('aria-labelledby','remove-title');
 dialog.setAttribute('aria-describedby','remove-details');
 dialog.innerHTML='<div class="panel"><h2 id="remove-title">'+label+'</h2>'+
   '<div id="remove-details"><p><strong>'+esc(subject)+'</strong></p>'+details+
   '<p class="dim sm">Esta acción no se puede deshacer.</p></div>'+
   '<div class="action"><button type="button" autofocus>Cancelar</button>'+
   '<button type="button" class="confirm-delete">'+icon('trash')+label+'</button></div></div>';
 root.append(dialog);
 dialog.onclose=()=>dialog.remove();
 dialog.querySelector('[autofocus]').onclick=()=>dialog.close();
 dialog.querySelector('.confirm-delete').onclick=()=>{
   const removeTasks=dialog.querySelector('input')?.checked;
   dialog.close();
   if(modal.open)modal.close();
   apply(removeTasks);
 };
 dialog.showModal();
}

function deleteRows(rows,groupLabel){
 if(!rows.length)return;
 const removed=new Set(rows.map(i=>i.id));
 const remaining=active.items.filter(i=>!removed.has(i.id));
 const retained=new Set(remaining.flatMap(i=>i.links));
 const linked=uniq(rows.flatMap(i=>i.links));
 const exclusive=new Set(linked.filter(id=>!retained.has(id)));
 const shared=linked.length-exclusive.size;
 const detached=remaining.filter(i=>removed.has(i.goal));
 const label=groupLabel?'Eliminar grupo':rows[0].milestone?'Eliminar hito':'Eliminar actividad';
 let details='';
 if(groupLabel){
   details='<p>Se eliminarán solo los elementos que coinciden con los filtros actuales ('+rows.length+').</p>'+
     '<ul>'+rows.map(i=>'<li>'+(i.milestone?'Hito':'Actividad')+' · '+esc(i.name)+'</li>').join('')+'</ul>';
 }
 if(detached.length)details+='<p>Se conservarán las actividades relacionadas ('+detached.length+') y quedarán sin hito.</p>';
 if(shared)details+='<p>Las tareas compartidas con otras actividades ('+shared+') seguirán vinculadas a ellas.</p>';
 if(exclusive.size)details+='<label><input type="checkbox"> Eliminar también las tareas exclusivas ('+exclusive.size+')</label>'+
   '<p class="dim sm">Si dejas la casilla vacía, podrás volver a vincularlas desde otra actividad.</p>';
 confirmRemoval(label,groupLabel||rows[0].name,details,removeTasks=>{
   for(const i of detached)i.goal=null;
   active.items=remaining;
   if(removeTasks)active.tasks=active.tasks.filter(t=>!exclusive.has(t.id));
   for(const k of Object.keys(names))if(filters[k]&&!values(k).includes(filters[k]))delete filters[k];
   if(!remaining.length){filters={};closed.clear()}
   render();
   tell(groupLabel?'Grupo actualizado':rows[0].milestone?'Hito eliminado':'Actividad eliminada');
 });
}

function allTasks(){
 const parents=new Map(active.tasks.map(t=>[t.id,[]]));
 for(const i of active.items)for(const id of i.links)parents.get(id).push(i.name);
 show('Tareas del plan · '+active.tasks.length,
   '<p class="dim">Incluye las tareas sin actividad. Puedes vincularlas desde la pestaña Tareas de cualquier actividad.</p>'+
   (active.tasks.map(t=>'<div class="task"><span class="stretch"><b>'+esc(t.name)+'</b>'+
     '<small>'+esc(t.state)+' · '+t.pct+'%</small><small>'+esc(parents.get(t.id).join(' · ')||'Sin actividad')+'</small></span>'+
     trash('deleteTask',t.id,'Eliminar tarea '+t.name)+'</div>').join('')||'<p class="note">El roadmap no tiene tareas.</p>'));
}

function deleteTask(t,origin){
 const parents=active.items.filter(i=>i.links.includes(t.id));
 const details=parents.length?'<p>Se eliminará del plan y de las siguientes actividades. Si solo quieres quitar un vínculo, usa Desvincular desde esa actividad.</p>'+
   '<ul>'+parents.map(i=>'<li>'+esc(i.name)+'</li>').join('')+'</ul>':'<p>Esta tarea no está vinculada a ninguna actividad.</p>';
 confirmRemoval('Eliminar tarea',t.name,details,()=>{
   for(const i of parents){
     if(i.links.length===1)i.pct=pct(i);
     i.links=i.links.filter(id=>id!==t.id);
   }
   active.tasks=active.tasks.filter(row=>row!==t);
   render();
   if(origin)taskList(origin);else allTasks();
 });
}

function deletePlan(){
 if(integration)return integration.requestDelete();
 confirmRemoval('Eliminar roadmap',active.name,
   '<p>Se eliminarán todas las actividades e hitos ('+active.items.length+') y todas las tareas de ejemplo ('+active.tasks.length+').</p>',()=>{
     plans.splice(plans.indexOf(active),1);
     active=plans[0];
     if(active)resetView();
     else{
       $('.wrapbox').hidden=true;
       $('#empty-plan').hidden=false;
       $('#empty-plan button').focus();
     }
     tell('Roadmap eliminado');
   });
}

function filterPanel(){
 show('Filtrar roadmap',input('q','Buscar una actividad, tarea o hito',filters.q||'','search','autofocus')+select('kind','Tipo',['Actividades','Hitos'],filters.kind,true)+Object.keys(names).map(k=>select(k,names[k],values(k),filters[k],true)).join(''),d=>{
   filters=Object.fromEntries(Object.entries(d).filter(([,v])=>v));modal.close();closed.clear();render();
 },'Aplicar filtros',false,button('Limpiar','clearAll'));
}

function move(i,edge,delta,before=i){
 const s=before.start,e=before.end;
 if(!edge||i.milestone){i.start=s+delta;i.end=e+delta}
 else if(edge==='start')i.start=Math.min(s+delta,e);else i.end=Math.max(s,e+delta);
}
let drag=null,ignoreClick=false;
scrollBox.onpointerdown=e=>{
 const b=e.target.closest('[data-move]');if(!b||e.button!==0)return;
 const i=item(b.dataset.move);
 drag={i,b,x:e.clientX,edge:e.target.dataset.edge,before:{start:i.start,end:i.end},initial:b.getAttribute('style'),width:b.parentElement.clientWidth,changed:false,pointer:e.pointerId};
 b.setPointerCapture(e.pointerId);
};
scrollBox.onpointermove=e=>{
 if(!drag||e.pointerId!==drag.pointer)return;
 const {i,b,x,edge,before,width}=drag;
 const delta=Math.round((e.clientX-x)*span/width);
 if(!delta&&!drag.changed)return;
 drag.changed=true;move(i,edge,delta,before);b.classList.add('dragging');
 if(i.milestone)b.style.left=offset(i.start+.5)+'%';else b.style.cssText=portion(i.start,i.end)+';--pct:'+pct(i)+'%';
 tell(range(i.start,i.end));
};
function stop(commit){
 if(!drag)return;
 const {i,b,before,initial,changed}=drag;drag=null;
 if(!changed)return;
 ignoreClick=true;setTimeout(()=>ignoreClick=false,100);
 if(commit){expand(i);reveal(i);tell('Fechas ajustadas · '+range(i.start,i.end))}
 else{Object.assign(i,before);b.setAttribute('style',initial);b.classList.remove('dragging');tell('Movimiento cancelado')}
}
scrollBox.onpointerup=()=>stop(true);scrollBox.onpointercancel=()=>stop(false);
root.addEventListener('keydown',e=>{
 if(integration)e.stopPropagation();
 if(e.key==='Escape')stop(false);
 const b=e.target.closest('[data-move]');if(!b||!['ArrowLeft','ArrowRight'].includes(e.key)||drag)return;
 e.preventDefault();const i=item(b.dataset.move);move(i,e.shiftKey?'end':e.altKey?'start':'',e.key==='ArrowRight'?1:-1);
 expand(i);reveal(i);$('[data-move="'+i.id+'"]')?.focus();tell(range(i.start,i.end));
});
root.addEventListener('click',e=>{
 if(integration)e.stopPropagation();
 if(ignoreClick)return;
 const b=e.target.closest('[data-act]');if(!b){
   const line=e.target.closest('.listed [data-entry]');if(line)edit(item(line.dataset.entry));
   return;
 }
 const {act,id}=b.dataset,i=item(id);
 switch(act){
   case 'close':modal.close();break;
   case 'reset':show('Restablecer ejemplo','<p>Se perderán los cambios de esta sesión y volverá el roadmap de ejemplo.</p>',()=>location.reload(),'Restablecer',false);break;
   case 'help':show('Cómo usar el prototipo','<div class="help"><p><b>Roadmap</b> · Abre el menú junto al título para definir el periodo o empezar con un roadmap vacío.</p><p><b>Organización</b> · Una actividad tiene un pilar, un área y un responsable. Cambia la agrupación sin duplicarla. El botón + de cada grupo hereda esa clasificación.</p><p><b>Fechas</b> · Arrastra una barra o rombo. Estira los extremos de una barra. También puedes usar las flechas del teclado, Alt para el inicio o Mayús para el fin. Escape cancela el arrastre. El periodo se amplía al salir de sus límites.</p><p><b>Hitos</b> · Crea el hito y elígelo en las actividades que conducen a él. Desde el rombo puedes revisar el avance de las actividades asociadas. El signo ! indica fechas o avances pendientes de revisar.</p><p><b>Tareas</b> · El contador de la fila abre la lista. Puedes crear y vincular tareas de ejemplo. Cada actividad promedia el avance de sus tareas directas o usa su avance manual cuando no tiene vínculos.</p><p><b>Avance</b> · Promedio de las actividades visibles con el mismo peso. Los hitos se verifican por separado. El total de tareas cuenta una sola vez cada tarea compartida.</p><p class="note">Todo es local y temporal. Al recargar se recupera el ejemplo.</p></div>',null,'',false);break;
   case 'plan':planEditor();break;case 'newPlan':planEditor(true);break;
   case 'choose':active=plans[+id];modal.close();resetView();break;
   case 'gantt':case 'list':view=act;scrollBox.scrollLeft=0;render();break;
   case 'prev':case 'next':start+=span*(act==='prev'?-1:1);scrollBox.scrollLeft=0;render();break;
   case 'today':center(today);break;
   case 'fold':{const k=values(group)[+id];if(closed.has(k))closed.delete(k);else closed.add(k);render();break}
   case 'activity':edit();break;case 'milestone':edit(null,true);break;
   case 'append':edit(null,false,{[group]:values(group)[+id]});break;
   case 'edit':edit(i);break;
   case 'tasks':taskList(i);break;
   case 'allTasks':allTasks();break;
   case 'deletePlan':deletePlan();break;
   case 'deleteItem':deleteRows([i]);break;
   case 'deleteGroup':{
     const key=values(group)[+id];
     deleteRows(active.items.filter(row=>row[group]===key&&visible(row)),names[group]+' · '+key);
     break;
   }
   case 'deleteTask':deleteTask(task(id),item(b.dataset.origin));break;
   case 'link':link(i);break;
   case 'unlink':i.pct=pct(i);i.links=i.links.filter(n=>n!==+b.dataset.task);render();taskList(i);break;
   case 'newTask':taskEditor(i);break;
   case 'editTask':taskEditor(i,task(b.dataset.task));break;
   case 'focus':modal.close();view='gantt';center(i.start);reveal(i);break;
   case 'filters':filterPanel();break;
   case 'clear':delete filters[id];render();break;
   case 'clearAll':filters={};modal.close();render();break;
 }
});
if(innerWidth<=750){span=28;start=monday(today)-7;$('#zoom').value='4'}
if(integration && (plan.start>=start+span || plan.end<start))start=monday(plan.start);
render();
if (integration?.itemId && item(integration.itemId)) edit(item(integration.itemId));
};
if(source.hasAttribute("data-demo")) window.JauRoadmapPlanner(document.getElementById("preview"));
})();
