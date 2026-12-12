import './family-dates.js';
const {isDeceased}=globalThis.JauDates;
export const defaultFilters=()=>({generations:3,direction:'both',status:'',sex:''});
export function generationLimits(filters){
    const total=filters.generations==='all'?Infinity:Number(filters.generations);
    const depth=Number.isFinite(total)?Math.max(0,total-1):undefined;
    if(filters.direction==='ancestors')return {ancestry:depth,progeny:0};
    if(filters.direction==='descendants')return {ancestry:0,progeny:depth};
    return {ancestry:depth===undefined?undefined:Math.ceil(depth/2),progeny:depth===undefined?undefined:Math.floor(depth/2)};
}
export function matchesFilters(person,filters){
    return (!filters.status||(filters.status==='alive'?!isDeceased(person):isDeceased(person)))&&(!filters.sex||person.sex===filters.sex);
}
export const normalizedName=value=>String(value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('es').trim();
export function searchPeople(people,query,filters){
    const text=normalizedName(query);
    return people.filter(p=>matchesFilters(p,filters)&&normalizedName(p.name).includes(text));
}
