(() => {
    'use strict';
    const $ = (selector, root = document) => root.querySelector(selector);
    const all = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const {families, revision} = JSON.parse($('#editor-data').textContent);
    const dialog = $('#catalog-editor');
    const form = $('#edit-form');
    const input = name => form.elements.namedItem(name);
    const value = name => input(name).value.trim();
    const submit = $('button[type="submit"]', form);
    const error = $('.error', form);
    const groups = all('[data-group]', form);
    const modeBox = $('#mode-rates');
    const preview = $('#preview');
    let context;

    function enable(box, visible) {
        box.hidden = !visible;
        box.disabled = !visible;
    }

    function updateRows(box) {
        const rows = all('.entry', box);
        const modes = box === modeBox;
        if (!modes) $('summary span', box).textContent = rows.length;
        for (const row of rows) $('[data-remove]', row).disabled = modes && rows.length <= 2;
        $(modes ? '[data-add-mode]' : '[data-add-service]', box).disabled = rows.length >= (modes ? 12 : 40);
    }

    function addRow(box, item = {}, id = '') {
        const row = $('#edit-row').content.firstElementChild.cloneNode(true);
        if (id) row.dataset.id = id;
        const modes = box === modeBox;
        if (modes) {
            $('textarea', row).closest('label').remove();
            $('[data-field="name"]', row).maxLength = 80;
            $('[data-field="price"]', row).maxLength = 70;
            $('[data-field="price"]', row).placeholder = '$990';
        }
        $('[data-field="price"]', row).required = modes || box.dataset.group === 'maintenance';
        for (const field of all('[data-field]', row)) field.value = item[field.dataset.field] ?? '';
        $('[data-remove]', row).addEventListener('click', () => {
            row.remove();
            updateRows(box);
            renderPreview();
            $('button[data-add-mode],button[data-add-service]', box).focus();
        });
        $('.rows', box).append(row);
        updateRows(box);
        return row;
    }

    function rows(box) {
        return all('.entry', box).map(row => {
            const result = row.dataset.id ? {id: row.dataset.id} : {};
            for (const field of all('[data-field]', row)) result[field.dataset.field] = field.value.trim();
            return result;
        });
    }

    function pricing() {
        enable($('#single-rate'), value('pricing') === 'price');
        enable(modeBox, value('pricing') === 'modes');
        while (!modeBox.hidden && all('.entry', modeBox).length < 2) addRow(modeBox);
    }

    function renderPreview() {
        if (context.deleting) return;
        const catalog = context.type === 'family';
        const theme = catalog ? value('theme') : context.family.theme || context.id;
        preview.className = theme;
        $('#preview-art').setAttribute('href', '#' + ((!catalog && value('icon')) || 'icon-' + theme));
        $('strong', preview).textContent = value(catalog ? 'label' : 'name') || (catalog ? 'Nuevo catálogo' : 'Nuevo paquete');
        $('p', preview).textContent = value(catalog ? 'goal' : 'result');
        let price = '';
        if (!catalog) {
            price = value('pricing') === 'quote' ? 'Bajo cotización' : value('pricing') === 'modes'
                ? rows(modeBox).map(row => [row.name, row.price].filter(Boolean).join(' ')).filter(Boolean).join(' / ')
                : value('price');
        }
        const label = !catalog && context.id === 'sistemas' && value('pricing') === 'price' ? value('priceLabel') : '';
        $('b', preview).textContent = catalog ? '' : [label, price, value('term')].filter(Boolean).join(' · ');
    }

    function fillFamily(item, id) {
        for (const name of ['label', 'heading', 'intro', 'goal', 'purpose', 'setupLabel']) input(name).value = item[name] ?? '';
        input('theme').value = item.theme || id || 'sitios';
        for (const box of groups) {
            const key = box.dataset.group;
            box.open = false;
            input('note-' + key).value = item.notes?.[key] ?? '';
            $('.rows', box).replaceChildren();
            for (const [code, service] of Object.entries(item.services?.[key] ?? {})) addRow(box, service, code);
            updateRows(box);
        }
    }

    function fillPackage(item, family) {
        input('visible').checked = item.visible ?? true;
        for (const name of ['name', 'result', 'price', 'priceLabel', 'term', 'icon']) input(name).value = item[name] ?? '';
        for (const name of ['limits', 'scope', 'exclusions']) input(name).value = (item[name] ?? []).join('\n');
        input('pricing').value = item.modes ? 'modes' : item.price === 'Bajo cotización' ? 'quote' : 'price';
        $('.rows', modeBox).replaceChildren();
        for (const [name, price] of Object.entries(item.modes ?? {})) addRow(modeBox, {name, price});
        pricing();
        input('setup').replaceChildren(new Option('Sin servicio asociado', ''));
        for (const [code, service] of Object.entries(family.services.setup ?? {})) {
            input('setup').add(new Option(service.name, code));
        }
        input('setup').value = item.setup ?? '';
        const plans = $('#plans div');
        plans.replaceChildren();
        for (const [code, service] of Object.entries(family.services.maintenance ?? {})) {
            const label = document.createElement('label');
            label.className = 'check';
            const check = document.createElement('input');
            check.type = 'checkbox';
            check.value = code;
            check.checked = item.maintenance?.includes(code) ?? false;
            label.append(check, service.name + ' · ' + service.price);
            plans.append(label);
        }
        $('#plans').hidden = !plans.childElementCount;
    }

    function openEditor(button) {
        const id = button.closest('.family')?.id;
        const key = button.closest('.package')?.dataset.package;
        const family = families[id];
        const type = button.matches('[data-new-family],[data-edit-family],[data-delete-family]') ? 'family' : 'package';
        const item = type === 'family' ? family : family.packages[key];
        const deleting = button.matches('[data-delete-family],[data-delete-package]');
        const object = type === 'family' ? 'catálogo' : 'paquete';
        context = {type, id, key, family, deleting, method: deleting ? 'DELETE' : item ? 'PUT' : 'POST'};
        form.reset();
        error.hidden = true;
        preview.hidden = deleting;
        enable($('#fields-delete'), deleting);
        enable($('#fields-family'), !deleting && type === 'family');
        enable($('#fields-package'), !deleting && type === 'package');
        $('#edit-context').textContent = type === 'package' ? family.label : 'Portada pública';
        $('#edit-title').textContent = (deleting ? 'Eliminar ' : item ? 'Editar ' : 'Nuevo ') + object;
        submit.textContent = deleting ? 'Eliminar ' + object : 'Guardar cambios';
        submit.classList.toggle('destructive', deleting);
        if (deleting) {
            const count = type === 'family' ? Object.keys(family.packages).length : 0;
            $('#delete-message').textContent = 'Se eliminará «' + (item.label || item.name) + '»'
                + (type === 'family' ? ' con todos sus servicios y paquetes (' + count + ')' : '')
                + '. Esta acción no se puede deshacer.';
        } else if (type === 'family') fillFamily(item || {}, id);
        else fillPackage(item || {}, family);
        renderPreview();
        dialog.showModal();
        $('.editor-body').scrollTop = 0;
        input(deleting ? 'confirm' : type === 'family' ? 'label' : 'name').focus();
    }
    function payload() {
        const data = {revision};
        if (context.deleting) return {...data, confirm: input('confirm').checked};
        if (context.type === 'family') {
            for (const name of ['label', 'heading', 'theme', 'intro', 'goal', 'purpose', 'setupLabel']) data[name] = value(name);
            data.services = {};
            data.notes = {};
            for (const box of groups) {
                data.services[box.dataset.group] = rows(box);
                data.notes[box.dataset.group] = value('note-' + box.dataset.group);
            }
        } else {
            data.visible = input('visible').checked;
            for (const name of ['name', 'icon', 'result', 'term', 'setup']) data[name] = value(name);
            for (const name of ['limits', 'scope', 'exclusions']) {
                data[name] = value(name).split('\n').map(line => line.trim()).filter(Boolean);
            }
            data.maintenance = all('#plans input:checked').map(check => check.value);
            if (value('pricing') === 'modes') data.modes = rows(modeBox);
            else if (value('pricing') === 'quote') data.price = 'Bajo cotización';
            else {
                data.price = value('price');
                data.priceLabel = value('priceLabel');
            }
        }
        return data;
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-new-family],[data-edit-family],[data-delete-family],[data-new-package],[data-edit-package],[data-delete-package]');
        if (button) openEditor(button);
    });
    for (const button of all('[data-cancel]')) button.onclick = () => dialog.close();
    for (const box of [...groups, modeBox]) {
        $('[data-add-service],[data-add-mode]', box).onclick = () => $('input', addRow(box)).focus();
    }
    form.addEventListener('input', event => {
        if (event.target === input('pricing')) pricing();
        renderPreview();
    });
    form.addEventListener('invalid', event => {
        const box = event.target.closest('details');
        if (box) box.open = true;
    }, true);
    dialog.addEventListener('cancel', event => {
        if (submit.disabled) event.preventDefault();
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        const {id, key, type, method} = context;
        let url = dialog.dataset.url;
        if (id) url += '/' + encodeURIComponent(id);
        if (type === 'package') url += '/paquetes' + (key ? '/' + encodeURIComponent(key) : '');
        error.hidden = true;
        for (const button of all('[data-cancel],button[type="submit"]', form)) button.disabled = true;
        try {
            const response = await fetch(url, {
                method,
                headers: {'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':$('meta[name="csrf-token"]').content},
                body: JSON.stringify(payload()),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || !Number.isInteger(result.revision)) {
                if ([401,403,419].includes(response.status)) throw Error('Revisa tu sesión y tus permisos antes de continuar.');
                if (response.status === 409) throw Error(result.message);
                if (response.status === 422) {
                    const errors = result.errors || {};
                    if (errors.services) throw Error(errors.services[0]);
                    if (Object.keys(errors).some(key => /^modes\.\d+\.name$/.test(key))) {
                        throw Error('Escribe un nombre diferente para cada modalidad.');
                    }
                    if (Object.keys(errors).some(key => key.startsWith('services.'))) {
                        throw Error('Revisa los servicios. Cada uno requiere nombre y descripción, y los planes de mantenimiento también requieren precio.');
                    }
                    throw Error('Revisa los campos obligatorios y la longitud de cada punto antes de guardar.');
                }
                throw Error('No se pudo guardar. Inténtalo de nuevo.');
            }
            sessionStorage.setItem('catalog-update', method === 'DELETE' ? 'Se eliminó correctamente.' : 'Cambios guardados.');
            history.replaceState(null, '', '#' + (result.family || 'paquetes'));
            location.reload();
        } catch (reason) {
            error.textContent = reason.message;
            error.hidden = false;
            for (const button of all('[data-cancel],button[type="submit"]', form)) button.disabled = false;
        }
    });
    const message = sessionStorage.getItem('catalog-update');
    if (message) {
        sessionStorage.removeItem('catalog-update');
        const status = $('#catalog-status');
        status.textContent = message;
        status.hidden = false;
        setTimeout(() => {status.hidden = true;}, 4000);
    }
})();
