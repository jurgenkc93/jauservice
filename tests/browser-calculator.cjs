// Requires tests/serve-browser-tests.php. Never use against a live installation.
const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const base = 'http://127.0.0.1:18080';
const accounts = JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json', 'utf8'));
const output = 'tmp/responsive-review';
fs.mkdirSync(output, {recursive: true});

(async () => {
    const browser = await chromium.launch({
        executablePath: process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true
    });
    const page = await browser.newPage({viewport:{width:1320,height:900}});
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.route('https://**/*', route => route.abort());
    const click = selector => page.locator(selector).click();
    const service = id => page.locator('[data-service="sitios/' + id + '"]');
    const next = () => click('#next');
    async function checkWidth(name) {
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), name);
        await page.screenshot({path:output + '/calculator-' + name + '.png'});
    }
    try {
        await page.goto(base + '/cotizador');
        await checkWidth('desktop');
        await click('[data-family=sitios]');
        await next();
        await page.locator('[data-package="sitios/express"]').first().click();
        await next();
        assert.ok(await service('maintenance/hospedaje').isDisabled());
        await click('#external');
        await service('maintenance/hospedaje').check();
        assert.ok(await service('maintenance/estatico').isDisabled());
        await service('extras/formulario').check();
        await service('extras/dominio').check();
        await page.locator('#totals').getByText('$2,290.00').waitFor();
        await click('#back');
        await click('[data-package="sitios/landing"]');
        assert.match(await page.innerText('#changes'), /Formulario/);
        await next();
        assert.equal(await service('extras/formulario').count(), 0);
        assert.ok(await service('extras/dominio').isChecked());
        await click('[data-step="0"]');
        await click('[data-family=sistemas]');
        assert.match(await page.innerText('#changes'), /dominio/);
        await next();
        await click('[data-package="sistemas/desarrollo"]');
        await next();
        await page.fill('#diagnostic', '9000');
        assert.ok(await page.locator('#next').isDisabled());
        await page.fill('#diagnostic', '4000');
        await page.locator('#totals').getByText(/11,000\.00/).waitFor();
        await next();
        await next();
        await page.waitForURL(/cotizador\/\d+$/);
        assert.equal(await page.locator('[value=accept]').count(), 0);
        const [download] = await Promise.all([page.waitForEvent('download'), click('#download')]);
        assert.match(download.suggestedFilename(), /^JS-\d+-V1\.pdf$/);
        const bytes = fs.readFileSync(await download.path());
        assert.equal(bytes.subarray(0,5).toString(), '%PDF-');
        assert.ok(bytes.includes(Buffer.from('11,000.00')));
        assert.ok(bytes.includes(Buffer.from('Vencimiento')));
        await page.setViewportSize({width:375,height:812});
        await checkWidth('document');
        await page.goto(base + '/cotizador');
        await checkWidth('mobile');
        await click('[data-family=sitios]');
        await next();
        await page.locator('[data-package="sitios/express-plus"]').last().click();
        await next();
        await service('maintenance/estatico').check();
        await page.locator('#totals').getByText('$590.00').waitFor();
        await checkWidth('extras');
        await next();
        await click('#draft');
        await page.getByText('Editar borrador').click();
        await next();
        await next();
        await page.getByText('Aceptar cotización').click();
        await page.getByText(/Aceptada/).waitFor();
        await page.goto(base + '/login');
        await page.fill('#account-login [name=email]', accounts.superadminEmail);
        await page.fill('#account-login [name=password]', 'MiClaveSegura2026');
        await click('#account-login button');
        await page.waitForURL('**/inicio');
        await page.goto(base + '/administracion/cotizador?package=sitios%2Flanding');
        await checkWidth('rules');
        await page.getByRole('button',{name:/Guardar reglas de/}).click();
        await page.getByText(/Configuración guardada/).waitFor();
        assert.deepEqual(errors, []);
        console.log('Calculator passed: desktop, mobile, pruning, dependencies, credit, PDF, draft, acceptance and admin.');
    } catch (error) {
        console.error(page.url(), errors, (await page.locator('body').innerText()).slice(-500));
        throw error;
    } finally {
        await browser.close();
    }
})().catch(e => { console.error(e); process.exitCode = 1; });
