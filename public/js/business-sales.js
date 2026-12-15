(function(global){
    'use strict';
    const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const api=()=>global.JauBusiness;
    const currency=cents=>new Intl.NumberFormat(window.JauSession?.user?.locale||'es-MX',{style:'currency',currency:'MXN'}).format(cents/100);
    const uid=()=>global.crypto.randomUUID();
    function priceCents(value){
        if(!/^\d{1,8}(?:\.\d{1,2})?$/.test(String(value)))throw new Error('Escribe un precio válido con hasta dos decimales.');
        const [whole,decimal='']=String(value).split('.'),cents=Number(whole)*100+Number(decimal.padEnd(2,'0'));
        if(cents<=0)throw new Error('El precio debe ser mayor que cero.');return cents;
    }
    function saleDraft(state,businessId,lines,method='Efectivo'){
        const business=state.businesses.find(b=>b.id===Number(businessId));
        if(!business)throw new Error('No se encontró el negocio.');
        if(!['Efectivo','Transferencia','Tarjeta'].includes(method))throw new Error('Selecciona un medio de pago.');
        const quantities=new Map();
        for(const line of lines){
            const quantity=Number(line.quantity);if(quantity===0)continue;
            if(!Number.isSafeInteger(quantity)||quantity<1||quantity>9999)throw new Error('Las cantidades deben ser enteros de 1 a 9,999.');
            if(quantities.has(String(line.productId)))throw new Error('Un producto aparece repetido.');quantities.set(String(line.productId),{quantity,unitPrice:line.unitPrice});
        }
        const items=[...quantities].map(([id,{quantity,unitPrice}])=>{
            const p=state.products.find(p=>String(p.id)===id&&p.business===business.id);
            if(!p||!Number.isSafeInteger(p.priceCents)||p.priceCents<=0)throw new Error('Hay un producto no disponible en este negocio.');
            const unitCents=unitPrice===undefined?p.priceCents:priceCents(unitPrice);
            return {productId:p.id,name:p.name,unitCents,quantity,totalCents:unitCents*quantity};
        });
        if(!items.length)throw new Error('Selecciona al menos un producto.');
        const totalCents=items.reduce((sum,p)=>sum+p.totalCents,0);
        if(!Number.isSafeInteger(totalCents)||totalCents>99999999900)throw new Error('El total de la venta supera el importe permitido.');
        return {business:business.id,businessName:business.name,items,totalCents,method};
    }
    function createSale(state,businessId,lines,method,metadata={}){
        const draft=saleDraft(state,businessId,lines,method),id=uid(),movementId=uid(),now=new Date();
        const date=metadata.date||global.JauDates.today();
        if(global.JauClosings?.blocks(state,businessId,date))throw new Error('La fecha pertenece a un corte existente. Registra la venta fuera de ese período.');
        if(date.length!==10||!global.JauDates.bounds(date)||date>global.JauDates.today())throw new Error('Selecciona una fecha válida para la venta, sin fechas futuras.');
        const sale={...draft,id,movementId,folio:'V-'+id.slice(0,8).toUpperCase(),date,createdAt:now.toISOString()};
        const movement={id:movementId,saleId:id,date:sale.date,business:sale.business,type:'income',amount:sale.totalCents/100,
            concept:metadata.concept?.trim()||'Venta '+sale.folio,category:'Ventas',method:sale.method,notes:[sale.items.map(p=>p.quantity+' × '+p.name).join(', '),metadata.notes?.trim()].filter(Boolean).join('\n')};
        return {sale,next:{...state,sales:[...(state.sales||[]),sale],movements:[...state.movements,movement]}};
    }
    function productForm(businessId,productId){
        const state=api().getState(),business=state.businesses.find(b=>b.id===Number(businessId));if(!business)return;
        const product=state.products.find(p=>p.id===productId&&p.business===business.id);
        api().modal(product?'Editar producto':'Nuevo producto',`<form id="product-form" class="business-form"><input type="hidden" name="business" value="${business.id}"><input type="hidden" name="productId" value="${esc(product?.id||'')}"><p>${esc(business.name)}</p><label class="field">Nombre del producto<input class="form-control" name="name" required maxlength="160" value="${esc(product?.name||'')}" placeholder="Ej. Café americano"></label><label class="field">Precio de venta (MXN)<input class="form-control" name="price" type="number" min="0.01" max="99999999.99" step="0.01" required value="${product?(product.priceCents/100).toFixed(2):''}"></label><button class="btn button" type="submit">Guardar producto</button></form>`);
    }
    function render(businessId){
        const state=api().getState(),b=state.businesses.find(b=>b.id===Number(businessId));
        if(!b)return '<section class="card empty"><h1>Negocio no encontrado</h1><a href="'+api().businessesUrl+'" data-go="negocios">Volver a negocios</a></section>';
        const products=state.products.filter(p=>p.business===b.id),sales=state.sales.filter(s=>s.business===b.id).slice().reverse(),movements=state.movements.filter(m=>m.business===b.id).slice().sort((a,b)=>b.date.localeCompare(a.date));
        const income=movements.filter(m=>m.type==='income').reduce((sum,m)=>sum+m.amount,0),expense=movements.filter(m=>m.type==='expense').reduce((sum,m)=>sum+m.amount,0);
        return `<a class="text-link" href="${api().businessesUrl}" data-go="negocios">← Volver a negocios</a><section class="page-heading business-detail-heading"><div><span class="eyebrow">${esc(b.type)}</span><h1>${esc(b.name)}</h1><p>${esc(b.description)}</p>${b.imageUrl?`<img class="business-cover" src="${esc(b.imageUrl)}" alt="${esc(b.name)}">`:""}<button class="btn button secondary" data-business-image="${b.id}">${b.imageUrl?"Cambiar imagen":"Subir imagen"}</button></div><div class="business-actions"><button class="btn button secondary" data-register-movement="${b.id}">＋ Registrar movimiento</button><button class="btn button" data-new-sale="${b.id}" ${products.length?'':'disabled'}>Nueva venta</button></div></section>
        <div class="stats commerce-stats"><div class="stat"><div class="stat-top">Ingresos</div><div class="stat-value">${currency(Math.round(income*100))}</div></div><div class="stat"><div class="stat-top">Gastos</div><div class="stat-value">${currency(Math.round(expense*100))}</div></div><div class="stat"><div class="stat-top">Balance</div><div class="stat-value">${currency(Math.round((income-expense)*100))}</div></div></div>
        ${global.JauVisualCollaboration?.businessSection(b)||''}
        <section class="card"><div class="card-head"><div><h2>Productos para venta</h2><p>Catálogo y precios de ${esc(b.name)}.</p></div><button class="btn button secondary" data-new-product="${b.id}">＋ Agregar producto</button></div>${products.length?`<div class="product-grid">${products.map(p=>`<article class="product-card"><span class="eyebrow">PRODUCTO</span><h3>${esc(p.name)}</h3><strong class="product-price">${currency(p.priceCents)}</strong><button class="text-link" data-edit-product="${esc(p.id)}" data-product-business="${b.id}">Editar nombre o precio</button></article>`).join('')}</div>`:'<div class="empty"><h3>Agrega tu primer producto</h3><p>Registra su nombre y precio para comenzar a vender y generar tickets.</p></div>'}</section>
        <section class="card commerce-section"><div class="card-head"><div><h2>Ventas y tickets</h2><p>Consulta las ventas y vuelve a descargar o compartir sus tickets.</p></div><span class="badge">${sales.length} ventas</span></div>${sales.length?`<div class="table-wrap"><table><thead><tr><th>VENTA / FECHA</th><th>PRODUCTOS</th><th>TOTAL</th><th>TICKET</th></tr></thead><tbody>${sales.map(s=>`<tr><td><strong>${esc(s.folio)}</strong><small>${global.JauDates.format(s.date)}</small></td><td>${s.items.map(p=>esc(p.quantity+' × '+p.name)).join('<br>')}</td><td>${currency(s.totalCents)}</td><td><div class="business-actions"><button class="btn button secondary" data-ticket="${s.id}">Descargar PDF</button><button class="btn button secondary" data-share-ticket="${s.id}">Compartir</button></div></td></tr>`).join('')}</tbody></table></div>`:'<div class="empty">Aún no hay ventas registradas.</div>'}</section>
        ${global.JauClosings?.panel(b.id)||''}<section class="card commerce-section"><div class="card-head"><div><h2>Movimientos del negocio</h2><p>Ingresos y gastos de todas las fechas.</p></div><button class="btn button secondary" data-register-movement="${b.id}">＋ Registrar movimiento</button></div>${api().movementTable(movements)}</section>`;
    }
    function saleLines(products){
        return `<div class="sale-lines">${products.map(p=>`<div class="sale-line"><span class="sale-product-name"><strong>${esc(p.name)}</strong><small>Catálogo: ${currency(p.priceCents)}</small></span><label class="field sale-input">Cantidad<input class="form-control sale-quantity" type="number" name="quantity-${p.id}" data-sale-product="${esc(p.id)}" min="0" max="9999" step="1" value="0" aria-label="Cantidad de ${esc(p.name)}"></label><label class="field sale-input">Precio unitario<input class="form-control" type="number" data-sale-price="${esc(p.id)}" name="price-${p.id}" min="0.01" max="99999999.99" step="0.01" value="${(p.priceCents/100).toFixed(2)}" aria-label="Precio de venta de ${esc(p.name)}"></label></div>`).join('')}</div><p class="form-note">Puedes ajustar el precio para esta venta. El catálogo y los tickets anteriores conservan sus precios.</p>`;
    }
    function collectLines(form){return [...form.querySelectorAll('[data-sale-product]')].map(el=>({productId:el.dataset.saleProduct,quantity:el.value,unitPrice:el.closest('.sale-line').querySelector('[data-sale-price]').value}));}
    function movementFields(){return `<section class="field full movement-sale-options"><label class="sale-ticket-option"><input type="checkbox" name="saleTicket" value="1"> Registrar esta entrada como venta y generar ticket</label><p class="form-note">El ticket quedará vinculado a la venta y a este ingreso.</p><div data-movement-products hidden></div></section>`;}
    function updateTotal(form){
        try{
            const draft=saleDraft(api().getState(),Number(form.elements.business.value),collectLines(form),form.elements.method.value);
            const total=form.querySelector('#sale-total');if(total)total.textContent=currency(draft.totalCents);
            if(form.id==='movement-form')form.elements.amount.value=(draft.totalCents/100).toFixed(2);
        }catch{
            const total=form.querySelector('#sale-total');if(total)total.textContent=currency(0);
            if(form.id==='movement-form')form.elements.amount.value='';
        }
    }
    function initMovement(form){
        if(!form?.querySelector)return;
        const checkbox=form.elements.saleTicket,section=form.querySelector('.movement-sale-options'),container=form.querySelector('[data-movement-products]');if(!checkbox)return;
        function sync(reset=false){
            const income=form.elements.type.value==='income',products=api().getState().products.filter(p=>p.business===Number(form.elements.business.value));
            section.hidden=!income;if(!income)checkbox.checked=false;
            checkbox.disabled=!income||!products.length;
            if(!products.length)checkbox.checked=false;
            if(reset||!container.innerHTML)container.innerHTML=products.length?saleLines(products)+'<div class="sale-total" aria-live="polite"><span>Total de productos</span><strong id="sale-total">'+currency(0)+'</strong></div>':'<p class="form-note">Agrega productos desde la vista de este negocio para registrar una venta con ticket.</p>';
            const enabled=income&&checkbox.checked;
            container.hidden=!enabled&&products.length>0;
            container.querySelectorAll('input').forEach(input=>input.disabled=!enabled);
            form.elements.amount.readOnly=enabled;
            form.elements.category.disabled=enabled;
            if(enabled){form.elements.category.value='Ventas';if(!form.elements.concept.value)form.elements.concept.value='Venta de productos';updateTotal(form);}
        }
        checkbox.addEventListener('change',()=>sync());form.elements.type.addEventListener('change',()=>sync());form.elements.business.addEventListener('change',()=>sync(true));sync(true);
    }
    function submitMovement(form){
        if(!form.elements.saleTicket?.checked)return false;
        try{
            if(form.elements.type.value!=='income')throw new Error('Solo las entradas por venta pueden generar este ticket.');
            if(form.dataset.submitting==='1')return true;
            const data=Object.fromEntries(new FormData(form));
            const result=createSale(api().getState(),Number(data.business),collectLines(form),data.method,{date:data.date,concept:data.concept,notes:data.notes});
            api().commitForm(form,result.next,()=>ticketReady(result.sale));
        }catch(error){delete form.dataset.submitting;api().toast(error.message);}
        return true;
    }
    function saleForm(businessId){
        const state=api().getState(),b=state.businesses.find(b=>b.id===Number(businessId)),products=state.products.filter(p=>p.business===Number(businessId));if(!b||!products.length)return;
        api().modal('Nueva venta',`<form id="sale-form" class="business-form"><input type="hidden" name="business" value="${b.id}"><p>${esc(b.name)} · Precios en MXN</p>${saleLines(products)}<label class="field">Medio de pago<select class="form-select" name="method"><option>Efectivo</option><option>Transferencia</option><option>Tarjeta</option></select></label><div class="sale-total" aria-live="polite"><span>Total de productos</span><strong id="sale-total">${currency(0)}</strong></div><p class="form-note">Al confirmar se guardará la venta y se registrará un ingreso en este negocio.</p><button class="btn button" type="submit">Confirmar venta y crear ticket</button></form>`);
    }
    function createTicket(sale,JsPDF=global.jspdf?.jsPDF){
        if(!JsPDF)throw new Error('No se pudo cargar el generador de PDF. Recarga la página.');
        const doc=new JsPDF({unit:'mm',format:'a5',compress:false}),width=148,height=210,margin=12,right=width-margin;let y=0;
        const text=value=>String(value).replace(/[\r\n\t]+/g,' ').replace(/[\u0000-\u001f]/g,'');
        const lineHeight=4.5;
        function header(continued=false){
            doc.setFillColor(33,63,91);doc.rect(0,0,width,5,'F');doc.setTextColor(33,63,91);doc.setFont('helvetica','bold');doc.setFontSize(15);
            const name=doc.splitTextToSize(text(sale.businessName),right-margin);doc.text(name,margin,16);y=18+name.length*6;
            doc.setTextColor(80,94,108);doc.setFont('helvetica','normal');doc.setFontSize(9);doc.text('TICKET DE VENTA'+(continued?' - CONTINUACIÓN':''),margin,y);y+=6;
            doc.text(text(sale.folio),margin,y);doc.text(global.JauDates.format(sale.date),right,y,{align:'right'});y+=8;
            doc.setDrawColor(210,220,228);doc.line(margin,y,right,y);y+=6;
            doc.setFont('helvetica','bold');doc.setFontSize(8);doc.text('PRODUCTO',margin,y);doc.text('CANT.',88,y,{align:'right'});doc.text('PRECIO',111,y,{align:'right'});doc.text('IMPORTE',right,y,{align:'right'});y+=6;
        }
        function nextPage(){doc.addPage();header(true);}
        header();
        for(const item of sale.items){
            doc.setFont('helvetica','normal');doc.setFontSize(9);const lines=doc.splitTextToSize(text(item.name),65);let offset=0,first=true;
            const rowHeight=lines.length*lineHeight+3;
            if(y+rowHeight>height-25&&rowHeight<height-85)nextPage();
            while(offset<lines.length){
                if(y>height-25)nextPage();
                const count=Math.max(1,Math.floor((height-25-y)/lineHeight)),part=lines.slice(offset,offset+count);
                doc.setFont('helvetica','normal');doc.setFontSize(9);doc.setTextColor(35,48,62);doc.text(part,margin,y);
                if(first){doc.text(String(item.quantity),88,y,{align:'right'});doc.text(currency(item.unitCents),111,y,{align:'right'});doc.text(currency(item.totalCents),right,y,{align:'right'});first=false;}
                y+=part.length*lineHeight;offset+=part.length;if(offset<lines.length)nextPage();
            }
            y+=3;doc.setDrawColor(232,237,241);doc.line(margin,y-5,right,y-5);
        }
        if(y>height-30)nextPage();y+=5;doc.setFont('helvetica','bold');doc.setFontSize(12);doc.text('TOTAL MXN',margin,y);doc.text(currency(sale.totalCents),right,y,{align:'right'});
        const count=doc.getNumberOfPages();for(let page=1;page<=count;page++){doc.setPage(page);doc.setTextColor(100,112,125);doc.setFont('helvetica','normal');doc.setFontSize(8);doc.text(`${page} / ${count}`,right,height-9,{align:'right'});}
        doc.setProperties({title:'Ticket '+sale.folio,subject:'Productos vendidos',author:sale.businessName});return doc;
    }
    function ticket(saleId,share=false){
        const sale=api().getState().sales.find(s=>s.id===saleId);if(!sale){api().toast('No se encontró la venta.');return;}
        try{
            const doc=createTicket(sale),filename='ticket-'+sale.folio+'.pdf';
            if(share){
                const file=new File([doc.output('blob')],filename,{type:'application/pdf'});
                if(global.navigator.canShare?.({files:[file]})&&global.navigator.share){
                    global.navigator.share({files:[file],title:'Ticket '+sale.folio}).catch(error=>{if(error.name!=='AbortError'){doc.save(filename);api().toast('Se descargó el PDF para que puedas compartirlo.');}});return;
                }
                api().toast('Se descargó el PDF para que puedas compartirlo.');
            }
            doc.save(filename);
        }catch(error){api().toast(error.message);}
    }
    function ticketReady(sale){api().modal('Venta registrada',`<section class="ticket-ready"><span class="eyebrow">${esc(sale.folio)}</span><h2>${currency(sale.totalCents)}</h2><p>El ingreso ya está registrado en ${esc(sale.businessName)}.</p><div class="business-actions"><button class="btn button" data-ticket="${sale.id}">Descargar ticket PDF</button><button class="btn button secondary" data-share-ticket="${sale.id}">Compartir ticket</button></div></section>`);}
    global.JauCommerce={render,productForm,saleForm,priceCents,saleDraft,createSale,createTicket,movementFields,initMovement,submitMovement};
    global.document?.addEventListener('click',event=>{
        const el=event.target.closest('[data-open-business],[data-register-movement],[data-new-product],[data-edit-product],[data-new-sale],[data-ticket],[data-share-ticket]');if(!el)return;event.preventDefault();
        if(el.dataset.openBusiness){api().open(Number(el.dataset.openBusiness));return;}
        if(el.dataset.registerMovement){api().movementForm(Number(el.dataset.registerMovement));return;}
        if(el.dataset.newProduct){productForm(Number(el.dataset.newProduct));return;}
        if(el.dataset.editProduct){productForm(Number(el.dataset.productBusiness),el.dataset.editProduct);return;}
        if(el.dataset.newSale){saleForm(Number(el.dataset.newSale));return;}
        if(el.dataset.ticket){ticket(el.dataset.ticket);return;}
        if(el.dataset.shareTicket)ticket(el.dataset.shareTicket,true);
    });
    global.document?.addEventListener('input',event=>{
        if(!event.target.matches('[data-sale-product],[data-sale-price]'))return;updateTotal(event.target.closest('form'));
    });
    global.document?.addEventListener('submit',event=>{
        const form=event.target;if(!['product-form','sale-form'].includes(form.id))return;event.preventDefault();
        try{
            const data=Object.fromEntries(new FormData(form)),state=api().getState(),business=Number(data.business);
            if(!state.businesses.some(b=>b.id===business))throw new Error('No se encontró el negocio.');
            if(form.id==='product-form'){
                const name=data.name.trim();if(!name||name.length>160)throw new Error('Escribe un nombre de hasta 160 caracteres.');
                const price=priceCents(data.price),existing=state.products.find(p=>p.id===data.productId&&p.business===business);
                if(data.productId&&!existing)throw new Error('No se encontró el producto.');
                const product={id:existing?.id||uid(),business,name,priceCents:price},products=existing?state.products.map(p=>p.id===existing.id?product:p):[...state.products,product];
                api().commitForm(form,{...state,products},()=>api().toast('Producto guardado.'));
            }else{
                if(form.dataset.submitting==='1')return;
                const result=createSale(state,business,collectLines(form),data.method);
                api().commitForm(form,result.next,()=>ticketReady(result.sale));
            }
        }catch(error){delete form.dataset.submitting;api().toast(error.message);}
    });
})(globalThis);
