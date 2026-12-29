(() => {
    const brief = document.querySelector('#brief');
    if (brief) {
        const update = () => brief.querySelectorAll('[data-piece]').forEach(box => {
            box.hidden = box.querySelector('fieldset').disabled = +box.dataset.piece >= +brief.elements.count.value;
        });
        brief.elements.count.addEventListener('change', update);
        brief.addEventListener('reset', () => setTimeout(update));
        brief.querySelector('#empty-brief').onclick = () => {
            brief.querySelectorAll('input:not([type=hidden]),textarea').forEach(el => el.value = '');
            brief.querySelectorAll('details').forEach(el => el.open = true);
        };
        brief.addEventListener('invalid', event => {
            const box = event.target.closest('details');
            if (box) box.open = true;
        },true);
        update();
        return;
    }
    const service = document.querySelector('#service');
    if (service) service.onsubmit = async event => {
        if (event.submitter.value !== 'grant') return;
        event.preventDefault();
        const data = new FormData(service,event.submitter);
        event.submitter.disabled = true;
        try {
            const response = await fetch(location.pathname,{method:'POST',body:data,headers:{Accept:'application/json'}});
            if (!response.ok) throw Error();
            const issued = document.querySelector('#issued');
            issued.querySelector('input').value = (await response.json()).token;
            issued.hidden = false;
            service.hidden = true;
            const clear = () => issued.querySelector('input').value = '';
            window.addEventListener('pagehide',clear);
            issued.querySelector('button').onclick = () => {clear();location.reload();};
        } catch { alert('Actualiza la parrilla y revisa la autorización.'); }
    };
    const progress = document.querySelector('#batch-progress');
    if (progress) {
        const poll = async () => {
            if (!progress.querySelector('[data-pending]')) return;
            if (!document.hidden && !progress.querySelector('details[open]') && !progress.contains(document.activeElement)) {
                try {
                    const response = await fetch(progress.dataset.url, {cache:'no-store',redirect:'error'});
                    if (!response.ok) throw Error();
                    const body = await response.text();
                    if (!progress.querySelector('details[open]') && !progress.contains(document.activeElement)) {
                        progress.innerHTML = body;
                    }
                    document.querySelector('#progress-error').hidden = true;
                } catch {
                    document.querySelector('#progress-error').hidden = false;
                }
            }
            setTimeout(poll,15000);
        };
        progress.addEventListener('click', event => {
            const link = event.target.closest('[data-refresh-grid]');
            if (!link || event.ctrlKey || event.metaKey) return;
            event.preventDefault();
            location.hash = link.hash;
            location.reload();
        });
        poll();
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
            ctx.fillStyle=color;ctx.textBaseline='top';
            rows.forEach((row,i)=>ctx.fillText(row,x,y+i*size*1.04,width));
            return rows.length*size*1.04;
        };
        rect(0,0,1080,1350,navy);
        if(image){
            const ratio=Math.max(1080/image.width,1350/image.height);
            ctx.drawImage(image,(1080-image.width*ratio)/2,(1350-image.height*ratio)/2,image.width*ratio,image.height*ratio);
            const fade=ctx.createLinearGradient(0,0,0,790);
            fade.addColorStop(0,navy);fade.addColorStop(.73,navy);fade.addColorStop(1,navy+'00');
            rect(0,0,1080,790,fade);
        }else{
            const warm=['#f8bd83','#ff995f','#e0ab75'][Number(slot[2])-1];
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
                if(slot[2]==='3'){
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
            if(slot[2]==='1'){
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
            }else if(slot[2]==='2'){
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
    board.querySelectorAll('.proposal').forEach(async el=>{
        const card=JSON.parse(el.dataset.card),canvas=el.querySelector('canvas');
        const name=el.id+'-v'+card.version;
        const txt=[card.titular,card.apoyo,card.texto,board.dataset.cta+' '+card.palabra,'Pregunta interna · '+card.respuesta_sugerida,'Dirección creativa · '+card.prompt].join('\n\n');
        el.querySelector('[data-txt]').onclick=()=>download(new Blob([txt],{type:'text/plain;charset=utf-8'}),name+'.txt');
        try{
            const [,,logo]=await ready;
            render(canvas.getContext('2d'),card,el.id,logo,card.image?await load(card.image):null);
            const button=el.querySelector('[data-png]');
            button.disabled=false;
            button.onclick=()=>canvas.toBlob(blob=>download(blob,name+'.png'),'image/png');
        }catch{
            canvas.replaceWith('No se pudo cargar el arte. Comprueba el recurso privado.');
            const approval=el.querySelector('button[value=approve]');
            if(approval)approval.disabled=true;
        }
    });
})();
