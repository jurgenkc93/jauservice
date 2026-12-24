// Run against tests/serve-browser-tests.php with its disposable database.
const fs = require('node:fs');
const assert = require('node:assert/strict');
const {chromium} = require('playwright-core');
const base = 'http://127.0.0.1:18080';
const index = base + '/administracion/sitios-de-ejemplo';
const output = 'tmp/responsive-review/example-sites';

(async () => {
    const browser = await chromium.launch({
        executablePath: process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
        headless: true,
    });
    const guest = await browser.newPage();
    const page = await browser.newPage({viewport: {width: 1360, height: 890}});
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const click = selector => page.locator(selector).click();
    const shot = name => page.screenshot({path: output + '/' + name + '.png'});
    const noOverflow = async target => assert(await target.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    const frame = page.frameLocator('iframe');
    const field = name => page.locator('[name="' + name + '"]');
    const slug = 'demo-' + Date.now();
    const publicUrl = base + '/ejemplos/' + slug;
    const name = 'Taller ' + slug;
    const row = page.locator('article').filter({hasText: name});
    try {
        const accounts = JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json', 'utf8'));
        await page.route('https://**/*', route => route.abort());
        await page.goto(base + '/login');
        await page.locator('#account-login [name=email]').fill(accounts.adminEmail);
        await page.locator('#account-login [name=password]').fill('MiClaveSegura2026');
        await click('#account-login button');
        await page.waitForURL('**/inicio');
        await click('[data-page=ejemplos]');
        await page.waitForURL(index);
        await page.setViewportSize({width:1120,height:800});
        await noOverflow(page);
        await page.setViewportSize({width:1360,height:890});
        await shot('index');
        for (const [i, title] of ['Voltio Claro', 'Cuenta en Orden', 'Luz de Estudio', 'Puente Idiomas'].entries()) {
            const button = page.locator('article').filter({hasText: title}).locator('[data-preview]');
            const privateUrl = await button.getAttribute('data-preview');
            const result = await guest.request.get(privateUrl, {maxRedirects: 0});
            assert([302, 401, 403].includes(result.status()));
            await button.click();
            await frame.locator('.brand').filter({hasText: title}).waitFor();
            await click('[data-size="1280"]');
            if (i === 2) await frame.locator('.visual img').evaluate(img => img.decode());
            assert.equal(await frame.locator('section').count(), i < 2 ? 3 : 4);
            await noOverflow(frame.locator('body'));
            await shot('desktop-' + i);
            await click('[data-size="390"]');
            await noOverflow(frame.locator('body'));
            await shot('mobile-' + i);
            await click('#close-preview');
        }
        async function simulateContact(target) {
            const contact = target.locator('form[data-example-contact]');
            const send = contact.locator('button');
            await send.click();
            assert(await contact.locator('[role=status]').isHidden());
            for (const input of await contact.locator('input,textarea').all()) await input.fill('Ejemplo');
            await send.click();
            assert(await contact.locator('[role=status]').isHidden());
            await contact.locator('[type=email]').fill('prueba@example.invalid');
            await send.click();
            await contact.locator('[role=status]').waitFor();
            assert(await contact.locator('input,textarea').evaluateAll(inputs => inputs.every(i => !i.value && !i.name)));
        }
        const samples = ['Línea Norte Arquitectura', 'Horizonte Solar', 'Taller Vértice', 'Punto y Plano', 'Casa Trama', 'Monte Claro Suministros'];
        for (const [i, title] of samples.entries()) {
            const selected = page.locator('article').filter({hasText: title});
            await selected.locator('[data-preview]').click();
            await frame.locator('.brand').filter({hasText: title}).waitFor();
            for (const size of [1280, 390]) {
                await click('[data-size="' + size + '"]');
                await frame.locator('main img').evaluateAll(async images => {
                    await Promise.all(images.map(img => {
                        img.loading = 'eager';
                        return img.decode();
                    }));
                });
                await page.evaluate(() => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done))));
                await noOverflow(frame.locator('body'));
                await shot('new-' + i + '-' + size);
                if (i < 2) {
                    assert.equal(await frame.locator('section').count(), 7);
                    assert.equal(await frame.locator('form input,form textarea').count(), i === 0 ? 4 : 3);
                    await frame.locator('nav a').last().click();
                    await simulateContact(frame);
                    await noOverflow(frame.locator('body'));
                    await frame.locator('.brand').click();
                } else if (i < 4) {
                    assert.equal(await frame.locator('form').count(), 0);
                    const link = frame.locator('nav a').nth(1);
                    const subpage = await link.getAttribute('href');
                    assert(subpage.endsWith(i === 2 ? '/servicios' : '/portafolio'));
                    assert([302, 401, 403].includes((await guest.request.get(subpage, {maxRedirects: 0})).status()));
                    await link.click();
                    await frame.locator('h1').filter({hasText: i === 2 ? 'Servicios' : 'Portafolio'}).waitFor();
                    assert.equal(await frame.locator('[data-info-page] section').count(), 3);
                    await noOverflow(frame.locator('body'));
                    await frame.locator('nav a').last().click();
                    await frame.locator('.links a').first().click();
                    await frame.locator('.simulation:visible').waitFor();
                    await frame.locator('nav a').first().click();
                    await frame.locator('h1').filter({hasText: i === 2 ? 'rodada' : 'despacio'}).waitFor();
                } else {
                    assert.equal(await frame.locator('article img').count(), i === 4 ? 8 : 10);
                    const product = i === 4 ? frame.locator('article a').first() : frame.locator('article a').filter({hasText: 'Consultar precio'}).first();
                    await product.click();
                    await frame.locator('article .simulation:visible').waitFor();
                    await noOverflow(frame.locator('body'));
                    await frame.locator('body').evaluate(body => body.ownerDocument.defaultView.scrollTo(0,0));
                }
            }
            await click('#close-preview');
            await selected.locator('a.button').click();
            await page.locator('#sections fieldset').first().waitFor();
            const first = page.locator('[data-key=title]').first();
            const titleBefore = await first.inputValue();
            await page.locator('[data-action=down]').first().click();
            assert.equal(await page.locator('[data-key=title]').nth(1).inputValue(), titleBefore);
            if (i === 3) {
                await field('package').selectOption('express');
                assert.equal(await field('package').inputValue(), 'informativo');
                assert(await page.locator('#conversion').isVisible());
            }
            if (i === 2 || i === 3) {
                await page.locator('[data-key=path]').first().fill('prueba-ruta');
                const pages = page.locator('#sections fieldset');
                assert(await pages.first().locator('[data-block-action=add]').isDisabled());
                const home = pages.nth(1);
                for (const title of ['Detalle A', 'Detalle B']) {
                    await home.locator('[data-block-action=add]').click();
                    await home.locator('.page-block input').last().fill(title);
                    await home.locator('.page-block textarea').last().fill('Texto de prueba');
                }
                assert(await home.locator('[data-block-action=add]').isDisabled());
                assert.equal(await pages.last().locator('.block-count').innerText(), '1 de 3');
                await home.locator('[data-block-action=up]').last().click();
            }
            await click('[value=preview]');
            await frame.locator('.brand').filter({hasText: title}).waitFor();
            // The parent wires up simulation and unsaved navigation on iframe load.
            await page.waitForFunction(() => document.querySelector('#preview iframe').contentDocument?.readyState === 'complete');
            assert.equal(await frame.locator('.sidebar').count(), 0);
            if (i === 2 || i === 3) {
                await frame.locator('nav a').nth(1).click();
                assert.equal(await frame.locator('[data-info-page]:visible').getAttribute('data-info-page'), 'inicio');
                assert.deepEqual(await frame.locator('[data-info-page]:visible h2').allTextContents(), ['Detalle B', 'Detalle A']);
            } else if (i < 2) {
                await simulateContact(frame);
            } else {
                await frame.locator('article img').first().evaluate(img => img.decode());
            }
            await click('#close-preview');
            await page.goto(index);
        }
        await click('a.primary');
        await field('name').fill(name);
        await field('slug').fill(slug);
        await field('industry').fill('Cerámica');
        await field('description').fill('El barro toma forma.');
        for (const area of await page.locator('fieldset textarea').all()) await area.fill('Texto de muestra');
        assert(await page.locator('#add-section').isDisabled());
        await field('package').selectOption('express-plus');
        await click('#add-section');
        await page.locator('fieldset [data-key=title]').last().fill('Colecciones');
        await page.locator('fieldset textarea').last().fill('Cerámica de alta temperatura');
        await page.locator('[data-action=up]').last().click();
        await field('package').selectOption('express');
        assert.equal(await field('package').inputValue(), 'express-plus');
        assert(await page.locator('#feedback').isVisible());
        await field('cover').setInputFiles('database/seeders/fixtures/portrait.webp');
        await click('[value=preview]');
        await frame.locator('.visual img').evaluate(img => img.decode());
        assert.equal(await frame.locator('section h2').nth(2).innerText(), 'Colecciones');
        await frame.locator('.links a').first().click();
        await frame.locator('.simulation:visible').waitFor();
        assert.equal((await guest.request.get(publicUrl)).status(), 404);
        await click('#close-preview');
        await click('[value=save]');
        await page.waitForURL(index);
        assert.equal((await guest.request.get(publicUrl)).status(), 404);
        await row.locator('a.button').click();
        assert.equal(await page.locator('fieldset [data-key=title]').nth(2).inputValue(), 'Colecciones');
        await page.setViewportSize({width: 390, height: 844});
        await noOverflow(page);
        await shot('editor');
        await field('status').selectOption('visible');
        page.once('dialog', dialog => dialog.accept());
        await click('[value=save]');
        await page.waitForURL(index);
        await noOverflow(page);
        await shot('list-small');
        assert.equal((await guest.goto(publicUrl)).status(), 200);
        await guest.locator('.visual img').evaluate(img => img.decode());
        assert(await guest.locator('a').evaluateAll(links => links.every(a => a.getAttribute('href').startsWith('#'))));
        await field('status').selectOption('visible');
        await field('package').selectOption('express-plus');
        await click('form.filters button');
        await page.waitForURL(index + '?package=express-plus&status=visible');
        assert.equal(await page.locator('article').count(), 1);
        page.once('dialog', dialog => dialog.dismiss());
        await row.locator('.danger').click();
        assert.equal((await guest.request.get(publicUrl)).status(), 200);
        page.once('dialog', dialog => dialog.accept());
        await row.locator('.danger').click();
        await row.waitFor({state: 'detached'});
        assert.equal((await guest.request.get(publicUrl)).status(), 404);
        await click('a[href$="trash=1"]');
        await row.locator('button').click();
        await page.waitForURL(index);
        assert.equal(await row.locator('.pill').innerText(), 'Borrador');
        assert.equal((await guest.request.get(publicUrl)).status(), 404);
        page.once('dialog', dialog => dialog.accept());
        await row.locator('.danger').click();
        await row.waitFor({state: 'detached'});
        // Exercise the public form using a temporary site, never publishing seeded drafts.
        await page.setViewportSize({width: 1360, height: 890});
        await click('a.primary');
        await field('package').selectOption('landing');
        await field('name').fill(name);
        await field('slug').fill(slug + '-landing');
        await field('industry').fill('Arte');
        await field('description').fill('Muestra privada');
        for (const area of await page.locator('fieldset textarea').all()) await area.fill('Contenido');
        await field('status').selectOption('visible');
        page.once('dialog', dialog => dialog.accept());
        await click('[value=save]');
        await page.waitForURL(index);
        await guest.goto(publicUrl + '-landing');
        const requests = [];
        guest.on('request', request => requests.push(request.url()));
        await simulateContact(guest);
        assert.deepEqual(requests, []);
        page.once('dialog', dialog => dialog.accept());
        await row.locator('.danger').click();
        await row.waitFor({state: 'detached'});
        assert.deepEqual(errors, []);
        console.log('Admin navigation, ten desktop/mobile demos, internal pages, simulated forms, product photos, editor, limits, order, unsaved preview, simulated links, publication and deletion passed.');
    } catch (error) {
        console.error(page.url(), errors, await page.locator('#feedback').allTextContents());
        console.error(error.message);
        await shot('error').catch(() => {});
        throw error;
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
