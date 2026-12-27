// Offline contract check. No n8n runtime, imports, credentials or network access.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const workflow = JSON.parse(fs.readFileSync('docs/n8n/JS-INT-001-Verificar-contexto.json', 'utf8'));
const {nodes, connections, settings} = workflow;
assert.equal(workflow.active, false);
assert.equal(workflow.pinData, undefined);
assert.equal(settings.saveManualExecutions, false);
assert.equal(settings.saveExecutionProgress, false);
for (const flag of ['saveDataSuccessExecution', 'saveDataErrorExecution']) assert.equal(settings[flag], 'none');
assert.deepEqual(nodes.map(n => n.type), ['manualTrigger','code','httpRequest','code','httpRequest','code'].map(name=>'n8n-nodes-base.'+name));
assert.equal(new Set(nodes.map(n=>n.id)).size, 6);
assert.equal(Object.keys(connections).length,5);
for (const [i,n] of nodes.entries()) {
    assert.ok(!n.continueOnFail && !n.disabled && !n.onError);
    if (i<5) assert.deepEqual(connections[n.name],{main:[[{node:nodes[i+1].name,type:'main',index:0}]]});
}
const raw = JSON.stringify(workflow);
assert.doesNotMatch(raw, /bearer|authorization|[a-f0-9]{64}|http:\/\//i);
assert.equal((raw.match(/https:\/\//g)||[]).length, 1);
const uuid = '23141551-7744-49ff-8eaa-e7645a97b820';
const config = (origin) => Function(nodes[1].parameters.jsCode.replace('https://jauservice.invalid', origin)
    .replace('00000000-0000-0000-0000-000000000000',uuid))()[0].json;
for (const invalid of ['http://example.test','https://example.test/redirect','https://user@example.test','https://jauservice.invalid']) {
    assert.throws(()=>config(invalid));
}
const pilot = config('https://example.test');
const lookup = name => {
    assert.equal(name, nodes[1].name);
    return {first:()=>({json:pilot})};
};
for (const [i,path] of [[2,'/api/v1/integrations/me'],[4,'/api/v1/brands/'+uuid+'/context?purpose=memory']]) {
    const n = nodes[i], p = n.parameters;
    assert.equal(p.method,'GET');
    assert.equal(p.genericAuthType,'httpHeaderAuth');
    assert.equal(p.authentication,'genericCredentialType');
    assert.deepEqual(n.credentials,{httpHeaderAuth:{id:null,name:'JauService piloto Hostinger'}});
    assert.deepEqual(p.headerParameters.parameters,[{name:'Accept',value:'application/json'}]);
    assert.equal(p.options.redirect.redirect.followRedirects,false);
    assert.equal(p.options.allowUnauthorizedCerts,false);
    assert.equal(p.options.response.response.neverError,false);
    assert.equal(Function('$','return '+p.url.slice(3,-2))(lookup),pilot.origin+path);
}
const run = (i,json) => Function('$input','$',nodes[i].parameters.jsCode)({first:()=>({json})},lookup)[0].json;
const me = {uuid,instance:'hostinger',destination:'external'};
assert.ok(run(3,me).verified);
assert.throws(()=>run(3,{...me,instance:'local'}));
const data = {schema_version:'1.0',brand_uuid:uuid,identity_version:1,revision:3,source_hash:'a'.repeat(64),
    preferences:[{name:'privado'}],audiences:[],identity:{name:'oculto'},voice:[],restrictions:{avoid:'oculto'}};
assert.deepEqual(run(5,data),{estado:'verificado',uuid,revision:3,preferencias:1,publicos:0,restricciones:1});
const pilotData = {...data, audiences:Array.from({length:5},(_,i)=>({name:'Segmento '+i})),
    preferences:['communication','writing','social','restrictions'].map(category=>({category,name:'Pauta',description:'Frases breves',priority:'high'})),
    restrictions:{avoid:'No inventar precios\nConsultar el catálogo vigente antes de cotizar',
        forbidden_words:'oferta, precio, cotización', commercial_restrictions:'Toda cotización requiere revisión humana'}};
assert.deepEqual(run(5,pilotData),{estado:'verificado',uuid,revision:3,preferencias:4,publicos:5,restricciones:3});
assert.equal(run(5,{...pilotData,audiences:[]}).publicos,0);
for (const changes of [{brand_uuid:'ajeno'},{schema_version:'2.0'},{preferences:null},{revision:0}]) {
    assert.throws(()=>run(5,{...data,...changes}));
}
console.log('JS-INT-001: offline JSON, connections, credentials, privacy, fixed origin, code nodes and negative cases passed.');
