(() => {
    'use strict';
    const $ = selector => document.querySelector(selector);
    const config = $('#admin').dataset, dialog = $('#dialog'), form = $('#edit-form');
    const field = name => form.elements.namedItem(name);
    const source = field('html'), result = $('#result');
    const blockKeys = ['title', 'subtitle', 'meta', 'html', 'url', 'label', 'alt'];
    let doc = JSON.parse(config.document), revision = Number(config.revision);
    let published = config.published === '1', pending = config.pending === '1';
    let mode, sectionIndex, itemIndex, photo, blob, busy = false, timer;

    function message(text, error = false) {
        if (error && dialog.open) {
            $('#error').textContent = text;
            $('#error').hidden = false;
            $('#error').scrollIntoView({block: 'nearest'});
            return;
        }
        clearTimeout(timer);
        const notice = $('#notice');
        notice.textContent = text;
        notice.hidden = false;
        notice.classList.toggle('feedback', error);
        timer = setTimeout(() => notice.hidden = true, error ? 9000 : 3500);
    }

    async function request(action, data) {
        const response = await fetch(config[action], {
            method: 'POST', headers: {'X-CSRF-TOKEN': $('meta[name=csrf-token]').content, Accept: 'application/json'}, body: data
        });
        const value = await response.json().catch(() => ({}));
        if (!response.ok || !Object.hasOwn(value, 'html')) {
            if ([401, 419].includes(response.status)) throw new Error('La sesión terminó. Copia tus cambios y vuelve a iniciar sesión.');
            throw new Error(Object.values(value.errors || {}).flat()[0] || value.message || 'No se pudo completar la operación. Vuelve a intentarlo.');
        }
        return value;
    }

    function status() {
        $('#status').textContent = pending ? 'Cambios sin publicar' : published ? 'Publicado' : 'Borrador privado';
        $('#share').textContent = pending ? 'Publicar cambios ↗' : published ? 'Compartir ↗' : 'Publicar ↗';
    }

    async function commit(action, next) {
        if (busy) return;
        const data = new FormData();
        data.set('revision', revision);
        if (action === 'save') {
            data.set('document', JSON.stringify(next));
            if (dialog.open && photo === 'upload') data.set('image', field('photo').files[0]);
        } else if (action === 'publish' && field('password').value) {
            data.set('password', field('password').value);
        }
        busy = true;
        $('#error').hidden = true;
        $('#submit').disabled = true;
        $('#status').textContent = 'Guardando…';
        try {
            const updated = await request(action, data);
            doc = updated.document;
            revision = updated.revision;
            pending = updated.pending;
            published = updated.published;
            $('#portfolio').innerHTML = updated.html;
            if (dialog.open) dialog.close();
            if (action === 'publish') {
                openShare();
                $('#publish-help').textContent = 'Portafolio publicado. Ya puedes compartir el enlace y la contraseña.';
            } else {
                message(action === 'save' ? 'Borrador guardado' : 'Publicación retirada. Tu borrador se conserva.');
            }
        } catch (error) {
            message(error.message, true);
        } finally {
            status();
            $('#submit').disabled = false;
            busy = false;
        }
    }

    function openDialog(type, title, submit, remove = '') {
        mode = type;
        form.reset();
        photo = '';
        $('#dialog-title').textContent = title;
        $('#error').hidden = true;
        $('#confirm-message').hidden = type !== 'delete' && type !== 'unpublish';
        field('password').type = 'password';
        for (const group of form.querySelectorAll('fieldset')) {
            group.disabled = group.hidden = group.id !== type + '-fields';
        }
        const del = $('[data-action=delete]');
        del.hidden = !remove;
        del.textContent = remove;
        $('#submit').textContent = submit;
        $('#submit').classList.toggle('destructive', !$('#confirm-message').hidden);
        $('#notice').hidden = true;
        if (!dialog.open) dialog.showModal();
        $('.form-content').scrollTop = 0;
    }

    function openSection(button) {
        const section = doc.sections[sectionIndex];
        openDialog('section', section ? 'Editar sección' : 'Nueva sección', 'Guardar sección', section ? 'Eliminar' : '');
        field('heading').value = section?.title || '';
        field('zone').value = section?.zone || button.closest('[data-zone]')?.dataset.zone || 'main';
        field('style').value = section?.style || 'list';
        field('heading').focus();
    }

    function showPhoto(file) {
        if (blob) URL.revokeObjectURL(blob);
        blob = file ? URL.createObjectURL(file) : null;
        $('#image-settings').hidden = !photo;
        const img = $('#thumbnail');
        if (blob) img.src = blob;
        else if (photo) img.src = location.pathname.replace(/\/$/, '') + '/imagen/' + encodeURIComponent(photo);
        else img.removeAttribute('src');
    }

    function openBlock() {
        const profile = sectionIndex === null, existing = itemIndex !== null;
        const block = profile ? doc.profile : doc.sections[sectionIndex].items[itemIndex] || {};
        openDialog('block', profile ? 'Editar perfil' : existing ? 'Editar elemento' : 'Nuevo elemento',
            'Guardar borrador', existing ? 'Eliminar' : '');
        $('#destination').hidden = profile;
        field('destination').replaceChildren(...doc.sections.map((section, i) => new Option(section.title, i)));
        field('destination').value = sectionIndex;
        $('#title-label').textContent = profile ? 'Nombre' : 'Título o puesto';
        $('#subtitle-label').textContent = profile ? 'Profesión o especialidad' : 'Empresa o subtítulo';
        $('#meta-label').textContent = profile ? 'Ubicación o encabezado' : 'Periodo o detalle';
        field('meta').placeholder = profile ? 'Ciudad de México' : '2022 – Actualidad';
        for (const key of blockKeys) field(key).value = block[key] || '';
        photo = block.image || '';
        showPhoto();
        showSource();
        field('title').focus();
    }

    function openShare() {
        if (!published && !doc.profile.title) {
            sectionIndex = itemIndex = null;
            openBlock();
            return message('Guarda tu nombre en el perfil antes de publicar.', true);
        }
        openDialog('share', published ? 'Compartir portafolio' : 'Publicar portafolio',
            published ? 'Actualizar publicación' : 'Publicar', published ? 'Retirar publicación' : '');
        $('#public-link').hidden = !published;
        field('address').value = config.public;
        $('#password-label').textContent = published ? 'Nueva contraseña (opcional)' : 'Contraseña de acceso';
        field('password').required = !published;
        $('#publish-help').textContent = !published
            ? 'Cualquier persona con el enlace y la contraseña podrá consultar la versión publicada.'
            : pending ? 'Hay cambios en el borrador. Al actualizar se publicarán juntos. Deja la contraseña vacía para conservar la actual.'
                : 'La versión publicada está al día. Puedes cambiar la contraseña de acceso.';
        if (!published) field('password').focus();
    }

    function confirmRemoval() {
        const unpublish = mode === 'share';
        openDialog(unpublish ? 'unpublish' : 'delete', unpublish ? '¿Retirar publicación?' : '¿Eliminar del borrador?',
            unpublish ? 'Retirar publicación' : 'Eliminar');
        $('#confirm-message').textContent = unpublish
            ? 'Se cerrará el acceso público. El borrador se conservará y podrás volver a publicarlo con una contraseña nueva.'
            : itemIndex === null ? 'Se eliminará la sección con todos sus elementos.' : 'Se eliminará este elemento de la sección.';
        $('.dialog-foot [data-action=close]').focus();
    }

    function saveDocument() {
        const next = structuredClone(doc);
        const sections = next.sections;
        const section = sections[sectionIndex];
        if (mode === 'delete') {
            if (itemIndex === null) sections.splice(sectionIndex, 1);
            else section.items.splice(itemIndex, 1);
        } else if (mode === 'section') {
            const value = {title: field('heading').value, zone: field('zone').value, style: field('style').value, items: section?.items || []};
            if (section) sections[sectionIndex] = value;
            else sections.push(value);
        } else {
            const block = {image: photo};
            for (const key of blockKeys) block[key] = field(key).value;
            if (sectionIndex === null) next.profile = block;
            else {
                const target = Number(field('destination').value);
                if (target === sectionIndex && itemIndex !== null) section.items[itemIndex] = block;
                else {
                    if (itemIndex !== null) section.items.splice(itemIndex, 1);
                    sections[target].items.push(block);
                }
            }
        }
        commit('save', next);
    }

    function move(direction) {
        const next = structuredClone(doc);
        const isSection = itemIndex === null;
        const list = isSection ? next.sections : next.sections[sectionIndex].items;
        const from = isSection ? sectionIndex : itemIndex;
        let to = from + direction;
        if (isSection) while (list[to] && list[to].zone !== list[from].zone) to += direction;
        if (!list[to]) return;
        [list[from], list[to]] = [list[to], list[from]];
        commit('save', next);
    }

    function showSource() {
        result.hidden = true;
        source.hidden = $('.format').hidden = false;
        $('[data-action=render]').textContent = 'Ver resultado';
    }

    async function renderHtml() {
        if (!result.hidden) return showSource();
        const data = new FormData();
        data.set('html', source.value);
        try {
            const {html} = await request('preview', data);
            if (!dialog.open || mode !== 'block' || source.value !== data.get('html')) return;
            result.innerHTML = html || '<em>Sin contenido</em>';
            source.hidden = $('.format').hidden = true;
            result.hidden = false;
            $('[data-action=render]').textContent = 'Editar HTML';
        } catch (error) {
            message(error.message, true);
        }
    }

    function format(tag) {
        const a = source.selectionStart, b = source.selectionEnd;
        const value = source.value.slice(a, b) || 'Texto';
        let html, select = value;
        if (tag === 'ul' || tag === 'ol') {
            const rows = a === b ? ['Elemento', 'Elemento'] : value.split(/\r?\n/).filter(line => line.trim());
            html = '<' + tag + '>\n' + rows.map(row => '  <li>' + row + '</li>').join('\n') + '\n</' + tag + '>';
            select = rows[0] || '';
        } else if (tag === 'br' || tag === 'hr') {
            html = '<' + tag + '>\n';
            select = '';
        } else if (tag === 'a') {
            select = 'https://';
            html = '<a href="https://">' + value + '</a>';
        } else {
            html = '<' + tag + '>' + value + '</' + tag + '>';
        }
        source.setRangeText(html, a, b, 'end');
        source.focus();
        if (select) {
            const start = a + html.indexOf(select);
            source.setSelectionRange(start, start + select.length);
        }
    }

    async function copyLink(button) {
        try {
            await navigator.clipboard.writeText(config.public);
            button.textContent = 'Enlace copiado';
            setTimeout(() => button.textContent = 'Copiar enlace', 2500);
        } catch {
            field('address').select();
            message('Enlace seleccionado. Usa la opción de copiar de tu dispositivo.', true);
        }
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button || busy) return;
        if (button.dataset.tag) return format(button.dataset.tag);
        if (button.closest('#portfolio') || button.dataset.action === 'add-section') {
            const section = button.closest('[data-section]'), entry = button.closest('[data-item]');
            sectionIndex = section ? Number(section.dataset.section) : null;
            itemIndex = entry ? Number(entry.dataset.item) : null;
        }
        switch (button.dataset.action) {
            case 'profile': case 'item': case 'add-item': return openBlock();
            case 'section': case 'add-section': return openSection(button);
            case 'up': return move(-1);
            case 'down': return move(1);
            case 'share': return openShare();
            case 'delete': return confirmRemoval();
            case 'render': return renderHtml();
            case 'copy': return copyLink(button);
            case 'close': return dialog.close();
            case 'remove-photo':
                field('photo').value = field('alt').value = photo = '';
                return showPhoto();
            case 'toggle-preview': {
                const on = document.body.classList.toggle('previewing');
                button.setAttribute('aria-pressed', String(on));
                button.textContent = on ? 'Volver a editar' : 'Vista previa';
                $('.preview-note').hidden = !on;
                break;
            }
        }
    });
    field('photo').addEventListener('change', () => {
        const file = field('photo').files[0];
        if (!file) return;
        photo = 'upload';
        showPhoto(file);
    });
    $('#reveal').addEventListener('change', e => field('password').type = e.target.checked ? 'text' : 'password');
    dialog.addEventListener('cancel', e => { if (busy) e.preventDefault(); });
    dialog.addEventListener('close', () => {
        if (blob) URL.revokeObjectURL(blob);
        blob = null;
        field('password').value = '';
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (mode === 'share') return commit('publish');
        if (mode === 'unpublish') return commit('unpublish');
        saveDocument();
    });
})();
