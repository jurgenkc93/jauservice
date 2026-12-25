// Only run against tests/serve-browser-tests.php (isolated DB, port 18080).
const assert=require('node:assert/strict');
const {chromium}=require('playwright-core');
const accounts=JSON.parse(require('fs').readFileSync('tmp/browser-test-accounts.json','utf8'));
const base='http://127.0.0.1:18080',password='MiClaveSegura2026',email=accounts.adminEmail;
const chrome=process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe';
const edge=process.env.TEST_EDGE||'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
async function loginAdmin(page,address){
    await page.goto(base+'/login');
    await page.locator('#account-login [name=email]').fill(address);
    await page.locator('#account-login [name=password]').fill(password);
    await page.locator('#account-login button').click();await page.waitForURL('**/inicio');
}
async function snapshot(page){return page.evaluate(async()=>{const r=await fetch('/api/business-workspace',{headers:{Accept:'application/json'}});if(!r.ok)throw new Error('Cannot read business workspace');return r.json();});}
async function submit(page,form){await page.locator(form+' button').click();await page.waitForFunction(()=>!document.querySelector('dialog[open]'));}
async function importData(page){
    await page.locator('[data-business-sync=import]').click();
    await page.locator('#business-import-form [name=source]').selectOption('raices-demo-v1');
    await page.locator('#business-import-form button').click();
    await page.waitForFunction(()=>document.querySelector('#modal-title')?.textContent==='Resultado de importación de negocios');
    const report=await page.locator('#modal-body').innerText();await page.locator('#modal .icon-button').click();return report;
}
(async()=>{
    let first,second,page;
    try{
        first=await chromium.launch({executablePath:chrome,headless:true});
        const context=await first.newContext({acceptDownloads:true});page=await context.newPage();page.setDefaultTimeout(15000);
        await context.route('https://fonts.googleapis.com/**',route=>route.abort());
        const errors=[];page.on('pageerror',e=>errors.push(e.message));
        await loginAdmin(page,email);await page.goto(base+'/negocios');
        await page.locator('[data-action=business]').click();
        await page.locator('#business-form [name=name]').fill('Negocio en servidor');await page.locator('#business-form [name=description]').fill('Prueba de persistencia');
        await submit(page,'#business-form');
        let state=await snapshot(page);assert.equal(state.businesses.length,1);const business=state.businesses[0].id;
        await page.locator('[data-business-image]').first().click();
        await page.locator('#business-image-form [name=image]').setInputFiles({name:'negocio.png',mimeType:'image/png',buffer:Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=','base64')});
        await page.locator('#business-image-preview').waitFor();await page.locator('#business-image-form button[type=submit]').click();await page.waitForFunction(()=>!document.querySelector('dialog[open]'));
        const imageUrl=(await snapshot(page)).businesses[0].imageUrl;assert.ok(imageUrl);
        assert.equal((await context.request.get(base+imageUrl)).status(),200);
        await page.reload();await page.locator('.business-cover').first().waitFor();
        await page.locator(`[data-open-business="${business}"]`).click();
        await page.locator('[data-new-product]').click();
        await page.locator('#product-form [name=name]').fill('Producto original');await page.locator('#product-form [name=price]').fill('19.99');await submit(page,'#product-form');
        await page.locator('[data-new-sale]').click();await page.locator('[data-sale-product]').fill('2');await page.locator('[data-sale-price]').fill('12.34');
        await page.locator('#sale-form button').click();await page.waitForURL('**/movimientos/*/ticket?*');
        assert.equal(await page.locator('h1').textContent(),'Ticket de venta');
        assert.match(await page.locator('.item').innerText(),/Producto original/);
        state=await snapshot(page);assert.equal(state.sales.length,1);assert.equal(state.movements.length,1);assert.equal(state.sales[0].totalCents,2468);
        const sale=state.sales[0];assert.equal(sale.movementId,state.movements[0].id);
        const [download]=await Promise.all([page.waitForEvent('download'),page.locator('#download').click()]);
        assert.match(download.suggestedFilename(),/^ticket-V-.*\.pdf$/);await page.locator('#back').click();
        assert.equal((await snapshot(page)).movements.length,1);
        await page.locator('[data-edit-product]').click();await page.locator('#product-form [name=name]').fill('Producto actualizado');await page.locator('#product-form [name=price]').fill('35.00');await submit(page,'#product-form');
        state=await snapshot(page);assert.equal(state.products[0].priceCents,3500);assert.equal(state.sales[0].items[0].name,'Producto original');
        await page.locator('[data-register-movement]').first().click();await page.locator('#movement-form [name=type]').selectOption('expense');
        await page.locator('#movement-form [name=amount]').fill('10.00');await page.locator('#movement-form [name=concept]').fill('Gasto del servidor');await page.locator('#movement-form button').click();
        await page.waitForURL('**/movimientos/*/ticket?*');
        assert.equal(await page.locator('h1').textContent(),'Ticket de salida');
        await page.locator('#back').click();
        await page.locator('[data-new-closing]').click();await page.locator('#closing-create [name=opening]').fill('100.00');await submit(page,'#closing-create');
        state=await snapshot(page);assert.equal(state.closings[0].expectedCash,11468);assert.equal(state.closings[0].movementIds.length,2);
        await page.locator('[data-close-closing]').click();await page.locator('#closing-close [name=actual]').fill('114.00');await submit(page,'#closing-close');
        await page.locator('[data-review-closing]').click();await page.waitForFunction(()=>JauBusiness.getState().closings[0]?.status==='reviewed');
        await page.locator('[data-register-movement]').first().click();await page.locator('#movement-form [name=amount]').fill('1');await page.locator('#movement-form [name=concept]').fill('Bloqueado por corte');
        await page.locator('#movement-form button').click();await page.waitForFunction(()=>document.querySelector('#toast')?.textContent.includes('corte existente'));
        assert.equal((await snapshot(page)).movements.length,2);await page.locator('#modal .icon-button').click();
        const beforeEdit=await snapshot(page);
        await page.setViewportSize({width:360,height:800});
        await page.locator('.business-detail-heading [data-edit-business]').click();
        assert.equal(await page.inputValue('#business-form [name=name]'),'Negocio en servidor');
        assert.equal(await page.inputValue('#business-form [name=description]'),'Prueba de persistencia');
        await page.fill('#business-form [name=name]','Proyecto renovado');
        await page.selectOption('#business-form [name=type]','Trabajo independiente');
        await page.fill('#business-form [name=description]','Descripción actualizada');
        await submit(page,'#business-form');
        await page.reload();
        await page.getByRole('heading',{name:'Proyecto renovado',exact:true}).waitFor();
        const afterEdit=await snapshot(page);
        assert.deepEqual(afterEdit.businesses,[{...beforeEdit.businesses[0],name:'Proyecto renovado',type:'Trabajo independiente',description:'Descripción actualizada'}]);
        for(const key of ['products','sales','movements','closings'])assert.deepEqual(afterEdit[key],beforeEdit[key]);
        await page.setViewportSize({width:1440,height:900});
        await page.goto(base+'/negocios');
        await page.locator('[data-edit-business]').click();await page.locator('#business-form [name=name]').fill('Negocio actualizado');await submit(page,'#business-form');
        const original=await page.evaluate(()=>{
            const state={people:[],businesses:[{id:7,name:'Negocio importado',type:'Negocio',description:'Original del navegador',icon:'▦'}],
                products:[{id:'old-product',business:7,name:'Producto antiguo',priceCents:1000}],
                sales:[{id:'old-sale',business:7,businessName:'Negocio importado',movementId:'old-income',date:'2026-12-01',method:'Efectivo',folio:'V-HISTORICO',totalCents:1000,
                    items:[{productId:'old-product',name:'Nombre histórico',unitCents:1000,quantity:1,totalCents:1000}]}],
                movements:[{id:'old-income',business:7,date:'2026-12-01',type:'income',amount:10,concept:'Ingreso histórico',category:'Ventas',method:'Efectivo',notes:'',saleId:'old-sale'}],
                closings:[{id:'old-closing',business:7,start:'2026-12-01',end:'2026-12-01',status:'reviewed',openingCash:0,income:1000,expense:0,expectedCash:1000,actualCash:1000,movementIds:['old-income']}]};
            const raw=JSON.stringify(state);localStorage.setItem('raices-demo-v1',raw);return raw;
        });
        assert.match(await importData(page),/1 negocios nuevos/);assert.match(await importData(page),/0 negocios nuevos; 1 ya importados/);
        state=await snapshot(page);assert.equal(state.businesses.length,2);assert.equal(state.sales.length,2);assert.equal(state.movements.length,3);assert.equal(state.closings.length,2);
        assert.equal(state.sales[1].items[0].name,'Nombre histórico');assert.equal(state.sales[1].folio,'V-HISTORICO');
        assert.equal(await page.evaluate(()=>localStorage.getItem('raices-demo-v1')),original);
        await page.goto(base+'/login');await page.locator('[data-collaborate=logout]').click();await page.waitForSelector('#headline');await first.close();first=null;
        second=await chromium.launch({executablePath:edge,headless:true});const other=await second.newContext();page=await other.newPage();page.setDefaultTimeout(15000);
        await other.route('https://fonts.googleapis.com/**',route=>route.abort());
        await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(email);await page.locator('#account-login [name=password]').fill(password);await page.locator('#account-login button').click();await page.waitForURL('**/inicio');
        await page.goto(base+'/negocios');await page.getByRole('heading',{name:'Negocio actualizado',exact:true}).waitFor();await page.getByRole('heading',{name:'Negocio importado',exact:true}).waitFor();
        state=await snapshot(page);assert.equal(state.businesses[0].imageUrl,imageUrl);assert.equal((await other.request.get(base+imageUrl)).status(),200);assert.equal(state.sales.length,2);assert.equal(state.movements.length,3);assert.equal(state.products[0].priceCents,3500);assert.equal(state.closings[0].status,'reviewed');
        await page.locator(`[data-open-business="${business}"]`).click();await page.getByRole('button',{name:'Descargar PDF',exact:true}).waitFor();await page.getByText('Producto original',{exact:false}).first().waitFor();
        const stranger=await second.newContext();await stranger.route('https://fonts.googleapis.com/**',route=>route.abort());
        const outsider=await stranger.newPage();await loginAdmin(outsider,accounts.otherAdminEmail);await outsider.goto(base+'/negocios');
        const privateState=await snapshot(outsider);assert.equal((await stranger.request.get(base+imageUrl)).status(),404);assert.equal(privateState.businesses.length,0);assert.equal(privateState.sales.length,0);
        assert.equal((await stranger.request.get(base+'/api/business-sales/'+sale.id,{headers:{Accept:'application/json'}})).status(),404);
        assert.deepEqual(errors,[]);
        console.log('Business browser persistence passed: SQL projects/products/sales/income/expenses/cuts, price snapshots, PDF without extra income, closed-period protection, business editing, repeatable browser import preserving originals, Chrome logout -> Edge and private accounts.');
    }catch(error){if(page&&!page.isClosed())console.error('Business browser failure:',page.url(),await page.locator('#toast').textContent().catch(()=>''),await page.locator('#modal-body').innerText().catch(()=>''));throw error;}
    finally{await first?.close();await second?.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
