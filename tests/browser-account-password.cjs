const assert=require('node:assert/strict'),fs=require('node:fs');
const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080',oldPassword='MiClaveSegura2026',newPassword='NuevaClaveSegura2027';
async function login(page,email,password){
    await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(email);await page.locator('#account-login [name=password]').fill(password);await page.locator('#account-login button').click();await page.waitForURL(url=>['/inicio','/familia'].includes(url.pathname));
}
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        for(const admin of [false,true]){
            const one=await browser.newContext(),two=await browser.newContext(),page=await one.newPage(),other=await two.newPage();page.setDefaultTimeout(15000);other.setDefaultTimeout(15000);
            const errors=[];page.on('pageerror',error=>errors.push(error.message));
            const email=admin?JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8')).adminEmail:`password-${Date.now()}@example.com`;
            if(admin)await login(page,email,oldPassword);
            else{
                await page.goto(base+'/login');await page.locator('details.account-register summary').click();
                for(const [name,value] of Object.entries({name:'Usuario contraseña',email,password:oldPassword,password_confirmation:oldPassword}))await page.locator(`#account-register [name=${name}]`).fill(value);
                await page.locator('#account-register button').click();await page.waitForURL('**/familia');
            }
            const tree=await page.evaluate(()=>JauSession.treeId);await login(other,email,oldPassword);
            await page.goto(base+'/login');await page.getByText('Cambiar contraseña',{exact:true}).click();
            for(const [name,value] of Object.entries({current_password:oldPassword,password:newPassword,password_confirmation:newPassword}))await page.locator(`#account-password-form [name=${name}]`).fill(value);
            await page.locator('#account-password-form button').click();await page.locator('#account-password-status').filter({hasText:'Contraseña actualizada.'}).waitFor();
            assert.equal((await one.request.get(base+'/api/account',{headers:{Accept:'application/json'}})).status(),200);
            assert.equal((await two.request.get(base+'/api/trees/'+tree,{headers:{Accept:'application/json'}})).status(),401);
            assert.equal(await page.locator('#account-password-form [name=password]').inputValue(),'');
            const [logout]=await Promise.all([page.waitForResponse(response=>response.url().endsWith('/api/logout')),page.locator('[data-collaborate=logout]').click()]);assert.equal(logout.status(),200,'Updated CSRF token must work without a reload');
            await other.goto(base+'/login');await other.locator('#account-login [name=email]').fill(email);await other.locator('#account-login [name=password]').fill(oldPassword);
            const [rejected]=await Promise.all([other.waitForResponse(response=>response.url().endsWith('/api/login')),other.locator('#account-login button').click()]);assert.equal(rejected.status(),422);
            await login(other,email,newPassword);assert.equal(await other.evaluate(()=>JauSession.user.isAdmin),admin);
            if(admin){
                const restored=await other.evaluate(async({current,password})=>{
                    const response=await fetch('/api/account/password',{method:'PUT',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({current_password:current,password,password_confirmation:password})});
                    const result=await response.json();if(response.ok)document.querySelector('meta[name="csrf-token"]').content=result.csrfToken;return response.status;
                },{current:newPassword,password:oldPassword});assert.equal(restored,200);
            }
            assert.deepEqual(errors,[]);await one.close();await two.close();
        }
        console.log('Browser account password passed for both roles: visible account settings, successful change, current session preserved, other session revoked, old password rejected, new password accepted and rotated CSRF token works.');
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
