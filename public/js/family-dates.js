(function (global) {
    'use strict';
    const isDeceased=person=>Boolean(person?.deceased===true||person?.deceased==='1'||person?.deceased==='on'||person?.death);
    const preferences=()=>global.JauSession?.user||global.window?.JauSession?.user||{};
    const today=()=>{const d=new Date();if(preferences().timezone){const parts=new Intl.DateTimeFormat('en-US',{timeZone:preferences().timezone,year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(d),get=key=>parts.find(part=>part.type===key).value;return get('year')+'-'+get('month')+'-'+get('day');}return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;};
    function bounds(value) {
        if(!/^\d{4}(?:-\d{2}-\d{2})?$/.test(value||'')||Number(value.slice(0,4))<1)return null;
        if(value.length===4)return {start:value+'-01-01',end:value+'-12-31'};
        const d=new Date(value+'T12:00:00');
        if(!Number.isFinite(d.getTime())||d.getFullYear()!==Number(value.slice(0,4))||d.getMonth()+1!==Number(value.slice(5,7))||d.getDate()!==Number(value.slice(8,10)))return null;
        return {start:value,end:value};
    }
    function format(value,unknown='Sin fecha') {
        if(!value)return unknown;
        if(/^\d{4}$/.test(value))return value;
        if(!bounds(value))return unknown;
        return new Date(value+'T12:00:00').toLocaleDateString(preferences().locale||'es-MX',{day:'numeric',month:'long',year:'numeric'});
    }
    function validate(person) {
        for(const [key,label] of [['birth','nacimiento'],['death','fallecimiento']]) {
            if(!person[key])continue;
            const range=bounds(person[key]);
            if(!range)return `Revisa la fecha de ${label}: escribe un año de cuatro dígitos o una fecha válida.`;
            if(range.start>today())return `La fecha de ${label} no puede ser futura.`;
        }
        const birth=bounds(person.birth),death=bounds(person.death);
        if(birth&&death&&death.end<birth.start)return 'El fallecimiento no puede ser anterior al nacimiento.';
        return '';
    }
    // Unknown months/days are intervals: do not invent January 1 or reject uncertain chronology.
    function definitelyNotOlder(parent,child) {
        const a=bounds(parent),b=bounds(child);return Boolean(a&&b&&a.start>=b.end);
    }
    function field(key,label,required=false) {
        return `<div class="field family-date-field" data-family-date="${key}"><label for="${key}-precision">${label}</label><select class="form-select date-precision" id="${key}-precision" aria-label="Precisión de ${label.toLowerCase()}"><option value="full">Fecha completa</option><option value="year">Solo año</option></select><input class="form-control" id="${key}-date" name="${key}" type="text" ${required?'required':''} placeholder="AAAA-MM-DD" autocomplete="off" aria-label="${label}"><small class="form-note date-hint">Puedes elegir una fecha o cambiar a «Solo año».</small></div>`;
    }
    function yearPicker() {
        return fp=>{
            let decade;let panel;
            function paint(){
                if(!panel)return;
                panel.replaceChildren();
                const header=document.createElement('div');header.className='year-picker-header';
                const back=document.createElement('button'),next=document.createElement('button'),title=document.createElement('strong');
                back.type=next.type='button';back.textContent='‹';next.textContent='›';back.setAttribute('aria-label','Década anterior');next.setAttribute('aria-label','Década siguiente');title.textContent=`${decade}–${decade+11}`;
                back.addEventListener('click',()=>{decade=Math.max(1,decade-12);paint();});next.disabled=decade+12>new Date().getFullYear();next.addEventListener('click',()=>{decade+=12;paint();});header.append(back,title,next);panel.append(header);
                const grid=document.createElement('div');grid.className='year-picker-grid';
                for(let n=decade;n<decade+12;n++){
                    const button=document.createElement('button');button.type='button';button.textContent=String(n);button.disabled=n>new Date().getFullYear();button.setAttribute('aria-label','Seleccionar '+n);
                    button.classList.toggle('selected',String(n)===fp.input.value);
                    button.addEventListener('click',()=>{fp.setDate(String(n).padStart(4,'0'),true,'Y');fp.input.focus();fp.close();});grid.append(button);
                }
                panel.append(grid);
            }
            return {onReady(){
                fp.calendarContainer.classList.add('family-year-picker');
                panel=document.createElement('div');panel.className='year-picker-panel';fp.calendarContainer.append(panel);
                decade=Math.max(1,(Number(fp.input.value)||new Date().getFullYear())-6);paint();
            },onOpen:paint,onValueUpdate:paint};
        };
    }
    function init(form) {
        if(!form?.querySelectorAll)return;
        const deceased=form.querySelector('[name="deceased"]'),deathField=form.querySelector('[data-family-date="death"]');
        function setup(root){
            const input=root.querySelector('input'),precision=root.querySelector('select');
            function mount(){
                const previous=input.value,year=precision.value==='year';
                input._flatpickr?.destroy();
                // Switching precision never turns a year into a fictitious complete date.
                input.value=year?previous.slice(0,4):previous.length===4?'':previous;
                input.placeholder=year?'AAAA':'AAAA-MM-DD';input.maxLength=year?4:10;input.inputMode=year?'numeric':'text';
                input.pattern=year?'[0-9]{4}':'[0-9]{4}-[0-9]{2}-[0-9]{2}';
                if(!global.flatpickr)return;
                global.flatpickr(input,{locale:preferences().locale==='en-US'?'default':'es',dateFormat:year?'Y':'Y-m-d',allowInput:true,disableMobile:true,static:true,
                    maxDate:today(),defaultDate:input.value||undefined,
                    parseDate(value){const b=bounds(String(value));return b?new Date(b.start+'T12:00:00'):undefined;},
                    plugins:year?[yearPicker()]:[]});
            }
            precision.addEventListener('change',mount);mount();
        }
        form.querySelectorAll('[data-family-date]').forEach(setup);
        if(deceased&&deathField){
            const update=()=>{
                // Keep the optional date visible; the status controls whether it is enabled.
                deathField.hidden=false;
                deathField.querySelectorAll('input,select').forEach(input=>{input.disabled=!deceased.checked;});
                if(!deceased.checked){const input=deathField.querySelector('input');input._flatpickr?.clear();input.value='';input._flatpickr?.close();}
            };
            deceased.addEventListener('change',update);update();
        }
        // Calendar elements stay inside the dialog top layer and are destroyed on close.
        const dialog=form.closest('dialog');dialog?.addEventListener('close',()=>{
            form.querySelectorAll('[data-family-date] input').forEach(input=>{input._flatpickr?.destroy();delete input._flatpickr;});
        },{once:true});
    }
    global.JauDates={isDeceased,today,bounds,format,validate,definitelyNotOlder,field,init};
})(globalThis);
