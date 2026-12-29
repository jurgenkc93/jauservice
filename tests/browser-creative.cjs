// Only use tests/serve-browser-tests.php on loopback. No secrets in output, screenshots or files.
const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const {adminEmail} = require('../tmp/browser-test-accounts.json');
const base = 'http://127.0.0.1:18080';

(async () => {
    const browser = await chromium.launch({executablePath:process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try {
        async function register(email,name) {
            const page = await browser.newPage({viewport:{width:1280,height:900}});
            page.setDefaultTimeout(15000);
            page.on('dialog',d=>d.accept());
            await page.context().route('**/*', r => r.request().url().startsWith(base+'/') ? r.continue() : r.abort());
            await page.goto(base+'/login');
            await page.fill('#account-login [name=email]',email);
            await page.fill('#account-login [name=password]','MiClaveSegura2026');
            await page.click('#account-login button');
            await page.waitForURL('**/inicio');
            await page.goto(base+'/marketing');
            const existing=page.locator('.brand-card').filter({hasText:name}).first();
            if(await existing.count()){
                await existing.locator('a').first().click();
                return page;
            }
            await page.goto(base+'/negocios');
            await page.click('[data-action=business]');
            await page.fill('#business-form [name=name]',name);
            await page.fill('#business-form [name=description]','Proyecto ficticio');
            await page.click('#business-form button');
            await page.waitForSelector('#business-form',{state:'hidden'});
            await page.goto(base+'/marketing');
            await page.click('#new-brand');
            await page.fill('#creation [name=name]',name);
            await page.click('#creation button.primary');
            await page.waitForURL(/marketing\/\d+$/);
            await page.selectOption('#general [data-key=status]','active');
            await Promise.all([page.waitForNavigation(),page.click('#general .save-section')]);
            return page;
        }
        const page = await register(adminEmail,'JauService');
        assert.equal(await page.locator('#menu-parrillas').count(),0);
        assert.equal(await page.locator('.sidebar #studio-menu').count(),0);
        await page.click('#brand-sidebar #menu-campanas .studio-action');
        assert.equal(await page.locator('[name=name]').inputValue(),'Que te encuentren y te escriban');
        await page.click('#brief button.primary');
        await page.waitForSelector('.proposal');
        assert.equal(await page.locator('.proposal').count(),6);
        const action = async selector => {
            await Promise.all([page.waitForNavigation(),page.click(selector)]);
        };
        await action('#P01A [value=select]');
        await page.check('#P01A [name=reviewed]');
        await action('#P01A [value=approve]');
        await page.waitForSelector('#P01A .approved');
        const fs = require('node:fs');
        const dir=fs.mkdtempSync('tmp/browser-test-parrilla-');
        const captures=process.env.TEST_CAPTURES || 'docs/capturas';
        fs.mkdirSync(captures,{recursive:true});
        for(const width of [1440,390]){
            await page.setViewportSize({width,height:940});
            await page.evaluate(()=>window.scrollTo(0,0));
            await page.waitForSelector('#P03B [data-png]:enabled');
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            assert.equal(await page.locator('.brand-content a[href*="/parrilla"]').count(),0);
            if(width<500)await page.click('.brand-toggle');
            else assert(await page.locator('#menu-campanas').evaluate(el=>el.getBoundingClientRect().top>=0));
            await page.waitForSelector('#brand-sidebar #menu-campanas a[aria-current]');
            await page.waitForSelector('#brand-sidebar #menu-parrillas a[aria-current=page]');
            assert(await page.evaluate(()=>document.querySelector('#studio-menu').getBoundingClientRect().right<=innerWidth));
            if(width<500){
                await page.screenshot({path:dir+'/menu-mobile.png'});
                await page.keyboard.press('Escape');
                await page.waitForSelector('#brand-sidebar',{state:'hidden'});
                await page.locator('#P01A').evaluate(el=>window.scrollTo(0,el.getBoundingClientRect().top+scrollY-84));
            }
            await page.screenshot({path:captures+'/parrilla-'+width+'.png',fullPage:width>500});
        }
        for(const id of ['P01A','P01B','P02A','P02B','P03A','P03B'])for(const fmt of ['png','txt']){
            const [file]=await Promise.all([page.waitForEvent('download'),page.click('#'+id+' [data-'+fmt+']')]);
            const bytes=fs.readFileSync(await file.path());
            if(fmt==='png')assert.deepEqual([bytes.readUInt32BE(16),bytes.readUInt32BE(20)],[1080,1350]);
            else assert(bytes.toString().includes(['CAFÉ','TALLER','GALERÍA'][Number(id[2])-1]));
            await file.saveAs(dir+'/'+id+'-simulado.'+fmt);
        }
        console.log('Descargas de prueba · '+dir);
        await page.getByText('Editar o solicitar cambios').first().click();
        await page.fill('#P01A [name=titular]','Tu negocio en un enlace');
        await action('#P01A [value=edit]');
        assert.equal(await page.locator('.approved').count(),0);
        await action('#P01A [value=regenerate]');
        assert.match(await page.locator('#P01A .state').innerText(),/v3/);
        assert.match(await page.locator('#P01B .state').innerText(),/v1/);
        await page.click('.brand-toggle');
        await page.click('#menu-campanas a[aria-current]');
        await page.waitForSelector('.campaign-overview');
        assert.equal(await page.locator('#brief').count(),0);
        await page.click('.brand-toggle');
        await page.click('#menu-parrillas .studio-list a:first-child');
        await page.waitForSelector('#P01A');
        await page.setViewportSize({width:1440,height:940});
        await page.evaluate(()=>window.scrollTo(0,700));
        await page.waitForFunction(()=>{
            const bar=document.querySelector('.brand-toolbar').getBoundingClientRect();
            const side=document.querySelector('#brand-sidebar').getBoundingClientRect();
            return window.scrollY>500 && bar.top===0 && side.top>=bar.bottom && side.top<innerHeight;
        });
        const selected=await page.locator('#menu-campanas a[aria-current]').getAttribute('href');
        const checkMenu=async ()=>{
            await page.waitForSelector('.brand-toolbar .control-links');
            await page.waitForSelector('#brand-sidebar #menu-parrillas');
            assert.equal(await page.locator('#menu-campanas a[aria-current]').getAttribute('href'),selected);
        };
        await page.getByText('Historial de versiones',{exact:true}).first().click();
        await checkMenu();
        await action('.brand-content form[method=get] button');
        await checkMenu();
        await page.getByText('Ver ficha empresarial',{exact:true}).click();
        await checkMenu();
        await page.click('[data-sheet-tab=visual]');
        await page.waitForSelector('[data-sheet-tab=visual][aria-current=location]');
        await page.getByText('Volver a la marca',{exact:true}).click();
        await checkMenu();
        await page.click('#menu-parrillas .studio-action');
        await page.waitForSelector('#brief [name=grid_name]');
        await page.click('.profile-links [href$="#visual"]');
        await page.waitForSelector('#visual:not([hidden])');
        await checkMenu();
        await page.click('.studio-all');
        await page.waitForSelector('#menu-parrillas:not(:has(.studio-action))');
        await page.click('.studio-all');
        await page.waitForURL('**#menu-campanas');
        assert.equal(await page.locator('#menu-parrillas').count(),0);
        console.log('OK · navegación de marca, campaña, filtros, historial, ficha y menú fijo.');
        console.log('OK · 6 propuestas, aprobación, PNG 1080×1350, TXT, edición, regeneración y móvil.');
    } finally { await browser.close(); }
})().catch(error=>{console.error(error.stack);process.exitCode=1;});
