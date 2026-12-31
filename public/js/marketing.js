(() => {
    'use strict';
    const $ = (selector, root = document) => root.querySelector(selector);
    const all = (selector, root = document) => [...root.querySelectorAll(selector)];
    const side = $('#brand-sidebar');
    if (side) {
        const mobile = matchMedia('(max-width: 900px)');
        function arrangeMenu() {
            if (mobile.matches) side.popover = 'auto';
            else side.removeAttribute('popover');
        }
        arrangeMenu();
        mobile.addEventListener('change', arrangeMenu);
        function revealSection() {
            if (!['#menu-campanas','#menu-parrillas'].includes(location.hash)) return;
            const section = $(location.hash, side);
            if (!section) return;
            if (mobile.matches && !side.matches(':popover-open')) side.showPopover();
            section.open = true;
            side.scrollTop = section.offsetTop + 120 > side.clientHeight ? section.offsetTop - 12 : 0;
        }
        revealSection();
        window.addEventListener('hashchange', revealSection);
        side.addEventListener('click', event => {
            if (event.target.closest('a') && side.matches(':popover-open')) side.hidePopover();
        });
        const toolbar = $('.brand-toolbar');
        const active = $('a[aria-current=page]', toolbar);
        if (active) active.parentElement.scrollLeft = active.offsetLeft - 12;
        new ResizeObserver(() => {
            $('main').style.setProperty('--bar-height', (toolbar.offsetHeight+4)+'px');
        }).observe(toolbar);
    }
    const textKey = text => text.normalize('NFD').replace(/\p{Mn}/gu, '').toLowerCase();
    const dialog = $('#creation');
    if ($('#search')) {
        const cards = all('.brand-card');
        function filter() {
            let count = 0;
            const project = $('#project-filter')?.value;
            const status = $('#status-filter').value;
            const name = textKey($('#search').value.trim());
            for (const card of cards) {
                card.hidden = !!((project && project !== card.dataset.project) ||
                    (status && status !== card.dataset.status) || !textKey(card.dataset.name).includes(name));
                if (!card.hidden) count++;
            }
            $('#empty').hidden = count > 0;
            $('#result-count').textContent = count === 1 ? '1 marca' : count + ' marcas';
        }
        $('.brand-filter').addEventListener('input', filter);
        filter();
    }
    if (dialog) {
        const project = $('[name=project_id]', dialog);
        const copy = $('[name=copy_business]', dialog);
        const name = $('[name=name]', dialog);
        $('#new-brand').onclick = () => {
            if ($('#project-filter')?.value && [...project.options].some(o => o.value === $('#project-filter').value)) {
                project.value = $('#project-filter').value;
            }
            if (copy.checked) name.value = project.selectedOptions[0].textContent;
            dialog.showModal();
        };
        $('#close-dialog').onclick = () => dialog.close();
        copy.onchange = () => { name.value = copy.checked ? project.selectedOptions[0].textContent : ''; };
        project.onchange = () => { if (copy.checked) copy.onchange(); };
    }
    if ($('#print')) $('#print').onclick = () => window.print();

    const tabs = all('[data-tab]');
    const dirty = new Set();
    function showTab() {
        for (const link of all('[data-sheet-tab]')) {
            link.setAttribute('aria-current', link.hash === location.hash ? 'location' : 'false');
        }
        if (!tabs.length) return;
        const current = tabs.find(tab => tab.hash === location.hash) || tabs[0];
        for (const tab of tabs) {
            tab.setAttribute('aria-current', tab === current ? 'page' : 'false');
            document.getElementById(tab.dataset.tab).hidden = tab !== current;
        }
    }
    tabs.forEach(tab => tab.onclick = event => {
        event.preventDefault();
        history.replaceState(null, '', tab.hash);
        showTab();
        document.getElementById(tab.dataset.tab).scrollIntoView({block:'start'});
    });
    showTab();
    window.addEventListener('hashchange', showTab);

    function previewFont() {
        const sample = $('.type-sample');
        if (!sample) return;
        const fonts = $('[data-list=fonts] template');
        const family = fonts ? $('[data-list=fonts] [data-key=family]')?.value.trim() : $('strong', sample).textContent;
        sample.hidden = !family;
        $('strong', sample).textContent = family || '';
        const name = family === 'DM Sans' ? 'DM' : family;
        $('span', sample).style.fontFamily = name ? '"' + CSS.escape(name) + '",sans-serif' : '';
    }
    previewFont();

    function preview() {
        previewFont();
        const name = $('#general [data-key=name]');
        if (name) $('.sample .identity-name').textContent = name.value || 'Nombre comercial';
        const slogan = $('#general [data-key=slogan]');
        if (slogan) $('#sample-slogan').textContent = slogan.value;
        const palette = $('[data-list=colors]');
        if (!palette) return;
        const swatches = $('.sample .swatches');
        swatches.replaceChildren();
        const rows = all('[data-row]', palette);
        for (const row of rows) {
            const hex = $('[data-key=hex]', row).value;
            if (!/^#[a-f0-9]{6}$/i.test(hex)) continue;
            const chip = document.createElement('i');
            chip.style.backgroundColor = hex;
            chip.title = hex;
            swatches.append(chip);
        }
        const primary = rows.find(row => $('[data-key=group]', row).value === 'primary') || rows[0];
        const color = primary && $('[data-key=hex]', primary).value;
        $('.sample .identity-sample').style.setProperty('--accent', color || '#214FEB');
        if (!swatches.childElementCount) swatches.textContent = 'Sin paleta definida';
    }
    function changed(form) {
        dirty.add(form);
        if (form.dataset.profile) preview();
    }
    document.addEventListener('input', event => {
        const field = event.target;
        const form = field.closest('[data-save]');
        if (!form) return;
        const hex = field.closest('.hex-field');
        if (hex) {
            if (field.type === 'color') $('[data-key=hex]', hex).value = field.value.toUpperCase();
            else if (/^#[a-f0-9]{6}$/i.test(field.value)) $('input[type=color]', hex).value = field.value;
        }
        changed(form);
    });
    document.addEventListener('click', event => {
        const list = event.target.closest('[data-list]');
        if (!list) return;
        const form = list.closest('form');
        if (event.target.matches('[data-add]')) {
            list.append($('template', list).content.cloneNode(true));
            list.lastElementChild.querySelector('input,select,textarea')?.focus();
        } else if (event.target.matches('[data-remove]')) {
            event.target.closest('[data-row]').remove();
        } else return;
        changed(form);
    });
    function profile(form) {
        const fields = root => root ? Object.fromEntries(all('[data-key]', root).map(el => [el.dataset.key, el.value])) : {};
        const data = fields($('[data-fields]', form));
        for (const list of all('[data-list]', form)) data[list.dataset.list] = all('[data-row]', list).map(fields);
        return {data, section:form.dataset.profile, revision:document.body.dataset.revision};
    }
    window.addEventListener('beforeunload', e => {
        if (dirty.size) { e.preventDefault(); e.returnValue = true; }
    });
    let saving = false;
    for (const form of all('[data-save]')) {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (saving) return;
            if (form.dataset.confirm && !confirm(form.dataset.confirm)) return;
            if ([...dirty].some(other => other !== form) &&
                !confirm('Se descartarán los cambios sin guardar de otros formularios. ¿Continuar?')) return;
            saving = true;
            const error = $('.form-error', form) || document.createElement('p');
            error.className = 'form-error';
            error.setAttribute('role', 'alert');
            error.hidden = true;
            form.append(error);
            const headers = {'X-CSRF-TOKEN': $('meta[name=csrf-token]').content, Accept:'application/json'};
            let body = new FormData(form);
            if (form.dataset.profile) {
                headers['Content-Type'] = 'application/json';
                body = JSON.stringify(profile(form));
            } else if (document.body.dataset.revision) body.set('revision', document.body.dataset.revision);
            const button = event.submitter;
            if (button) button.disabled = true;
            try {
                const response = await fetch(form.action, {method:form.dataset.profile ? 'PUT' : 'POST', headers, body});
                const json = await response.json().catch(() => null);
                if (!response.ok || !json) {
                    throw new Error(response.status === 403 ? 'No tienes permiso para realizar esta acción.' :
                        response.status === 413 ? 'El archivo supera el límite del servidor.' :
                        response.status >= 500 ? 'No se pudo guardar. Intenta de nuevo.' :
                        Object.values(json?.errors || {})[0]?.[0] || json?.message || 'Recarga la página para continuar.');
                }
                dirty.clear();
                if (json.token && $('#integration-secret')) {
                    const dialog = $('#integration-secret');
                    const value = $('textarea', dialog);
                    const clear = () => { value.value = ''; };
                    value.value = 'Bearer ' + json.token;
                    json.token = null;
                    window.addEventListener('pagehide', clear, {once:true});
                    $('button', dialog).onclick = () => dialog.close();
                    dialog.oncancel = event => {
                        if (!window.confirm('La credencial solo se muestra una vez. ¿Ya la guardaste y quieres cerrar?')) {
                            event.preventDefault();
                        }
                    };
                    dialog.onclose = () => { clear(); location.replace(json.url); };
                    dialog.showModal();
                    value.select();
                    return;
                }
                if (json.restored) {
                    const warnings = Object.entries(json.warnings || {}).map(([id, reason]) => id + ' · ' + reason);
                    if (warnings.length) window.alert('Referencias que no pudieron restaurarse\n' + warnings.join('\n'));
                    sessionStorage.setItem('marketing-saved', '1');
                    const current = new URL(location.href);
                    current.searchParams.delete('version');
                    current.searchParams.delete('compare');
                    location.assign(current);
                    return;
                }
                if (json.url) location.assign(json.url);
                else {
                    sessionStorage.setItem('marketing-saved', '1');
                    location.reload();
                }
            } catch (e) {
                error.textContent = e.message;
                error.hidden = false;
                error.scrollIntoView({block:'nearest'});
                saving = false;
                if (button) button.disabled = false;
            }
        });
    }
    if (sessionStorage.getItem('marketing-saved')) {
        sessionStorage.removeItem('marketing-saved');
        const tip = document.createElement('div');
        tip.id = 'notice';
        tip.setAttribute('role','status');
        tip.textContent = 'Cambios guardados';
        document.body.append(tip);
        setTimeout(() => tip.remove(), 2500);
    }
})();
