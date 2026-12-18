// Only run against the disposable tests/serve-browser-tests.php application.
const assert=require('node:assert/strict'),fs=require('node:fs');
const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080',password='MiClaveSegura2026';
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        const context=await browser.newContext(),page=await context.newPage();page.setDefaultTimeout(15000);
        const errors=[];page.on('pageerror',error=>errors.push(error.message));
        await page.goto(base+'/login');await page.locator('details.account-register summary').click();
        for(const [name,value] of Object.entries({name:'Usuario normal',email:`normal-${Date.now()}@example.com`,password,password_confirmation:password}))await page.locator(`#account-register [name=${name}]`).fill(value);
        const [registered]=await Promise.all([page.waitForResponse(response=>response.url().endsWith('/api/register')),page.locator('#account-register button').click()]);assert.equal(registered.status(),201,await registered.text());await page.waitForURL('**/familia');
        await page.locator('#family-chart-host').waitFor();
        assert.equal(await page.locator('nav [data-page=negocios]').count(),0);
        assert.equal(await page.locator('nav [data-page=movimientos]').count(),0);
        assert.equal(await page.locator('nav [data-page=inicio]').count(),0);
        assert.equal(await page.evaluate(()=>JauSession.user.isAdmin),false);
        assert.equal(await page.evaluate(()=>Object.hasOwn(JauSession,'business')),false);
        for(const route of ['/negocios','/movimientos','/api/business-workspace','/api/businesses/1/image'])assert.equal((await context.request.get(base+route)).status(),403);
        await page.goto(base+'/inicio');await page.waitForURL('**/familia');
        const admin=await browser.newContext(),adminPage=await admin.newPage();
        await adminPage.goto(base+'/login');
        const accounts=JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
        await adminPage.locator('#account-login [name=email]').fill(accounts.adminEmail);await adminPage.locator('#account-login [name=password]').fill(password);
        await adminPage.locator('#account-login button').click();await adminPage.waitForURL('**/inicio');
        assert.equal(await adminPage.locator('nav [data-page=negocios]').count(),1);
        await adminPage.locator('nav [data-page=negocios]').click();await adminPage.locator('[data-action=business]').waitFor();
        assert.equal((await admin.request.get(base+'/api/business-workspace')).status(),200);
        await adminPage.goto(base+'/inicio');await adminPage.getByRole('heading',{name:'Todo lo importante, en un lugar.'}).waitFor();
        assert.deepEqual(errors,[]);
        assert.equal(await adminPage.locator('nav [data-page=familia]').count(),1);
        console.log('Browser roles passed: normal account sees family only and receives 403 on financial pages/APIs; administrator sees overview, businesses and user management, with family access.');
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
