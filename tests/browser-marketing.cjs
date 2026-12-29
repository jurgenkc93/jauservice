// Run only with tests/serve-browser-tests.php using its isolated SQLite and files.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const {chromium} = require('playwright-core');
const base = 'http://127.0.0.1:18080';
const accounts = JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
const out = 'tmp/responsive-review';
fs.mkdirSync(out, {recursive:true});

(async () => {
    const browser = await chromium.launch({executablePath:process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless:true});
    const page = await browser.newPage({viewport:{width:1280,height:900}});
    page.setDefaultTimeout(12000);
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('dialog', dialog => dialog.accept());
    await page.route('https://**/*', route => route.abort());
    const click = selector => page.locator(selector).click();
    const key = field => page.locator('.tab-content:visible [data-key="' + field + '"]').first();
    const tab = async name => {
        if (await page.locator('.brand-toggle').isVisible()) await click('.brand-toggle');
        await click('[data-tab="' + name + '"]');
    };
    const fill = (field, value) => key(field).fill(value);
    const save = async (selector = '.tab-content:visible .save-section') => {
        const revision = Number(await page.locator('body').getAttribute('data-revision'));
        const [res] = await Promise.all([
            page.waitForResponse(r => r.url().startsWith(base + '/marketing') && r.request().method() !== 'GET'),
            click(selector)
        ]);
        if (!res.ok()) throw new Error(await res.text());
        await page.waitForFunction(old => Number(document.body?.dataset.revision) === old + 1, revision);
        await page.waitForLoadState('load');
    };
    async function width(label) {
        await page.waitForLoadState('load');
        await page.evaluate(() => document.fonts.ready);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),label);
        await page.screenshot({path:out+'/marketing-'+label+'.png'});
    }
    const suffix = String(Date.now()).slice(-7);
    try {
        await page.goto(base+'/login');
        await page.fill('#account-login [name=email]',accounts.superadminEmail);
        await page.fill('#account-login [name=password]','MiClaveSegura2026');
        await click('#account-login button');
        await page.waitForURL('**/inicio');
        await click('[data-page=marketing]');
        await page.waitForURL('**/marketing');
        await page.goto(base+'/negocios');
        await click('[data-action=business]');
        await page.fill('#business-form [name=name]','Negocio '+suffix);
        await page.fill('#business-form [name=description]','Proyecto de prueba');
        await click('#business-form button');
        await page.waitForFunction(() => !document.querySelector('dialog[open]'));
        const business = await page.evaluate(name => window.JauBusiness.getState().businesses.find(b => b.name===name).id, 'Negocio '+suffix);
        await page.goto(base+'/negocios/'+business);
        await page.getByText('Ver marcas',{exact:true}).click();
        await page.waitForURL(/negocios\/\d+\/marketing/);
        await click('#new-brand');
        await click('[name=copy_business]');
        assert.equal(await page.inputValue('#creation [name=name]'),'Negocio '+suffix);
        await page.fill('#creation [name=name]','Estudio '+suffix);
        await click('#creation button.primary');
        await page.waitForURL(/marketing\/\d+/);
        assert.equal(await key('summary').inputValue(),'Proyecto de prueba');
        await fill('slogan','Ideas con propósito');
        await key('status').selectOption('active');
        await save();
        await tab('visual');
        await click('[data-list=colors] [data-add]');
        await fill('hex','#c44218');
        await fill('name','Cobre');
        await click('[data-list=fonts] [data-add]');
        await fill('family','DM Sans');
        await save();
        assert.equal(await key('hex').inputValue(),'#C44218');
        await width('desktop');
        await tab('voice');
        await fill('tone','Próximo');
        await save();
        await tab('audiences');
        await click('[data-list=segments] [data-add]');
        await fill('name','Empresas');
        await save();
        await tab('assets');
        await page.locator('[name=file]').setInputFiles({
            name:'simple.png', mimeType:'image/png',
            buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=','base64')
        });
        await save('#assets button.primary');
        await page.getByText('Descargar original').waitFor();
        await tab('guidelines');
        await fill('ai_instructions','Usar lenguaje claro');
        await save();
        await tab('members');
        await page.fill('#members [name=email]', accounts.adminEmail);
        await click('#members input[value=update]');
        await save('#members button.primary');
        await page.setViewportSize({width:360,height:800});
        await width('mobile');
        for (const section of ['general','visual','voice','audiences','assets','guidelines','members']) {
            await tab(section);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),section);
        }
        await page.getByText('Ver ficha empresarial').click();
        await page.getByText('Usar lenguaje claro').waitFor();
        await width('sheet');
        await page.getByText('Volver a la marca').click();
        const panel = async name => {
            await click('.control-links a[href$="/'+name+'"]');
            await page.waitForURL('**/control/'+name);
            await width('control-'+name);
        };
        await panel('preferences');
        await page.fill('input[name=name]', 'Lenguaje');
        await page.fill('textarea[name=description]', 'Frases breves');
        await save('form[action$="/preferencias"] button');
        await save('form:has(input[value=approved]) button');
        await page.getByText('Aprobada · Vigente').waitFor();
        await panel('memory');
        await page.getByText('Bloqueado', {exact:true}).waitFor();
        await panel('policies');
        await page.check('input[type=checkbox][name="settings[local]"]');
        await page.check('input[type=checkbox][name="settings[semantic]"]');
        await page.check('input[type=checkbox][name="settings[visual]"]');
        assert.equal(await page.isChecked('input[type=checkbox][name="settings[images]"]'),false);
        await save('form[action$="/politicas"] button');
        await click('details:has(input[name=allow_local]) summary');
        await page.check('input[type=checkbox][name=allow_local]');
        await save('form[action$="/derechos"] button');
        await panel('memory');
        await page.getByText('Autorizado', {exact:true}).waitFor();
        for (const operation of ['sync','rebuild']) {
            const form = page.locator('form[action$="/memoria/'+operation+'"]');
            await form.locator('[name=confirm]').check();
            const [res] = await Promise.all([
                page.waitForResponse(r => r.url().endsWith('/memoria/'+operation)),
                page.waitForNavigation(),
                form.locator('button').click()
            ]);
            assert.ok(res.ok());
            await page.getByText('0 altas · 0 cambios · 0 bajas',{exact:true}).waitFor();
            await page.setViewportSize({width:1280,height:850});
            await width('memory-desktop');
        }
        await page.setViewportSize({width:360,height:800});
        await panel('contexts');
        assert.match(await page.innerText('pre'), /#C44218/);
        assert.match(await page.innerText('pre'), /DM Sans/);
        assert.match(await page.innerText('pre'), /Frases breves/);
        assert.match(await page.innerText('pre'), /sha256/);
        await page.selectOption('select[name=destination]', 'external');
        await click('form button');
        await page.getByText(/Falta autorización/).waitFor();
        await panel('storage');
        await page.getByText(/1 original en total/).waitFor();
        await panel('versions');
        await page.locator('a.fold').last().click();
        await page.getByText('Diferencias', {exact:false}).waitFor();
        await width('comparison');
        await page.getByText('Volver a la marca').click();
        await tab('assets');
        await save('#assets button.danger');
        await panel('restoreAsset');
        await save('form[action$="/restaurar"] button');
        await page.getByText('No hay originales retirados.').waitFor();
        await page.setViewportSize({width:1280,height:850});
        await panel('versions');
        await page.locator('a.fold').last().click();
        await save('form[action$="/restaurar"] button');
        await page.getByText(/Restauración de la versión/).last().waitFor();
        await page.getByText('Volver a la marca').click();
        await save('form[action$="/archivar"] button');
        await page.getByText(/Marca archivada/).waitFor();
        await page.getByText('Todas las marcas').click();
        await page.fill('#search',suffix);
        await page.selectOption('#status-filter','active');
        assert.equal(await page.locator('.brand-card:visible').count(),0);
        await page.selectOption('#status-filter','archived');
        assert.equal(await page.locator('.brand-card:visible').count(),1);
        await page.setViewportSize({width:1280,height:850});
        await width('cards');
        assert.deepEqual(errors,[]);
        console.log('Marketing passed: editor, controls, policies, preferences, context, memory, history, trash, storage, permissions and mobile.');
    } catch (e) {
        console.error(page.url(), errors, (await page.locator('body').innerText()).slice(-550));
        throw e;
    } finally {
        await browser.close();
    }
})().catch(e => {console.error(e);process.exitCode=1;});
