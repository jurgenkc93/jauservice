// Disposable tests/serve-browser-tests.php application only.
const assert=require('node:assert/strict');const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080',password='MiClaveSegura2026';
async function login(page,email){await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(email);await page.locator('#account-login [name=password]').fill(password);await page.locator('#account-login button').click();await page.waitForURL('**/familia');}
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 try{
  const first=await browser.newContext(),second=await browser.newContext(),page=await first.newPage(),other=await second.newPage();page.setDefaultTimeout(15000);other.setDefaultTimeout(15000);
  const errors=[];page.on('pageerror',error=>errors.push(error.message));
  const email=`settings-${Date.now()}@example.com`,newEmail='new-'+email;
  await page.goto(base+'/login');await page.locator('details.account-register summary').click();
  for(const [name,value]of Object.entries({name:'Cuenta preferencias',email,password,password_confirmation:password}))await page.locator(`#account-register [name=${name}]`).fill(value);
  await page.locator('#account-register button').click();await page.waitForURL('**/familia');await login(other,email);
  await page.goto(base+'/login');await page.locator('#account-profile-form').waitFor();
  await page.locator('#account-profile-form [name=name]').fill('Nombre actualizado');await page.locator('#account-profile-form [name=email]').fill(newEmail);await page.locator('#account-profile-form [name=current_password]').fill(password);
  await page.locator('#account-profile-form button').click();await page.waitForFunction(email=>document.querySelector('#account-profile-form [name=email]')?.value===email&&document.querySelector('h1')?.textContent==='Nombre actualizado',newEmail);
  assert.equal((await second.request.get(base+'/api/account',{headers:{Accept:'application/json'}})).status(),401);
  await page.locator('#account-preferences-form [name=locale]').selectOption('en-US');await page.locator('#account-preferences-form [name=timezone]').selectOption('America/Tijuana');await page.locator('#account-preferences-form button').click();
  await page.waitForFunction(()=>JauSession.user.locale==='en-US'&&JauSession.user.timezone==='America/Tijuana');await page.locator('#account-sessions-form').waitFor();
  assert.equal(await page.evaluate(()=>JauDates.format('2000-03-04')),'March 4, 2000');
  await login(other,newEmail);await page.locator('[data-account-refresh]').click();await page.waitForFunction(()=>document.querySelector('.account-sessions')?.textContent.includes('Otra sesión'));
  await page.locator('#account-sessions-form [name=current_password]').fill(password);await page.locator('#account-sessions-form button').click();await page.waitForFunction(()=>document.querySelector('#toast')?.textContent==='Las demás sesiones se cerraron.');
  assert.equal((await second.request.get(base+'/api/account',{headers:{Accept:'application/json'}})).status(),401);
  const current=await first.request.get(base+'/api/account',{headers:{Accept:'application/json'}});assert.equal(current.status(),200);assert.equal((await current.json()).user.locale,'en-US');
  assert.deepEqual(errors,[]);console.log('Browser account settings passed: own profile/email update, persisted regional/timezone preferences, effective date formatting, private session list, other sessions revoked and current session preserved.');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
