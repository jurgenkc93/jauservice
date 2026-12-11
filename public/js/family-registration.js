// Explicit relationships are relative to any selected member, never implicitly to Yo.
function prepareRelative(data,people,catalogue) {
    const type=catalogue.find(k=>k.code===data.kinshipCode);
    const reference=people.find(p=>p.id===Number(data.referencePerson));
    if(!data.givenNames?.trim())return {error:'Escribe el nombre del familiar.'};
    if(!data.kinshipCode)return {person:{...data,name:[data.givenNames,data.paternalSurname,data.maternalSurname].filter(Boolean).join(' '),relation:'Familiar'}};
    if(!type||!reference)return {error:'Selecciona una persona de referencia y un parentesco del catálogo.'};
    const person={...data,name:[data.givenNames,data.paternalSurname,data.maternalSurname].filter(Boolean).join(' '),
        relation:type.label,referencePerson:reference.id,kinshipCode:type.code,
        kinshipOffset:type.generation_offset,kinshipCategory:type.category};
    if(type.structural_role==='child') {
        const key=reference.sex==='Femenino'?'mother':reference.sex==='Masculino'?'father':null;
        if(!key)return {error:'Registra los progenitores explícitamente para esta persona de referencia.'};
        if(Number(person[key])&&Number(person[key])!==reference.id)return {error:'El progenitor seleccionado contradice la persona de referencia.'};
        person[key]=String(reference.id);
    }
    if(type.structural_role==='spouse')person.spouse=String(reference.id);
    if(type.structural_role==='sibling') {
        for(const key of ['mother','father']) {
            if(Number(person[key])&&reference[key]&&Number(person[key])!==reference[key])return {error:'Los progenitores no coinciden. Usa medio hermano/a si corresponde.'};
            if(reference[key])person[key]=String(reference[key]);
        }
    }
    if(['father','mother'].includes(type.structural_role)) {
        if(reference[type.structural_role])return {error:'Esta persona ya tiene ese progenitor registrado.'};
        if(person.birth&&reference.birth&&person.birth>=reference.birth)return {error:'El progenitor debe haber nacido antes que la persona de referencia.'};
        const pending=[Number(person.mother),Number(person.father)].filter(Boolean),seen=new Set();
        while(pending.length){const id=pending.pop();if(id===reference.id)return {error:'Este vínculo crearía un ciclo entre progenitores.'};if(seen.has(id))continue;seen.add(id);const p=people.find(p=>p.id===id);if(p)pending.push(...[p.mother,p.father].filter(Boolean));}
    }
    return {person};
}
function linkRelative(person,people,catalogue) {
    if(!person.kinshipCode){
        const spouse=people.find(p=>p.id===Number(person.spouse));
        if(spouse)spouse.spouses=[...new Set([...(spouse.spouses||[]),person.id])];
        return '';
    }
    const type=catalogue.find(k=>k.code===person.kinshipCode),reference=people.find(p=>p.id===person.referencePerson);
    if(!type||!reference)return 'No se encontró el vínculo familiar.';
    if(['mother','father'].includes(type.structural_role))reference[type.structural_role]=person.id;
    if(type.structural_role==='spouse') {
        reference.spouses=[...new Set([...(reference.spouses||[]),person.id])];
        reference.partnerLabels??={};reference.partnerLabels[person.id]=type.label;
        person.partnerLabels={[reference.id]:type.label};
    }
    return '';
}
