// Run against the disposable server from tests/serve-browser-tests.php.
const assert = require('node:assert/strict');
const {chromium} = require('playwright-core');
const fs = require('node:fs');
const base = 'http://127.0.0.1:18080';

(async () => {
    const browser = await chromium.launch({executablePath:process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try {
        const page = await browser.newPage({viewport:{width:1440,height:900}});
        const errors = [], requests = [];
        page.setDefaultTimeout(8000);
        page.on('pageerror', e => errors.push(e.message));
        page.on('request', r => requests.push(r.url()));
        await page.goto(base+'/');
        const find = selector => page.locator(selector);
        assert.ok(await find('.scene img').evaluate(el => el.naturalWidth > el.naturalHeight));
        await find('#motion').click();
        assert.equal(await find('.birds').evaluate(el => getComputedStyle(el).animationPlayState),'paused');
        await find('#night').click();
        assert.equal(await find('#night').getAttribute('aria-pressed'),'true');
        await find('#night').click();
        await find('.pin-tareas').click();
        await find('.checklist label').last().click();
        assert.equal(await find('.checklist output').textContent(),'2 de 3');
        await find('.selectors [data-space="negocios"]').click();
        await find('#costs').press('End');
        assert.equal(await find('#total').textContent(),'-$2,000');
        await find('.selectors [data-space="familia"]').click();
        await find('[data-story]').last().click();
        assert.match(await find('blockquote').textContent(),/bicicleta/);
        await find('summary').first().click();
        assert.equal(await find('details[open]').count(),1);

        await page.emulateMedia({reducedMotion:'reduce'});
        for (const width of [1024,768,600,390,320]) {
            await page.setViewportSize({width,height:800});
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),true);
        }
        await page.reload();
        assert.ok(await find('.scene img').evaluate(el => el.naturalWidth < el.naturalHeight));
        assert.equal(await find('#motion').isVisible(),false);
        await find('#menu').click();
        await page.keyboard.press('Escape');
        assert.equal(await find('#mobile-links').isVisible(),false);
        await find('#menu').click();
        await find('#mobile-links a[href="#espacios"]').click();
        assert.equal(await find('#mobile-links').isVisible(),false);
        await find('.pin-negocios').click();
        assert.equal(await find('#demo-negocios').isVisible(),true);
        assert.ok(requests.every(url => url.startsWith(base+'/') && !url.includes('/api/') && !url.includes('/login')));

        const {adminEmail} = JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
        await page.route('https://fonts.googleapis.com/**', route => route.abort());
        await page.setViewportSize({width:1280,height:800});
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
        console.log('Public home, local assets, interactions, mobile navigation, login and logout passed.');
    } finally {
        await browser.close();
    }
})().catch(error => {console.error(error);process.exitCode=1;});
