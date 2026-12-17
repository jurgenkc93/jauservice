// Run against the isolated server from tests/serve-browser-tests.php.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const {chromium} = require('playwright-core');
const base = 'http://127.0.0.1:18080';
const output = 'tmp/responsive-review/task-board';
fs.mkdirSync(output, {recursive:true});

(async()=>{
    const browser = await chromium.launch({executablePath:process.env.TEST_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    const page = await browser.newPage({viewport:{width:1360,height:920},hasTouch:true});
    const errors = [];
    page.setDefaultTimeout(8000);
    page.on('pageerror',error=>errors.push(error.message));
    await page.route('https://fonts.googleapis.com/**',route=>route.abort());
    const find = selector=>page.locator(selector);
    const click = selector=>find(selector).click();
    const snapshot = ()=>page.evaluate(()=>window.JauWorkspaceAPI.request('/api/workspace-tasks'));
    const shot = name=>page.screenshot({path:output+'/'+name+'.png'});
    const statusDialog = find('#task-status-dialog');
    const grip = name=>statusDialog.getByRole('button',{name:'Mover '+name,exact:true});
    const order = ()=>statusDialog.locator('li strong').allTextContents();
    const waitForOrder = (name,position)=>statusDialog.getByText(name+' · Posición '+position+' de 5',{exact:true}).waitFor();
    async function dragStatus(name,target,{cancel=false,touch=false}={}){
        const from=await grip(name).boundingBox(),to=await grip(target).boundingBox();
        const x=from.x+from.width/2, y=from.y+from.height/2, end=to.y+to.height/2;
        if(touch){
            const session=await page.context().newCDPSession(page);
            await session.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x,y}]});
            for(const next of [(y+end)/2,end]){
                await session.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x,y:next}]});
            }
            await session.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
            await session.detach();
        }else{
            await page.mouse.move(x,y);
            await page.mouse.down();
            await page.mouse.move(x,end,{steps:8});
            await statusDialog.locator('.is-sorting').waitFor();
            if(cancel)await page.keyboard.press('Escape');
            await page.mouse.up();
        }
    }
    const form = find('#task-form');
    async function checkTitleLayout(){
        const grid=await form.locator('.task-form-grid').boundingBox();
        const title=await form.locator('[name=title]').boundingBox();
        const business=await form.locator('[name=business]').boundingBox();
        assert.ok(Math.abs(title.width-grid.width)<1);
        assert.ok(business.y>=title.y+title.height);
    }
    const saveTask = async()=>{
        await form.locator('[type=submit]').click();
        await find('#task-dialog[open]').waitFor({state:'hidden'});
    };
    const saveStatus = async()=>{
        await statusDialog.locator('[type=submit]').click();
        await statusDialog.locator('[data-create]').waitFor();
    };
    try{
        await page.goto(base+'/login');
        await page.evaluate(async()=>{
            const password='MiClaveSegura2026';
            await window.JauWorkspaceAPI.request('/api/register',{
                name:'Prueba de estados',email:'fields-'+Date.now()+'@example.com',password,password_confirmation:password
            },'POST');
        });
        await page.goto(base+'/tareas');
        await click('[data-task-statuses]');
        await click('[data-create]');
        await statusDialog.locator('[name=name]').fill('En validación');
        await statusDialog.locator('[name=position]').selectOption('2');
        await saveStatus();
        await shot('statuses');
        await click('[data-close]');
        assert.deepEqual(await find('.task-column h2').allTextContents(),['Por hacer','En validación','En curso','En revisión','Terminada']);
        await click('[data-task-status="En validación"]');
        assert.equal(await form.locator('[name=status]').inputValue(),'En validación');
        await form.locator('[name=title]').fill('Revisión de catálogo');
        await checkTitleLayout();
        await shot('task-title');
        const description=form.locator('textarea[name=description]');
        const preview=form.locator('.task-description-result');
        await description.fill('Portada\nPrecios');
        await description.selectText();
        await form.locator('[data-tag=ul]').click();
        await form.locator('[data-tag=strong]').click();
        const markup=await description.inputValue();
        assert.match(markup,/<li><strong>Portada<\/strong><\/li>/);
        await description.fill(markup+'<a href="https://example.org/">Catálogo</a><script>bad()</script>');
        await form.getByRole('button',{name:'Vista previa'}).click();
        await preview.locator('li strong').waitFor();
        assert.equal(await preview.locator('script').count(),0);
        assert.equal(await preview.locator('li').count(),2);
        assert.equal(await preview.locator('a').getAttribute('rel'),'noopener noreferrer');
        await form.getByRole('button',{name:'Editar HTML'}).click();
        await shot('task-html');
        await form.locator('[name=progress]').fill('45');
        await form.locator('[name=status]').selectOption('Terminada');
        assert.equal(await form.locator('[name=progress]').inputValue(),'100');
        await form.locator('[name=status]').selectOption('En validación');
        assert.equal(await form.locator('[name=progress]').inputValue(),'45');
        await find('#task-edit-tags').fill('Diseño');
        await page.keyboard.press('Enter');
        await find('#task-edit-tags').fill('diseno');
        await page.keyboard.press('Enter');
        await find('#task-edit-tags').fill('Cliente');
        await page.keyboard.press('Enter');
        await form.getByRole('button',{name:'Quitar Operación'}).click();
        await saveTask();
        await page.reload();
        const root=(await snapshot()).tasks[0];
        assert.deepEqual(root.tags,['Diseño','Cliente']);
        assert.equal(root.status,'En validación');
        await click('[data-task-open="'+root.id+'"]');
        assert.equal(await preview.locator('strong').innerText(),'Portada');
        await form.getByRole('button',{name:'Editar HTML'}).click();
        assert.doesNotMatch(await description.inputValue(),/script/);
        await form.locator('[data-task-close]').click();
        await find('[data-task-filter=q]').fill('example.org');
        assert.equal(await find('.task-card').count(),0);
        await find('[data-task-filter=q]').fill('precios');
        assert.equal(await find('.task-card').count(),1);
        await click('[data-task-reset]');

        await click('[data-task-statuses]');
        const initialOrder=await order();
        const revision=(await snapshot()).workflowRevision;
        await dragStatus('En validación','Terminada',{cancel:true});
        assert.deepEqual(await order(),initialOrder);
        assert.equal((await snapshot()).workflowRevision,revision);
        await page.route('**/api/workspace-task-statuses/*',r=>r.fulfill({
            status:409,json:{message:'Los estados cambiaron.'}
        }),{times:1});
        await dragStatus('En validación','En curso');
        await statusDialog.getByRole('alert').waitFor();
        assert.deepEqual(await order(),initialOrder);
        await dragStatus('En validación','En revisión');
        await waitForOrder('En validación',4);
        assert.deepEqual(await order(),['Por hacer','En curso','En revisión','En validación','Terminada']);
        assert.deepEqual(await find('.task-column h2').allTextContents(),await order());
        await grip('En validación').press('ArrowUp');
        await waitForOrder('En validación',3);
        await click('[data-close]');
        await page.reload();
        assert.deepEqual(await find('.task-column h2').allTextContents(),['Por hacer','En curso','En validación','En revisión','Terminada']);
        assert.deepEqual((await snapshot()).tasks[0],root);

        await find('[data-task-new]').first().click();
        await form.locator('[name=title]').fill('Probar colores');
        await find('#task-edit-parent').fill('CATAL');
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Enter');
        assert.equal(await form.locator('[name=parent]').inputValue(),root.id);
        await find('#task-edit-tags').fill('seno');
        await shot('task-select');
        await form.getByRole('option',{name:'Diseño',exact:true}).click();
        await saveTask();
        const child=(await snapshot()).tasks[1];
        assert.deepEqual(child.tags,['Operación','Diseño']);
        assert.equal(child.parent,root.id);
        await find('[data-task-new]').first().click();
        await form.locator('[name=title]').fill('Otra entrega');
        await saveTask();
        const second=(await snapshot()).tasks[2];
        await click('[data-task-open="'+child.id+'"]');
        await find('#task-edit-parent').fill('entreg');
        await page.keyboard.press('Enter');
        await saveTask();
        await page.reload();
        assert.deepEqual((await snapshot()).tasks[1].parents,[root.id,second.id]);
        assert.equal(await find('.task-card').count(),3);
        await click('.task-filters summary');
        await find('[data-task-filter=level]').selectOption('parent');
        assert.equal(await find('.task-card').count(),2);
        for(const parent of [root,second]){
            await click('[data-task-open="'+parent.id+'"]');
            const rows=find('#task-dialog .task-children tbody tr');
            assert.equal(await rows.count(),1);
            assert.equal(await rows.locator('strong').textContent(),child.title);
            assert.equal(await rows.locator('time').getAttribute('datetime'),child.end);
            assert.equal(await form.locator('[name=business]').isDisabled(),true);
            await form.locator('[data-task-close]').click();
        }
        await click('[data-task-reset]');
        await click('[data-task-view=gantt]');
        assert.equal(await find('.task-gantt-bar[data-task-open="'+child.id+'"]').count(),2);
        await click('[data-task-view=kanban]');

        await click('.task-filters summary');
        await find('#task-filter-tags').fill('clie');
        await page.keyboard.press('Enter');
        assert.equal(await find('.task-card').count(),1);
        await find('#task-filter-tags').fill('disen');
        await page.keyboard.press('Enter');
        assert.equal(await find('.task-card').count(),2);
        await click('[data-task-reset]');
        await click('.task-filters summary');
        await find('#task-filter-parent').fill('revi');
        await page.keyboard.press('Enter');
        assert.equal(await find('.task-card').count(),2);
        await find('#task-filter-parent').fill('otra');
        await page.keyboard.press('Enter');
        assert.equal(await find('.task-card').count(),3);
        await click('[data-task-reset]');
        await find('[data-task-filter=status]').selectOption('En validación');
        await click('[data-task-statuses]');
        await statusDialog.getByRole('button',{name:'Editar En validación'}).click();
        await statusDialog.locator('[name=name]').fill('Lista <QA>');
        await statusDialog.locator('[name=kind]').selectOption('done');
        await saveStatus();
        await click('[data-close]');
        assert.equal(await find('[data-task-filter=status]').inputValue(),'Lista <QA>');
        assert.equal(await find('.task-card').count(),1);
        assert.equal((await snapshot()).tasks[0].progress,100);
        await click('[data-task-view=gantt]');
        await find('.task-gantt-legend').getByText('Lista <QA>',{exact:true}).waitFor();
        await page.setViewportSize({width:360,height:800});
        await click('[data-task-statuses]');
        await shot('statuses-mobile');
        await dragStatus('Lista <QA>','Por hacer',{touch:true});
        await waitForOrder('Lista <QA>',1);
        assert.equal((await snapshot()).statuses[0].name,'Lista <QA>');
        assert.equal(await find('.task-gantt-legend span').first().innerText(),'Lista <QA>');
        await statusDialog.getByRole('button',{name:'Eliminar Lista <QA>'}).click();
        await statusDialog.locator('[name=replacement]').selectOption({label:'Por hacer'});
        await saveStatus();
        await click('[data-close]');
        await page.reload();
        const final=await snapshot();
        assert.equal(final.statuses.length,4);
        assert.equal(final.tasks[0].status,'Por hacer');
        assert.equal(final.tasks[0].progress,0);
        await find('[data-task-open="'+child.id+'"]').tap();
        await form.getByRole('button',{name:'Quitar Revisión de catálogo'}).tap();
        await find('#task-edit-tags').tap();
        await form.getByRole('option',{name:'Cliente',exact:true}).tap();
        await shot('task-select-mobile');
        assert.equal(await form.evaluate(el=>el.scrollWidth<=el.clientWidth),true);
        await saveTask();
        assert.deepEqual((await snapshot()).tasks[1].tags,['Operación','Diseño','Cliente']);
        assert.deepEqual((await snapshot()).tasks[1].parents,[second.id]);
        await page.setViewportSize({width:320,height:570});
        await click('[data-task-open="'+second.id+'"]');
        await checkTitleLayout();
        await shot('task-title-mobile');
        await find('.task-children table').scrollIntoViewIfNeeded();
        assert.ok(await find('#task-dialog').evaluate(el=>el.scrollWidth<=el.clientWidth+1));
        await shot('task-children-mobile');
        await form.locator('[data-task-close]').click();
        await click('[data-task-open="'+root.id+'"]');
        assert.equal(await find('.task-children tbody tr').count(),0);
        await preview.scrollIntoViewIfNeeded();
        await shot('task-html-mobile');
        await form.getByRole('button',{name:'Editar HTML'}).click();
        assert.ok(await form.evaluate(el=>el.scrollWidth<=el.clientWidth+1));
        await form.locator('[data-task-close]').click();
        await click('[data-task-statuses]');
        const scroller=statusDialog.locator('.task-status-list');
        const bounds=await scroller.boundingBox(), first=await grip('Por hacer').boundingBox();
        assert.ok(await scroller.evaluate(el=>el.scrollHeight>el.clientHeight));
        assert.ok(await statusDialog.evaluate(el=>el.scrollWidth<=el.clientWidth && el.scrollHeight<=el.clientHeight+1));
        await page.mouse.move(first.x+15,first.y+20);
        await page.mouse.down();
        await page.mouse.move(first.x+15,bounds.y+bounds.height-6,{steps:8});
        await page.waitForFunction(()=>{
            const el=document.querySelector('.task-status-list');
            return el.scrollTop+el.clientHeight>=el.scrollHeight-1;
        });
        await page.mouse.up();
        await statusDialog.getByText('Por hacer · Posición 4 de 4',{exact:true}).waitFor();
        assert.equal((await snapshot()).statuses.at(-1).name,'Por hacer');
        await shot('statuses-scroll');
        assert.deepEqual(errors,[]);
        console.log('Status drag, cancel, conflict, keyboard, touch, reassignment, tag and parent search and filters passed.');
    }catch(error){
        await shot('task-fields-error');
        console.error(errors,await find('dialog[open]').allTextContents());
        throw error;
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
