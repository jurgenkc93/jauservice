import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
import {familyNetwork,partnerRoutes} from '../public/js/family-network.js';
const context=vm.createContext({window:{},structuredClone});
vm.runInContext(fs.readFileSync('tests/fixtures/family-demo.js','utf8'),context);
vm.runInContext(fs.readFileSync('public/js/family-dates.js','utf8'),context);
vm.runInContext(fs.readFileSync('public/js/family-registration.js','utf8'),context);
const people=structuredClone(context.window.JauFamilyDemo.people);
const network=familyNetwork(people,5,{ancestry:1,progeny:1});
const ids=new Set(network.nodes.map(n=>Number(n.id)));
for(const id of [3,4,5,6,7,171,191,203])assert.ok(ids.has(id),'Includes parents, siblings, children, uncles and cousins: '+id);
assert.equal(new Set(network.nodes.map(n=>n.y)).size,3);
assert.equal(familyNetwork(people,5).nodes.length,people.length,'All connected branches are visible');
assert.ok(network.edges.some(e=>e.from==='171'&&e.to==='191'&&e.kind==='parent'));
const byId=new Map(network.nodes.map(n=>[n.id,n]));
for(const partner of ['201','202'])assert.equal(Math.abs(byId.get(partner).x-byId.get('5').x),240,'Jorge sits next to his partner and former partner');
assert.equal(network.edges.filter(e=>e.kind==='spouse'&&(e.from==='202'||e.to==='202')).length,1,'Mariana has only Jorge as a registered former partner');
for(const siblingOrCousin of ['6','191'])assert.ok(!network.edges.some(e=>e.kind==='spouse'&&[e.from,e.to].includes('202')&&[e.from,e.to].includes(siblingOrCousin)));
for(const route of partnerRoutes(network.nodes,network.edges)){
    assert.ok(route.y<Math.min(route.y1,route.y2),'Partner lines run above their cards');
    for(const n of network.nodes){
        assert.ok(!(route.y>n.y&&route.y<n.y+164&&Math.max(route.x1,route.x2)>n.x-92&&Math.min(route.x1,route.x2)<n.x+92),'Horizontal partner routes do not cross any card');
    }
}
assert.ok(!familyNetwork(people,5,{ancestry:2,progeny:0}).nodes.some(n=>n.id==='191'));
context.people=people;context.catalogue=[{code:'child',label:'Hijo/a',structural_role:'child',generation_offset:1,category:'consanguinidad'},{code:'father',label:'Padre',structural_role:'father'}];
const prepare=data=>{context.input=data;return vm.runInContext('prepareRelative(input,people,catalogue)',context)};
const child=prepare({givenNames:'Ana María',paternalSurname:'García',maternalSurname:'de la Cruz',referencePerson:'1',kinshipCode:'child',mother:'0',father:'0'});
assert.equal(child.person.name,'Ana María García de la Cruz');assert.equal(child.person.father,'1');
assert.ok(prepare({givenNames:'Ana',referencePerson:'1',kinshipCode:'child',father:'3'}).error);
assert.ok(prepare({givenNames:'Ana',referencePerson:'5',kinshipCode:'father'}).error,'Cannot overwrite an existing father');
const declared={id:999,name:'Familiar',relation:'Primo/a',referencePerson:5,kinshipOffset:0,mother:0,father:0};
const extended=familyNetwork([...people,declared],5);
assert.ok(!extended.edges.some(e=>e.to==='999'&&e.kind==='declared'));
assert.ok(!extended.edges.some(e=>e.to==='999'&&e.kind==='parent'));
const direct=prepare({givenNames:'Ana',paternalSurname:'López',mother:'4',father:'3'});
assert.equal(direct.person.name,'Ana López');assert.equal(direct.person.father,'3');
console.log('Family network and registration passed: collateral branches, parents, cousins, declared relationships, names and contradictory links.');
