// Requires tests/serve-browser-tests.php; never run on local/production application data.
const assert=require('node:assert/strict'),fs=require('node:fs');
const {chromium}=require('playwright-core');
const base='http://127.0.0.1:18080',password='MiClaveSegura2026',newPassword='NuevaClaveSegura2027';
async function login(page,email,pass=password){
    await page.goto(base+'/login');await page.locator('#account-login [name=email]').fill(email);await page.locator('#account-login [name=password]').fill(pass);
    await page.locator('#account-login button').click();await page.waitForURL(url=>['/inicio','/familia'].includes(url.pathname));
}
async function submit(page,method,status=200){
    await page.locator('#user-management-form [name=current_password]').fill(password);
    const [response]=await Promise.all([page.waitForResponse(response=>response.url().includes('/api/users')&&response.request().method()===method),page.locator('#user-management-form button[type=submit]').click()]);
    assert.equal(response.status(),status,await response.text());
    if(status<400)await page.waitForFunction(()=>!document.querySelector('dialog[open]'));
}
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        const admin=await browser.newContext(),page=await admin.newPage();page.setDefaultTimeout(15000);
        const errors=[];page.on('pageerror',error=>errors.push(error.message));
        const accounts=JSON.parse(fs.readFileSync('tmp/browser-test-accounts.json','utf8'));
        await login(page,accounts.adminEmail);await page.locator('nav [data-page=usuarios]').click();await page.locator('#user-results table').waitFor();
        const email=`managed-${Date.now()}@example.com`;
        await page.locator('[data-user-action=create]').click();
        for(const [name,value] of Object.entries({name:'Usuario administrado',email,password,password_confirmation:password}))await page.locator(`#user-management-form [name=${name}]`).fill(value);
        await submit(page,'POST',201);
        await page.locator('#user-search').fill(email);
        const row=page.locator('#user-results tbody tr').filter({hasText:email});await row.waitFor();
        const userContext=await browser.newContext(),userPage=await userContext.newPage();userPage.on('pageerror',error=>errors.push(error.message));
        await login(userPage,email);assert.equal(await userPage.locator('nav [data-page=usuarios]').count(),0);
        const tree=await userPage.evaluate(()=>JauSession.treeId);
        await row.getByRole('button',{name:'Bloquear',exact:true}).click();await submit(page,'PATCH');await row.getByText('Bloqueado',{exact:true}).waitFor();
        assert.equal((await userContext.request.get(base+'/api/trees/'+tree,{headers:{Accept:'application/json'}})).status(),401);
        await userPage.goto(base+'/login');await userPage.locator('#account-login [name=email]').fill(email);await userPage.locator('#account-login [name=password]').fill(password);
        const [blocked]=await Promise.all([userPage.waitForResponse(response=>response.url().endsWith('/api/login')),userPage.locator('#account-login button').click()]);
        assert.equal(blocked.status(),422);assert.equal((await blocked.json()).message,'Correo o contraseña incorrectos.');
        await row.getByRole('button',{name:'Desbloquear',exact:true}).click();await submit(page,'PATCH');await row.getByText('Activo',{exact:true}).waitFor();
        assert.equal((await userContext.request.get(base+'/api/trees/'+tree,{headers:{Accept:'application/json'}})).status(),401,'Unblocking must not restore old sessions');
        await login(userPage,email);
        await row.getByRole('button',{name:'Editar',exact:true}).click();
        await page.locator('#user-management-form [name=name]').fill('Usuario editado');await page.locator('#user-management-form [name=role]').selectOption('admin');
        await page.locator('#user-management-form [name=password]').fill(newPassword);await page.locator('#user-management-form [name=password_confirmation]').fill(newPassword);
        await submit(page,'PUT');await row.getByText('Usuario editado',{exact:true}).waitFor();await row.getByText('Administrador',{exact:true}).waitFor();
        assert.equal((await userContext.request.get(base+'/api/trees/'+tree,{headers:{Accept:'application/json'}})).status(),401);
        await login(userPage,email,newPassword);assert.equal(await userPage.locator('nav [data-page=usuarios]').count(),1);
        await row.getByRole('button',{name:'Eliminar',exact:true}).click();await page.getByText('Sus registros se conservarán',{exact:false}).waitFor();await submit(page,'DELETE');
        await page.getByText('No hay usuarios con esta búsqueda.',{exact:true}).waitFor();
        assert.equal((await userContext.request.get(base+'/api/trees/'+tree,{headers:{Accept:'application/json'}})).status(),401);
        await userPage.goto(base+'/login');
        const limits=await userPage.evaluate(async()=>{
            const email='rate-'+Date.now()+'@example.com',results=[];for(let i=0;i<6;i++){
                const response=await fetch('/api/login',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({email,password:'WrongPassword2026'})});
                results.push({status:response.status,retry:response.headers.get('Retry-After')});
            }return results;
        });
        assert.deepEqual(limits.map(result=>result.status),[422,422,422,422,422,429]);assert.ok(limits[5].retry);
        assert.deepEqual(errors,[]);
        console.log('Browser user management passed: admin CRUD, search, role/password editing, block/unblock, generic blocked login, immediate session revocation, preserved revocation after unblocking, deletion and normal-user menu restrictions.');
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
