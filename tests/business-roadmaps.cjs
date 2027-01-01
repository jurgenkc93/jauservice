// Local design tests. Use the workspace renderer and fixtures without Laravel or database access.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {pathToFileURL} = require('node:url');
const {chromium} = require('playwright-core');

const origin = 'http://roadmap.test';
const output = process.env.ROADMAP_TEST_OUTPUT || 'tmp/browser-test-roadmap';
const assets = ['vendor/bootstrap/bootstrap.min.css','css/workspace.css','css/collaborators.css','css/workspace-live.css','css/business-roadmaps.css'];
const scripts = ['family-dates','family-registration','roadmap-planner','roadmap-json','business-roadmaps','business-sales','business-closings','collaborators','workspace'];
const fixture = require(path.resolve('tests/fixtures/workspace.json'));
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
        const p=await browser.newPage({viewport:{width:1440,height:960}});
        const errors=[];
        p.on('pageerror',e=>errors.push(e.message));
        p.setDefaultTimeout(5000);
        await p.route(/^https?:/,async route=>{
            const url=new URL(route.request().url());
            if(url.hostname==='fonts.googleapis.com')return route.fulfill({contentType:'text/css',body:''});
            if(url.origin===origin&&url.pathname.startsWith('/negocios'))return route.fulfill({contentType:'text/html',body:pageHTML});
            if(url.origin===origin&&/^\/(js|css|fonts|img|vendor)\//.test(url.pathname)){
                const staged=process.env.ROADMAP_ASSET_ROOT&&path.join(process.env.ROADMAP_ASSET_ROOT,'public',url.pathname);
                return route.fulfill({path:staged&&fs.existsSync(staged)?staged:'public'+url.pathname});
            }
            errors.push(url.pathname);return route.abort();
        });
        const action=(a)=>p.locator('[data-rm="'+a+'"]').first().click();
        const choose=id=>p.locator('.rm-plan-choice[data-id="'+id+'"]').click();
        const title=()=>p.locator('.rm-canvas #title');
        const saved=()=>p.evaluate(()=>JSON.parse(sessionStorage.getItem('jau.roadmaps.preview.v1:1:1:1')));
        const create=async(name,active=false)=>{
            await action('new');await p.fill('[name=title]',name);
            if(active)await p.check('[name=featured]');
            await p.click('#roadmaps-window [type=submit]');
        };
        await p.goto(origin+'/negocios/1');
        await p.locator('[data-roadmaps]').first().click();
        await p.waitForURL('**/negocios/1/roadmaps');
        assert.equal(await p.locator('dialog#roadmaps-window').count(),0);
        assert.equal(await p.locator('.rm-empty').count(),1);
        await create('Plan activo',true);
        assert.equal(await title().innerText(),'Plan activo');
        assert.equal((await saved()).featured,1);
        await p.locator('[data-act=activity]').first().click();
        await p.fill('#roadmaps-window [name=name]','Actividad del plan activo');
        await p.fill('[name=pillar]','Producto');await p.fill('[name=area]','Diseño');await p.fill('[name=owner]','Ana');
        await p.click('#roadmaps-window form button.primary:not([type])');
        assert.equal(await p.locator('.bar').count(),1);
        await create('Plan alternativo');
        assert.equal(await title().innerText(),'Plan alternativo');
        assert.equal(await p.locator('.bar').count(),0);
        assert.equal((await saved()).featured,1);
        await p.evaluate(()=>{window.sidebarBefore=document.querySelector('.rm-sidebar');window.firstBefore=document.querySelector('.rm-plan-choice');});
        await choose(1);
        assert.equal(await title().innerText(),'Plan activo');
        assert.equal(await p.locator('.bar').count(),1);
        assert(await p.evaluate(()=>window.sidebarBefore===document.querySelector('.rm-sidebar')&&window.firstBefore===document.querySelector('.rm-plan-choice')));
        await p.screenshot({path:output+'/roadmaps-escritorio.png',fullPage:true});
        await choose(2);await p.reload();
        assert.equal(await title().innerText(),'Plan alternativo');
        await p.goto(origin+'/negocios/1/roadmaps');
        assert.equal(await title().innerText(),'Plan activo','active is the default on the base URL');
        await action('edit');await p.fill('[name=title]','Plan activo actualizado');
        assert.equal(await p.locator('dialog[open]').count(),0);
        await p.click('#roadmaps-window [type=submit]');
        assert.equal(await title().innerText(),'Plan activo actualizado');
        await action('json');
        assert.equal(await p.locator('.rm-io').count(),1);
        assert.equal(await p.locator('dialog[open]').count(),0);
        await action('list');
        assert.equal(await title().innerText(),'Plan activo actualizado');
        for(const width of [390,768,1440]){
            await p.setViewportSize({width,height:900});
            assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No page overflow at '+width);
            await choose(2);assert.equal(await title().innerText(),'Plan alternativo');
            await choose(1);assert.equal(await p.locator('.bar').count(),1);
            await p.screenshot({path:output+'/roadmaps-'+width+'.png',fullPage:true});
        }
        await action('exit');await p.waitForURL('**/negocios/1');
        assert.match(await p.locator('.rm-summary').innerText(),/Plan activo actualizado/);
        await p.locator('.rm-preview [data-gantt]').first().click();
        await p.locator('#roadmaps-window #modal[open] [name=name]').waitFor();
        assert.equal(await p.locator('#roadmaps-window [name=name]').inputValue(),'Actividad del plan activo');
        await p.locator('[data-act=close]').first().click();
        await choose(2);await action('toggle');await action('yes');
        assert.equal((await saved()).featured,2);
        await p.locator('[data-act=deletePlan]').click();await action('no');
        assert.equal((await saved()).plans.length,2);
        await p.locator('[data-act=deletePlan]').click();await action('yes');
        assert.equal((await saved()).plans.length,1);
        assert.equal(await title().innerText(),'Plan activo actualizado');
        await p.goto(origin+'/negocios/2/roadmaps');
        assert.equal(await p.locator('.rm-empty').count(),1,'businesses keep separate roadmaps');
        await p.goto(origin+'/negocios/1/roadmaps');
        assert.equal(await title().innerText(),'Plan activo actualizado','fallback to first plan without an active plan');
        assert.deepEqual(errors,[]);
        console.log('PASS: independent roadmap page, active default, stable sidebar, selection URL/reload, inline administration, activities, mobile layouts, activation/deletion and business isolation.');
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
