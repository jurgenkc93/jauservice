(function(global){
    const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money=n=>new Intl.NumberFormat(window.JauSession?.user?.locale||'es-MX',{style:'currency',currency:'MXN'}).format(n/100),api=()=>global.JauBusiness;
    function opening(state,business,start,end,openingCash){
        if(!global.JauDates.bounds(start)||start.length!==10||!global.JauDates.bounds(end)||end.length!==10||start>end||end>global.JauDates.today())throw new Error('Selecciona un período válido, sin fechas futuras.');
        if(state.closings.some(c=>c.business===business&&c.start<=end&&c.end>=start))throw new Error('El período se cruza con un corte existente.');
        const rows=state.movements.filter(m=>m.business===business&&m.date>=start&&m.date<=end);
        const sum=(type,cash=false)=>rows.filter(m=>m.type===type&&(!cash||m.method==='Efectivo')).reduce((s,m)=>s+Math.round(m.amount*100),0);
        return {id:crypto.randomUUID(),business,start,end,status:'open',openingCash,income:sum('income'),expense:sum('expense'),expectedCash:openingCash+sum('income',true)-sum('expense',true),movementIds:rows.map(m=>m.id),createdAt:new Date().toISOString()};
    }
    function panel(business){
        const rows=api().getState().closings.filter(c=>c.business===business).slice().reverse();
        return `<section class="card commerce-section"><div class="card-head"><div><h2>Cortes del negocio</h2><p>Abierto → Cerrado → Revisado. Los cortes conservan sus movimientos y totales.</p></div><button class="btn button secondary" data-new-closing="${business}">Generar corte</button></div>${rows.length?`<div class="table-wrap"><table><thead><tr><th>PERÍODO</th><th>ESTADO</th><th>INGRESOS / GASTOS</th><th>EFECTIVO</th><th>ACCIONES</th></tr></thead><tbody>${rows.map(c=>`<tr><td>${esc(c.start)}<br>${esc(c.end)}</td><td><span class="closing-status closing-${c.status}">${({open:'Abierto',closed:'Cerrado',reviewed:'Revisado'})[c.status]}</span></td><td>${money(c.income)} / ${money(c.expense)}<small>${c.movementIds.length} movimientos</small></td><td>Esperado: ${money(c.expectedCash)}${c.actualCash!==undefined?'<small>Contado: '+money(c.actualCash)+' · Diferencia: '+money(c.actualCash-c.expectedCash)+'</small>':''}</td><td>${c.status==='open'?`<button class="btn button secondary" data-close-closing="${c.id}">Cerrar corte</button>`:c.status==='closed'?`<button class="btn button secondary" data-review-closing="${c.id}">Marcar revisado</button>`:'Revisado'}</td></tr>`).join('')}</tbody></table></div>`:'<div class="empty">Aún no hay cortes.</div>'}</section>`;
    }
    function cents(value){if(!/^\d{1,9}(\.\d{1,2})?$/.test(value))throw new Error('Escribe un importe válido, con hasta dos decimales.');return Math.round(Number(value)*100);}
    function blocks(state,business,date){return state.closings.some(c=>c.business===Number(business)&&c.start<=date&&c.end>=date);}
    global.JauClosings={opening,panel,blocks};
    document.addEventListener('click',event=>{
        const button=event.target.closest('[data-new-closing],[data-close-closing],[data-review-closing]');if(!button)return;event.preventDefault();
        const state=api().getState();
        if(button.dataset.newClosing){api().modal('Generar corte',`<form id="closing-create" class="business-form"><input type="hidden" name="business" value="${Number(button.dataset.newClosing)}"><label class="field">Desde<input class="form-control" type="date" name="start" value="${global.JauDates.today()}" required></label><label class="field">Hasta<input class="form-control" type="date" name="end" value="${global.JauDates.today()}" required></label><label class="field">Fondo inicial en efectivo (MXN)<input class="form-control" type="number" step="0.01" min="0" name="opening" value="0.00" required></label><p class="form-note">Se incluirán los movimientos del período. No se admitirán nuevos movimientos dentro de este corte; registra ajustes en una fecha posterior.</p><button class="btn button">Crear corte abierto</button></form>`);}
        if(button.dataset.closeClosing){const c=state.closings.find(c=>c.id===button.dataset.closeClosing);if(c?.status==='open')api().modal('Cerrar corte',`<form id="closing-close" class="business-form"><input type="hidden" name="closingId" value="${c.id}"><p>Efectivo esperado: ${money(c.expectedCash)}</p><label class="field">Efectivo contado (MXN)<input class="form-control" name="actual" type="number" min="0" step="0.01" required></label><button class="btn button">Confirmar cierre</button></form>`);}
        if(button.dataset.reviewClosing){const c=state.closings.find(c=>c.id===button.dataset.reviewClosing);if(c?.status==='closed'){button.disabled=true;try{const result=api().commit({...state,closings:state.closings.map(x=>x.id===c.id?{...x,status:'reviewed',reviewedAt:new Date().toISOString()}:x)});if(result?.then)result.then(()=>api().toast('Corte revisado.'),e=>{button.disabled=false;api().toast(e.message);});else api().toast('Corte revisado.');}catch(e){button.disabled=false;api().toast(e.message);}}}
    });
    document.addEventListener('submit',event=>{
        const form=event.target;if(!['closing-create','closing-close'].includes(form.id))return;event.preventDefault();
        try{
            const d=Object.fromEntries(new FormData(form)),state=api().getState();
            if(form.id==='closing-create'){
                const business=Number(d.business);if(!state.businesses.some(b=>b.id===business))throw new Error('Negocio no encontrado.');
                const c=opening(state,business,d.start,d.end,cents(d.opening));api().commitForm(form,{...state,closings:[...state.closings,c]});
            }else{
                const c=state.closings.find(c=>c.id===d.closingId);if(c?.status!=='open')throw new Error('El corte ya no está abierto.');
                api().commitForm(form,{...state,closings:state.closings.map(x=>x.id===c.id?{...x,status:'closed',actualCash:cents(d.actual),closedAt:new Date().toISOString()}:x)});
            }
        }catch(error){api().toast(error.message);}
    });
})(globalThis);
