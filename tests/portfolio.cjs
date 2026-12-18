// Only use the disposable app created by tests/serve-browser-tests.php.
const fs = require('node:fs');
const assert = require('node:assert/strict');
const {chromium} = require('playwright-core');
const base = 'http://127.0.0.1:18080';
const accounts = JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json', 'utf8'));
const folder = 'tmp/responsive-review/portfolio';
fs.mkdirSync(folder, {recursive:true});
const widths = [320,390,650,768,1024,1440];
let checks = 0;

async function review(page, name) {
    const size = page.viewportSize();
    for (const width of widths) {
        await page.setViewportSize({width, height:width <= 390 ? 720 : 960});
        const excess = await page.evaluate(() => {
            const issues = [];
            if (document.documentElement.scrollWidth > innerWidth) issues.push('body');
            for (const el of document.querySelectorAll('.entry,.section-head,.byline,.zone,dialog[open],.form-content,.gate-card,.bar-inner,.dialog-foot')) {
                if (el.offsetWidth && el.scrollWidth > el.clientWidth + 1) issues.push(el.className);
            }
            return issues;
        });
        if (width === 320 || width === 1440 || excess.length)
            await page.screenshot({path:folder+'/'+name+'-'+width+'.png',fullPage:!name.includes('dialog')});
        assert.deepEqual(excess, [], name+' horizontal overflow at '+width+': '+excess.join(','));
        checks++;
    }
    await page.setViewportSize(size);
}

(async () => {
    const browser = await chromium.launch({executablePath:process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try {
        const editor = await browser.newPage({viewport:{width:1280,height:720}});
        const reader = await browser.newPage({viewport:{width:390,height:844},hasTouch:true,isMobile:true});
        const errors = [];
        for (const page of [editor,reader]) {
            await page.route('https://fonts.googleapis.com/**', route => route.abort());
            page.setDefaultTimeout(12000);
            page.on('pageerror', e => errors.push(e.message));
        }
        const click = selector => editor.locator(selector).first().click();
        const fill = (name,value) => editor.locator('#dialog [name="'+name+'"]').fill(value);
        async function save(action = 'borrador') {
            const response = editor.waitForResponse(r => r.url().endsWith('/api/portafolio/'+action));
            await click('#submit');
            const reply = await response;
            if (!reply.ok()) throw new Error(await reply.text());
            if (action !== 'publicar') await editor.waitForSelector('dialog[open]',{state:'hidden'});
            else await editor.waitForSelector('#public-link:visible');
        }
        await editor.goto(base+'/login');
        await editor.locator('#account-login [name=email]').fill(accounts.adminEmail);
        await editor.locator('#account-login [name=password]').fill('MiClaveSegura2026');
        await editor.locator('#account-login button').click();
        await editor.waitForURL('**/inicio');
        await editor.screenshot({path:folder+'/nav.png'});
        await click('[data-page=portafolio]');
        await editor.waitForURL('**/administracion/portafolio');
        // Restore a blank document between runs without touching a real server.
        assert.ok((await editor.context().cookies()).some(c => c.name === 'jauservice_browser_test'));
        await editor.evaluate(async () => {
            const cfg = document.querySelector('#admin').dataset;
            const headers = {'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,Accept:'application/json','Content-Type':'application/json'};
            if (cfg.published === '1') await fetch(cfg.unpublish,{method:'POST',headers,body:JSON.stringify({revision:cfg.revision})});
            const sections = [['Experiencia laboral','main','timeline'],['Proyectos','main','cards'],['Habilidades profesionales','skills','list'],['Habilidades técnicas','skills','tags'],['Idiomas','education','list'],['Estudios','education','list']].map(([title,zone,style])=>({title,zone,style,items:[]}));
            const reply = await fetch(cfg.save,{method:'POST',headers,body:JSON.stringify({revision:Number(cfg.revision)+Number(cfg.published),document:JSON.stringify({profile:{},sections})})});
            if (!reply.ok) throw new Error('Cannot reset disposable fixture');
        });
        await editor.reload();
        await review(editor,'start');
        await click('#share');
        assert.equal(await editor.locator('#dialog-title').textContent(),'Editar perfil');
        await fill('title','Marina Pérez');
        await fill('subtitle','Diseñadora de producto');
        await fill('meta','Guadalajara, México');
        await fill('html','Diseño herramientas para que pequeños equipos puedan organizar mejor su trabajo.');
        await fill('url','mailto:marina@example.org');
        await fill('label','Contacto');
        await save();
        const add = section => click('[data-section="'+section+'"] [data-action=add-item]');
        await add(0);
        await fill('title','Diseñadora de experiencias');
        await fill('subtitle','Estudio de diseño');
        await fill('meta','2023 – Actualidad');
        await fill('html','Investigación con usuarios\nDiseño de aplicaciones');
        await editor.locator('#html-source').selectText();
        await click('[data-tag=ul]');
        await click('[data-tag=strong]');
        await click('[data-action=render]');
        await editor.waitForSelector('#result strong');
        assert.equal(await editor.locator('#result li').count(),2);
        await review(editor,'dialog-item');
        await save();
        await add(0);
        await fill('title','Diseñadora visual');
        await fill('meta','2020 – 2023');
        await fill('subtitle','Taller editorial');
        await save();
        const order = () => editor.locator('.timeline h3').allTextContents();
        for (const direction of ['up','down']) {
            const done = editor.waitForResponse(r => r.url().endsWith('/borrador'));
            await click('.timeline [data-action='+direction+']:enabled');
            assert.ok((await done).ok());
            const first = direction === 'up' ? 'Diseñadora visual' : 'Diseñadora de experiencias';
            await editor.waitForFunction(s => document.querySelector('.timeline h3').textContent === s, first);
            assert.equal((await order())[0], first);
        }
        await add(1);
        await fill('title','JauService');
        await fill('html','<p>Un espacio para <strong>familias y negocios</strong>.</p><hr>Prototipo y desarrollo.');
        await fill('url','https://example.org/'); await fill('label','Ver proyecto');
        await editor.locator('input[type=file]').setInputFiles('public/img/jauservice-logo.png');
        await fill('alt','Identidad de JauService');
        await save();
        for (const [index,title,subtitle] of [[2,'Dirección de arte',''],[3,'Figma',''],[3,'HTML',''],[4,'Español','Nativo'],[4,'Inglés','Avanzado'],[5,'Diseño gráfico','Universidad de Guadalajara']]) {
            await add(index);
            await fill('title',title);
            await fill('subtitle',subtitle);
            await save();
        }
        await click('[data-action=add-section]');
        await fill('heading','Cursos');
        await editor.selectOption('#dialog [name=zone]','education');
        await review(editor,'dialog-section');
        await save();
        await add(6);
        await fill('title','PalabraLarga'.repeat(13));
        await fill('html','<h3>Curso</h3><p>'+('texto'.repeat(70))+'</p>');
        await save();
        await editor.reload();
        await review(editor,'editor');
        await click('#preview');
        assert.equal(await editor.locator('.tools:visible').count(),0);
        await review(editor,'preview');
        await click('#preview');
        await click('[data-section="6"] [data-action=item]');
        await editor.selectOption('#dialog [name=destination]','2');
        await save();
        assert.equal(await editor.locator('[data-section="2"] .entry').count(),2);
        await click('[data-section="2"] [data-item="1"] [data-action=item]');
        await click('[data-action=delete]');
        await save();
        await click('[data-section="6"] [data-action=section]');
        await click('[data-action=delete]');
        await save();
        await click('#share');
        await fill('password','PortafolioSeguro2026');
        await save('publicar');
        await review(editor,'dialog-share');
        await reader.goto(base+'/portafolio');
        await review(reader,'gate');
        assert.ok(!(await reader.content()).includes('Marina Pérez'));
        await reader.locator('[name=password]').fill('PortafolioSeguro2026');
        await reader.locator('button').tap();
        await reader.waitForSelector('.profile h1');
        await reader.locator('.picture img').scrollIntoViewIfNeeded();
        await reader.waitForFunction(() => document.querySelector('.picture img').naturalWidth > 0);
        assert.equal(await reader.locator('.profile h1').textContent(),'Marina Pérez');
        assert.equal(await reader.locator('[data-action]').count(),0);
        assert.equal(await reader.locator('.timeline li').count(),2);
        await review(reader,'public');
        await click('#dialog [data-action=close]');
        await click('[data-action=profile]');
        await fill('title','Marina Pérez Ríos');
        await save();
        assert.match(await editor.locator('#share').textContent(),/Publicar cambios/);
        await review(editor,'pending');
        await reader.reload();
        assert.equal(await reader.locator('.profile h1').textContent(),'Marina Pérez');
        await click('#share');
        await save('publicar');
        await reader.reload();
        assert.equal(await reader.locator('.profile h1').textContent(),'Marina Pérez Ríos');
        await reader.locator('.reader-bar button').tap();
        await reader.waitForSelector('.gate-card');
        await click('[data-action=delete]');
        await save('retirar');
        await reader.reload();
        assert.equal(await reader.locator('[name=password]').count(),0);
        assert.deepEqual(errors,[]);
        console.log('Portfolio editor, formatting, preview, ordering, upload, publication and guest access passed. Layout checks: '+checks);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode=1; });
