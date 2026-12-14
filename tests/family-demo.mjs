import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
import {toChartData,kinship,unionLabel} from '../public/js/family-chart-data.js';

const context=vm.createContext({window:{},console,setTimeout,clearTimeout,setInterval,clearInterval,structuredClone});
vm.runInContext(fs.readFileSync('tests/fixtures/family-demo.js','utf8'),context);
vm.runInContext(fs.readFileSync('public/vendor/d3/d3.min.js','utf8'),context);
vm.runInContext(fs.readFileSync('public/vendor/family-chart/family-chart.min.js','utf8'),context);
const demo=context.window.JauFamilyDemo,people=structuredClone(demo.people),byId=new Map(people.map(p=>[p.id,p]));
const depth=p=>1+Math.max(0,...[p.mother,p.father].filter(Boolean).map(id=>depth(byId.get(id))));
assert.equal(Math.max(...people.map(depth)),8);
assert.equal(new Set(people.map(p=>p.id)).size,people.length);
for(const p of people){for(const id of [p.mother,p.father].filter(Boolean)){assert.ok(byId.has(id));assert.ok(byId.get(id).birth<p.birth,`Birth order for ${p.name}`)}}
const children=people.filter(p=>p.father===5);
assert.equal(children.length,2);assert.equal(new Set(children.map(p=>p.mother)).size,2);
const expected=[[7,203,/Medio hermano/],[5,171,/Tío\/a$/],[5,191,/primer grado/],[5,194,/segundo grado/],[5,196,/tercer grado/],[5,198,/cuarto grado/],[5,175,/Tío\/a de segundo grado/]];
for(const [from,to,label]of expected){const result=kinship(byId.get(to),byId.get(from),people);assert.match(result.label,label);assert.ok(result.path.length>=3)}
assert.equal(unionLabel(byId.get(5),byId.get(201)),'Pareja');
assert.equal(unionLabel(byId.get(5),byId.get(202)),'Expareja');
const chartData=toChartData(people);
for(const root of [101,5,1,131,121,111,7,203]){
    const tree=context.f3.CalculateTree({data:structuredClone(chartData),main_id:String(root),single_parent_empty_card:false,show_siblings_of_main:true,node_separation:240,level_separation:230});
    assert.ok(tree.data.length>0);
    assert.ok(tree.data.every(p=>Number.isFinite(p.x)&&Number.isFinite(p.y)),'Every card has a valid position');
    if(root===101){const ids=new Set(tree.data.map(p=>Number(p.data.id)));assert.ok(ids.has(5)&&ids.has(7)&&ids.has(203));assert.equal(ids.size,people.length,'The complete tree shows all fictitious people')}
}
// Bootstrap and all active browser dependencies must work without a build manifest.
const blade=fs.readFileSync('resources/views/workspace.blade.php','utf8');
assert.doesNotMatch(blade,/@vite|build\/assets|cdn\.jsdelivr/);
assert.match(blade,/vendor\/bootstrap\/bootstrap.min.css/);
for(const match of blade.matchAll(/asset\('([^']+)'\)/g))assert.ok(fs.existsSync('public/'+match[1]),`Local asset ${match[1]}`);
assert.doesNotMatch(fs.readFileSync('public/css/workspace.css','utf8'),/@apply|@tailwind|NaN/);
console.log(`Eight-generation example passed: ${people.length} people, two maternal branches for Jorge, half siblings, uncles, cousins through fourth degree, complete layout, and local Bootstrap assets.`);
