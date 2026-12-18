const assert=require('node:assert/strict'),fs=require('node:fs');const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080',password='MiClaveSegura2026';
async function login(page,email){await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(email);await page.locator('#account-login [name=password]').fill(password);await page.locator('#account-login button').click();await page.waitForURL('**/inicio');}
(async()=>{const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});try{
 const accounts=JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8')),context=await browser.newContext({viewport:{width:1440,height:1000}}),page=await context.newPage();page.setDefaultTimeout(15000);
 const errors=[];page.on('pageerror',error=>errors.push(error.message));await login(page,accounts.adminEmail);await page.goto(base+'/usuarios');
 const row=page.locator('.users-table tbody tr').filter({hasText:accounts.superadminEmail});await row.waitFor();assert.equal(await row.locator('[data-user-action]').count(),0);await row.getByText('Cuenta protegida',{exact:true}).waitFor();
 fs.mkdirSync('tmp/browser-test-layout',{recursive:true});
 await page.screenshot({path:'tmp/browser-test-layout/users-desktop.png',fullPage:true});
 await page.locator('[data-user-action=create]').click();const dialog=page.locator('dialog[open]');
 const width=(await dialog.boundingBox()).width;assert.ok(width>=650&&width<=760,'Desktop form width');
 const name=await page.locator('#user-management-form [name=name]').boundingBox(),email=await page.locator('#user-management-form [name=email]').boundingBox();assert.equal(name.y,email.y);assert.ok(name.width>250);
 await page.screenshot({path:'tmp/browser-test-layout/users-form-desktop.png',fullPage:true});await page.locator('#modal .icon-button').click();
 await page.setViewportSize({width:390,height:844});assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,'Mobile page must not overflow horizontally');
 await page.screenshot({path:'tmp/browser-test-layout/users-mobile.png',fullPage:true});await page.locator('[data-user-action=create]').click();
 assert.ok((await dialog.boundingBox()).width<=370);assert.equal(await dialog.evaluate(element=>element.scrollWidth>element.clientWidth),false);
 const mobileName=await page.locator('#user-management-form [name=name]').boundingBox(),mobileEmail=await page.locator('#user-management-form [name=email]').boundingBox();assert.ok(mobileEmail.y>mobileName.y);
 await page.screenshot({path:'tmp/browser-test-layout/users-form-mobile.png',fullPage:true});await page.locator('#modal .icon-button').click();
 const result=await page.evaluate(async(email)=>{const list=await(await fetch('/api/users?search='+encodeURIComponent(email),{headers:{Accept:'application/json'}})).json(),target=list.users[0];const response=await fetch('/api/users/'+target.id,{method:'PUT',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({name:'Tampered',email:target.email,role:'admin',revision:target.revision,current_password:'MiClaveSegura2026'})});return response.status;},accounts.superadminEmail);assert.equal(result,403);
 const owner=await browser.newContext(),superPage=await owner.newPage();await login(superPage,accounts.superadminEmail);assert.equal(await superPage.evaluate(()=>JauSession.user.role),'superadmin');
 await superPage.goto(base+'/login');await superPage.getByText('Rol: Superadmin',{exact:true}).waitFor();assert.deepEqual(errors,[]);
 console.log('Browser Superadmin passed: protected row, direct admin tampering rejected, Superadmin account label and responsive table/form proportions at 1440px and 390px.');
}finally{await browser.close();}})().catch(error=>{console.error(error);process.exitCode=1;});
