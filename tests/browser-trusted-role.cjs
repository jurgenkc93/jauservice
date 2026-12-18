const assert=require('node:assert/strict'),fs=require('node:fs');const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080',password='MiClaveSegura2026';
(async()=>{const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});try{
 const admin=await browser.newContext(),page=await admin.newPage();page.setDefaultTimeout(15000);
 const accounts=JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
 await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(accounts.adminEmail);await page.locator('#account-login [name=password]').fill(password);await page.locator('#account-login button').click();await page.waitForURL('**/inicio');
 assert.equal(await page.locator('nav [data-page=familia]').count(),1);
 await page.goto(base+'/usuarios');await page.locator('[data-user-action=create]').click();const email=`trusted-${Date.now()}@example.com`;
 for(const [name,value]of Object.entries({name:'Persona cercana',email,password,password_confirmation:password,current_password:password}))await page.locator(`#user-management-form [name=${name}]`).fill(value);
 await page.locator('#user-management-form [name=role]').selectOption('trusted');await page.locator('#user-management-form button').click();await page.waitForFunction(()=>!document.querySelector('dialog[open]'));
 const context=await browser.newContext(),trusted=await context.newPage();trusted.setDefaultTimeout(15000);
 await trusted.goto(base+'/login');await trusted.locator('#account-login [name=email]').fill(email);await trusted.locator('#account-login [name=password]').fill(password);await trusted.locator('#account-login button').click();await trusted.waitForURL('**/inicio');
 assert.equal(await trusted.locator('nav [data-page=familia]').count(),1);assert.equal(await trusted.locator('nav [data-page=usuarios]').count(),0);assert.equal(await trusted.locator('nav [data-page=negocios]').count(),1);
 assert.equal((await context.request.get(base+'/familia')).status(),200);await trusted.goto(base+'/familia');const tree=await trusted.evaluate(()=>JauSession.treeId);assert.equal((await context.request.get(base+'/api/trees/'+tree,{headers:{Accept:'application/json'}})).status(),200);
 assert.equal((await context.request.get(base+'/api/users',{headers:{Accept:'application/json'}})).status(),403);assert.equal((await context.request.get(base+'/api/business-workspace',{headers:{Accept:'application/json'}})).status(),200);
 await trusted.goto(base+'/login');await trusted.locator('#account-preferences-form').waitFor();assert.equal(await trusted.evaluate(()=>JauSession.user.role),'trusted');
 console.log('Browser trusted role passed: admin assignment, finance landing/navigation, family available and user-management forbidden, account settings available.');
}finally{await browser.close();}})().catch(error=>{console.error(error);process.exitCode=1;});
