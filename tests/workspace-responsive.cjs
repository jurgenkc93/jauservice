// Real browser layout checks against tests/serve-browser-tests.php only.
const fs=require('node:fs');
const assert=require('node:assert/strict');
const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080',password='MiClaveSegura2026';
const accounts=JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
const widths=[320,360,390,650,768,1024,1280,1600];
const report=[],failures=[];
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        const page=await browser.newPage({viewport:{width:1600,height:1000}}),errors=[];
        page.on('pageerror',error=>errors.push(error.message));
        await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(accounts.adminEmail);
        await page.locator('#account-login [name=password]').fill(password);await page.locator('#account-login button').click();await page.waitForURL('**/inicio');
        const ownerEmail='responsive-owner-'+Date.now()+'@example.com';
        await page.evaluate(async ({email,password})=>{await window.JauWorkspaceAPI.request('/api/users',{name:'Propietario de revisión',email,password,password_confirmation:password,current_password:password,role:'admin'},'POST');await window.JauWorkspaceAPI.request('/api/logout',{},'POST');},{email:ownerEmail,password});
        await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(ownerEmail);await page.locator('#account-login [name=password]').fill(password);await page.locator('#account-login button').click();await page.waitForURL('**/inicio');
        const fixture=await page.evaluate(async password=>{
            const api=window.JauWorkspaceAPI.request,stamp=Date.now(),a=stamp,b=stamp+1;
            const finance=await api('/api/business-workspace');
            finance.businesses.push({id:a,name:('Negocio familiar para planificación y seguimiento de proyectos ').repeat(2).slice(0,80),description:'Descripción '.repeat(24).slice(0,300),type:'Negocio',icon:'N'},
                {id:b,name:'Trabajo'+('Extenso'.repeat(12)).slice(0,73),description:'Trabajo independiente',type:'Trabajo independiente',icon:'T'});
            finance.products.push({id:crypto.randomUUID(),business:a,name:'Producto'.repeat(20),priceCents:1999});
            finance.movements.push({id:crypto.randomUUID(),business:a,date:window.JauDates.today(),type:'income',amount:100,concept:'Concepto'.repeat(12),category:'Servicios',method:'Efectivo',notes:''});
            await window.JauBusiness.commit(finance);
            const user=await api('/api/users',{name:'ColaboradorConNombreExtenso'.repeat(4).slice(0,100),email:'contacto.'+stamp+'.'+'x'.repeat(30)+'@'+'e'.repeat(50)+'.example.com',password,password_confirmation:password,current_password:password,role:'trusted'},'POST');
            await api('/api/workspace-collaborators',{userId:user.user.id,business:a},'POST');
            const task={id:crypto.randomUUID(),title:'TareaConTituloExtenso'.repeat(6).slice(0,120),description:'Descripción de la tarea '.repeat(40).slice(0,1000),business:a,parent:null,status:'En curso',priority:'Alta',tags:'EtiquetaLarga'.repeat(4).slice(0,40),start:window.JauDates.today(),end:window.JauDates.addDays?window.JauDates.addDays(window.JauDates.today(),5):window.JauDates.today(),progress:50};
            // The task may be a single day; both resize handles must remain reachable.
            await api('/api/workspace-tasks',task,'POST');
            await api('/api/workspace-tasks',{...task,id:crypto.randomUUID(),title:'Subtarea del proyecto',parent:task.id},'POST');
            await api('/api/workspace-tasks/'+task.id+'/comments',{id:crypto.randomUUID(),text:'ComentarioLargo'.repeat(130).slice(0,2000)},'POST');
            return {a,b,task:task.id,user:user.user.id,email:user.user.email,person:window.JauSession.people[0].id};
        },password);
        fs.mkdirSync('tmp/responsive-review',{recursive:true});
        async function inspect(name,width){
            await page.setViewportSize({width,height:width<=650?844:1000});
            const result=await page.evaluate(()=>{
                const visible=el=>{const r=el.getBoundingClientRect(),s=getComputedStyle(el);return r.width>0&&r.height>0&&s.visibility!=='hidden'&&s.display!=='none';};
                const intentional='.task-kanban,.task-gantt-scroll,.table-wrap,.users-table-wrap,#family-chart-host';
                const candidates=[...document.querySelectorAll('main .collab-overview,main .collab-member,main .business-collab-section .card-head,main .task-personal-bar,main .task-card,main .task-filters,dialog[open],dialog[open] .task-form-grid')];
                const leaking=candidates.filter(visible).filter(el=>!el.closest(intentional)||el.matches('.task-card')).filter(el=>el.scrollWidth>el.clientWidth+2).map(el=>({element:el.className||el.id,scroll:el.scrollWidth,client:el.clientWidth}));
                for(const el of document.querySelectorAll('.collab-member-name'))if(visible(el)&&el.clientWidth<140)leaking.push({element:el.className,client:el.clientWidth,reason:'Name column is too narrow to read'});
                const outside=[...document.querySelectorAll('main .page-heading, main .card, main .task-panel,main .task-personal-bar,dialog[open]')].filter(visible).filter(el=>!el.closest(intentional)).filter(el=>{const r=el.getBoundingClientRect();return r.left< -1||r.right>innerWidth+1;}).map(el=>({element:el.className,left:el.getBoundingClientRect().left,right:el.getBoundingClientRect().right}));
                return {documentWidth:document.documentElement.scrollWidth,viewport:innerWidth,leaking,outside};
            });
            report.push({view:name,width,...result});
            if(result.documentWidth>width+1||result.leaking.length||result.outside.length)failures.push({view:name,width,...result});
            fs.writeFileSync('tmp/responsive-review/report.json',JSON.stringify({report,failures,errors},null,2));
            if([320,768,1600].includes(width))await page.screenshot({path:`tmp/responsive-review/${name}-${width}.png`,fullPage:true});
        }
        async function sizes(name){for(const width of widths)await inspect(name,width);console.log('Checked '+name);}
        await page.goto(base+'/colaboradores');await page.locator('#collab-project').selectOption(String(fixture.a));
        await page.locator(`[data-collab-remove="${fixture.user}"]`).waitFor();await sizes('collaborators');
        await page.locator('[data-collab-add]').click();await page.locator('#collab-lookup-form [name=email]').fill(fixture.email);await page.locator('#collab-lookup-form button').click();
        await page.locator('#collab-candidate article').waitFor();await sizes('invitation');await page.locator('[data-collab-close]').click();
        await page.goto(base+'/negocios');await sizes('businesses');
        await page.goto(base+'/negocios/'+fixture.a);await page.locator(`[data-collab-remove="${fixture.user}"]`).waitFor();await sizes('business-detail');
        await page.goto(base+'/movimientos');await sizes('movements');
        await page.goto(base+'/tareas');await page.locator('.task-card').first().waitFor();await sizes('kanban');
        await page.locator('[data-task-open="'+fixture.task+'"]').click();await sizes('task-dialog');await page.locator('[data-task-close]').first().click();
        await page.locator('[data-task-new]').first().click();await sizes('new-task');await page.locator('[data-task-close]').first().click();
        await page.locator('[data-task-view=gantt]').click();await sizes('gantt');
        await page.goto(base+'/familia');await sizes('family');
        await page.goto(base+'/familia/'+fixture.person);await page.locator('.person-layout').waitFor();await sizes('person-detail');
        fs.writeFileSync('tmp/responsive-review/report.json',JSON.stringify({report,failures,errors},null,2));
        assert.deepEqual(errors,[]);assert.deepEqual(failures,[],JSON.stringify(failures,null,2));
        console.log(`${report.length} responsive checks passed across ${widths.join(', ')} px; screenshots in tmp/responsive-review.`);
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
