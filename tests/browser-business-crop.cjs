// Requires the disposable tests/serve-browser-tests.php server.
const assert=require('node:assert/strict'),fs=require('node:fs');const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080';
(async()=>{const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});try{
 const context=await browser.newContext({viewport:{width:1280,height:900}}),page=await context.newPage();page.setDefaultTimeout(15000);const errors=[];page.on('pageerror',error=>errors.push(error.message));
 const accounts=JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
 await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(accounts.superadminEmail);await page.locator('#account-login [name=password]').fill('MiClaveSegura2026');await page.locator('#account-login button').click();await page.waitForURL('**/inicio');
 await page.goto(base+'/negocios');await page.locator('[data-action=business]').click();await page.locator('#business-form [name=name]').fill('Negocio con recorte');await page.locator('#business-form [name=description]').fill('Selección real en canvas');await page.locator('#business-form button').click();await page.waitForFunction(()=>!document.querySelector('dialog[open]'));
 const stripe=await page.evaluate(()=>{const canvas=document.createElement('canvas');canvas.width=1800;canvas.height=600;const c=canvas.getContext('2d');for(const [color,x]of [['red',0],['lime',600],['blue',1200]]){c.fillStyle=color;c.fillRect(x,0,600,600);}return canvas.toDataURL('image/png').split(',')[1];});
 await page.locator('[data-business-image]').first().click();assert.equal(await page.locator('#business-image-form [type=submit]').isDisabled(),true);
 await page.locator('#business-image-form [name=image]').setInputFiles({name:'stripes.png',mimeType:'image/png',buffer:Buffer.from(stripe,'base64')});await page.locator('#business-image-preview').waitFor();await page.waitForFunction(()=>!document.querySelector('#business-image-form [type=submit]').disabled);
 const beforeDrag=await page.locator('#business-image-preview').evaluate(canvas=>canvas.toDataURL()),box=await page.locator('#business-image-preview').boundingBox();
 await page.mouse.move(box.x+box.width/2,box.y+box.height/2);await page.mouse.down();await page.mouse.move(box.x+box.width/2+60,box.y+box.height/2,{steps:6});await page.mouse.up();
 assert.notEqual(await page.locator('#business-image-preview').evaluate(canvas=>canvas.toDataURL()),beforeDrag,'Pointer dragging must change the selected area');
 await page.locator('#business-image-form [name=zoom]').evaluate(element=>{element.value='4';element.dispatchEvent(new Event('input',{bubbles:true}));});await page.locator('#business-image-preview').focus();
 for(let i=0;i<55;i++)await page.keyboard.press('Shift+ArrowLeft');
 const upload=page.waitForResponse(response=>/\/api\/businesses\/\d+\/image$/.test(response.url())&&response.request().method()==='POST');await page.locator('#business-image-form [type=submit]').click();assert.equal((await upload).status(),200);await page.waitForFunction(()=>!document.querySelector('dialog[open]'));
 const read=()=>page.evaluate(async()=>{const state=await(await fetch('/api/business-workspace',{headers:{Accept:'application/json'}})).json();return {url:state.businesses[0].imageUrl,revision:state.revision};});
 let saved=await read(),oldUrl=saved.url;
 async function pixels(url){return page.evaluate(async url=>{const blob=await(await fetch(url)).blob(),bitmap=await createImageBitmap(blob),canvas=document.createElement('canvas');canvas.width=bitmap.width;canvas.height=bitmap.height;const c=canvas.getContext('2d');c.drawImage(bitmap,0,0);return {width:bitmap.width,height:bitmap.height,center:[...c.getImageData(700,300,1,1).data],edge:[...c.getImageData(5,5,1,1).data]};},url);}
 const blue=await pixels(oldUrl);assert.equal(blue.width,1400);assert.equal(blue.height,600);assert.deepEqual(blue.center,[0,0,255,255]);assert.deepEqual(blue.edge,[0,0,255,255]);
 await page.reload();await page.locator('.business-cover').first().waitFor();assert.equal((await read()).url,oldUrl);
 await page.locator('[data-business-image]').first().click();await page.waitForFunction(()=>!document.querySelector('#business-image-form [type=submit]').disabled);
 await page.locator('#business-image-form [name=image]').setInputFiles({name:'invalid.png',mimeType:'image/png',buffer:Buffer.from('invalid image')});await page.waitForFunction(()=>document.querySelector('#business-image-status').textContent.includes('No se pudo abrir'));assert.equal(await page.locator('#business-image-form [type=submit]').isDisabled(),true);
 const red=await page.evaluate(()=>{const c=document.createElement('canvas');c.width=320;c.height=640;const x=c.getContext('2d');x.fillStyle='red';x.fillRect(0,0,320,640);return c.toDataURL('image/png').split(',')[1];});
 await page.locator('#business-image-form [name=image]').setInputFiles({name:'portrait.png',mimeType:'image/png',buffer:Buffer.from(red,'base64')});await page.waitForFunction(()=>!document.querySelector('#business-image-form [type=submit]').disabled);
 await page.setViewportSize({width:390,height:844});assert.equal(await page.locator('#business-image-form').evaluate(element=>element.scrollWidth>element.clientWidth),false);
 await page.locator('#business-image-reset').click();await page.locator('#business-image-form [type=submit]').click();await page.waitForFunction(()=>!document.querySelector('dialog[open]'));
 saved=await read();assert.notEqual(saved.url,oldUrl);assert.equal((await context.request.get(base+oldUrl)).status(),404);assert.deepEqual((await pixels(saved.url)).center,[255,0,0,255]);
 const stranger=await browser.newContext();assert.equal((await stranger.request.get(base+saved.url,{headers:{Accept:'application/json'}})).status(),401);
 assert.deepEqual(errors,[]);console.log('Business crop browser passed: selected pixels saved without guides, zoom/keyboard positioning, persistence after reload, existing-image editing, invalid file rejection, portrait replacement, old file deletion, private access and mobile layout.');
}finally{await browser.close();}})().catch(error=>{console.error(error);process.exitCode=1;});
