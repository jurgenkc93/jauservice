// Solo funciones locales. Ningún nodo HTTP se ejecuta.
const assert = require('node:assert/strict');
for (const studio of [false,true]) {
const workflow = require('../docs/n8n/JS-MKT-002-'+(studio?'Estudio':'Lotes')+'.json');
const {nodes,settings,connections} = workflow;
const find = name => nodes.find(n=>n.name===name);
const run = (name,input,upstream={}) => Function('$input','$',find(name).parameters.jsCode)(
    {first:()=>({json:input})},key=>({first:()=>({json:upstream[key]})}));
assert.equal(workflow.active,false);
assert.equal(nodes.length,11);
assert.equal(Object.values(connections).flatMap(v=>v.main.flat()).length,11);
assert.equal(nodes.filter(n=>n.type.endsWith('scheduleTrigger')).length,1);
assert.equal(!!nodes.find(n=>n.type.endsWith('scheduleTrigger')).disabled,!studio);
assert(nodes.every(n=>!n.credentials));
assert.equal(settings.saveDataErrorExecution,'none');
assert.equal(settings.saveDataSuccessExecution,'none');
assert.equal(settings.saveManualExecutions,false);
assert.equal(settings.saveExecutionProgress,false);
assert.throws(()=>run('Configurar cola',{}));
if (studio) {
    assert(!find('OpenAI · imagen').disabled);
    assert(find('Configurar cola').parameters.jsCode.includes("['openai', 'gemini']"));
    for (const [from, edges] of Object.entries(connections)) {
        assert(find(from));
        for(const edge of edges.main.flat()) assert(find(edge.node));
    }
} else assert(find('OpenAI · alternativa apagada').disabled);
for(const node of nodes.filter(n=>n.type.endsWith('httpRequest'))){
    const p=node.parameters;
    assert.equal(p.method,'POST');
    assert.equal(p.genericAuthType,'httpTemplatedCustomAuth');
    assert.equal(p.options.redirect.redirect.followRedirects,false);
    assert(!p.options.allowUnauthorizedCerts);
    assert.equal(!!node.retryOnFail,p.url.includes('/result'));
    if(node.retryOnFail)assert.equal(node.maxTries,3);
}
for(const status of ['empty','busy'])assert.deepEqual(run('Continuar solo con reserva',{status}),[]);
const claim={job:'prueba',brand:'marca',lease:'efimera'};
assert.deepEqual(run('Continuar solo con reserva',{...claim,status:'reserved'})[0].json,claim);
const map=(json,provider='gemini',kind='image')=>run('Normalizar sin publicar',json,{
    'Reservar siguiente':claim,'Registrar envío':{provider,kind}
})[0].json;
const response=part=>({candidates:[{content:{parts:[part]}}]});
assert.deepEqual(map(response({inlineData:{data:'fake'}})),{...claim,status:'ok',image:'fake'});
assert.deepEqual(map({data:[{b64_json:'fake'}]},'openai'),{...claim,status:'ok',image:'fake'});
const copy={titular:'Texto',estrategia:{}};
assert.deepEqual(map(response({text:JSON.stringify(copy)}),'gemini','text'),{...claim,status:'ok',copy});
for(const r of [{error:'timeout'},{error:{code:429}},{},response({text:'invalid'})]){
    assert.deepEqual(map(r),{...claim,status:'uncertain'});
}
console.log('JS-MKT-002 · contrato local, cola vacía, proveedores ficticios y errores correctos.');
}
