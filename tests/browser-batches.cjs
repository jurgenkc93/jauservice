// Solo con tests/serve-browser-tests.php --mysql --batches. Los dos procesos usan la misma base temporal.
const {chromium}=require('playwright-core');
const assert=require('node:assert/strict');
const {adminEmail}=require('../tmp/browser-test-accounts.json');
const base='http://127.0.0.1:18080';
const peer='http://127.0.0.1:18081';
const captures=require('node:fs').mkdtempSync('tmp/browser-test-batches-');
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try {
        const page=await browser.newPage({viewport:{width:1440,height:960}});
        page.setDefaultTimeout(10000);
        await page.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());
        await page.goto(base+'/login');
        await page.fill('#account-login [name=email]',adminEmail);
        await page.fill('#account-login [name=password]','MiClaveSegura2026');
        await page.click('#account-login button');
        await page.waitForURL('**/inicio');
        await page.goto(base+'/marketing');
        assert(await page.getByText('Marca de prueba').count());
        await page.locator('.brand-card').filter({hasText:'Marca de prueba'}).locator('a').first().click();
        await page.click('#menu-campanas .studio-action');
        await require('./fixtures/plan.cjs')(page);
        await page.click('#connection summary');
        await page.check('#brand-service [name=confirm]');
        await page.click('#brand-service [value=connect]');
        await page.waitForSelector('#brand-issued input');
        assert((await page.inputValue('#brand-issued input')).startsWith('mka_'));
        await Promise.all([page.waitForNavigation(),page.click('#brand-issued button')]);
        await page.waitForSelector('#service');
        await page.check('#service [name=confirm]');
        await page.click('#service [value=grant]');
        await page.waitForSelector('#issued input');
        const token=await page.inputValue('#issued input');
        const call=async (action,data,origin=base)=>{
            const r=await fetch(origin+'/api/creative/'+action,{method:'POST',redirect:'error',
                headers:{'Content-Type':'application/json','Authorization':'Bearer '+token},body:JSON.stringify(data)});
            assert.equal(r.status,200,action+' HTTP '+r.status);
            return r.json();
        };
        await Promise.all([page.waitForNavigation(),page.click('#issued button')]);
        await page.click('#batches details:first-of-type summary');
        await page.click('#batches details:first-of-type button[value=missing]');
        await page.waitForSelector('.batches .batch-line');
        await page.waitForSelector('.brand-toolbar .control-links');
        await page.waitForSelector('#brand-sidebar #menu-campanas a[aria-current]');
        await page.waitForSelector('#brand-sidebar #menu-parrillas a[aria-current=page]');
        assert.equal(await page.locator('.batch-line').count(),6);
        assert.equal(await page.locator('.batches .warn').count(),0,await page.locator('.batches .warn').allTextContents().then(x=>x.join(' ')));
        for(const width of [1440,390]){
            await page.setViewportSize({width,height:960});
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            await page.screenshot({path:captures+'/lotes-'+width+'.png'});
        }
        await page.check('[name=consent]');
        await page.click('.batches button.primary');
        await page.waitForSelector('#batch-progress [data-pending]');
        const both=await Promise.all([call('next',{}),call('next',{},peer)]);
        assert.deepEqual(both.map(r=>r.status).sort(),['busy','reserved']);
        const lease=both.find(x=>x.status==='reserved');
        const sent=await call('send',lease);
        assert.equal(sent.model,'simulado');
        const image=require('node:fs').readFileSync('docs/capturas/estudio-253/fuente-simulada.png').toString('base64');
        const response={...lease,image,status:'ok'};
        const delivered=await Promise.all([call('result',response),call('result',response,peer)]);
        assert(delivered.every(r=>r.status==='done'));
        const second=await call('next',{});
        await call('send',second);
        await call('result',{...second,status:'uncertain'});
        await page.waitForSelector('#batch-progress .batch-row:has-text("Resultado incierto")',{timeout:24000});
        assert.equal(await page.locator('[data-piece=P01] [data-image]').innerText(),'Generada');
        await page.click('#batch-progress button[value=cancel]');
        await page.waitForSelector('#batch-progress a:has-text("Lote finalizado")');
        assert.equal(await page.locator('#batch-progress .batch-row').count(),6);
        assert.equal(await page.locator('#batch-progress .batch-row:has-text("Cancelada")').count(),4);
        assert.equal((await call('next',{})).status,'empty');
        await page.click('[data-tab=posts]');
        await page.waitForSelector('#P01A [data-png]:enabled');
        const [file]=await Promise.all([page.waitForEvent('download'),page.click('#P01A [data-png]')]);
        const bytes=require('node:fs').readFileSync(await file.path());
        assert.deepEqual([bytes.readUInt32BE(16),bytes.readUInt32BE(20)],[1080,1350]);
        for(const width of [1440,390]){
            await page.setViewportSize({width,height:1020});
            await page.locator('#batch-progress').evaluate(el=>el.scrollIntoView());
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            await page.screenshot({path:captures+'/avance-'+width+'.png'});
        }
        await page.goto(page.url().split('#')[0]+'#P01A');
        const card=page.locator('#P01A');
        await card.locator('[data-look=compare]').click();
        assert(await card.locator('.art-view img').isVisible());
        assert.equal(await card.locator('.art-view canvas').getAttribute('data-mockup'),'none');
        for(const width of [390,1440]){
            await page.setViewportSize({width,height:1000});
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            await card.locator('.art-view').screenshot({path:captures+'/comparar-'+width+'.png'});
        }
        await card.locator('[data-look=sketch]').click();
        await card.locator('[data-sketch][data-drawn]').waitFor();
        await card.locator('[data-look=final]').click();
        await card.locator('.composition-editor > summary').click();
        await card.locator('[data-prop=preset]').selectOption('minimal');
        await card.locator('canvas[data-preset=minimal]').waitFor();
        await Promise.all([page.waitForNavigation(),card.locator('[value=design]').click()]);
        await card.locator('canvas[data-preset=minimal]').waitFor();
        await Promise.all([page.waitForNavigation(),card.locator('[value=design_variants]').click()]);
        await page.waitForSelector('#P01C canvas[data-drawn]');
        assert.equal(await page.locator('#batch-progress .batch-row').count(),6);
        const [source]=await Promise.all([page.waitForEvent('download'),page.locator('#P01C [download]').click()]);
        assert(require('node:fs').readFileSync(await source.path()).toString('base64')===image);
        console.log('OK · original, diseño, comparador, boceto y variante sin consumo. '+captures);
        console.log('OK · 6 variantes, dos procesos, una reserva, entrega concurrente, conciliación pendiente, cuatro cancelaciones, aviso y PNG.');
    } finally {await browser.close();}
})().catch(e=>{console.error(e.stack.split('\n').filter(x=>x.includes('browser-batches.cjs')||x.includes('locator(')||x.includes('Timeout')).join('\n'));process.exitCode=1;});
