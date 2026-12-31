const assert = require('node:assert/strict');
const {readFileSync,readdirSync} = require('node:fs');
const {test} = require('node:test');
const {prepare,example,snapshot,prompt,MAX_BYTES} = require('../public/js/roadmap-json.js');

const folder = 'docs/prototipos/roadmap-json/';
const files = readdirSync(folder).filter(f=>f.endsWith('.json')).sort();
const load = n=>readFileSync(folder+files[n-1],'utf8');
const original = ()=>prepare(load(1)).plan;
const changes = (plan,op)=>prepare(JSON.stringify({version:1,modo:'cambios',destino:plan.name,...op}),plan);

test('Los siete ejemplos se pueden ejecutar en secuencia y cada revisión es independiente',()=>{
    assert.equal(files.length,7);
    let plan=null;
    for(let n=1;n<=files.length;n++){
        const saved=JSON.stringify(plan);
        const review=prepare(load(n),plan);
        assert.equal(JSON.stringify(plan),saved);
        assert(review.changes.length>0);
        plan=review.plan;
        if(plan)assert.deepEqual(snapshot(prepare(JSON.stringify(snapshot(plan))).plan),snapshot(plan));
        if(n===2)assert.equal(plan.tasks[2].start,plan.items[1].start);
        if(n===3)assert.equal(plan.tasks[2].pct,100);
        if(n===4)assert.equal(plan.tasks.length,2);
        if(n===5)assert.equal(plan.items.length,5);
        if(n===6){
            assert.equal(plan.tasks.length,3);
            assert.equal(plan.items.length,3);
            assert.match(review.warnings.join(' '),/sin actividad/);
        }
    }
    assert.equal(plan,null);
});

test('Las tareas compartidas sobreviven a la eliminación de una actividad y de su hito',()=>{
    const plan=original();
    const linked=changes(plan,{editar:{tareas:[{id:'t1',actividades:['a1','a2']}]}}).plan;
    const next=changes(linked,{quitar:{hitos:['h1'],actividades:['a1']}}).plan;
    assert.deepEqual(snapshot(next).tareas[0].actividades,['a2']);
    assert.equal(next.items[0].goal,null);
    assert.equal(next.tasks[0].id,plan.tasks[0].id);
    const after=changes(next,{quitar:{tareas:['t1']}}).plan;
    assert.deepEqual(after.items[0].links,[plan.tasks[1].id]);
});

test('Rechaza entradas incompatibles sin mutar el plan ni otros campos',()=>{
    const plan=original();
    const saved=JSON.stringify(plan);
    for(const op of [
        {destino:'Otro'}, {modo:'crear'}, {version:2}, {activo:true}, {quitar:{tareas:['desconocida']}},
        {agregar:{tareas:[{id:'t1'}]}}, {editar:{tareas:[{id:'t1',avance:-1}]}},
        {editar:{tareas:[{id:'t2',estado:'Terminada',avance:5}]}},
        {editar:{tareas:[{id:'t2',actividades:['sin_actividad']}]}},
        {editar:{tareas:[{id:'t2',actividades:['a1','a1']}]}},
        {editar:{actividades:[{id:'a1',hito:'a2'}]}},
        {editar:{hitos:[{id:'h1',fecha:'2027-02-30'}]}},
        {editar:{roadmap:{fin:'2027-01-01'}}}, {editar:{roadmap:{negocio:2}}},
        {editar:{tareas:[{id:'t1',avance:25}]},quitar:{tareas:['t1']}},
        {agregar:{tareas:[{id:'t3',nombre:'Nueva',actividades:['a1']},{id:'t4',estado:'Otro'}]}},
        {modo:'eliminar',editar:{}},
    ])assert.throws(()=>changes(plan,op));
    assert.throws(()=>prepare('x'.repeat(MAX_BYTES+1)),/1 MB/);
    assert.throws(()=>prepare('{"version":1,"modo":"crear","__proto__":{}}'),/desconocido/);
    assert.equal(JSON.stringify(plan),saved);
});

test('Normaliza referencias de planes creados manualmente y responde a cambios de estado',()=>{
    const plan=original();
    for(const row of [...plan.items,...plan.tasks])delete row.ref;
    const old=snapshot(plan);
    const ref=old.tareas[0].id;
    const result=changes(plan,{editar:{tareas:[{id:ref,estado:'Terminada'}]}}).plan;
    assert.equal(result.tasks[0].pct,100);
    assert.equal(snapshot(result).tareas[0].id,ref);
    assert.deepEqual(snapshot(result).actividades,old.actividades);
    assert.equal(changes(result,{editar:{tareas:[{id:ref,estado:'Por hacer'}]}}).plan.tasks[0].pct,0);
});

test('Ejemplos dinámicos, JSON en Markdown y contexto de IA voluntario',()=>{
    const plan=prepare('```json\n'+JSON.stringify(example())+'\n```').plan;
    assert.equal(prepare(JSON.stringify(example(plan)),plan).plan.tasks.length,3);
    assert(!prompt('Revisar',plan,false).includes(plan.name));
    assert(prompt('Revisar',plan,true).includes(plan.tasks[0].name));
    const empty={...plan,items:[],tasks:[]};
    assert.equal(prepare(JSON.stringify(example(empty)),empty).plan.items.length,1);
});
