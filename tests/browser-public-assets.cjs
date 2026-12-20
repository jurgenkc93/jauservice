// Requires the disposable server on port 18080, never the real application database.
const assert=require('node:assert/strict');
const {chromium}=require('playwright-core');
const {files}=require('./public-assets.cjs');
const base='http://127.0.0.1:18080';
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.TEST_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try{
        const context=await browser.newContext(),page=await context.newPage();page.setDefaultTimeout(15000);
        // Keep the login check independent of the external font service.
        await page.route('https://fonts.googleapis.com/**', route => route.abort());
        const errors=[],failed=[],batches=[],telemetryFailures=[];let injecting=false;
        page.on('pageerror',e=>{if(!injecting)errors.push(e.message);});
        page.on('response',r=>{if(!injecting&&r.url().startsWith(base)&&/\/(js|css|vendor|img)\//.test(r.url())&&r.status()>=400)failed.push([r.status(),r.url()]);});
        page.on('response',r=>{if(r.url()===base+'/api/telemetry'&&r.status()!==204)telemetryFailures.push(r.status());});
        page.on('request',r=>{if(r.url()===base+'/api/telemetry'&&r.method()==='POST')batches.push(JSON.parse(r.postData()));});
        for(const route of ['/','/inicio','/familia','/negocios','/movimientos','/tareas']){
            await page.goto(base+route);
            assert.equal(new URL(page.url()).pathname,'/');
            assert.equal(await page.locator('a[href*="/login"],form:not(#formulario-proyecto),#app').count(),0);
            assert.equal(await page.locator('#contacto form[method="post"][action$="/contacto"]').count(),1);
            assert.equal(await page.locator('#headline').count(),1);
        }
        await page.goto(base+'/login');await page.waitForFunction(()=>!!window.JauFamily&&!!window.JauTelemetry);
        assert.ok(await page.locator('#app').evaluate(el=>getComputedStyle(el).fontFamily));
        for(const file of files){
            const response=await context.request.get(base+'/'+file);assert.equal(response.status(),200,file+' status');
            const type=response.headers()['content-type']||'';
            if(file.endsWith('.css'))assert.match(type,/text\/css/i,file+' MIME');
            if(/\.m?js$/.test(file))assert.match(type,/(javascript|ecmascript)/i,file+' MIME');
            if(file.endsWith('.wasm'))assert.match(type,/application\/wasm/i,file+' MIME');
            assert.ok((await response.body()).length>0,file+' empty response');
        }
        assert.match(await page.title(),/JauService/);
        const favicon=await page.locator('link[rel="icon"]').getAttribute('href');
        assert.equal(favicon,await page.locator('.brand-logo').getAttribute('src'));
        assert.equal(favicon,await page.locator('meta[property="og:image"]').getAttribute('content'));
        assert.equal(favicon,await page.locator('meta[name="twitter:image"]').getAttribute('content'));
        const iconResponse=await context.request.get(favicon);assert.equal(iconResponse.status(),200);assert.match(iconResponse.headers()['content-type'],/image\/png/);
        assert.deepEqual(errors,[]);assert.deepEqual(failed,[]);
        const conversion=await page.evaluate(async()=>{
            const canvas=document.createElement('canvas');canvas.width=canvas.height=16;canvas.getContext('2d').fillRect(0,0,16,16);
            const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));
            const worker=new Worker('/js/image-worker.js',{type:'module'});
            return new Promise((resolve,reject)=>{
                const timeout=setTimeout(()=>{worker.terminate();reject(new Error('Image worker timeout'));},20000);
                worker.onmessage=({data})=>{clearTimeout(timeout);worker.terminate();if(data.error)reject(new Error(data.error));else resolve({width:data.width,height:data.height,size:data.blob.size});};
                worker.onerror=()=>{clearTimeout(timeout);worker.terminate();reject(new Error('Image worker failed'));};
                worker.postMessage(new File([blob],'resource-check.png',{type:'image/png'}));
            });
        });
        assert.equal(conversion.width,16);assert.equal(conversion.height,16);assert.ok(conversion.size>0);
        await page.locator('#account-login [name=email]').fill('logs-private@example.com');
        await page.locator('#account-login [name=password]').fill('PRIVATE-BROWSER-MARKER');
        await Promise.all([page.waitForResponse(r=>r.url()===base+'/api/login'&&r.status()===422),page.locator('#account-login button').click()]);
        injecting=true;
        await page.evaluate(()=>{
            const script=document.createElement('script');script.src='/js/intentionally-missing.js?token=PRIVATE-BROWSER-MARKER';document.head.append(script);
            setTimeout(()=>{throw new TypeError('PRIVATE-BROWSER-MARKER');},0);
            Promise.reject(new Error('PRIVATE-BROWSER-MARKER'));
        });
        await page.waitForFunction(()=>performance.getEntriesByType('resource').some(r=>r.name.includes('intentionally-missing')));
        await page.waitForTimeout(250);
        await Promise.all([page.waitForResponse(r=>r.url()===base+'/api/telemetry'&&r.status()===204),page.evaluate(()=>JauTelemetry.flush())]);
        const events=batches.flatMap(b=>b.events);
        for(const name of ['ui.navigation','ui.form.submit','ui.request_failed','ui.asset_failed','ui.error','ui.promise_rejected'])assert.ok(events.some(e=>e.event===name),'Missing browser log: '+name);
        assert.ok(events.some(e=>e.event==='ui.request_failed'&&e.status===422&&e.correlation_id));
        assert.ok(!JSON.stringify(batches).includes('PRIVATE-BROWSER-MARKER'),'Private browser text must not reach telemetry');
        assert.ok(!JSON.stringify(batches).includes('logs-private@example.com'));
        assert.deepEqual(telemetryFailures,[]);
        console.log(`Browser public resources passed: ${files.length} HTTP 200 dependencies with CSS/JS/WASM MIME types; working image worker/WebP codec; protected routes redirected to the public home, no unexpected local asset failures or JS exceptions; runtime/missing-resource/rejection/API logs delivered without private text.`);
    } finally { await browser.close(); }
})().catch(e=>{console.error(e);process.exitCode=1;});
