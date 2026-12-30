// Only use tests/serve-browser-tests.php on loopback. No secrets in output, screenshots or files.
const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const {adminEmail,otherAdminEmail} = require('../tmp/browser-test-accounts.json');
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
        const fs = require('node:fs');
        const dir=fs.mkdtempSync('tmp/browser-test-parrilla-');
        const captures=process.env.TEST_CAPTURES || dir;
        fs.mkdirSync(captures,{recursive:true});
        const page = await register(adminEmail,'JauService');
        assert.equal(await page.locator('#menu-parrillas').count(),0);
        assert.equal(await page.locator('.sidebar #studio-menu').count(),0);
        await page.click('#brand-sidebar #menu-campanas .studio-action');
        assert.equal(await page.locator('#brief [name=name]').inputValue(),'');
        await require('./fixtures/plan.cjs')(page,12);
        assert.equal(await page.locator('.tile').count(),12);
        for(const width of [1440,390]){
            await page.setViewportSize({width,height:940});
            await page.locator('.tile').first().scrollIntoViewIfNeeded();
            await page.waitForFunction(()=>document.querySelector('.tile canvas').getContext('2d').getImageData(1,1,1,1).data[3]>0);
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            await page.screenshot({path:captures+'/feed-'+width+'.png'});
        }
        await page.setViewportSize({width:1440,height:940});
        await page.click('[data-tab=compare]');
        assert.equal(await page.locator('.directions canvas').count(),48);
        await page.click('[data-tab=analysis]');
        await page.waitForSelector('.metrics');
        await page.click('[data-tab=feed]');
        await page.waitForFunction(()=>document.querySelectorAll('#feed .mosaic canvas[data-drawn]').length===12);
        await page.locator('#feed .mosaic').screenshot({path:captures+'/mosaico-12.png',style:'.brand-toolbar{visibility:hidden!important}'});
        await page.click('#feed details summary');
        await page.fill('#feed textarea','Utiliza una panadería en lugar de una florería');
        await page.check('#feed [value=P12A]');
        await page.click('#feed button[value=changes]');
        await page.waitForSelector('#proposal canvas[data-drawn]');
        assert.equal(await page.locator('#proposal canvas').count(),2);
        assert((await page.innerText('#proposal')).includes('panadería'));
        await page.click('#proposal [value=apply]');
        await page.waitForSelector('#feed .tile');
        await page.click('.tile[data-piece=P12] [data-shift="-1"]');
        await page.waitForSelector('.tile[data-piece=P12][data-position="10"]');
        await page.click('[data-open=P12A]');
        await page.click('#P12A details:has([value=restore]) summary');
        await page.click('#P12A [value=restore]');
        await page.waitForSelector('#proposal canvas[data-drawn]');
        await page.click('#proposal [value=apply]');
        await page.waitForSelector('#feed .tile');
        await page.click('[data-open=P01A]');
        await page.waitForSelector('#P01A');
        await page.waitForSelector('.proposal');
        assert.equal(await page.locator('.proposal').count(),24);
        const action = async selector => {
            await Promise.all([page.waitForNavigation(),page.click(selector)]);
        };
        await action('#P01A [value=select]');
        await page.check('#P01A [name=reviewed]');
        await action('#P01A [value=approve]');
        await page.waitForSelector('#P01A .approved');
        await page.click('[data-all]');
        for(const width of [1440,390]){
            await page.setViewportSize({width,height:940});
            await page.evaluate(()=>window.scrollTo(0,0));
            await page.locator('#P03B').scrollIntoViewIfNeeded();
            await page.waitForSelector('#P03B [data-png]:enabled');
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            assert.equal(await page.locator('.brand-content .parent-campaign').getAttribute('href'),await page.locator('#menu-campanas a[aria-current]').getAttribute('href'));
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
            else assert(bytes.toString().includes(['INFO','DETALLES','GUÍA'][Number(id[2])-1]));
            await file.saveAs(dir+'/'+id+'-simulado.'+fmt);
        }
        console.log('Descargas de prueba · '+dir);
        await page.getByText('Editar o solicitar cambios').first().click();
        await page.fill('#P01A [name=titular]','Tu negocio en un enlace');
        await page.check('#P01A details [name=replace]');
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
        await page.waitForSelector('.tile');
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
        await page.waitForSelector('#brief [name=count]');
        await page.click('.profile-links [href$="#visual"]');
        await page.waitForSelector('#visual:not([hidden])');
        await checkMenu();
        await page.click('.studio-all');
        await page.waitForSelector('#menu-parrillas:not(:has(.studio-action))');
        await page.click('.studio-all');
        await page.waitForURL('**#menu-campanas');
        assert.equal(await page.locator('#menu-parrillas').count(),0);
        await page.goto(selected);
        const original = await page.locator('#campaign-grids .grid-row').first().getAttribute('href');
        for (const variants of [1,3,4]) {
            await page.setViewportSize({width:variants===3?390:1440,height:940});
            await page.click('#campaign-grids .primary');
            await page.click('[data-size="3"]');
            await page.selectOption('#brief [name=variants]',String(variants));
            assert.equal(await page.locator('.grid-total').innerText(),(variants*3)+' propuestas locales · Sin gasto');
            assert(await page.locator('#brief [value=providers]').isDisabled());
            if (variants === 4) await page.screenshot({path:dir+'/new-grid.png'});
            await page.click('#brief button.primary');
            await page.waitForSelector('#feed .tile');
            assert.equal(await page.locator('.proposal').count(),3*variants);
            await page.click('#feed .tile:first-child .art');
            assert.equal(await page.locator('.proposal:visible').count(),variants);
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            const slot = 'P01'+'ABCD'[variants-1];
            await action('#'+slot+' [value=select]');
            await page.click('[data-tab=feed]');
            assert.equal(await page.locator('#feed .art').first().getAttribute('data-open'),slot);
            await page.click('.parent-campaign');
            await page.waitForSelector('#campaign-grids');
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
            assert((await page.locator('.grid-row').first().innerText()).includes(variants*3+' propuestas'));
            await page.screenshot({path:dir+'/campaign-'+variants+'.png'});
        }
        assert.equal(await page.locator('#campaign-grids .grid-row').count(),4);
        assert.equal(await page.locator('#campaign-grids .grid-row').last().getAttribute('href'),original);
        const other = await register(otherAdminEmail,'Taller de prueba');
        assert.equal(await other.locator('#menu-campanas .studio-list a').count(),0);
        await other.click('#menu-campanas .studio-action');
        await other.fill('#brief [name=name]','Servicios de prueba');
        await other.fill('#brief [name=objective]','Mostrar el trabajo del taller');
        await other.fill('#brief [name=starts]','2027-02-01');
        await other.fill('#brief [name=ends]','2027-02-28');
        await other.click('#brief button.primary');
        await other.fill('#brief [name=subjects]','Bordado\nAjustes de prendas');
        assert.equal(await other.locator('#brief [name="products[]"]').count(),0);
        await other.selectOption('#brief [name=variants]','1');
        await other.click('[data-size="3"]');
        await other.locator('.subjects').screenshot({path:dir+'/services.png'});
        await other.click('#brief button.primary');
        await other.waitForSelector('#feed .tile');
        assert.equal(await other.locator('.proposal').count(),3);
        assert.match(await other.locator('#P02A').textContent(),/Ajustes de prendas/);
        assert.equal(await other.locator('#menu-campanas .studio-list a').count(),1);
        console.log('OK · servicios sin catálogo en otra cuenta y negocio.');
        console.log('OK · una campaña con cuatro parrillas y selección de A, C y D.');
        console.log('OK · navegación de marca, campaña, filtros, historial, ficha y menú fijo.');
        console.log('OK · 24 propuestas, aprobación, PNG 1080×1350, TXT, edición, regeneración y móvil.');
    } finally { await browser.close(); }
})().catch(error=>{console.error(error.stack);process.exitCode=1;});
