// Offline contract. Exercise only the result mapper with fictitious items.
const assert = require('node:assert/strict');
const workflow = require('../docs/n8n/JS-MKT-001-Parrilla.json');
const {nodes,connections,settings} = workflow;
assert.equal(workflow.active,false);
assert.equal(nodes.length,9);
assert.equal(Object.values(connections).flatMap(v=>v.main.flat()).length,9);
assert.equal(nodes.find(n=>n.type.endsWith('scheduleTrigger')).disabled,true);
assert.equal(settings.saveManualExecutions,false);
assert.equal(settings.saveExecutionProgress,false);
assert.equal(settings.saveDataSuccessExecution,'none');
assert.equal(settings.saveDataErrorExecution,'none');
assert(!nodes.some(n=>n.credentials || n.retryOnFail));
const http = nodes.filter(n=>n.type.endsWith('httpRequest'));
assert.equal(http.length,4);
for(const {parameters:p} of http){
    assert.equal(p.method,'POST');
    assert.equal(p.genericAuthType,'httpTemplatedCustomAuth');
    assert.equal(p.options.redirect.redirect.followRedirects,false);
}
assert(http[0].parameters.url.includes('/api/creative/claim'));
assert(http[3].parameters.url.includes('/api/creative/result'));
const parse = Function('$','$input',nodes.find(n=>n.name==='Extraer resultado o fallo').parameters.jsCode);
const item = json=>({first:()=>({json})});
function map(provider,kind,response){
    const request={provider,kind,job:'work',brand:'test',lease:'stub'};
    return parse(()=>item(request),item(response))[0].json;
}
const gemini = part=>({candidates:[{content:{parts:[part]}}]});
assert.equal(map('openai','image',{data:[{b64_json:'sample'}]}).image,'sample');
assert.equal(map('gemini','image',gemini({inlineData:{data:'sample'}})).image,'sample');
assert.equal(map('gemini','text',gemini({text:'{"titular":"Ejemplo"}'})).copy.titular,'Ejemplo');
for(const result of [{error:{message:'Private mock'}},gemini({text:'invalid'})]){
    assert.deepEqual(map('gemini','text',result),{job:'work',brand:'test',lease:'stub',status:'error'});
}
console.log('JS-MKT-001 · offline template and simulated provider responses passed.');
