// Frontend checks with explicit test fixtures; production loads server records only.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
(async()=>{
const elements = new Map();
const element = key => {
    if (!elements.has(key)) elements.set(key, { innerHTML: '', textContent: '', style: {}, classList: { toggle() {} }, close() {}, showModal() {} });
    return elements.get(key);
};
const listeners = {};
const nav = ['inicio', 'familia', 'negocios', 'movimientos'].map(page => ({ dataset: { page }, getAttribute: () => page === 'inicio' ? '/' : '/' + page, classList: { toggle() {} } }));
element('.login-link').getAttribute = () => '/login';
const context = vm.createContext({
    console, structuredClone, Intl, Date, Set, URL, URLSearchParams, Blob, setTimeout, clearTimeout,
    localStorage: { getItem: () => null, setItem() {} },
    document: { querySelector: element, querySelectorAll: selector => selector === 'nav a' ? nav : [], addEventListener: (name, fn) => listeners[name] = fn },
    window: { crypto:require('node:crypto').webcrypto, addEventListener() {}, scrollTo() {} },
    history: { pushState() {} }, location: { origin: 'http://localhost', pathname: '/' },
    FormData: class { constructor(form) { return Object.entries(form.values); } }
});
context.window.JauSession={user:{id:1,name:'Cuenta de prueba',isAdmin:true,canFamily:true,canFinance:true},people:require('./fixtures/workspace.json').people,business:require('./fixtures/workspace.json')};
context.window.JauCollab={persist:async()=>{},controls:()=>''};
context.window.JauKinships=[{code:'other',label:'Otro vínculo familiar',generation_offset:null,category:'social'}];
vm.runInContext(fs.readFileSync('public/js/family-dates.js','utf8'),context);
vm.runInContext(fs.readFileSync('public/js/family-registration.js', 'utf8'), context);
vm.runInContext(fs.readFileSync('public/js/workspace.js', 'utf8'), context);
context.window.JauBusiness.commit=function(next){context.window.JauBusiness.replaceFinancial(next);};
const evaluate = source => vm.runInContext(source, context);
assert.match(element('#app').innerHTML, /Todo lo importante/);
assert.match(element('#app').innerHTML, /Egresos del mes/);
assert.match(element('#app').innerHTML, /data-action="movement"/);
assert.equal(evaluate("ticketUrl('mov 1')"), '/movimientos/mov%201/ticket?workspace_owner=1&from=inicio');
assert.equal(evaluate('totals().balance'), 20050);
evaluate("navigate('familia')");
assert.match(element('#app').innerHTML, /4 generaciones/);
evaluate("search='elena'; status='alive'");
assert.match(evaluate('familyResults()'), /Elena Martínez/);
assert.doesNotMatch(evaluate('familyResults()'), /Antonio García/);
// Keep the default tied to today, then explicitly select the fixture period.
assert.equal(evaluate('monthFilter'), evaluate("JauDates.today().slice(0,7)"));
evaluate("search=''; businessFilter='2'; monthFilter='2027-01'; navigate('movimientos')");
assert.equal(evaluate('filteredMovements().length'), 0, 'January has no fixture movements');
evaluate("monthFilter='2026-12'");
assert.equal(evaluate("ticketUrl(42)"), '/movimientos/42/ticket?workspace_owner=1&from=movimientos');
assert.equal(evaluate('filteredMovements().length'), 2);
assert.equal(evaluate('totals(filteredMovements()).balance'), 7850);
listeners.submit({ preventDefault() {}, target: { id: 'movement-form', dataset:{}, querySelectorAll:()=>[], values: { concept: 'Prueba de ingreso', amount: '100.50', business: '2', type: 'income', date: '2026-12-03', category: 'Servicios', method: 'Efectivo', notes: '' } } });
await new Promise(resolve=>setTimeout(resolve,0));
assert.equal(evaluate('totals(filteredMovements()).balance'), 7950.5);
const before = evaluate('state.people.length');
listeners.submit({ preventDefault() {}, target: { id: 'person-form', values: { name: 'Prueba', relation: 'Hija', birth: '2020-01-01', death: '2019-01-01' } } });
assert.equal(evaluate('state.people.length'), before);
assert.equal(evaluate("esc('<script>')"), '&lt;script&gt;');
// Match only the primary name, never the displayed relationship or notes.
assert.equal(evaluate("parentMatches('garcia').length"), 5);
assert.equal(evaluate("parentMatches('SOFIA')[0].name"), 'Sofía García');
assert.equal(evaluate("parentMatches('Abuela').length"), 0);
assert.equal(evaluate("parentMatches('recetas').length"), 0);
evaluate('personForm()');
assert.match(element('#modal-body').innerHTML, /name="mother"/);
assert.match(element('#modal-body').innerHTML, /name="father"/);
assert.match(element('#modal-body').innerHTML, /name="sex" required/);
assert.match(element('#modal-body').innerHTML, /type="email"/);
assert.doesNotMatch(element('#modal-body').innerHTML, /name="parent"/);
assert.equal(evaluate("validateFamily({sex:'Femenino',mother:'',father:'',birth:'2020-01-01'})"), '');
assert.notEqual(evaluate("validateFamily({sex:'Femenino',mother:'3',father:'3'})"), '');
assert.notEqual(evaluate("validateFamily({sex:'Femenino',mother:'no existe'})"), '');
assert.notEqual(evaluate("validateFamily({sex:'Femenino',father:'7',birth:'2020-01-01'})"), '');
assert.notEqual(evaluate("validateFamily({sex:'',mother:'',father:''})"), '');
assert.equal(evaluate('state.people.find(p=>p.id===5).mother'), 4);
assert.equal(evaluate('state.people.find(p=>p.id===5).father'), 3);
assert.equal(evaluate("generationDepth({id:900,mother:5,father:0})"), 3);
assert.equal(evaluate("upgradeFamily([{id:100,name:'Registro anterior',parent:3}])[0].legacyParent"), 3);
const addPerson = values => listeners.submit({ preventDefault() {}, target: { id: 'person-form', values: { givenNames: 'Familiar nuevo', referencePerson:'1',kinshipCode:'other', sex: 'Femenino', birth: '2020-01-01', death: '', mother: '', father: '', ...values } } });
addPerson({ mother: '4', father: '3' });
assert.equal(evaluate('state.people.at(-1).mother'), 4);
assert.equal(evaluate('state.people.at(-1).father'), 3);
assert.equal(evaluate('state.people.at(-1).sex'), 'Femenino');
evaluate('showPerson(state.people.at(-1).id)');
assert.match(element('#modal-body').innerHTML, /Laura Hernández/);
assert.match(element('#modal-body').innerHTML, /Roberto García/);
assert.match(element('#modal-body').innerHTML, /Ver historias, imágenes y documentos/);
assert.match(element('#modal-body').innerHTML, /data-detail=/);
addPerson({});
assert.equal(evaluate('state.people.at(-1).mother'), 0);
assert.equal(evaluate('state.people.at(-1).father'), 0);
addPerson({birth:'1940',deceased:'1',death:''});
assert.equal(evaluate('state.people.at(-1).deceased'),true);
assert.equal(evaluate('state.people.at(-1).death'),'');
assert.equal(evaluate('state.people.at(-1).birth'),'1940');
assert.match(evaluate('badge(state.people.at(-1))'),/mourning-tag/);
addPerson({birth:'1940',deceased:'1',death:'2000'});
assert.equal(evaluate('state.people.at(-1).death'),'2000');
assert.equal(evaluate("date('2000')"),'2000');
assert.notEqual(evaluate("validateFamily({sex:'Femenino',email:'correo incorrecto'})"), '');
await evaluate("window.JauFamily.saveEmail(1,'familiar@example.com')");
assert.equal(evaluate('window.JauFamily.getPerson(1).email'), 'familiar@example.com');
await assert.rejects(evaluate("window.JauFamily.saveEmail(1,'invalido')"), /correo/);
evaluate('openPerson(1)');
assert.equal(evaluate("view"), 'persona');
assert.equal(evaluate('window.JauFamily.isDetail(1)'), true);
assert.equal(evaluate('window.JauFamily.personUrl(1)'), '/familia/1');
console.log('Workspace fixture checks passed, including optional parents, sex, name-only matching, accented names, family profiles and legacy data.');
})().catch(error=>{console.error(error);process.exitCode=1;});
