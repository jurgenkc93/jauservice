// Requires the disposable tests/serve-browser-tests.php server.
const assert=require('node:assert/strict'),fs=require('node:fs');
const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080';
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        const context=await browser.newContext(),page=await context.newPage();page.setDefaultTimeout(15000);
        const errors=[];page.on('pageerror',error=>errors.push(error.message));
        const accounts=JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
        await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(accounts.adminEmail);await page.locator('#account-login [name=password]').fill('MiClaveSegura2026');await page.locator('#account-login button').click();await page.waitForURL('**/inicio');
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
            assert.equal(response.status(),200,await response.text());await page.waitForFunction(()=>!document.querySelector('dialog[open]'));
            assert.equal(new URL(page.url()).pathname,'/inicio');
        }
        await page.reload();await page.locator('.dashboard-stats').waitFor();
        for(const [label,value] of [['Ingresos del mes','100.00'],['Egresos del mes','25.00'],['Balance del mes','75.00']]){
            const card=page.locator('.dashboard-stats .stat').filter({hasText:label});assert.ok((await card.locator('.stat-value').innerText()).includes(value));
        }
        const state=await (await context.request.get(base+'/api/business-workspace',{headers:{Accept:'application/json'}})).json();assert.equal(state.movements.length,2);
        assert.deepEqual(state.movements.map(movement=>movement.type),['income','expense']);
        await page.setViewportSize({width:390,height:844});
        assert.equal(await page.locator('.dashboard-stats').evaluate(element=>element.scrollWidth>element.clientWidth),false);
        assert.deepEqual(errors,[]);
        console.log('Browser dashboard passed: income/expense registration from overview, live totals, persisted reload, required business and responsive summary.');
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
