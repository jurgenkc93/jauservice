// Coordenadas normalizadas a un ancho de 1080. Nunca modifica el bitmap original.
window.StudioCanvas = (() => {
    const clamp=(v,min,max)=>Math.max(min,Math.min(v,max));
    const sizes={portrait:1350,square:1080,story:1920};
    const plans={
        full_bleed:       ['top',.81,84,.89],
        editorial_left:   ['left',.53,78,.93],
        editorial_right:  ['right',.53,78,.93],
        hero_bottom:      ['top',.87,86,.74],
        hero_top:         ['bottom',.83,74,.95],
        price_focus:      ['top',.78,66,.9],
        product_showcase: ['top',.68,67,.73],
        lifestyle:        ['bottom',.69,68,.9],
        device_showcase:  ['top',.73,73,.8],
        minimal:          ['top',.73,64,.8],
        dark_premium:     ['left',.62,78,.96],
        light_commercial: ['top',.80,82,.92],
    };
    function luminance(rgb){
        const values=rgb.slice(0,3).map(x=>x/255).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4);
        return values[0]*.2126+values[1]*.7152+values[2]*.0722;
    }
    const ink=hex=>luminance(hex.slice(1).match(/../g).map(v=>parseInt(v,16)))>.18?'#09182a':'#ffffff';
    const analysis=new WeakMap();
    function analyze(image){
        if(analysis.has(image))return analysis.get(image);
        const sample=document.createElement('canvas');
        sample.width=32;sample.height=40;
        const g=sample.getContext('2d',{willReadFrequently:true});
        g.drawImage(image,0,0,32,40);
        const data=g.getImageData(0,0,32,40).data;
        const tone=i=>data[i]*.21+data[i+1]*.72+data[i+2]*.07;
        let sum=0,x=0,y=0;
        for(let j=1;j<40;j++)for(let i=1;i<32;i++){
            const p=(j*32+i)*4;
            const gradient=Math.abs(tone(p)-tone(p-4))+Math.abs(tone(p)-tone(p-128));
            const weight=gradient*(1-Math.abs(i/32-.5))*(1-Math.abs(j/40-.5));
            x+=i/32*weight;y+=j/40*weight;sum+=weight;
        }
        const result={x:sum?clamp(x/sum,.25,.75):.5,y:sum?clamp(y/sum,.25,.75):.5};
        analysis.set(image,result);
        return result;
    }

    function render(ctx,card,logo,image,palette,cta){
        const design=card.composition;
        const W=1080,H=sizes[design.format]||1350,m=W*design.margin/100;
        const layers=design.layers||{},preset=design.preset;
        const [side,span,titleSize,strength]=plans[preset]||plans.full_bleed;
        const compact=preset==='minimal',priceFirst=preset==='price_focus';
        const light=['light_commercial','hero_bottom','product_showcase'].includes(preset);
        const right=side==='right',bottom=side==='bottom',lateral=side==='left'||right;
        const [primary,secondary]=palette;
        const dark=ink(primary)==='#ffffff'?primary:'#09182a';
        const fg=light?dark:'#ffffff';
        const generated=card.original?.trace?.composition?.mode==='generative' && design.mode==='generative';
        const height=H/1350;
        const width=Math.min(W-m*2,span*W);
        const start=right?W-m-width:m;
        const problems=new Set(),elements=[];
        const canvas=ctx.canvas;
        if(canvas.height!==Math.round(canvas.width*H/W))canvas.height=Math.round(canvas.width*H/W);
        ctx.setTransform(canvas.width/W,0,0,canvas.height/H,0,0);
        ctx.clearRect(0,0,W,H);
        ctx.imageSmoothingQuality='high';
        canvas.dataset.engine=design.mode;
        canvas.dataset.preset=preset;
        canvas.dataset.mockup='none';
        const font=design.font==='DM Sans'?'DM':design.font;
        const family='"'+font+'", DM, sans-serif';
        const rect=(x,y,w,h,fill,r=0)=>{
            ctx.fillStyle=fill;ctx.beginPath();ctx.roundRect(x,y,w,h,r);ctx.fill();
        };
        function add(id,order,x,y,w,h,paint){
            const l=layers[id]||{};
            if(l.visible===false)return;
            const bx=l.x==null?x:l.x*W/100,by=l.y==null?y:l.y*H/100;
            const bw=l.width==null?w:l.width*W/100,bh=l.height==null?h:l.height*H/100;
            const left=clamp(bx,0,W-bw),top=clamp(by,0,H-bh);
            elements.push({id,order:l.order??order,draw(){
                ctx.save();
                ctx.globalAlpha=l.opacity??1;
                ctx.translate(left+bw/2,top+bh/2);
                ctx.rotate((l.angle||0)*Math.PI/180);
                ctx.translate(-bw/2,-bh/2);
                paint(bw,bh,l);
                ctx.restore();
            },box:[left,top,bw,bh]});
        }
        add('base',0,0,0,W,H,(w,h,l)=>rect(0,0,w,h,l.color||primary));
        const crop=layers.crop||{};
        const focus=analyze(image);
        const fx=crop.x==null?focus.x:crop.x/100,fy=crop.y==null?focus.y:crop.y/100;
        add('photo',1,0,0,W,H,(w,h,l)=>{
            const ratio=Math.max(w/image.width,h/image.height)*Math.max(1,crop.scale||1);
            const iw=image.width*ratio,ih=image.height*ratio;
            const dx=clamp(w*(right?.26:side==='left'?.74:.5)-iw*fx,w-iw,0);
            const dy=clamp(h*(bottom?.36:.60)-ih*fy,h-ih,0);
            ctx.beginPath();ctx.rect(0,0,w,h);ctx.clip();
            ctx.drawImage(image,dx,dy,iw,ih);
            canvas.dataset.coverage=String(Math.round(w*h/W/H*100));
        });
        add('shade',3,0,0,W,H,(w,h,l)=>{
            const color=l.color||(light?'#ffffff':dark);
            const g=lateral?ctx.createLinearGradient(right?w:0,h*.17,right?w*.30:w*.70,h*.64):ctx.createLinearGradient(0,bottom?h:0,0,bottom?0:h);
            const alpha=a=>color+Math.round(255*clamp(a,0,1)).toString(16).padStart(2,'0');
            const factor=generated?.38:1;
            g.addColorStop(0,alpha(strength*factor));
            g.addColorStop(lateral?.35:.23,alpha(strength*.88*factor));
            g.addColorStop(lateral?1:bottom?.62:compact?.41:.54,alpha(0));
            rect(0,0,w,h,g);
            if(!bottom && (card.terms||!compact)){
                const foot=ctx.createLinearGradient(0,h*.77,0,h);
                foot.addColorStop(0,dark+'00');foot.addColorStop(1,dark+(card.terms?'fa':'a8'));
                rect(0,h*.77,w,h*.23,foot);
            }
        });
        const top=bottom?H*(card.terms?.49:.54):logo?m+111*height:m;
        if(!compact && !generated && preset!=='hero_bottom'){
            add('accent',4,right?W-m-85:m,top-18,85,6,(w,h,l)=>rect(0,0,w,h,l.color||secondary,3));
        }
        // Un mockup ilustrado solo pertenece a la plantilla de boceto sin foto.
        if(logo){
            const sc=layers.logo?.scale||1, sw=176*sc,sh=Math.min(100*height,88)*sc;
            add('logo',6,right?W-m-sw:m,Math.max(18,m*.62),sw,sh,(w,h,l)=>{
                const ratio=Math.min((w-18)/logo.width,(h-12)/logo.height);
                rect(0,0,w,h,l.color||'#ffffff',Math.min(18,h/3));
                ctx.drawImage(logo,(w-logo.width*ratio)/2,(h-logo.height*ratio)/2,logo.width*ratio,logo.height*ratio);
            });
        }
        function type(id,order,text,y,size,weight,maxRows,boxWidth,color,pill=false,align=right?'right':'left'){
            const l=layers[id]||{};
            if(!text||l.visible===false)return 0;
            const full=l.width==null?boxWidth:W*l.width/100;
            const pad=pill?Math.min(33,full*.08):0;
            const available=full-2*pad;
            let px=Math.round(size*Math.min(1,height)*(l.scale||1)),rows;
            const min=l.auto===false?px:18;
            do {
                ctx.font=weight+' '+px+'px '+family;
                rows=[''];
                for(const word of text.trim().split(/\s+/)){
                    const line=rows.at(-1),value=(line+' '+word).trim();
                    if(line && ctx.measureText(value).width>available)rows.push(word);
                    else rows[rows.length-1]=value;
                }
                if(px<=min || (rows.length<=maxRows && rows.every(line=>ctx.measureText(line).width<=available)))break;
                px--;
            }while(true);
            const measured=Math.max(...rows.map(line=>ctx.measureText(line).width));
            if(px<22||measured>available||rows.length>maxRows)problems.add('Revisa la legibilidad de los textos');
            const leading=px*(id==='title'?1.02:1.18);
            const boxHeight=rows.length*leading+(pill?px*.82:0);
            const bw=pill?Math.min(full,measured+2*pad+4):full;
            const a=l.align||align;
            const x=a==='right'?W-m-bw:a==='center'?(W-bw)/2:m;
            add(id,order,x,y,bw,boxHeight,(w,h)=>{
                const fill=l.color||color;
                if(pill)rect(0,0,w,h,fill,id==='price'?h*.26:h/2);
                if(h+1<boxHeight)problems.add('Amplía la altura del texto');
                ctx.textAlign=pill?'center':a;
                ctx.textBaseline='middle';ctx.font=weight+' '+px+'px '+family;
                ctx.fillStyle=pill?ink(fill):fill;
                if(!pill && !light){ctx.shadowBlur=9;ctx.shadowColor='#0006';ctx.shadowOffsetY=2}
                rows.forEach((line,i)=>ctx.fillText(line,pill||a==='center'?w/2:a==='right'?w:0,h/2+(i-(rows.length-1)/2)*leading,Math.max(1,w-2*pad)));
            });
            return boxHeight;
        }
        let y=top;
        const center=preset==='hero_bottom'||preset==='hero_top';
        const align=center?'center':right?'right':'left';
        const price=()=>type('price',9,card.price,y,priceFirst?76:48,850,2,Math.min(width,810),secondary,true,align);
        if(priceFirst && card.price)y+=price()+24;
        if(!generated){
            y+=type('title',7,card.titular,y,titleSize,850,3,width,fg,false,align)+12;
            if(!compact||layers.subtitle?.visible)y+=type('subtitle',8,card.apoyo,y,36,550,3,width,fg,false,align)+20;
        }
        if(!priceFirst && card.price)y+=price()+12;
        const foot=H-m-(card.terms?96:0);
        const label=(card.cta||cta)+'  ·  '+card.palabra;
        type('cta',10,label,foot-76,34,760,1,W-2*m,light||compact?dark:'#ffffff',true,align);
        type('terms',11,card.terms,H-m-77,26,650,3,W-2*m,'#ffffff',false,'left');
        const drawn=[];
        for(const el of elements.sort((a,b)=>a.order-b.order)){
            if(!['base','photo','shade','accent'].includes(el.id)){
                const [x,y,w,h]=el.box;
                if(drawn.some(([a,b,c,d])=>x<a+c && x+w>a && y<b+d && y+h>b))problems.add('Revisa el cruce de capas');
                drawn.push(el.box);
                if(['title','subtitle','terms'].includes(el.id)){
                    const pixel=(x,y)=>luminance(Array.from(ctx.getImageData(Math.floor(x*canvas.width/W),Math.floor(y*canvas.height/H),1,1).data));
                    const text=layers[el.id]?.color||(el.id==='terms'?'#ffffff':fg);
                    const lum=luminance(text.slice(1).match(/../g).map(v=>parseInt(v,16)));
                    const samples=[.15,.5,.85].map(t=>pixel(x+t*w,y+h*.5));
                    if(samples.some(c=>(Math.max(c,lum)+.05)/(Math.min(c,lum)+.05)<3))problems.add('Revisa el contraste sobre la fotografía');
                }
            }
            el.draw();
        }
        canvas.dataset.warning=[...problems].join(' · ');
    }
    function controls(el,card,draw){
        const view=el.querySelector('.art-view'),final=view.querySelector('canvas'),original=view.querySelector('img');
        const form=el.querySelector('[data-design-form]');
        const edit=el.querySelector('[data-edit-text]');
        if(edit)edit.onclick=()=>{
            const panel=el.querySelector('[data-copy-editor]');
            panel.open=true; panel.querySelector('input:not([type=hidden]),textarea')?.focus();
        };
        let sketch;
        function look(name){
            view.dataset.view=name;
            if(original)original.hidden=!['compare','original'].includes(name);
            final.hidden=['sketch','original'].includes(name);
            if(name==='sketch'&&!sketch){
                sketch=document.createElement('canvas');
                sketch.dataset.thumb=el.id;
                sketch.dataset.sketch='1';
                sketch.width=1080;sketch.height=1350;
                sketch.setAttribute('aria-label','Boceto local sin fotografía');
                view.append(sketch);draw(sketch);
            }
            if(sketch)sketch.hidden=name!=='sketch';
            el.querySelectorAll('[data-look]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.look===name)));
        }
        el.querySelectorAll('[data-look]').forEach(b=>b.onclick=()=>look(b.dataset.look));
        if(!form)return;
        const pick=form.querySelector('[data-layer-select]'),color=form.querySelector('[data-color]');
        const container=form.querySelector('[data-layer-controls]'),help=form.querySelector('[data-mode-help]');
        const overrides={};
        let request;
        const suspended=new Set();
        const patch=()=>({...card.composition,...overrides,layers:{...card.composition.layers,...overrides.layers}});
        function explain(){
            const mode=patch().mode;
            help.textContent=mode==='generative'?'Solo la próxima generación autorizada puede crear el anuncio con texto. Requiere verificación humana. El proveedor no garantiza precisión de letras, logos ni precios.':
                mode==='template'?'Plantilla clásica 4:5. El encuadre y las capas fotográficas se activan en modo híbrido.':
                card.image?'Ajusta esta fotografía sin solicitar otra.':'Se mostrará el boceto hasta disponer de una fotografía.';
        }
        function refresh(){
            const design=patch();
            form.elements.design.value=JSON.stringify(overrides);
            explain();look('final');
            final.dataset.change=JSON.stringify({...card,composition:design,legacy_art:false});
            cancelAnimationFrame(request);
            request=requestAnimationFrame(()=>draw(final));
            el.querySelectorAll('button[value=approve],[name=reviewed],.visual-tools~form button').forEach(b=>{
                if(!b.disabled){suspended.add(b);b.disabled=true}
            });
            el.querySelector('[data-png]').disabled=true;
            form.querySelector('[type=reset]').textContent='Descartar ajustes sin guardar';
        }
        function layerControls(){
            const id=pick.value,l=patch().layers[id]||{};
            container.replaceChildren();
            const add=(label,input,key)=>{
                input.dataset.layer=id;input.dataset.key=key;
                const row=document.createElement('label');row.append(label,input);container.append(row);
            };
            const optional=['accent','subtitle','shade','mockup','base'].includes(id);
            for(const [key,label] of [['locked','Bloquear edición'],['visible','Mostrar'],['auto','Ajuste automático']]){
                if(key==='visible'&&!optional)continue;
                const input=document.createElement('input');input.type='checkbox';input.checked=l[key]??(key!=='locked');
                input.disabled=!!l.locked&&key!=='locked';add(label,input,key);
            }
            const ranges={x:['Horizontal %',0,100],y:['Vertical %',0,100],width:['Ancho %',5,100],height:['Alto %',2,100],
                opacity:['Opacidad',optional?0:.9,1,.05],scale:['Escala',.45,2.5,.05],angle:['Rotación',-30,30],order:['Orden',0,40]};
            for(const [key,[label,min,max,step]] of Object.entries(ranges)){
                if(key==='scale'&&!['title','subtitle','logo','price','cta','terms'].includes(id))continue;
                if(id==='mockup')continue;
                const input=document.createElement('input');
                Object.assign(input,{type:'number',min,max,step:step||1,placeholder:'Automático',value:l[key]??'',disabled:!!l.locked});
                add(label,input,key);
            }
            if(['title','subtitle','cta','price','terms'].includes(id)){
                const align=document.createElement('select');
                for(const [key,title] of Object.entries({left:'Izquierda',center:'Centro',right:'Derecha'})){
                    align.add(new Option(title,key));
                }
                align.value=l.align||'left';align.disabled=!!l.locked;
                add('Alineación',align,'align');
            }
            color.value=l.color||'';color.disabled=!!l.locked||['photo','mockup'].includes(id);
            color.dataset.layer=id;color.dataset.key='color';
        }
        pick.onchange=layerControls;
        form.oninput=e=>{
            const input=e.target,{prop,layer,key}=input.dataset;
            if(!input.validity.valid || (!prop&&!layer))return;
            const value=input.type==='checkbox'?input.checked:['number','range'].includes(input.type)?Number(input.value):input.value;
            if(prop)overrides[prop]=value;
            else{
                overrides.layers??={};
                const changes=overrides.layers[layer]??={...card.composition.layers[layer]};
                if(input.type!=='checkbox' && input.value==='')changes[key]=null;
                else changes[key]=value;
                if(key==='locked'&&card.composition.layers[layer]?.locked)overrides.layers[layer]={locked:value};
            }
            refresh();
            if(key==='locked')layerControls();
        };
        form.onreset=()=>{
            for(const key of Object.keys(overrides))delete overrides[key];
            delete final.dataset.change;
            for(const control of suspended)control.disabled=false;
            suspended.clear();
            requestAnimationFrame(()=>{explain();layerControls();draw(final)});
        };
        form.onsubmit=()=>{form.elements.design.value=JSON.stringify(overrides)};
        form.closest('details').addEventListener('toggle',()=>{
            if(!container.childElementCount)layerControls();
        });
        explain();
    }
    return {render,analyze,sizes,controls};
})();
