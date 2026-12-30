// Ejecutar después de browser-batches.cjs en la misma base de prueba.
// Los dos procesos compiten por los últimos 32 centavos ficticios del mes.
const {chromium}=require('playwright-core');
const assert=require('node:assert/strict');
const {adminEmail}=require('../tmp/browser-test-accounts.json');
const base='http://127.0.0.1:18080';
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try {
        const page=await browser.newPage({viewport:{width:1280,height:960}});
        page.setDefaultTimeout(12000);
        await page.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());
        await page.goto(base+'/login');
        await page.fill('#account-login [name=email]',adminEmail);
        await page.fill('#account-login [name=password]','MiClaveSegura2026');
        await page.click('#account-login button');
        await page.waitForURL('**/inicio');
        await page.goto(base+'/marketing');
        await page.locator('.brand-card').filter({hasText:'Marca de prueba'}).locator('a').first().click();
        const campaign=await page.locator('#menu-campanas .studio-list a').filter({hasText:'Que te encuentren'}).first().getAttribute('href');
        const attempts=[];
        for (const grid of ['Prueba uno','Prueba dos']){
            await page.goto(campaign);
            await page.click('#menu-parrillas .studio-action');
            await page.click('#brief details summary');
            await page.fill('#brief [name=grid_name]',grid);
            await page.fill('#brief [name=count]','2');
            await page.selectOption('#brief [name=variants]','2');
            await page.selectOption('#brief [name=provider]','gemini');
            await page.click('#brief button.primary');
            await page.check('#service [name=confirm]');
            await page.click('#service [value=grant]');
            await page.waitForSelector('#issued input');
            await Promise.all([page.waitForNavigation(),page.click('#issued button')]);
            await page.click('#batches details:first-of-type summary');
            await page.click('#batches details:first-of-type button[value=missing]');
            await page.waitForSelector('.batches [name=consent]');
            await page.check('.batches [name=consent]');
            const form=await page.locator('.batches form').evaluate(el=>({url:el.action,data:new URLSearchParams(new FormData(el)).toString()}));
            assert.equal(new URLSearchParams(form.data).get('budget'),'32');
            attempts.push(form);
        }
        const responses=await Promise.all(attempts.map(({url,data},i)=>page.request.post(url.replace('18080',String(18080+i)),{
            data,maxRedirects:0,headers:{'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'}
        })));
        assert.deepEqual(responses.map(r=>r.status()).sort(),[302,422]);
        assert((await responses.find(r=>r.status()===422).json()).message.includes('presupuesto mensual'));
        console.log('OK · dos parrillas de una campaña compiten por el mismo saldo, solo una reserva confirmada.');
    }finally{await browser.close();}
})().catch(e=>{console.error(e.message.split('Call log')[0]);process.exitCode=1;});
