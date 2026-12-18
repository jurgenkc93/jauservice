// Touch interactions on the disposable server created by serve-browser-tests.php.
const fs=require('node:fs');
const assert=require('node:assert/strict');
const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080';
const accounts=JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        const context=await browser.newContext({viewport:{width:390,height:844},hasTouch:true,isMobile:true,deviceScaleFactor:2});
        const page=await context.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
        await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(accounts.adminEmail);
        await page.locator('#account-login [name=password]').fill('MiClaveSegura2026');await page.locator('#account-login button').click();await page.waitForURL('**/inicio');
        const task=await page.evaluate(async()=>{
            const finance=await window.JauWorkspaceAPI.request('/api/business-workspace');
            if(!finance.businesses.length){finance.businesses.push({id:Date.now(),name:'Proyecto táctil',description:'Pruebas',type:'Negocio',icon:'T'});await window.JauBusiness.commit(finance);}
            const start=window.JauDates.today(),end=new Date(start+'T12:00:00Z');end.setUTCDate(end.getUTCDate()+2);
            const t={id:crypto.randomUUID(),title:'Prueba táctil',description:'Interacciones con puntero táctil',business:finance.businesses[0].id,parent:null,status:'Por hacer',priority:'Media',tags:'Prueba',start,end:end.toISOString().slice(0,10),progress:0};
            await window.JauWorkspaceAPI.request('/api/workspace-tasks',t,'POST');return t;
        });
        await page.goto(base+'/tareas');
        assert.equal(await page.evaluate(()=>matchMedia('(pointer:coarse)').matches),true);
        const cdp=await context.newCDPSession(page);
        const grip=page.locator(`[data-task-open="${task.id}"] [data-task-grip]`);await grip.scrollIntoViewIfNeeded();
        const start=await grip.boundingBox(),column=await page.locator('[data-task-drop="1"]').boundingBox(),scroller=await page.locator('.task-kanban').boundingBox();
        const x=start.x+start.width/2,y=start.y+start.height/2,target=Math.min(scroller.x+scroller.width-12,column.x+24);
        const saved=page.waitForResponse(r=>r.request().method()==='PUT'&&r.url().endsWith('/api/workspace-tasks/'+task.id));
        await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x,y}]});
        await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:(x+target)/2,y}]});
        await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:target,y}]});
        await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
        assert.equal((await saved).status(),200);
        const get=()=>page.evaluate(async id=>(await window.JauWorkspaceAPI.request('/api/workspace-tasks')).tasks.find(t=>t.id===id),task.id);
        assert.equal((await get()).status,'En curso');assert.equal(await page.locator('#task-dialog[open]').count(),0);
        await page.locator('[data-task-view=gantt]').click();
        const bar=page.locator(`.task-gantt-bar[data-task-open="${task.id}"]`);await bar.scrollIntoViewIfNeeded();
        await bar.evaluate(el=>{const scroller=el.closest('.task-gantt-scroll'),r=scroller.getBoundingClientRect(),label=document.querySelector('.task-gantt-label').getBoundingClientRect().width,b=el.getBoundingClientRect();scroller.scrollLeft+=b.x+b.width/2-(r.left+label+(r.width-label)/2);});
        const handle=await page.locator(`[data-task-open="${task.id}"] [data-task-resize=end]`).boundingBox();
        const hx=handle.x+handle.width/2,hy=handle.y+handle.height/2;
        const resized=page.waitForResponse(r=>r.request().method()==='PUT'&&r.url().endsWith('/api/workspace-tasks/'+task.id));
        await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:hx,y:hy}]});
        await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:hx+20,y:hy}]});
        await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:hx+38,y:hy}]});
        await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
        assert.equal((await resized).status(),200);
        const result=await get();assert.equal(result.start,task.start);assert.ok(result.end>task.end);
        assert.equal(await page.locator('#task-dialog[open]').count(),0);
        assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
        fs.mkdirSync('tmp/responsive-review',{recursive:true});await page.screenshot({path:'tmp/responsive-review/gantt-touch-390.png',fullPage:true});
        assert.deepEqual(errors,[]);
        console.log('Touch at 390px: Kanban column change and Gantt resize persisted without accidental dialogs or page overflow.');
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
