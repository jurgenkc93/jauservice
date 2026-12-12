export const isSelf = person => globalThis.JauSession?.user ? person.userId===globalThis.JauSession.user.id : String(person.relation || '').trim().toLocaleLowerCase('es') === 'yo';
const spouseIds = person => (person.spouses || []).map(String);
export function areSpouses(a, b) {
    return spouseIds(a).includes(String(b.id)) || spouseIds(b).includes(String(a.id));
}
export function relationshipTo(person, root, people) {
    return kinship(person,root,people).label;
}
export function unionLabel(a,b){return a.partnerLabels?.[b.id]||b.partnerLabels?.[a.id]||(areSpouses(a,b)?'Cónyuges':'Progenitores');}
export function ancestorPaths(person,people){
    const byId=new Map(people.map(p=>[p.id,p]));
    const found=new Map([[person.id,{distance:0,path:[person.id]}]]),queue=[person.id];
    for(let i=0;i<queue.length;i++){
        const id=queue[i],p=byId.get(id),previous=found.get(id);
        for(const parent of [p?.mother,p?.father].filter(Boolean)){
            if(!byId.has(parent)||found.has(parent))continue;
            found.set(parent,{distance:previous.distance+1,path:[...previous.path,parent]});queue.push(parent);
        }
    }
    return found;
}
export function kinship(person,root,people){
    if(!person||!root)return {label:'Sin persona seleccionada',path:[]};
    if(person.id===root.id)return {label:'Persona central',explanation:'Es la misma persona.',path:[root.id],ancestorId:root.id};
    if(areSpouses(person,root))return {label:unionLabel(person,root),explanation:'Unión registrada explícitamente.',path:[root.id,person.id],ancestorId:root.id};
    const a=ancestorPaths(root,people),b=ancestorPaths(person,people);
    const shared=[...a.keys()].filter(id=>b.has(id)).sort((x,y)=>(a.get(x).distance+b.get(x).distance)-(a.get(y).distance+b.get(y).distance));
    if(!shared.length)return {label:'Sin parentesco de sangre registrado',explanation:'Puede ser una relación por afinidad o una rama sin progenitores registrados.',path:[]};
    const id=shared[0],up=a.get(id).distance,down=b.get(id).distance;
    const path=[...a.get(id).path,...b.get(id).path.slice(0,-1).reverse()];
    const ordinal=n=>['','primer','segundo','tercer','cuarto','quinto','sexto','séptimo','octavo'][n]||`${n}.º`;
    let label;
    if(down===0)label=up===1?(root.mother===person.id?'Madre':'Padre'):({2:'Abuelo/a',3:'Bisabuelo/a',4:'Tatarabuelo/a'}[up]||`Ascendiente · ${up} generaciones`);
    else if(up===0)label=({1:'Hijo/a',2:'Nieto/a',3:'Bisnieto/a',4:'Tataranieto/a'}[down]||`Descendiente · ${down} generaciones`);
    else if(up===1&&down===1){
        const parents=[root.mother,root.father].filter(Boolean),other=[person.mother,person.father].filter(Boolean);
        const common=parents.filter(id=>other.includes(id));
        label=common.length===2?'Hermano/a':parents.length===2&&other.length===2?'Medio hermano/a':'Hermano/a · un progenitor registrado en común';
    }else if(down===1)label=({2:'Tío/a',3:'Tío/a abuelo/a',4:'Tío/a bisabuelo/a'}[up]||`Tío/a ancestral · ${up-1} generaciones`);
    else if(up===1)label=({2:'Sobrino/a',3:'Sobrino/a nieto/a',4:'Sobrino/a bisnieto/a'}[down]||`Sobrino/a descendiente · ${down-1} generaciones`);
    else if(up===down)label=`Primo/a de ${ordinal(up-1)} grado`;
    else if(up===down+1)label=`Tío/a de ${ordinal(down)} grado`;
    else if(down===up+1)label=`Sobrino/a de ${ordinal(up)} grado`;
    else label=`Primo/a de ${ordinal(Math.min(up,down)-1)} grado · ${Math.abs(up-down)} generaciones de diferencia`;
    const name=people.find(p=>p.id===id)?.name||'';
    return {label,path,ancestorId:id,up,down,explanation:`Vínculo calculado por progenitores registrados. Ancestro común más cercano: ${name}. ${up} generaciones desde ${root.name} y ${down} desde ${person.name}.`};
}
export function toChartData(people) {
    const nodes = people.map(person => ({
        id: String(person.id),
        // The installed renderer supports its neutral "card-genderless" variant.
        // Preserve the original sex field instead of assigning an invented M/F value.
        data: { gender: person.sex === 'Masculino' ? 'M' : person.sex === 'Femenino' ? 'F' : '', person },
        rels: { parents: [], spouses: [], children: [] }
    }));
    const byId = new Map(nodes.map(node => [node.id, node]));
    const add = (list, id) => { if (!list.includes(id)) list.push(id); };
    function pair(a, b) {
        if (a && b && a !== b) { add(a.rels.spouses, b.id); add(b.rels.spouses, a.id); }
    }
    for (const node of nodes) {
        const p = node.data.person;
        const ids = [p.mother, p.father, p.legacyParent].filter(Boolean).map(String);
        for (const id of new Set(ids)) {
            const parent = byId.get(id);
            if (!parent || parent === node) continue;
            add(node.rels.parents, id);
            add(parent.rels.children, node.id);
        }
        spouseIds(p).forEach(id => pair(node, byId.get(id)));
    }
    // family-chart uses spouse slots to position co-parents, even if unmarried.
    // Only areSpouses() may label that connector as a marriage.
    for (const node of nodes) if (node.rels.parents.length === 2) pair(byId.get(node.rels.parents[0]), byId.get(node.rels.parents[1]));
    // Reject ancestral cycles rather than freezing the layout on corrupt data.
    const visiting = new Set(), visited = new Set();
    function visit(node) {
        if (visiting.has(node.id)) throw new Error('Hay un ciclo entre progenitores. Revisa los vínculos familiares.');
        if (visited.has(node.id)) return;
        visiting.add(node.id);
        node.rels.parents.forEach(id => visit(byId.get(id)));
        visiting.delete(node.id); visited.add(node.id);
    }
    nodes.forEach(visit);
    return nodes;
}
