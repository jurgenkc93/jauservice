// Lay out the entire connected family, including collateral and maternal branches.
// Only registered parents produce descent lines; partners use dashed lines.
export function familyNetwork(people,centerId,limits={}) {
    const byId=new Map(people.map(p=>[String(p.id),p])),adj=new Map(people.map(p=>[String(p.id),[]]));
    const edges=[];
    const add=(from,to,kind,offset,label='')=>{
        from=String(from);to=String(to);if(from===to||!byId.has(from)||!byId.has(to))return;
        if(edges.some(e=>e.from===from&&e.to===to&&e.kind===kind))return;
        edges.push({from,to,kind,offset,label});adj.get(from).push({id:to,offset});adj.get(to).push({id:from,offset:-offset});
    };
    for(const p of people){for(const parent of [p.mother,p.father,p.legacyParent].filter(Boolean))add(parent,p.id,'parent',1);}
    for(const p of people)for(const spouse of p.spouses||[]){if(!edges.some(e=>e.kind==='spouse'&&e.from===String(spouse)&&e.to===String(p.id)))add(p.id,spouse,'spouse',0,p.partnerLabels?.[spouse]||'Pareja');}
    // A sibling/cousin label does not create an extra edge: their path is through parents.
    const root=String(centerId),levels=new Map([[root,0]]),queue=[root];
    for(let i=0;i<queue.length;i++)for(const next of adj.get(queue[i])||[])if(!levels.has(next.id)){levels.set(next.id,levels.get(queue[i])+next.offset);queue.push(next.id);}
    const included=new Set([...levels].filter(([,n])=>n>=-(limits.ancestry??Infinity)&&n<=(limits.progeny??Infinity)).map(([id])=>id));
    // Directional views retain only actual ancestors or descendants.
    if(limits.ancestry===0||limits.progeny===0){const allowed=new Set([root]),pending=[root];for(let i=0;i<pending.length;i++)for(const e of edges.filter(e=>e.kind==='parent')){const next=limits.ancestry===0?(e.from===pending[i]?e.to:null):(e.to===pending[i]?e.from:null);if(next&&!allowed.has(next)){allowed.add(next);pending.push(next);}}for(const id of included)if(!allowed.has(id))included.delete(id);}
    const rows=new Map();for(const id of included){const n=levels.get(id);if(!rows.has(n))rows.set(n,[]);rows.get(n).push(id);}
    for(const row of rows.values())row.sort((a,b)=>(byId.get(a).birth||'').localeCompare(byId.get(b).birth||'')||a.localeCompare(b));
    // Reorder toward parents/children to reduce crossed lines while preserving stable positions.
    const positions=new Map();
    for(let pass=0;pass<4;pass++)for(const [level,row] of [...rows].sort((a,b)=>pass%2?b[0]-a[0]:a[0]-b[0])){
        const score=id=>{const near=(adj.get(id)||[]).filter(e=>levels.get(e.id)!==level&&positions.has(e.id));return near.length?near.reduce((sum,e)=>sum+positions.get(e.id),0)/near.length:(positions.get(id)??row.indexOf(id));};
        row.sort((a,b)=>score(a)-score(b));row.forEach((id,i)=>positions.set(id,i-(row.length-1)/2));
    }
    const nodes=[...rows].flatMap(([level,row])=>row.map((id,i)=>({id,person:byId.get(id),x:(i-(row.length-1)/2)*240,y:level*235})));
    return {nodes,edges:edges.filter(e=>included.has(e.from)&&included.has(e.to))};
}

export function createFamilyNetwork(canvas,data) {
    const d3=window.d3,people=data.map(n=>n.data.person),svg=d3.select(canvas).append('svg').attr('width','100%').attr('height','100%').attr('aria-label','Relaciones familiares');
    const group=svg.append('g'),links=group.append('g').attr('class','links_view'),cards=group.append('g');
    const zoom=d3.zoom().scaleExtent([.06,3]).on('zoom',event=>group.attr('transform',event.transform));svg.call(zoom);svg.node().__zoomObj=zoom;
    let center=String(people[0]?.id),ancestry,progeny,html=()=>'',click=()=>{},after=()=>{},previousPositions=new Map();
    const api={svg:svg.node(),
        setTransitionTime(){return api},setCardXSpacing(){return api},setCardYSpacing(){return api},setSingleParentEmptyCard(){return api},setLinkSpouseText(){return api},setCardHtml(){return api},setCardDim(){return api},setShowSiblingsOfMain(){return api},
        setCardInnerHtmlCreator(fn){html=fn;return api},setOnCardClick(fn){click=fn;return api},setAfterUpdate(fn){after=fn;return api},
        setAncestryDepth(n){ancestry=n;return api},setProgenyDepth(n){progeny=n;return api},updateMainId(id){center=String(id);return api},
        updateTree(options={}){
            const network=familyNetwork(people,center,{ancestry,progeny}),byId=new Map(network.nodes.map(n=>[n.id,n]));
            // Keep the selected card anchored when its surrounding relationships change.
            if(options.tree_position==='inherit'&&previousPositions.has(center)&&byId.has(center)){
                const old=previousPositions.get(center),current=byId.get(center),dx=old.x-current.x,dy=old.y-current.y;
                for(const n of network.nodes){n.x+=dx;n.y+=dy;}
            }
            previousPositions=new Map(network.nodes.map(n=>[n.id,{x:n.x,y:n.y}]));
            const edgeKey=e=>`${e.kind}:${e.from}:${e.to}`;
            const paths=links.selectAll('path.link').data(network.edges,edgeKey).join('path');
            paths.each(function(e){const a=byId.get(e.from),b=byId.get(e.to),parent=e.kind==='parent';
                const path=d3.select(this).attr('class','link'+(e.kind==='spouse'?' link-spouse':''))
                    .attr('d',parent?`M${a.x},${a.y+164} V${(a.y+164+b.y)/2} H${b.x} V${b.y}`:`M${a.x},${a.y+80} L${b.x},${b.y+80}`)
                    .attr('fill','none').attr('stroke',parent?'#8c9b93':'#b49769').attr('stroke-width',2).attr('stroke-dasharray',parent?null:'6 4');
                e.source={data:{id:e.from}};e.target={data:{id:e.to}};e.spouse=e.kind==='spouse';
                path.selectAll('title').data([e]).join('title').text(parent?'Progenitor → hijo/a':e.label);
            });
            links.selectAll('text').data(network.edges.filter(e=>e.kind==='declared'),edgeKey).join('text')
                .attr('x',e=>(byId.get(e.from).x+byId.get(e.to).x)/2).attr('y',e=>(byId.get(e.from).y+byId.get(e.to).y)/2+70)
                .attr('text-anchor','middle').attr('font-size',11).text(e=>e.label+' (declarado)');
            const cardData=network.nodes.map(n=>({...n,data:{id:n.id,data:{person:n.person}}}));
            const card=cards.selectAll('foreignObject.card_cont').data(cardData,n=>n.id).join(enter=>{
                const created=enter.append('foreignObject').attr('class','card_cont').attr('width',184).attr('height',176);
                created.append('xhtml:div').attr('class','card');return created;
            }).attr('x',n=>n.x-92).attr('y',n=>n.y);
            card.select('div.card').html(n=>html(n)).on('click',(event,n)=>click(event,n));
            if(options.tree_position!=='inherit'){
                const width=canvas.clientWidth||1000,height=canvas.clientHeight||650;
                let scale=.8,x=width/2,y=height/2;
                if(options.tree_position==='fit'&&network.nodes.length){const minX=Math.min(...network.nodes.map(n=>n.x))-110,maxX=Math.max(...network.nodes.map(n=>n.x))+110,minY=Math.min(...network.nodes.map(n=>n.y))-20,maxY=Math.max(...network.nodes.map(n=>n.y))+190;scale=Math.min(1,width/(maxX-minX+60),height/(maxY-minY+60));x=width/2-(minX+maxX)/2*scale;y=height/2-(minY+maxY)/2*scale;}
                else {const n=byId.get(center);if(n){x-=n.x*scale;y-=(n.y+82)*scale;}}
                svg.call(zoom.transform,d3.zoomIdentity.translate(x,y).scale(scale));
            }
            after();return api;
        },zoomBy(amount){svg.call(zoom.scaleBy,amount);}
    };return api;
}
