(function(global){
    'use strict';
    const config=global.JauTelemetryConfig;
    if(!config?.enabled||typeof global.fetch!=='function')return;
    const originalFetch=global.fetch.bind(global),queue=[];
    let timer,remaining=200,windowStarted=Date.now(),inFlight=Promise.resolve();
    const page=()=>{
        const path=location.pathname.replace(/\/$/,'');
        if(!path||path==='/inicio')return 'home';if(/^\/familia\/\d+$/.test(path))return 'person';
        if(/^\/negocios\/\d+$/.test(path))return 'business';if(path.startsWith('/invitaciones/'))return 'invitation';
        return ({'/familia':'family','/negocios':'businesses','/movimientos':'movements','/usuarios':'users','/login':'login'})[path]||'unknown';
    };
    const type=error=>['Error','TypeError','RangeError','SyntaxError','ReferenceError','DOMException'].includes(error?.name)?error.name:'Other';
    const resource=value=>{try{const u=new URL(value,location.href);return u.origin===location.origin?u.pathname:undefined;}catch{return undefined;}};
    function flush(){
        clearTimeout(timer);timer=null;if(!queue.length)return inFlight;
        const events=queue.splice(0,20);
        const csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
        const send=()=>{
            const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),1000);
            return originalFetch(config.endpoint,{method:'POST',credentials:'same-origin',keepalive:true,signal:controller.signal,
                headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
                body:JSON.stringify({events})}).catch(()=>{}).finally(()=>clearTimeout(timeout));
        };
        inFlight=inFlight.then(send,send);
        if(queue.length)timer=setTimeout(flush,750);
        return inFlight;
    }
    function record(event,metadata={}){
        if(Date.now()-windowStarted>=60000){windowStarted=Date.now();remaining=200;}
        if(remaining--<=0||queue.length>=40)return;
        const safe={};for(const key of ['action','correlation_id','resource','line','status','exception_type'])if(metadata[key]!==undefined)safe[key]=metadata[key];
        queue.push({event,page:page(),page_id:config.pageId,...safe});
        if(!timer)timer=setTimeout(flush,750);
    }
    global.JauTelemetry={record,flush};
    global.fetch=async function(input,options){
        const url=typeof input==='string'?input:input?.url;
        const path=resource(url);
        try{
            // Finish pending batches before authentication rotates the session/CSRF token.
            if(/^\/api\/(?:register|login|logout)$/.test(path||''))await flush();
            const response=await originalFetch(input,options);
            if(path?.startsWith('/api/')&&!path.endsWith('/telemetry')&&!response.ok)record('ui.request_failed',{status:response.status,correlation_id:response.headers.get('X-Request-ID')||undefined});
            return response;
        }catch(error){if(path?.startsWith('/api/')&&!path.endsWith('/telemetry'))record('ui.request_failed',{exception_type:type(error)});throw error;}
    };
    global.addEventListener('error',event=>{
        if(event.target&&event.target!==global){
            const element=event.target;if(['SCRIPT','LINK','IMG'].includes(element.tagName))record('ui.asset_failed',{resource:resource(element.src||element.href)});
        }else record('ui.error',{exception_type:type(event.error),resource:resource(event.filename),line:event.lineno||0});
    },true);
    global.addEventListener('unhandledrejection',event=>record('ui.promise_rejected',{exception_type:type(event.reason)}));
    global.addEventListener('pagehide',flush);
    global.addEventListener('popstate',()=>record('ui.navigation'));
    for(const method of ['pushState','replaceState']){
        const original=history[method].bind(history);
        history[method]=function(...args){const result=original(...args);record('ui.navigation');return result;};
    }
    document.addEventListener('click',event=>{
        const target=event.target.closest?.('button,a');if(!target)return;
        const data=target.dataset;let action;
        if(data.go||data.page||data.detail||data.openBusiness)action='navigate';
        else if(data.userAction)action='users';
        else if(data.ticket)action='ticket';else if(data.shareTicket)action='share';
        else if(data.newProduct)action='product';else if(data.newSale)action='sale';
        else if(data.newClosing||data.closeClosing)action='closing';else if(data.reviewClosing)action='review';
        else if(data.registerMovement)action='movement';else if(data.portraitId||data.portraitImage)action='portrait';
        else if(data.editBusiness||data.editPerson||data.editProduct||data.editStory||data.editDocument)action='edit';
        else if(data.action)action=data.action;
        else if(data.memoryAction)action=data.memoryAction==='invitation'?'invite':data.memoryAction==='reload'?'refresh':data.memoryAction;
        else if(data.collaborate)action=data.collaborate;else if(data.businessSync)action=data.businessSync;
        const allowed=['person','business','movement','export','story','document','portrait','invite','accept','refresh','import','logout','product','sale','closing','review','ticket','share','navigate','edit','users'];
        if(allowed.includes(action))record('ui.action',{action});
    });
    document.addEventListener('submit',event=>{
        const map={'account-login':'login','account-password-form':'password','account-profile-form':'settings','account-preferences-form':'settings','account-sessions-form':'settings','account-register':'register','family-invite':'invite','family-import':'import','business-import-form':'import',
            'person-form':'person','person-email-form':'person','portrait-form':'portrait','story-form':'story','document-form':'document','memory-edit-form':'edit',
            'business-form':'business','business-image-form':'business','product-form':'product','sale-form':'sale','movement-form':'movement','closing-create':'closing','closing-close':'closing','user-management-form':'users'};
        const action=map[event.target.getAttribute('id')];if(action)record('ui.form.submit',{action});
    });
    record('ui.navigation');
})(globalThis);
