// Run against tests/serve-browser-tests.php, never against the normal local server.
const assert = require('node:assert/strict');
const {chromium} = require('playwright-core');
const base = 'http://127.0.0.1:18080';
const chrome = process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const edge = process.env.TEST_EDGE || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const password = 'MiClaveSegura2026';
const email = `browser-${Date.now()}@example.com`;
const png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6N10AAAAASUVORK5CYII=';
const api = (page,path,data,method='GET') => page.evaluate(async ({path,data,method})=>{
    const r=await fetch(path,{method,headers:{Accept:'application/json','Content-Type':'application/json',
        'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},...(method==='GET'?{}:{body:JSON.stringify(data)})});
    return {status:r.status,data:await r.json()};
},{path,data,method});
async function register(page,address){
    await page.goto(base+'/login');
    await page.locator('details.account-register summary').click();
    const f=page.locator('#account-register');
    await f.locator('[name=name]').fill('Cuenta de prueba');
    await f.locator('[name=email]').fill(address);
    await f.locator('[name=password]').fill(password);
    await f.locator('[name=password_confirmation]').fill(password);
    await f.locator('button').click();
    await page.waitForURL('**/familia');
}
async function runImport(page){
    await page.locator('[data-collaborate=import]').click();
    await page.locator('#family-import button').click();
    await page.waitForFunction(()=>document.querySelector('#modal-title')?.textContent==='Resultado de la importación');
    const text=await page.locator('#modal-body').innerText();
    await page.locator('#modal .icon-button').click();
    return text;
}
(async()=>{
    let first,second;
    try{
        first=await chromium.launch({executablePath:chrome,headless:true});
        const context=await first.newContext();const page=await context.newPage();
        page.setDefaultTimeout(15000);
        page.on('response',async r=>{if(r.status()>=400&&r.url().includes('/api/'))console.error('API error',r.status(),r.url(),await r.text().catch(()=>''));});
        const errors=[];page.on('pageerror',e=>errors.push(e.message));
        await register(page,email);
        const tree=await page.evaluate(()=>JauSession.treeId);
        const original=await page.evaluate(async png=>{
            const people=[{id:10,name:'Persona importada',mother:20,father:30,spouses:[],birth:'1994'},
                {id:20,name:'Madre importada',mother:0,father:0,spouses:[30],partnerLabels:{30:'Expareja'}},
                {id:30,name:'Padre importado',mother:0,father:0,spouses:[20]}];
            const raw=JSON.stringify({people,businesses:[],movements:[]});localStorage.setItem('raices-demo-v1',raw);
            const db=await new Promise((resolve,reject)=>{const q=indexedDB.open('jauservice-memories',1);q.onupgradeneeded=()=>q.result.createObjectStore('profiles',{keyPath:'id'});q.onsuccess=()=>resolve(q.result);q.onerror=()=>reject(q.error);});
            const blob=new Blob([Uint8Array.from(atob(png),c=>c.charCodeAt(0))],{type:'image/png'});
            await new Promise((resolve,reject)=>{const tx=db.transaction('profiles','readwrite');tx.objectStore('profiles').put({id:10,
                stories:[{id:'local-story',title:'Historia del navegador',text:'Recuerdo conservado',date:'',images:[{id:'local-image',name:'recuerdo.png',blob}]}],
                documents:[{id:'local-doc',title:'Carta original',description:'Del navegador',date:'',name:'carta.txt',blob:new Blob(['Carta del navegador'],{type:'text/plain'})}]});tx.oncomplete=resolve;tx.onerror=()=>reject(tx.error);});
            db.close();return raw;
        },png);
        assert.match(await runImport(page),/3 personas nuevas; 0 ya importadas/);
        assert.equal(await page.evaluate(()=>localStorage.getItem('raices-demo-v1')),original);
        const firstPeople=(await api(page,`/api/trees/${tree}`)).data.people;
        const child=firstPeople.find(p=>p.name==='Persona importada');
        const mother=firstPeople.find(p=>p.name==='Madre importada');
        const father=firstPeople.find(p=>p.name==='Padre importado');
        assert.equal(child.mother,mother.id);assert.equal(child.father,father.id);assert.deepEqual(mother.spouses,[father.id]);
        assert.match(await runImport(page),/0 personas nuevas; 3 ya importadas/);
        assert.equal((await api(page,`/api/trees/${tree}`)).data.people.length,4);
        const memoriesUrl=`/api/trees/${tree}/people/${child.id}/memories`;
        let memories=(await api(page,memoriesUrl)).data;
        assert.equal(memories.stories.length,1);assert.equal(memories.documents.length,1);
        const download=memories.documents[0].url;
        assert.equal(await (await context.request.get(base+download)).text(),'Carta del navegador');
        await page.goto(base+`/familia/${child.id}`);
        await page.locator('.memory-story').waitFor();
        await page.waitForFunction(()=>document.querySelector('.memory-photo img')?.naturalWidth===1);
        await page.locator('[data-portrait-image]').click();
        await page.locator('#portrait-form button').waitFor({state:'visible'});
        await page.waitForFunction(()=>!document.querySelector('#portrait-form button').disabled);
        await page.locator('#portrait-form button').click();
        await page.waitForFunction(()=>!document.querySelector('dialog[open]'));
        await page.getByRole('button',{name:'Editar historia',exact:true}).click();
        await page.locator('#memory-edit-form [name=content]').fill('Historia editada en Chrome');
        await page.locator('#memory-edit-form button').click();
        await page.getByText('Historia editada en Chrome',{exact:true}).waitFor();
        await page.locator('[data-memory-action=document]').click();
        await page.locator('#document-form [name=title]').fill('Documento del servidor');
        await page.locator('#document-form [name=document]').setInputFiles({name:'nuevo.txt',mimeType:'text/plain',buffer:Buffer.from('Documento nuevo')});
        await page.locator('#document-form button').click();
        await page.getByRole('heading',{name:'Documento del servidor'}).waitFor();
        await page.goto(base+'/familia');
        assert.match(await runImport(page),/0 personas nuevas; 3 ya importadas/);
        memories=(await api(page,memoriesUrl)).data;
        assert.equal(memories.stories[0].text,'Historia editada en Chrome');assert.equal(memories.documents.length,2);
        assert.equal(await page.evaluate(()=>localStorage.getItem('raices-demo-v1')),original);
        const originalBlobText=await page.evaluate(async()=>{
            const store=await import('/js/person-store.js');const profiles=await store.readBrowserProfiles('jauservice-memories');return profiles.find(p=>p.id===10).documents[0].blob.text();
        });assert.equal(originalBlobText,'Carta del navegador');
        await page.goto(base+'/login');await page.locator('[data-collaborate=logout]').click();await page.waitForSelector('#account-login');
        await first.close();first=null;

        // A different browser executable with no shared cookies, IndexedDB or localStorage.
        second=await chromium.launch({executablePath:edge,headless:true});
        const other=await second.newContext();const page2=await other.newPage();
        await page2.goto(base+'/login');
        assert.equal(await page2.evaluate(()=>localStorage.getItem('jauservice-import-source-raices-demo-v1')),null);
        await page2.locator('#account-login [name=email]').fill(email);
        await page2.locator('#account-login [name=password]').fill(password);
        await page2.locator('#account-login button').click();await page2.waitForURL('**/familia');
        const remote=(await api(page2,`/api/trees/${tree}`)).data.people;
        assert.equal(remote.length,4);assert.equal(remote.find(p=>p.id===child.id).mother,mother.id);
        assert.match(remote.find(p=>p.id===child.id).photo,/^data:image\/jpeg;base64,/);
        await page2.goto(base+`/familia/${child.id}`);
        await page2.getByText('Historia editada en Chrome',{exact:true}).waitFor();
        await page2.getByRole('heading',{name:'Documento del servidor'}).waitFor();
        assert.equal(await (await other.request.get(base+download)).text(),'Carta del navegador');
        const stranger=await second.newContext();const page3=await stranger.newPage();await register(page3,`stranger-${email}`);
        assert.equal((await api(page3,`/api/trees/${tree}`)).status,403);
        assert.equal((await api(page3,memoriesUrl)).status,403);
        assert.equal((await api(page3,download)).status,403);
        assert.equal((await api(page3,`/api/trees/${tree}`,{people:remote,revision:1},'PUT')).status,403);
        assert.deepEqual(errors,[]);
        console.log('Browser persistence passed: Chrome -> logout -> Edge; people/parents/partners, private memories and downloads, portrait from imported image, document upload, story edit, repeatable browser/Blob import, preserved originals and stranger denied.');
    }catch(error){
        for(const browser of [first,second].filter(Boolean))for(const context of browser.contexts())for(const page of context.pages()){
            console.error('Browser failure:',page.url(),await page.locator('#toast').textContent().catch(()=>''),await page.locator('#modal-body').innerText().catch(()=>''));
        }
        throw error;
    }finally{await first?.close();await second?.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
