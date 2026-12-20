// Requires the disposable tests/serve-browser-tests.php server.
const assert=require('node:assert/strict'),fs=require('node:fs');
const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080';
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        const context=await browser.newContext(),page=await context.newPage();page.setDefaultTimeout(15000);
        const errors=[];page.on('pageerror',error=>errors.push(error.message));
        await page.route('https://fonts.googleapis.com/**',route=>route.abort());
        fs.mkdirSync('tmp/browser-test-receipts',{recursive:true});
        const accounts=JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
        await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(accounts.superadminEmail);await page.locator('#account-login [name=password]').fill('MiClaveSegura2026');await page.locator('#account-login button').click();await page.waitForURL('**/inicio');
        await page.goto(base+'/inicio');await page.locator('.dashboard-stats').waitFor();
        assert.equal(await page.locator('[data-action=movement]').isDisabled(),true);
        await page.goto(base+'/negocios');await page.locator('[data-action=business]').click();
        await page.locator('#business-form [name=name]').fill('Negocio de vista general');await page.locator('#business-form [name=description]').fill('Prueba de movimientos desde inicio');
        await page.locator('#business-form button').click();await page.waitForFunction(()=>!document.querySelector('dialog[open]'));
        await page.goto(base+'/inicio');
        for(const [type,amount,concept] of [['income','100.00','Ingreso desde vista general'],['expense','25.00','Egreso desde vista general']]){
            await page.locator('[data-action=movement]').click();
            await page.locator('#movement-form [name=type]').selectOption(type);await page.locator('#movement-form [name=amount]').fill(amount);await page.locator('#movement-form [name=concept]').fill(concept);
            const [response]=await Promise.all([page.waitForResponse(response=>response.url().endsWith('/api/business-workspace')&&response.request().method()==='PUT'),page.locator('#movement-form button').click()]);
            assert.equal(response.status(),200,await response.text());
            await page.waitForURL('**/movimientos/*/ticket?*');
            assert.equal(await page.locator('h1').textContent(),type==='income'?'Ticket de entrada':'Ticket de salida');
            assert.ok((await page.locator('article').innerText()).includes(concept));
            assert.equal(await page.locator('footer b').innerText(),'$'+amount);
            for(const width of [360,768,1440]){
                await page.setViewportSize({width,height:800});
                assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
                await page.screenshot({path:'tmp/browser-test-receipts/'+type+width+'.png'});
            }
            const [download]=await Promise.all([page.waitForEvent('download'),page.locator('#download').click()]);
            assert.match(download.suggestedFilename(),type==='income'?/^ticket-E-\d+\.pdf$/:/^ticket-S-\d+\.pdf$/);
            await download.saveAs('tmp/browser-test-receipts/'+type+'.pdf');
            await page.locator('#back').click();
            assert.equal(new URL(page.url()).pathname,'/inicio');
        }
        await page.reload();await page.locator('.dashboard-stats').waitFor();
        for(const [label,value] of [['Ingresos del mes','100.00'],['Egresos del mes','25.00'],['Balance del mes','75.00']]){
            const card=page.locator('.dashboard-stats .stat').filter({hasText:label});assert.ok((await card.locator('.stat-value').innerText()).includes(value));
        }
        const state=await (await context.request.get(base+'/api/business-workspace',{headers:{Accept:'application/json'}})).json();assert.equal(state.movements.length,2);
        assert.deepEqual(state.movements.map(movement=>movement.type),['income','expense']);
        assert.equal(await page.locator('.movement-ticket').count(),2);
        await page.goto(base+'/movimientos');
        await page.locator('.movement-ticket').first().click();
        await page.locator('#download').waitFor();
        await page.locator('#back').click();
        await page.goto(base+'/inicio');
        await page.setViewportSize({width:390,height:844});
        assert.equal(await page.locator('.dashboard-stats').evaluate(element=>element.scrollWidth>element.clientWidth),false);
        await page.goto(base+'/negocios/'+state.businesses[0].id);
        await page.locator('[data-new-product]').click();
        await page.locator('#product-form [name=name]').fill('Café tostado');
        await page.locator('#product-form [name=price]').fill('12.45');
        await page.locator('#product-form button').click();
        await page.locator('#product-form').waitFor({state:'hidden'});
        await page.locator('[data-register-movement]').first().click();
        await page.locator('[name=saleTicket]').check();
        await page.locator('[data-sale-product]').fill('2');
        await page.locator('#movement-form button').click();
        await page.waitForURL('**/movimientos/*/ticket?*');
        assert.equal(await page.locator('h1').innerText(),'Ticket de venta');
        assert.equal(await page.locator('footer b').innerText(),'$24.90');
        await page.screenshot({path:'tmp/browser-test-receipts/sale390.png'});
        const [pdf]=await Promise.all([page.waitForEvent('download'),page.locator('#download').click()]);
        await pdf.saveAs('tmp/browser-test-receipts/sale.pdf');
        await page.reload();
        const after=await (await context.request.get(base+'/api/business-workspace')).json();
        assert.equal(after.sales.length,1);
        assert.equal(after.movements.length,3);
        assert.deepEqual(errors,[]);
        console.log('Browser dashboard passed: income/expense registration from overview, live totals, persisted reload, required business and responsive summary.');
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
