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
            await page.click('[data-tab=visual]');
            await page.fill('#visual [data-key=style]','Minimalista');
            await Promise.all([page.waitForNavigation(),page.click('#visual .save-section')]);
            await page.click('[data-tab=guidelines]');
            await page.fill('#guidelines [data-key=avoid]','- No inventar precios\n- Oferta $1,236.84 MXN\n- Usar frases breves');
            await Promise.all([page.waitForNavigation(),page.click('#guidelines .save-section')]);
            await page.getByRole('link',{name:'Integraciones',exact:true}).click();
            return page;
        }
        const page = await register(adminEmail,'Amanecer');
        const other = await register(otherAdminEmail,'Bosque');
        async function issue(p,instance) {
            await p.fill('input[name=name]','Prueba aislada');
            await p.selectOption('[name=instance]',instance);
            await p.click('form button.primary');
            const field = p.locator('#integration-secret[open] textarea');
            const key = await field.inputValue();
            assert.ok(/^Bearer [0-9a-f]{64}$/.test(key));
            await Promise.all([p.waitForNavigation(),p.click('#integration-secret button')]);
            assert.ok(!(await p.content()).includes(key));
            return {key,uuid:await p.locator('select[name=brand_uuid] option').nth(1).getAttribute('value')};
        }
        const a = await issue(page,'hostinger'), b = await issue(other,'local');
        const flow = require('../docs/n8n/JS-INT-001-Verificar-contexto.json');
        const runCode = (index,body) => Function('$input','$',flow.nodes[index].parameters.jsCode)(
            {first:()=>({json:body})},()=>({first:()=>({json:{brand_uuid:a.uuid}})}))[0].json;
        const me = '/api/v1/integrations/me';
        const path = id=>'/api/v1/brands/'+id+'/context?purpose=memory';
        const get = async (path,key,status) => {
            const response = await fetch(base+path,{redirect:'error',headers:{Accept:'application/json',Authorization:key}});
            assert.equal(response.status,status);
            assert.match(response.headers.get('cache-control'),/no-store/);
            assert.ok(response.headers.get('x-request-id'));
            assert.ok(!response.headers.has('set-cookie'));
            return response.json();
        };
        assert.ok(runCode(3,await get(me,a.key,200)).verified);
        assert.equal((await page.request.get(base+me)).status(),401);
        await get(path(a.uuid),a.key,404);
        const width = async w => {
            await page.setViewportSize({width:w,height:880});
            assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth+1),'overflow at '+w);
        };
        await width(360);
        const grant = page.locator('form[action$="/accesos"]');
        const noCsrf = await page.request.post(await grant.getAttribute('action'),{headers:{Accept:'application/json'},data:{brand_uuid:a.uuid,days:2,confirm:1}});
        assert.equal(noCsrf.status(),419);
        await grant.locator('select').selectOption(a.uuid);
        await grant.locator('[name=confirm]').check();
        await Promise.all([page.waitForNavigation(),grant.locator('button').click()]);
        const access = page.url();
        await page.getByText('Lectura bloqueada',{exact:true}).waitFor();
        assert.equal(await page.locator('.integration-report').count(),0);
        await width(360);
        await get(path(a.uuid),a.key,403);
        await page.goto(access.split('/accesos/')[0]);
        assert.equal(await grant.count(),0);
        await Promise.all([page.waitForNavigation(),page.getByRole('link',{name:'Vista previa'}).click()]);
        assert.equal(page.url(),access);
        const [policies] = await Promise.all([page.waitForEvent('popup'),page.getByRole('link',{name:'Abrir políticas de IA'}).click()]);
        policies.on('dialog',d=>d.accept());
        for (const key of ['external','semantic','visual']) await policies.check('input[type=checkbox][name="settings['+key+']"]');
        for (const key of ['images','transfer']) assert.equal(await policies.isChecked('input[type=checkbox][name="settings['+key+']"]'),false);
        await Promise.all([policies.waitForNavigation(),policies.click('form[action$="/politicas"] button')]);
        await policies.close();
        await Promise.all([page.waitForNavigation(),page.getByRole('link',{name:'Volver a verificar'}).click()]);
        assert.equal(page.url(),access);
        const preview = JSON.parse(await page.innerText('pre'));
        assert.deepEqual(preview.visual,{style:'Minimalista'});
        const report = page.locator('.integration-report');
        await report.getByRole('heading',{name:'Qué se comparte con n8n'}).waitFor();
        await report.locator('[data-block=restrictions] summary').click();
        await report.getByText(/Lista parcial/).waitFor();
        assert.ok(!(await page.content()).includes('1,236.84'));
        const summary = runCode(5,preview);
        for (const [key,field] of [['audiences','publicos'],['preferences','preferencias'],['restrictions','restricciones']]) {
            assert.equal(await report.locator('[data-total='+key+'] strong').innerText(), String(summary[field]));
        }
        assert.equal(summary.restricciones,1);
        await width(360);
        await width(1280);
        await get(path(a.uuid),a.key,409);
        await page.check('form [name=confirm]');
        await Promise.all([page.waitForNavigation(), page.click('form[action$="/approve"] button')]);
        const published = await get(path(a.uuid),a.key,200);
        assert.deepEqual(published,preview);
        assert.ok(!('diagnostics' in published));
        assert.equal(runCode(5,published).estado,'verificado');
        await get(path(b.uuid),a.key,404);
        await get(path(a.uuid),b.key,404);
        await Promise.all([page.waitForNavigation(), page.getByRole('button',{name:'Revocar acceso'}).click()]);
        await get(path(a.uuid),a.key,404);
        await page.getByRole('button',{name:'Rotar credencial'}).click();
        const rotated = await page.locator('#integration-secret[open] textarea').inputValue();
        await Promise.all([page.waitForNavigation(),page.click('#integration-secret button')]);
        await get(me,a.key,401);
        await get(me,rotated,200);
        await Promise.all([page.waitForNavigation(),page.getByRole('button',{name:'Revocar credencial'}).click()]);
        await get(me,rotated,401);
        await Promise.all([page.waitForNavigation(),page.getByRole('button',{name:'Desactivar identidad'}).click()]);
        await page.getByText('Identidad desactivada',{exact:true}).waitFor();
        console.log('Local HTTP: two owners, two services, exact preview, 409 to 200, isolation, immediate 404/401 and 360/1280 passed.');
    } finally {
        await browser.close();
    }
})().catch(e=>{console.error(e.message.slice(0,360));process.exitCode=1;});
