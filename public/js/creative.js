(function mount() {
    for (const service of document.querySelectorAll('#service,#brand-service')) {
        service.onsubmit = async event => {
            if (!['grant','connect'].includes(event.submitter.value)) return;
            event.preventDefault();
            const data = new FormData(service,event.submitter);
            event.submitter.disabled = true;
            try {
                const response = await fetch(service.getAttribute('action') || location.pathname,{method:'POST',body:data,headers:{Accept:'application/json'}});
                if (!response.ok) throw Error();
                const issued = document.querySelector(service.id==='service'?'#issued':'#brand-issued');
                issued.querySelector('input').value = (await response.json()).token;
                issued.hidden = false;
                service.hidden = true;
                const clear = () => issued.querySelector('input').value = '';
                window.addEventListener('pagehide',clear);
                issued.querySelector('button').onclick = () => {clear();location.reload();};
            } catch { event.submitter.disabled=false; alert('Actualiza la parrilla y revisa la autorización.'); }
        };
    }
    const brief = document.querySelector('#brief');
    if (brief) {
        brief.querySelector('[data-clear-products]')?.addEventListener('click', () => {
            brief.querySelectorAll('[name="products[]"]').forEach(box => box.checked = false);
        });
        const stock = brief.querySelector('[data-stock-confirm]');
        if (stock) {
            const syncStock = () => {
                stock.hidden = !brief.querySelector('[name="inventory[]"]:checked');
                stock.querySelectorAll('input, select').forEach(el => {
                    el.required = !stock.hidden;
                    el.disabled = stock.hidden;
                });
            };
            brief.addEventListener('change',syncStock);
            syncStock();
        }
        const {count, variants, compare} = brief.elements;
        const updateTotal = () => {
            if (!variants) return;
            const total = brief.querySelector('.grid-total');
            const n = Number(count.value) * Number(variants.value);
            total.hidden = !count.validity.valid;
            total.textContent = n + (n === 1 ? ' propuesta local' : ' propuestas locales') + ' · Sin gasto';
            const providers = compare.querySelector('[value="providers"]');
            providers.disabled = variants.value !== '2' || brief.elements.provider.value === 'local';
            if (providers.disabled) compare.value = 'concepts';
        };
        count?.addEventListener('input',updateTotal);
        variants?.addEventListener('change',updateTotal);
        brief.elements.provider?.addEventListener('change',updateTotal);
        updateTotal();
        brief.querySelectorAll('[data-size]').forEach(button=>button.onclick=()=>{
            count.value=button.dataset.size;
            updateTotal();
        });
        brief.addEventListener('invalid',e=>{const d=e.target.closest('details');if(d)d.open=true;},true);
        return;
    }
    const progress = document.querySelector('#batch-progress');
    if (progress) {
        const studio = progress.closest('.studio');
        const signal = root => root.querySelector('[data-signal]')?.dataset.signal;
        let dirty = false;
        studio.addEventListener('input', () => dirty = true);
        const blocked = () => dirty || studio.querySelector('#proposal,#issued:not([hidden]),#brand-issued:not([hidden])') ||
            studio.querySelector('input:focus,textarea:focus,select:focus');
        const refresh = async () => {
            const response = await fetch(location.pathname,{cache:'no-store',redirect:'error'});
            if (!response.ok) throw Error();
            const next = new DOMParser().parseFromString(await response.text(),'text/html').querySelector('.studio');
            if (!next || !signal(next)) throw Error();
            if (blocked()) return false;
            const y = window.scrollY;
            observer.disconnect();
            window.removeEventListener('hashchange',view);
            studio.replaceWith(next);
            mount();
            requestAnimationFrame(()=>window.scrollTo(0,y));
            return true;
        };
        const poll = async () => {
            if (!progress.isConnected || !progress.querySelector('[data-pending]')) return;
            if (!document.hidden) {
                try {
                    const response = await fetch(progress.dataset.url, {cache:'no-store',redirect:'error'});
                    if (!response.ok) throw Error();
                    const doc = new DOMParser().parseFromString(await response.text(),'text/html');
                    if (!signal(doc)) throw Error();
                    if (signal(doc)!==signal(progress)) {
                        if (!blocked() && await refresh()) return;
                        document.querySelector('#live-notice').hidden=false;
                        if (dirty) return;
                    }
                    document.querySelector('#progress-error').hidden = true;
                } catch {
                    document.querySelector('#progress-error').hidden = false;
                }
            }
            setTimeout(poll,12000);
        };
        setTimeout(poll,3000);
    }
    const board = document.querySelector('.proposals');
    if (!board) return;
    const palette = JSON.parse(board.dataset.palette);
    const [navy, blue, sky] = palette;
    const ink = color => {
        const values = color.slice(1).match(/../g).map(v => parseInt(v,16)/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4);
        return values[0]*.2126+values[1]*.7152+values[2]*.0722>.18?'#000':'#fff';
    };
    const load = async url => {
        const img = new Image();
        img.src = url;
        await img.decode();
        return img;
    };
    function download(blob,name){
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = name;
        link.click();
        setTimeout(()=>URL.revokeObjectURL(link.href),3000);
    }
    function render(ctx,card,slot,logo,image){
        const rect=(x,y,w,h,color,r=0)=>{
            ctx.beginPath();ctx.roundRect(x,y,w,h,r);ctx.fillStyle=color;ctx.fill();
        };
        const circle=(x,y,r,color)=>{
            ctx.beginPath();ctx.arc(x,y,r,0,Math.PI*2);ctx.fillStyle=color;ctx.fill();
        };
        const line=(x,y,u,v,color,width)=>{
            ctx.beginPath();ctx.moveTo(x,y);ctx.lineTo(u,v);ctx.lineCap='round';
            ctx.strokeStyle=color;ctx.lineWidth=width;ctx.stroke();
        };
        const type=(str,x,y,width,size,max,color,weight=800)=>{
            let rows=[];
            for(;size>=18;size-=2){
                ctx.font=weight+' '+size+'px DM, sans-serif';
                rows=[''];
                for(const word of str.trim().split(/\s+/)){
                    let last=rows.length-1, value=(rows[last]+' '+word).trim();
                    if(ctx.measureText(value).width>width && rows[last]) rows.push(word);
                    else rows[last]=value;
                }
                if(rows.length<=max) break;
            }
            if(size<22 || rows.some(row=>ctx.measureText(row).width>width)){
                ctx.canvas.dataset.warning='Revisa tamaño y ajuste del texto';
            }
            ctx.fillStyle=color;ctx.textBaseline='top';
            rows.forEach((row,i)=>ctx.fillText(row,x,y+i*size*1.04,width));
            return rows.length*size*1.04;
        };
        if(image && card.composition && !card.legacy_art && card.composition.mode!=='template'){
            StudioCanvas.render(ctx,card,logo,image,palette,board.dataset.cta);
            return;
        }
        ctx.canvas.dataset.engine='template';
        ctx.canvas.dataset.mockup='none';
        if(card.layout){
            const l=card.layout;
            const backdrop=['#f7f5ed',navy,sky][l.tone],fg=ink(backdrop);
            const accent=ink(blue)===ink(backdrop)?(fg==='#fff'?'#f2dfb8':navy):blue;
            const bottom=l.style==='B';
            rect(0,0,1080,1350,backdrop);
            const y=bottom?0:495,h=bottom?586:580;
            if(image){
                const ratio=Math.max(1080/image.width,h/image.height)*(l.detail?1.22:1);
                ctx.save();
                ctx.beginPath();ctx.rect(0,y,1080,h);ctx.clip();
                ctx.drawImage(image,(1080-image.width*ratio)/2,y+(h-image.height*ratio)/2,image.width*ratio,image.height*ratio);
                ctx.restore();
            }else{
                ctx.save();ctx.beginPath();ctx.rect(0,y,1080,h);ctx.clip();
                rect(0,y,1080,h,blue);
                const index=Number(slot.slice(1,-1))-1;
                const variation=(Math.floor(index/2)+l.tone)%4;
                if(variation===0){
                    for(let j=0;j<10;j++)rect(j*120,y,62,h,j%2?navy:sky);
                }else if(variation===1){
                    circle(740,y+260,526,sky);
                    circle(865,y+356,345,navy);
                }else if(variation===2){
                    rect(0,y,1080,h,sky);
                    ctx.save();ctx.translate(540,y+225);ctx.rotate(-.5);
                    rect(-880,-176,1760,352,blue);
                    rect(-880,196,1760,240,navy);
                    ctx.restore();
                }else{
                    circle(225,y+132,390,sky);
                    circle(780,y+h-62,310,navy);
                }
                for(let i=0;i<(variation%2?8:0);i++){
                    ctx.beginPath();ctx.arc(790,y+82,135+i*25,0,2*Math.PI);
                    ctx.lineWidth=4;ctx.strokeStyle='#ffffff80';ctx.stroke();
                }
                if(l.device==='ninguno'){
                    ctx.translate(variation%2?398:690,y+245);ctx.rotate(variation%2?.28:-.24);
                    if(variation<2){
                        rect(-170,-185,340,370,'#ffffffef',44);
                        circle(0,-20,95,blue);
                        rect(-88,112,176,12,navy,6);
                    }else{
                        rect(-164,-95,328,290,'#fffffff0',24);
                        ctx.beginPath();ctx.arc(0,-96,85,Math.PI,2*Math.PI);
                        ctx.lineWidth=20;ctx.strokeStyle='#ffffff';ctx.stroke();
                        circle(0,49,69,blue);
                    }
                }
                ctx.restore();
                rect(38,y+h-71,1004,59,'#000000ba',15);
                type(card.scene,64,y+h-58,950,28,1,'#fff',500);
            }
            if(l.device!=='ninguno' && (!image || card.legacy_art) && card.composition?.layers?.mockup?.visible!==false){
                ctx.canvas.dataset.mockup='illustrated';
                const phone=l.device==='teléfono',w=phone?245:620,x=(1080-w)/2;
                rect(x-14,y+28,w+28,453,'#18212a',36);
                rect(x,y+44,w,417,'#fff',22);
                rect(x+18,y+73,w-36,245,sky,14);
                circle(540,y+196,79,blue);
                rect(x+18,y+340,w-36,20,navy,8);
                rect(x+18,y+380,(w-36)*.63,18,blue,8);
                if(!phone)rect(x-68,y+468,w+136,21,'#cfd6d8',10);
            }
            const top=bottom?610:56;
            if(!image)type('BOCETO SIMULADO',70,top+10,510,27,1,fg,700);
            if(logo){
                const ratio=Math.min(211/logo.width,74/logo.height);
                ctx.drawImage(logo,1010-logo.width*ratio,top,logo.width*ratio,logo.height*ratio);
            }
            if(l.align==='center')ctx.textAlign='center';
            const left=l.align==='center'?540:70;
            const height=type(card.titular,left,top+88,940,bottom?56:62,2,fg);
            type(card.apoyo,left,top+103+height,940,card.price?29:36,3,fg,500);
            ctx.textAlign='left';
            if(card.price){
                const py=bottom?982:382;
                rect(70,py,940,99,accent,22);
                type(card.price,99,py+18,875,l.emphasis?56:40,1,ink(accent));
            }
            if(card.terms)type(card.terms,70,1095,940,27,3,fg,650);
            rect(70,1200,940,99,fg,50);
            type((card.cta||board.dataset.cta)+'  ·  '+card.palabra,112,1229,850,35,1,backdrop);
            return;
        }
        rect(0,0,1080,1350,navy);
        if(image){
            const ratio=Math.max(1080/image.width,1350/image.height);
            ctx.drawImage(image,(1080-image.width*ratio)/2,(1350-image.height*ratio)/2,image.width*ratio,image.height*ratio);
            const fade=ctx.createLinearGradient(0,0,0,790);
            fade.addColorStop(0,navy);fade.addColorStop(.73,navy);fade.addColorStop(1,navy+'00');
            rect(0,0,1080,790,fade);
        }else{
            const warm=['#f8bd83','#ff995f','#e0ab75'][(Number(slot.slice(1,-1))-1)%3];
            const cream='#fff2d9', dark='#082548';
            const b=card.concept==='B';
            rect(0,566,1080,784,b?blue:sky);
            circle(card.generation%2?870:240,930,365,b?sky:warm);
            ctx.save();
            ctx.translate(540,910);
            ctx.rotate((card.generation%2?-1:1)*(b?.07:.035));
            if(b){
                rect(-410,-248,820,472,'#01172a55',34);
                rect(-410,-266,820,472,'#f7fcff',34);
                [0,1,2].forEach(i=>circle(-360+34*i,-225,10,i===0?warm:sky));
                rect(-375,-178,750,340,navy,14);
                if(String(Number(slot.slice(1,-1)))==='3'){
                    for(let i=0;i<3;i++){
                        rect(-344+i*238,-142,213,263,i%2?cream:sky,18);
                        circle(-239+i*238,-39,65,i%2?warm:blue);
                        rect(-306+i*238,65,140,14,dark,7);
                    }
                }else{
                    [218,270,160].forEach((w,i)=>rect(-320,-98+55*i,w,23,i?sky:'#fff',12));
                    rect(-320,78,145,42,warm,24);
                    ctx.translate(155,-6);ctx.scale(.54,.54);
                }
            }
            if(String(Number(slot.slice(1,-1)))==='1'){
                if(!b){
                for(let i=-5;i<=5;i++)rect(i*106-53,-330,106,110,i%2?cream:warm,[0,0,52,52]);
                    rect(-420,126,840,42,dark,22);
                    circle(174,-36,101,cream);circle(174,-36,61,warm);
                    rect(-198,-121,383,242,cream,[18,18,134,134]);
                    rect(-176,-107,339,24,'#7c4432',13);
                    [-85,0,85].forEach(x=>line(x,-185,x+20,-134,'#fff9',16));
                }else{
                    ctx.save();ctx.rotate(Math.PI/4);rect(-170,-170,340,340,warm,[180,180,12,180]);ctx.restore();
                    circle(0,0,68,navy);
                }
            }else if(String(Number(slot.slice(1,-1)))==='2'){
                ctx.rotate(.78);
                rect(-58,-190,116,407,cream,52);
                circle(0,-164,138,cream);circle(0,172,87,cream);
                rect(-59,-314,118,176,dark,33);circle(0,172,46,dark);
                for(let i=0;i<3;i++)line(-43,6+i*35,43,6+i*35,dark,10);
            }else if(!b){
                rect(-335,-237,670,344,'#885239',28);
                [-295,255].forEach(x=>rect(x,88,42,103,dark,8));
                for(let i=0;i<3;i++){
                    rect(-316+i*213,-216,205,297,i===1?'#cc8754':'#f4cb93',12);
                    for(let j=0;j<6;j++)line(-287+i*213+j*28,-185,-287+i*213+j*28,49,'#98562c33',8);
                    circle(-147+i*213,-65,12,cream);
                }
                rect(-361,-259,722,38,cream,13);
            }
            ctx.restore();
            type('BOCETO SIMULADO',80,93,490,29,1,ink(navy),700);
        }
        if(logo){
            const scale=Math.min(225/logo.width,78/logo.height);
            ctx.drawImage(logo,1000-logo.width*scale,80,logo.width*scale,logo.height*scale);
        }
        const h=type(card.titular,80,177,920,74,3,ink(navy));
        type(card.apoyo,80,196+h,920,38,3,ink(navy),500);
        rect(80,1156,920,114,navy,58);
        type(board.dataset.cta+'  ·  '+card.palabra,130,1190,820,42,1,ink(navy));
    }
    const ready=Promise.all([document.fonts.load('800 86px DM'),document.fonts.load('500 42px DM'),board.dataset.logo?load(board.dataset.logo):null]);
    const articles=[...board.querySelectorAll('.proposal')];
    const photos=new Map();
    const observer=new IntersectionObserver(entries=>{
        for(const entry of entries)if(entry.isIntersecting){
            observer.unobserve(entry.target);
            draw(entry.target);
        }
    },{rootMargin:'400px'});
    async function draw(canvas){
        const el=canvas.dataset.thumb?document.getElementById(canvas.dataset.thumb):canvas.closest('.proposal');
        const card=JSON.parse(canvas.dataset.change||el.dataset.card);
        if(canvas.dataset.layout){
            card.layout=JSON.parse(canvas.dataset.layout);
            if(card.composition && !card.legacy_art)card.composition.preset=({A:'price_focus',B:'lifestyle',C:'device_showcase',D:'full_bleed',E:'editorial_left',F:'light_commercial'})[card.layout.direction];
        }
        if(canvas.dataset.sketch!==undefined){
            Object.assign(card,card.sketch||{});
            card.price=null;
            card.terms=null;
            card.image=null;
            delete card.asset;
        }
        try{
            const [,,logo]=await ready;
            if(card.image&&!photos.has(card.image))photos.set(card.image,load(card.image));
            if(card.composition?.font==='Fraunces')await document.fonts.load('800 72px Fraunces');
            const ctx=canvas.getContext('2d');
            if(!card.image || card.composition?.mode==='template' || card.legacy_art){
                canvas.height=Math.round(canvas.width*1.25);
                delete canvas.dataset.warning;
            }
            ctx.setTransform(canvas.width/1080,0,0,canvas.height/1350,0,0);
            render(ctx,card,el.id,logo,await photos.get(card.image));
            canvas.dataset.drawn='1';
            if(!canvas.dataset.thumb && card.image){
                const image=await photos.get(card.image);
                const size=el.querySelector('[data-resolution]');
                if(size)size.textContent=image.naturalWidth+' × '+image.naturalHeight+' px';
                const warn=el.querySelector('[data-design-warning]');
                if(warn)warn.textContent=canvas.dataset.warning||'Revisa la fotografía, el contraste y los textos antes de aprobar.';
            }
            if(canvas.dataset.warning&&!canvas.dataset.layout&&!canvas.dataset.change){
                const report=document.getElementById('legibility');
                if(!report.textContent.includes(el.id+' · ')){
                    const p=document.createElement('p');p.className='warn';p.textContent=el.id+' · '+canvas.dataset.warning;
                    report.append(p);
                }
            }
            if(!canvas.dataset.thumb){
                const button=el.querySelector('[data-png]');
                button.disabled=!!canvas.dataset.change;
                button.onclick=()=>canvas.toBlob(blob=>download(blob,el.id+'-v'+card.version+'.png'),'image/png');
                const approval=el.querySelector('button[value=approve]');
                if(approval)approval.disabled=!!canvas.dataset.change;
            }
        }catch{
            canvas.replaceWith('No se pudo cargar el arte. Comprueba el recurso privado.');
        }
    }
    for(const el of articles){
        const card=JSON.parse(el.dataset.card);
        StudioCanvas.controls(el,card,draw);
        const approval=el.querySelector('button[value=approve]');
        if(approval)approval.disabled=true;
        const txt=[card.titular,card.apoyo,card.price,card.terms,card.texto,(card.cta||board.dataset.cta)+' '+card.palabra,
            'Pregunta interna · '+card.respuesta_sugerida,'Dirección creativa · '+card.prompt].filter(Boolean).join('\n\n');
        el.querySelector('[data-txt]').onclick=()=>download(new Blob([txt],{type:'text/plain;charset=utf-8'}),el.id+'-v'+card.version+'.txt');
    }
    function view(){
        const hash=location.hash.slice(1);
        if(hash==='budget' || hash==='connection') document.querySelector('#'+hash+' details').open=true;
        const focus=articles.find(el=>el.id===hash);
        const active=focus?'posts':['posts','compare','analysis'].includes(hash)?hash:'feed';
        document.querySelectorAll('[data-panel]').forEach(el=>el.hidden=el.dataset.panel!==active);
        document.querySelectorAll('[data-tab]').forEach(el=>el.setAttribute('aria-pressed',String(el.dataset.tab===active)));
        board.classList.toggle('focused',!!focus);
        board.querySelectorAll('[data-options]').forEach(group=>{
            group.hidden=!!focus && group.dataset.options!==hash.slice(0,-1);
        });
        if(focus)requestAnimationFrame(()=>focus.scrollIntoView({block:'start'}));
        if(active==='analysis'){
            document.querySelectorAll('#feed canvas:not([data-drawn])').forEach(canvas=>{
                observer.unobserve(canvas);draw(canvas);
            });
        }
    }
    document.querySelectorAll('[data-tab],[data-open],[data-all]').forEach(btn=>btn.onclick=()=>{
        location.hash=btn.dataset.tab||btn.dataset.open||'posts';
        view();
    });
    const form=document.querySelector('#reorder');
    const move=(tile,to)=>{
        form.elements.piece.value=tile.dataset.piece;
        form.elements.position.value=to;
        form.requestSubmit();
    };
    let dragging;
    document.querySelectorAll('.tile').forEach(tile=>{
        tile.ondragstart=e=>{dragging=tile;e.dataTransfer.setData('text/plain',tile.dataset.piece);};
        tile.ondragend=()=>dragging=null;
        tile.ondragover=e=>e.preventDefault();
        tile.ondrop=e=>{e.preventDefault();if(dragging&&dragging!==tile)move(dragging,tile.dataset.position);};
        tile.querySelectorAll('[data-shift]').forEach(btn=>btn.onclick=()=>move(tile,Number(tile.dataset.position)+Number(btn.dataset.shift)));
    });
    window.addEventListener('hashchange',view);
    view();
    document.querySelectorAll('.studio canvas').forEach(el=>observer.observe(el));
})();
