import './family-dates.js';
const {isDeceased}=globalThis.JauDates;
import {createFamilyNetwork} from './family-network.js';
import {isSelf,relationshipTo,toChartData,kinship,ancestorPaths,unionLabel} from './family-chart-data.js';
import {defaultFilters,generationLimits,matchesFilters,searchPeople} from './family-chart-filters.js';

const esc=value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const api=()=>window.JauFamily;
let chart,container,observer,frame,centerId,highlightedId=null,people=[];
let filters=defaultFilters(),relationFrom,relationTo,relationPath=[];
function destroy(){observer?.disconnect();observer=null;cancelAnimationFrame(frame);chart=null;container=null;}
function controls(){return `
<div class="chart-controls chart-controls-search">
 <div class="chart-search field"><label for="chart-person-search">Buscar y seleccionar una persona</label><input class="form-control" id="chart-person-search" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="chart-person-options" autocomplete="off" placeholder="Escribe un nombre o apellido…"><ul id="chart-person-options" class="chart-search-options" role="listbox" aria-label="Personas encontradas" hidden></ul></div>
 <div class="d-flex flex-wrap gap-2"><button class="btn button secondary" data-chart="out" aria-label="Alejar">−</button><button class="btn button secondary" data-chart="in" aria-label="Acercar">＋</button><button class="btn button secondary" data-chart="fit">Ajustar</button><button class="btn button secondary" data-chart="all">Ver familia completa</button><button class="btn button" data-chart="self">◎ Volver a Yo</button></div>
</div>
<div class="chart-filter-bar">
 <label class="field">Generaciones<select class="form-select" id="chart-generations"><option value="3">3 generaciones</option><option value="5">5 generaciones</option><option value="7">7 generaciones</option><option value="all">Todas las generaciones</option></select></label>
 <label class="field">Rama<select class="form-select" id="chart-direction"><option value="both">Ascendientes y descendientes</option><option value="ancestors">Solo ascendientes</option><option value="descendants">Solo descendientes</option></select></label>
 <label class="field">Estado<select class="form-select" id="chart-status"><option value="">Todos</option><option value="alive">Con vida</option><option value="dead">En memoria</option></select></label>
 <label class="field">Sexo<select class="form-select" id="chart-sex"><option value="">Todos</option><option>Femenino</option><option>Masculino</option><option>Intersexual</option></select></label>
 <button class="btn button secondary" data-chart="reset">Restablecer</button>
</div>
<p class="chart-filter-help">La vista incluye todas las ramas conectadas en las generaciones elegidas: hermanos, tíos y primos. Las líneas continuas unen progenitores e hijos; las discontinuas representan parejas. Hermanos y primos se conectan por sus progenitores. Los filtros de estado y sexo atenúan a los demás para conservar las conexiones; también filtran la búsqueda.</p>
<div id="chart-selection" class="chart-selection" aria-live="polite"></div>
<div id="family-chart-canvas" class="f3 jau-family-chart" role="region" aria-label="Árbol familiar interactivo"></div>
<div class="chart-legend" aria-label="Colores por sexo"><span><b class="chart-dot dot-male"></b>Masculino · azul</span><span><b class="chart-dot dot-female"></b>Femenino · rosa</span><span><b class="chart-dot dot-intersex"></b>Intersexual · verde turquesa</span></div>
<div class="chart-legend"><span><b class="chart-dot dot-self"></b>Yo · punto de partida</span><span><b class="chart-dot dot-selected"></b>Persona seleccionada</span><span><b class="chart-dot dot-path"></b>Camino de parentesco</span><span><b class="chart-dot dot-muted"></b>Fuera de los filtros</span><span>Arrastra para moverte · rueda o pellizco para zoom</span></div>
<p id="chart-summary" class="chart-summary" role="status"></p>
<details class="kinship-panel"><summary>Comparar parentescos y explorar ejemplos</summary><div class="row g-3 mt-1"><label class="field col-md-6">Relación desde<select class="form-select" id="kinship-from"></select></label><label class="field col-md-6">Consultar a<select class="form-select" id="kinship-to"></select></label></div><div id="kinship-result" class="mt-3" role="status"></div><div class="d-flex flex-wrap align-items-end gap-3 mt-3"><label class="field flex-grow-1">Ejemplos de parentesco<select class="form-select" id="kinship-example"><option value="">Selecciona un ejemplo…</option></select></label><button class="btn button secondary" id="kinship-branch">Mostrar camino completo ↗</button></div></details>`;}
function mount(){
    const target=document.querySelector('#family-chart-host');
    if(!target){destroy();return;}
    if(!window.f3){window.addEventListener('load',mount,{once:true});return;}
    if(container===target&&chart)return;
    destroy();container=target;people=api().getPeople();
    if(!people.length){target.innerHTML='<div class="empty">Agrega un familiar para comenzar.</div>';return;}
    const self=people.find(isSelf)||people[0];
    centerId=people.some(p=>String(p.id)===centerId)?centerId:String(self.id);
    relationFrom??=self.id;relationTo??=self.id;
    target.innerHTML=controls();syncFilterControls();
    const canvas=target.querySelector('#family-chart-canvas');
    try{
        chart=createFamilyNetwork(canvas,toChartData(people)).setTransitionTime(window.matchMedia('(prefers-reduced-motion: reduce)').matches?0:200)
            .setCardXSpacing(240).setCardYSpacing(215).setSingleParentEmptyCard(false)
            .setLinkSpouseText((a,b)=>unionLabel(a.data.data.person,b.data.data.person));
        chart.setCardHtml().setCardDim({w:184,h:164}).setCardInnerHtmlCreator(d=>cardHtml(d.data.data.person)).setOnCardClick((event,d)=>{
            const id=Number(d.data.id);
            if(event.target.closest('[data-detail]')){event.preventDefault();event.stopPropagation();api().openPerson(id);return;}
            if(event.target.closest('[data-chart-profile]')){api().showPerson(id);return;}
            selectPerson(id);
        });
        chart.setAfterUpdate(updateSummary);applyDepth();
        chart.updateMainId(centerId).updateTree({initial:true,tree_position:'fit',transition_time:0});
        setupSearch();setupFilters();setupKinship();selectionPanel();
        target.querySelectorAll('[data-chart]').forEach(button=>button.addEventListener('click',()=>{
            const action=button.dataset.chart;
            if(action==='self'||action==='reset'){reset();return;}
            if(action==='all'){filters.generations='all';filters.direction='both';syncFilterControls();focus(centerId,true);return;}
            if(action==='fit'){chart.updateTree({tree_position:'fit'});return;}
            chart.zoomBy(action==='in'?1.25:.8);
        }));
        let lastWidth=canvas.getBoundingClientRect().width;
        observer=new ResizeObserver(()=>{const width=canvas.getBoundingClientRect().width;if(Math.abs(width-lastWidth)<1)return;lastWidth=width;cancelAnimationFrame(frame);frame=requestAnimationFrame(()=>{if(chart&&canvas.isConnected)chart.updateTree({tree_position:'main_to_middle',transition_time:0})})});observer.observe(canvas);
    }catch(error){chart=null;canvas.innerHTML=`<div class="empty"><h2>No se pudo dibujar el árbol</h2><p>${esc(error.message)}</p><p>Consulta los familiares en Personas.</p></div>`;}
}
function applyDepth(){const limits=generationLimits(filters);chart.setAncestryDepth(limits.ancestry).setProgenyDepth(limits.progeny).setShowSiblingsOfMain(filters.direction==='both');}
function focus(id,fit=false,preserveCamera=false){if(!chart)return;centerId=String(id);applyDepth();chart.updateMainId(centerId).updateTree({tree_position:preserveCamera?'inherit':fit?'fit':'main_to_middle'});selectionPanel();}
function selectPerson(id){
    highlightedId=Number(id);const self=people.find(isSelf)||people[0];relationFrom=self.id;relationTo=highlightedId;
    relationPath=kinship(people.find(p=>p.id===highlightedId),self,people).path;
    container.querySelector('#kinship-from').value=relationFrom;container.querySelector('#kinship-to').value=relationTo;
    renderKinship();focus(id,false,true);
}
function reset(){filters=defaultFilters();highlightedId=null;relationPath=[];const self=people.find(isSelf)||people[0];relationFrom=relationTo=self.id;syncFilterControls();container.querySelector('#kinship-from').value=self.id;container.querySelector('#kinship-to').value=self.id;container.querySelector('#kinship-example').value='';container.querySelector('#chart-person-search').value='';container.querySelector('#chart-person-options').hidden=true;container.querySelector('#chart-person-search').setAttribute('aria-expanded','false');renderKinship();focus(self.id);}
function selectionPanel(){
    if(!container)return;const person=people.find(p=>p.id===highlightedId),center=people.find(p=>String(p.id)===centerId);
    container.querySelector('#chart-selection').innerHTML=person?`<div><span class="selection-label">Persona seleccionada</span><strong>${esc(person.name)}</strong><p>${esc(relationshipTo(person,people.find(isSelf)||people[0],people))} respecto de Yo</p></div><div class="d-flex flex-wrap gap-2"><button class="btn button secondary" data-selection-profile>Ver ficha</button><a class="btn button secondary" data-detail="${person.id}" href="${api().personUrl(person.id)}">Ver detalle ↗</a><button class="btn button secondary" data-selection-clear>Quitar selección</button></div>`:`<div><span class="selection-label">Centro del árbol</span><strong>${esc(center?.name)}</strong><p>Busca un nombre o pulsa una tarjeta para seleccionarla.</p></div>`;
    container.querySelector('[data-selection-profile]')?.addEventListener('click',()=>api().showPerson(highlightedId));
    container.querySelector('[data-selection-clear]')?.addEventListener('click',()=>{highlightedId=null;relationPath=[];selectionPanel();chart.updateTree({tree_position:'inherit',transition_time:0})});
}
function syncFilterControls(){for(const key of ['generations','direction','status','sex'])container.querySelector('#chart-'+key).value=filters[key];}
function setupFilters(){for(const key of ['generations','direction','status','sex'])container.querySelector('#chart-'+key).addEventListener('change',event=>{filters[key]=event.target.value;applyDepth();chart.updateTree({tree_position:key==='generations'||key==='direction'?'fit':'inherit'});container.querySelector('#chart-person-search').dispatchEvent(new Event('input'));});}
function setupSearch(){
    const input=container.querySelector('#chart-person-search'),list=container.querySelector('#chart-person-options');let matches=[],active=-1;
    const close=()=>{list.hidden=true;input.setAttribute('aria-expanded','false');input.removeAttribute('aria-activedescendant');active=-1;};
    function open(){matches=searchPeople(people,input.value,filters);active=-1;list.innerHTML=matches.length?matches.map((p,i)=>`<li role="option" aria-selected="false" id="chart-search-option-${p.id}" data-search-index="${i}"><strong>${esc(p.name)}</strong><small>${esc(relationshipTo(p,people.find(isSelf)||people[0],people))}${isDeceased(p)?' <span class="mourning-tag" role="img" aria-label="Fallecido/a" title="Fallecido/a"></span>':''}</small></li>`).join(''):'<li class="chart-no-results" role="presentation">Sin coincidencias. Prueba otro nombre o cambia los filtros.</li>';list.hidden=false;input.setAttribute('aria-expanded','true');input.removeAttribute('aria-activedescendant');}
    function choose(index){if(!matches[index])return;selectPerson(matches[index].id);input.value='';close();}
    input.addEventListener('focus',open);input.addEventListener('input',()=>{if(document.activeElement===input)open();else close()});input.addEventListener('blur',close);
    input.addEventListener('keydown',event=>{
        if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();if(list.hidden)open();if(!matches.length)return;active=active<0?(event.key==='ArrowDown'?0:matches.length-1):(active+(event.key==='ArrowDown'?1:-1)+matches.length)%matches.length;list.querySelectorAll('[role="option"]').forEach((option,i)=>{option.classList.toggle('is-active',i===active);option.setAttribute('aria-selected',String(i===active));if(i===active){input.setAttribute('aria-activedescendant',option.id);option.scrollIntoView({block:'nearest'})}})}
        else if(event.key==='Enter'){event.preventDefault();if(active>=0)choose(active);else if(matches.length===1)choose(0);}
        else if(event.key==='Escape'){event.preventDefault();close();}
    });
    list.addEventListener('pointerdown',event=>event.preventDefault());list.addEventListener('click',event=>{const option=event.target.closest('[data-search-index]');if(option)choose(Number(option.dataset.searchIndex));});
}
function cardHtml(person){
    const self=isSelf(person),selected=person.id===highlightedId,label=relationshipTo(person,people.find(p=>String(p.id)===centerId)||people.find(isSelf)||people[0],people);
    return `<div class="chart-person ${({Masculino:'sex-male',Femenino:'sex-female',Intersexual:'sex-intersex'})[person.sex]||'sex-unknown'} ${self?'chart-self':''} ${relationPath.includes(person.id)?'chart-path':''} ${selected?'chart-selected':''} ${matchesFilters(person,filters)?'':'chart-filter-muted'}">${isDeceased(person)?'<span class="mourning-tag" role="img" aria-label="Fallecido/a" title="Fallecido/a"></span>':''}<button class="chart-profile" type="button" aria-pressed="${selected}" aria-label="Seleccionar a ${esc(person.name)}"><span class="${self?'chart-self-label':selected?'chart-selected-label':'chart-kinship'}">${self?'◎ Yo · punto de partida':selected?'● Persona seleccionada':esc(label)}</span><span class="chart-avatar" title="${esc(person.sex)}" aria-label="${esc(person.sex)}">${person.photo?`<img src="${esc(person.photo)}" alt="${esc(person.name)}" width="40" height="40" loading="lazy">`:esc(person.name.split(' ').slice(0,2).map(n=>n[0]).join(''))}</span><strong>${esc(person.name)}</strong><small>${esc(person.birth?.slice(0,4)||'Sin fecha')} ${person.death?'– '+esc(person.death.slice(0,4)):''}</small></button><div class="chart-card-actions"><button type="button" data-chart-profile aria-label="Ver ficha de ${esc(person.name)}">Ver ficha</button><a data-detail="${person.id}" href="${api().personUrl(person.id)}">Ver detalle ↗</a></div></div>`;
}
function updateSummary(){
    if(!chart||!container)return;
    const cards=[...container.querySelectorAll('.card_cont')];const ids=new Set(cards.map(node=>node.__data__?.data.id).filter(Boolean));
    const matches=people.filter(p=>ids.has(String(p.id))&&matchesFilters(p,filters)).length;
    const edges=new Set(relationPath.slice(1).map((id,i)=>[id,relationPath[i]].sort().join('|')));
    const idsOf=node=>(Array.isArray(node)?node:[node]).filter(Boolean).map(n=>Number(n.data.id));
    container.querySelectorAll('.links_view .link').forEach(link=>{const data=link.__data__;link.classList.toggle('link-spouse',Boolean(data?.spouse));const onPath=idsOf(data?.source).some(a=>idsOf(data?.target).some(b=>edges.has([a,b].sort().join('|'))));link.classList.toggle('link-kinship-path',onPath);});
    const center=people.find(p=>String(p.id)===centerId);
    container.querySelector('#chart-summary').textContent=`${ids.size} personas en esta vista · ${matches} coinciden con los filtros · Centro: ${center?.name||''}. ${filters.generations==='all'?'Todas las generaciones':filters.generations+' generaciones como máximo'}.`;
}
function oldestAncestor(person){return [...ancestorPaths(person,people)].sort((a,b)=>b[1].distance-a[1].distance)[0]?.[0]||person.id;}
function renderKinship(){
    const a=people.find(p=>p.id===relationFrom),b=people.find(p=>p.id===relationTo),result=kinship(b,a,people);
    if(!a||!b)return result;
    container.querySelector('#kinship-result').innerHTML=`<strong class="d-block kinship-label">${esc(b.name)}: ${esc(result.label)}</strong><p class="kinship-explanation">Respecto de ${esc(a.name)}. ${esc(result.explanation||'')}</p><div class="kinship-chain">${result.path.map(id=>`<a data-detail="${id}" href="${api().personUrl(id)}">${esc(people.find(p=>p.id===id)?.name)}</a>`).join('<span aria-hidden="true">→</span>')}</div>`;
    container.querySelector('#kinship-branch').disabled=!result.path.length;
    return result;
}
function setupKinship(){
    const from=container.querySelector('#kinship-from'),to=container.querySelector('#kinship-to');const options=people.map(p=>`<option value="${p.id}">${esc(p.name)}${isSelf(p)?' · Yo':''}</option>`).join('');from.innerHTML=to.innerHTML=options;
    if(!people.some(p=>p.id===relationFrom))relationFrom=(people.find(isSelf)||people[0]).id;if(!people.some(p=>p.id===relationTo))relationTo=relationFrom;
    from.value=relationFrom;to.value=relationTo;
    const compare=()=>{relationFrom=Number(from.value);relationTo=Number(to.value);highlightedId=relationTo;const result=renderKinship();relationPath=result.path;selectionPanel();chart.updateTree({tree_position:'inherit',transition_time:0});return result;};
    from.addEventListener('change',compare);to.addEventListener('change',compare);
    const examples=window.JauFamilyDemo?.examples||[],preset=container.querySelector('#kinship-example');preset.innerHTML+=examples.map((e,i)=>`<option value="${i}">${esc(e.label)}</option>`).join('');
    function fullBranch(id){filters.generations='all';filters.direction='both';syncFilterControls();focus(id,true);}
    preset.addEventListener('change',()=>{if(preset.value==='')return;const e=examples[Number(preset.value)];from.value=e.from;to.value=e.to;compare();fullBranch(e.center);});
    container.querySelector('#kinship-branch').addEventListener('click',()=>{const result=compare();if(result.ancestorId)fullBranch(result.ancestorId);});renderKinship();
}
window.FamilyTreeChart={mount,destroy,selectPerson};
window.dispatchEvent(new Event('family-chart-ready'));
