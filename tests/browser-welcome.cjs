// Run against the isolated server from tests/serve-browser-tests.php.
const assert = require('node:assert/strict');
const {chromium} = require('playwright-core');
const fs = require('node:fs');
const base = 'http://127.0.0.1:18080';
const catalog = {
    sitios: {
        'express-mini': [['$600'], 'Por confirmar'],
        express: [['$990', '$1,290'], '1–2 días hábiles'],
        'express-plus': [['$1,490', '$1,790'], '1–3 días hábiles'],
        landing: [['Desde $4,900'], '1–2 semanas'],
        informativo: [['Desde $6,900'], '1–2 semanas'],
        catalogo: [['$7,500–$13,000'], '1–2 semanas'],
    },
    informacion: {
        administrable: [['$10,000–$17,500'], '2–3 semanas'],
        miniapp: [['$15,000–$27,500'], '3 semanas a 1 mes y 1 semana'],
        local: [['$12,500–$25,000'], '2–4 semanas'],
        foro: [['Bajo cotización'], 'Según alcance'],
    },
    sistemas: {
        brief: [['Gratis'], '20–30 minutos'],
        diagnostico: [['$3,000–$5,000'], '1 semana'],
        desarrollo: [['$15,000–$55,000'], 'De 1 a 4 meses'],
        plataforma: [['Bajo cotización por fase'], 'Según diagnóstico'],
    },
};

(async () => {
    const browser = await chromium.launch({executablePath:process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try {
        const page = await browser.newPage({reducedMotion:'reduce'});
        const errors = [], requests = [];
        page.setDefaultTimeout(8000);
        page.on('pageerror', e => errors.push(e.message));
        page.on('request', r => requests.push(r.url()));
        const find = selector => page.locator(selector);
        const checkWidth = async () => assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        const whatsapp = async link => {
            const url = new URL(await link.getAttribute('href'));
            assert.equal(url.origin + url.pathname,'https://wa.me/522721281028');
            assert.equal(await link.getAttribute('target'),'_blank');
            const message = url.searchParams.get('text');
            assert.ok(message.startsWith('Hola, JauService.'));
            return message;
        };
        const card = id => find('.package[data-package="'+id+'"]');
        const checkCatalog = async root => {
            assert.equal(await root.locator('#comparador, [href="#comparador"], [data-preset], [data-compare], #catalog-data, .example').count(),0);
            for (const [family, packages] of Object.entries(catalog)) {
                const section = root.locator('#'+family);
                assert.equal(await section.locator('.package:visible').count(),Object.keys(packages).length);
                for (const [id,[prices,term]] of Object.entries(packages)) {
                    const item = section.locator('[data-package="'+id+'"]');
                    assert.deepEqual(await item.locator('[data-price]:visible').allTextContents(),prices);
                    assert.deepEqual(await item.locator('.deadline b:visible').allTextContents(),term ? [term] : []);
                    const links = await item.locator('a[target="_blank"]').all();
                    if (id === 'desarrollo') {
                        assert.equal(await item.locator('.package-contact').getAttribute('href'), '#contacto');
                        continue;
                    }
                    assert.equal(links.length, prices.length);
                    for (const [i, link] of links.entries()) {
                        const message = await whatsapp(link);
                        assert.ok(message.includes(await item.locator('h4').textContent()));
                        if (prices.length > 1) {
                            assert.ok(message.includes(i ? 'Con publicación inicial' : 'Solo archivos'));
                            assert.ok(message.includes(prices[i]));
                        }
                        if (family === 'sistemas') {
                            for (const word of ['Problema','Quién','Fecha objetivo']) assert.ok(message.includes(word));
                        }
                    }
                }
            }
            const journey = root.locator('#sistemas .cards');
            assert.deepEqual(await journey.locator('.step-number').allTextContents(),['01','02','03','04']);
            assert.deepEqual(await journey.locator('.package-contact').allInnerTexts().then(labels=>labels.map(s=>s.trim())),
                ['Solicitar llamada gratuita','Cotizar diagnóstico','Cuéntame tu proyecto','Consultar proyecto por fases']);
            assert.deepEqual(await journey.locator('h4').allTextContents(),
                ['Brief inicial','Diagnóstico técnico','Desarrollo a medida','Plataforma por fases']);
            const diagnosis = await journey.locator('[data-package=diagnostico]').innerText();
            assert.match(diagnosis,/se paga por separado, antes de programar/);
            assert.match(diagnosis,/documento que es tuyo aunque no contrates el desarrollo/);
            const development = journey.locator('[data-package=desarrollo]');
            assert.equal(await development.locator('.step-price-label:visible').innerText(),'Rango orientativo para proyectos de alcance acotado');
            assert.match(await development.innerText(),/Si contratas el desarrollo, el diagnóstico que ya pagaste se cuenta dentro del total\./);
            assert.equal(await development.locator('.step-copy a').getAttribute('href'),'#etapa-plataforma');
            assert.doesNotMatch(await journey.innerText(),/40,000|primera versión|tarifa mensual|\/mes/i);
            assert.doesNotMatch(await journey.locator('[data-package=plataforma]').innerText(),/\$|meses/);
            assert.ok(await root.locator('.package,.rate,.groups,.service,.step-price-label').evaluateAll(els => els.every(el=>el.scrollWidth<=el.clientWidth+1)));
        };

        for (const [width, height] of [[360,800],[768,1024],[1440,900]]) {
            await page.setViewportSize({width,height});
            await page.goto(base+'/');
            await page.evaluate(()=>document.fonts.ready);
            await checkWidth();
            assert.equal(await find('.path').count(),3);
            assert.deepEqual(await find('.family h3').allTextContents(),['Páginas Estáticas','Sitios editables y herramientas simples','Software a la medida']);
            assert.equal(await find('#summary, #copy, [data-quote], .addons input, .addons select').count(),0);
            assert.equal(await whatsapp(find('.talk')),await whatsapp(find('#contacto a')));
            await checkCatalog(page);
            for (const link of await find('.family a[target="_blank"], .hero a[target="_blank"]').all()) await whatsapp(link);
            assert.equal(await find('.path').first().evaluate(el=>getComputedStyle(el).animationName),'none');
            await page.keyboard.press('Tab');
            assert.equal(await page.evaluate(()=>document.activeElement.className),'skip');
            await page.keyboard.press('Enter');
            await page.waitForURL('**/#paquetes');
            for (const id of ['sitios','informacion','sistemas']) {
                await find('.path.'+id).click();
                assert.equal(await find('.family:visible').count(),1);
                assert.equal(await find('.family:visible').getAttribute('id'),id);
                assert.equal(await find('#'+id+' .groups h5').count(),3);
                await find('#'+id+' .show-all').click();
                assert.equal(await find('.family:visible').count(),3);
            }
            const detail = card('express').locator('summary');
            await detail.press('Enter');
            assert.ok(await card('express').locator('details').evaluate(el=>el.open));
            assert.match(await card('express').locator('.breakdown').innerText(),/ZIP editable/);
            await detail.press('Space');
            await page.locator('.package details').evaluateAll(els=>els.forEach(el=>el.open=true));
            await checkWidth();
            assert.match(await card('express-mini').innerText(),/piloto/);
            assert.doesNotMatch(await card('express-mini').innerText(),/\$300|\/mes/);
            const maintenance = await find('#sitios .addons').innerText();
            assert.match(maintenance,/\$149\/mes/);
            assert.match(maintenance,/\$590\/mes/);
            assert.match(maintenance,/hospedaje ya está incluido/);
            assert.doesNotMatch(await card('express').innerText(),/\$300/);
            assert.match(await card('landing').innerText(),/\$300/);
            assert.doesNotMatch(await card('landing').innerText(),/\$700/);
            assert.match(await card('local').innerText(),/\$900 por intervención/);
            assert.doesNotMatch(await card('local').innerText(),/\$1,500|\$3,500|\/mes/);
            assert.doesNotMatch(await card('diagnostico').innerText(),/\$6,500|\/mes/);
            await find('.filters a[href="#informacion"]').click();
            await find('#informacion .addons [data-family="sistemas"]').click();
            assert.equal(await find('.family:visible').getAttribute('id'),'sistemas');
            await card('desarrollo').locator('.step-copy a').click();
            await page.waitForURL('**/#etapa-plataforma');
            assert.ok(await card('plataforma').isVisible());
            await card('desarrollo').locator('.package-contact').click();
            await page.waitForURL('**/#contacto');
            assert.ok(await find('#formulario-proyecto').isVisible());
            assert.equal(await find('.hero .text-link').getAttribute('href'), '#contacto');
            await find('#project-name').focus();
            await page.keyboard.press('Tab');
            assert.ok(await find('#project-email').evaluate(el=>el === document.activeElement));
            await page.keyboard.press('Tab');
            assert.ok(await find('#project-message').evaluate(el=>el === document.activeElement));
            await checkWidth();
            await find('#sistemas .show-all').click();
            await checkWidth();
            assert.equal(await find('a[href*="/login"]').count(),0);
        }
        assert.ok(requests.every(url => url.startsWith(base+'/') && !url.includes('/api/') && !url.includes('/login')));
        // The disposable server uses the array mailer. No message leaves this test.
        const checkContact = async (view, inline) => {
            await view.locator('#project-name').fill('María Cruz');
            await view.locator('#project-email').fill('maria@example.test');
            await view.locator('#project-message').fill('Quiero mostrar mis productos.');
            const submit = view.locator('#formulario-proyecto button');
            await submit.scrollIntoViewIfNeeded();
            const before = view.url();
            const top = await view.evaluate(()=>scrollY);
            const response = view.waitForResponse(r=>r.url() === base+'/contacto' && r.request().method()==='POST');
            await submit.click();
            const result = await response;
            assert.equal(result.status(),inline ? 503 : 302);
            if (!inline) await view.waitForURL('**/#formulario-proyecto');
            const error = view.locator('#formulario-proyecto [role=alert]');
            await error.waitFor({state:'visible'});
            assert.match(await error.innerText(), /No pudimos enviar.*Referencia: [a-f0-9]{8}/);
            if (inline) {
                assert.equal(view.url(),before);
                assert.equal(await view.evaluate(()=>scrollY),top);
                assert.ok((await error.innerText()).includes(result.headers()['x-request-id'].slice(0,8)));
            }
            assert.equal(await view.locator('#project-message').inputValue(), 'Quiero mostrar mis productos.');
            assert.ok(await view.locator('#formulario-proyecto button').isEnabled());
        };
        await checkContact(page, true);
        const plain = await browser.newPage({javaScriptEnabled:false,viewport:{width:360,height:800}});
        await plain.goto(base+'/');
        assert.equal(await plain.locator('.family:visible').count(),3);
        await checkCatalog(plain);
        assert.equal(await plain.locator('#contacto:visible').count(),1);
        await plain.locator('#sitios summary').first().click();
        assert.equal(await plain.locator('details[open]').count(),1);
        await whatsapp(plain.locator('.talk'));
        await whatsapp(plain.locator('#informacion .package-contact').first());
        assert.equal(await plain.locator('#formulario-proyecto [required]').count(),3);
        await checkContact(plain, false);
        await plain.close();

        const {adminEmail} = JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
        await page.route('https://fonts.googleapis.com/**', route => route.abort());
        await page.goto(base+'/login');
        await find('#account-login [name=email]').fill(adminEmail);
        await find('#account-login [name=password]').fill('MiClaveSegura2026');
        await find('#account-login button').click();
        await page.waitForURL('**/inicio');
        await page.goto(base+'/');
        assert.equal(await page.evaluate(() => 'JauSession' in window),false);
        await page.goto(base+'/login');
        await find('[data-collaborate=logout]').click();
        await page.waitForURL(base+'/');
        assert.equal(await find('#headline').isVisible(),true);
        assert.deepEqual(errors,[]);
        console.log('Catalog at 360/768/1440, keyboard, reduced motion, filters, package cards without comparison controls, terms, WhatsApp links, no JS and private routes passed.');
    } finally {
        await browser.close();
    }
})().catch(error => {console.error(error);process.exitCode=1;});
