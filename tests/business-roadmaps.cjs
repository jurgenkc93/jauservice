// Local design tests. Use the workspace renderer and fixtures without Laravel or database access.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {pathToFileURL} = require('node:url');
const {chromium} = require('playwright-core');

const origin = 'http://roadmap.test';
const output = 'tmp/browser-test-roadmap';
const assets = ['vendor/bootstrap/bootstrap.min.css','css/workspace.css','css/collaborators.css','css/workspace-live.css','css/business-roadmaps.css'];
const scripts = ['family-dates','family-registration','roadmap-planner','business-roadmaps','business-sales','business-closings','collaborators','workspace'];
const fixture = require('./fixtures/workspace.json');
const pageHTML = `<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
${assets.map(h=>'<link rel="stylesheet" href="/'+h+'">').join('')}
<body class="ui-84 ui-85 ui-86 ui-87"><nav><a data-page="negocios" href="/negocios"></a></nav>
<span id="breadcrumb"></span><a class="login-link"></a><main id="app"></main><dialog id="modal"><h2 id="modal-title"></h2><div id="modal-body"></div></dialog><div id="toast"></div>
<script>
window.JauSession={user:{id:1,isAdmin:true,name:'Ejemplo'},workspace:{ownerId:1,isOwner:true},people:[],business:${JSON.stringify(fixture)}};
window.JauTicket={create(){}};
window.JauWorkspaceAPI={request:async url=>({business:new URL(url,location).searchParams.get('business'),members:[],allMembers:[]})};
</script>
${scripts.map(s=>'<script src="/js/'+s+'.js"></script>').join('')}</body></html>`;

(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        fs.mkdirSync(output,{recursive:true});
        const p=await browser.newPage({viewport:{width:1360,height:910}});
        const errors=[];
        p.setDefaultTimeout(3200);
        p.on('pageerror',e=>{errors.push(e.message);console.error(e.message,e.stack)});
        await p.route(/^https?:/,async route=>{
            const url = new URL(route.request().url());
            if (url.hostname==='fonts.googleapis.com') return route.fulfill({contentType:'text/css',body:''});
            if(url.origin===origin && url.pathname.startsWith('/negocios'))return route.fulfill({contentType:'text/html',body:pageHTML});
            if(url.origin===origin && /^\/(js|css|fonts|img|vendor)\//.test(url.pathname))return route.fulfill({path:'public'+url.pathname});
            errors.push(url.pathname);
            return route.abort();
        });
        const shot=name=>p.screenshot({path:output+'/'+name+'.png'});
        const count=async(sel,n)=>assert.equal(await p.locator(sel).count(),n,sel);
        const action=async (a,index=0)=>p.locator('[data-rm="'+a+'"]').nth(index).click();
        const open=()=>p.locator('[data-roadmaps]').first().click();
        const exit=async()=>{await action('exit');await p.locator('#roadmaps-window').waitFor({state:'detached'})};
        const create=async(name,activate=false)=>{
            await action('new');
            await p.fill('[name=title]',name);
            if(activate)await p.check('[name=featured]');
            await p.click('#roadmaps-window [type=submit]');
        };
        const editItem=async(type,name)=>{
            await p.locator('[data-act="'+type+'"]').first().click();
            await p.fill('#roadmaps-window [name=name]',name);
        };
        const apply=()=>p.click('#roadmaps-window form button.primary:not([type])');
        await p.goto(origin+'/negocios/1');
        await count('[data-roadmaps]',1);
        await count('[data-collab-tasks]',1);
        await count('.rm-summary',0);
        await open();
        await count('.rm-plan',0);
        await create('Plan de prueba');
        await count('.rm-summary',0);
        await action('toggle');
        await count('.rm-summary',1);
        await action('edit');
        await p.fill('[name=title]','Lanzamiento editorial');
        await p.click('#roadmaps-window [type=submit]');
        await create('Siguiente trimestre',true);
        await action('no');
        await action('list');
        await create('Siguiente trimestre');
        await action('toggle',1);
        await action('yes');
        await count('.rm-plan.is-active',1);
        await action('toggle',1);
        await action('yes');
        await action('gantt');
        await editItem('milestone','Revisión editorial');
        await p.fill('[name=pillar]','Comunicación');
        await p.fill('#roadmaps-window [name=start]',new Date(Date.now()+12*86400000).toISOString().slice(0,10));
        await apply();
        await editItem('activity','Preparar la presentación');
        await p.fill('[name=pillar]','Comunicación');
        await p.fill('[name=area]','Marketing');
        await p.selectOption('[name=goal]',{index:1});
        await p.check('[name=next]');
        await apply();
        await p.fill('[name=name]','Revisar los textos');
        await p.selectOption('[name=state]','Terminada');
        await apply();
        await p.click('[data-act=close]');
        await count('.bar',1);
        await count('.pin',1);
        await shot('gantt-negocio');
        await action('list');
        await shot('administrar');
        await exit();
        await p.reload();
        await count('.rm-summary',1);
        assert.match(await p.innerText('.rm-summary'),/Lanzamiento editorial/);
        assert.match(await p.innerText('.rm-summary'),/100%/);
        await count('.rm-preview [data-gantt]',2);
        await shot('negocio-activo');
        await p.locator('.rm-preview [data-gantt]').first().click();
        await p.locator('#roadmaps-window #modal[open] [name=name]').waitFor({state:'visible'});
        assert.equal(await p.locator('#roadmaps-window [name=name]').inputValue(),'Preparar la presentación');
        await p.click('[data-act=close]');
        await exit();
        await p.click('[data-gantt]');
        await count('.bar',1);
        await exit();
        await p.goto(origin+'/negocios/2');
        await count('.rm-summary',0);
        await open();
        await count('.rm-plan',0);
        await exit();
        await p.goto(origin+'/negocios/1');
        await p.setViewportSize({width:390,height:844});
        await p.evaluate(()=>{window.JauSession.workspace.ownerId=77;window.JauBusiness.open(1)});
        await count('.rm-summary',0);
        await p.evaluate(()=>{window.JauSession.workspace.ownerId=1;window.JauSession.user.id=77;window.JauBusiness.open(1)});
        await count('.rm-summary',0);
        await p.reload();
        await count('.rm-summary',1);
        await p.locator('.rm-summary').screenshot({path:output+'/negocio-movil.png'});
        await open();
        await shot('roadmaps-movil');
        assert(await p.locator('#roadmaps-window').evaluate(e=>e.scrollWidth<=e.clientWidth));
        await action('toggle');
        await count('.rm-summary',0);
        await action('toggle');
        await action('delete');
        await action('no');
        await count('.rm-plan',2);
        await action('delete');
        await action('yes');
        await count('.rm-plan',1);
        await count('.rm-summary',0);
        await exit();
        await p.reload();
        await count('.rm-summary',0);
        await count('[data-roadmaps]',1);
        await p.setViewportSize({width:1360,height:910});
        await p.goto(pathToFileURL(path.resolve('docs/prototipos/roadmap.html')).href);
        await count('.bar',8);
        await count('.pin',3);
        await p.locator('[data-act=tasks]').first().click();
        await p.locator('#modal[open] [data-act=newTask]').waitFor({state:'visible'});
        assert.deepEqual(errors,[]);
        console.log('OK · CRUD temporal, activación, cambio, Gantt, tareas simuladas, recarga, aislamiento por negocio, móvil y prototipo independiente.');
    } finally {await browser.close()}
})().catch(error=>{console.error(error);process.exitCode=1});
