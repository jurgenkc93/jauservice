const assert=require('node:assert/strict'),fs=require('node:fs');const {JSDOM}=require('jsdom');
(async()=>{
    const dom=new JSDOM(`<meta name="csrf-token" content="test-csrf"><nav>${['inicio','familia','negocios','movimientos'].map(p=>`<a href="/${p==='inicio'?'':p}" data-page="${p}"></a>`).join('')}</nav><a class="login-link" href="/login"></a><span id="breadcrumb"></span><main id="app"></main><dialog id="modal"><h2 id="modal-title"></h2><div id="modal-body"></div></dialog><div id="toast"></div>`,{url:'http://localhost/familia',runScripts:'outside-only'}),w=dom.window;
    w.structuredClone=structuredClone;w.scrollTo=()=>{};
    w.HTMLDialogElement.prototype.showModal=function(){this.setAttribute('open','');};w.HTMLDialogElement.prototype.close=function(){this.removeAttribute('open');this.dispatchEvent(new w.Event('close'));};
    w.JauSession={user:{id:2,name:'Colaborador',email:'c@example.com'},treeId:1,revision:1,trees:[{id:1,name:'Compartido'}],people:[{id:1,name:'Propietario',relation:'Yo',birth:'1950',death:'',mother:0,father:0,spouses:[],userId:1},{id:2,name:'Colaborador',relation:'Familiar',birth:'1980',death:'',mother:0,father:1,spouses:[],userId:2}]};
    let server={people:structuredClone(w.JauSession.people),revision:1},requests=[];
    w.fetch=async(path,options)=>{
        requests.push({path,options});assert.equal(options.headers['X-CSRF-TOKEN'],'test-csrf');
        if(options.method==='PUT'){const data=JSON.parse(options.body);assert.equal(data.revision,server.revision);server={people:data.people,revision:server.revision+1};return {ok:true,json:async()=>({revision:server.revision})};}
        if(options.method==='GET')return {ok:true,json:async()=>server};
        return {ok:true,json:async()=>({url:'http://localhost/invitaciones/'+'a'.repeat(64),emailSent:false,message:'Invitación creada. Copia el enlace.'})};
    };
    for(const file of ['public/js/family-dates.js','public/js/family-registration.js','public/js/family-collaboration.js','public/js/workspace.js'])w.eval(fs.readFileSync(file,'utf8'));
    assert.equal(w.JauFamily.getPeople().length,2,'Authenticated trees do not include demo relatives');assert.equal(w.JauBusiness.getState().businesses.length,0,'Finances start privately per user');
    w.document.querySelector('[data-mode="list"]').click();assert.equal(w.document.querySelector('.tree-person-self strong').textContent,'Colaborador','Yo refers to the authenticated member');
    await w.JauFamily.setPhoto(2,'data:image/jpeg;base64,YWJj');assert.equal(server.people[1].photo,'data:image/jpeg;base64,YWJj');
    assert.ok(w.document.querySelector('img[alt="Colaborador"]'),'Main portrait appears on the person card');
    assert.ok(w.localStorage.getItem('jauservice-user-2'));assert.equal(w.localStorage.getItem('raices-demo-v1'),null,'Account storage does not replace the public demo');
    w.JauFamily.editPerson(2);const form=w.document.querySelector('#person-form');
    assert.equal(form.elements.givenNames.value,'Colaborador');assert.equal(form.elements.father.value,'1');assert.equal(form.querySelector('#birth-precision').value,'year');
    assert.equal(form.querySelector('[data-family-date="death"]').hidden,false,'Optional death date is always visible');
    form.elements.deceased.checked=true;form.elements.deceased.dispatchEvent(new w.Event('change'));assert.equal(form.elements.death.disabled,false);
    form.elements.sex.value='Masculino';form.elements.death.value='2020';form.querySelector('#death-precision').value='year';
    form.dispatchEvent(new w.Event('submit',{bubbles:true,cancelable:true}));await new Promise(resolve=>setTimeout(resolve,10));
    assert.equal(server.people[1].deceased,true);assert.equal(server.people[1].death,'2020');assert.equal(server.people[1].userId,2);
    server.people.push({id:3,name:'Nueva rama remota',birth:'2000',death:'',mother:2,father:0,spouses:[]});server.revision++;
    await w.JauCollab.refresh();assert.equal(w.JauFamily.getPeople().length,3);
    w.JauCollab.invite(w.JauFamily.getPerson(1));const invite=w.document.querySelector('#family-invite');invite.elements.email.value='relative@example.com';invite.dispatchEvent(new w.Event('submit',{bubbles:true,cancelable:true}));await new Promise(resolve=>setTimeout(resolve,10));
    assert.ok(w.document.querySelector('#invitation-url'));assert.ok(requests.some(r=>r.path==='/api/trees/1/invitations'));
    console.log('Collaboration UI passed: authenticated tree loading, per-user storage, shared portraits, correct Yo, optional death dates, profile editing, refresh and invitation links.');w.close();
})().catch(error=>{console.error(error);process.exitCode=1;});
