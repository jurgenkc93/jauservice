const preview = document.querySelector('#preview');
const frame = preview.querySelector('iframe');
const sizes = preview.querySelectorAll('[data-size]');
let objectUrl;

frame.addEventListener('load', () => {
    const doc = frame.contentDocument;
    if (!doc) return;
    bindExampleContact(doc);
    // Unsaved pages exist only in this private document, even for a new site.
    doc.querySelectorAll('a[data-page-path]').forEach(link => link.addEventListener('click', event => {
        event.preventDefault();
        const path = link.dataset.pagePath;
        doc.querySelectorAll('[data-info-page]').forEach(page => page.hidden = page.dataset.infoPage !== path);
        doc.querySelectorAll('nav [data-page-path]').forEach(item => {
            item.setAttribute('aria-current', item.dataset.pagePath === path ? 'page' : 'false');
        });
        frame.contentWindow.scrollTo(0, 0);
    }));
});

function resizePreview() {
    const width = Number(preview.querySelector('[aria-pressed=true]').dataset.size);
    const screen = frame.parentElement;
    const scale = Math.min(1, screen.clientWidth / width);
    if (!scale) return;
    frame.style.width = width + 'px';
    frame.style.height = Math.ceil(screen.clientHeight / scale) + 'px';
    frame.style.transform = 'scale(' + scale + ')';
}

function openPreview(url) {
    frame.src = url;
    preview.showModal();
    resizePreview();
}

new ResizeObserver(resizePreview).observe(frame.parentElement);
sizes.forEach(button => button.addEventListener('click', () => {
    sizes.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
    resizePreview();
}));
document.querySelector('#close-preview').addEventListener('click', () => preview.close());
preview.addEventListener('close', () => {
    frame.removeAttribute('src');
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    objectUrl = null;
});
document.querySelectorAll('[data-preview]').forEach(button => {
    button.addEventListener('click', () => openPreview(button.dataset.preview));
});
document.querySelectorAll('[data-delete]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!confirm('¿Enviar «' + form.dataset.delete + '» a la papelera? Su URL dejará de estar disponible.')) {
            event.preventDefault();
            return;
        }
        form.elements.confirm.value = '1';
    });
});

function initEditor(form) {
    const sections = document.querySelector('#sections');
    const template = document.querySelector('#section-template');
    const add = document.querySelector('#add-section');
    const feedback = document.querySelector('#feedback');
    const plan = form.elements.package;
    const status = form.elements.status;
    const wasVisible = status.value === 'visible';
    const original = plan.value;
    let previousPlan = plan.value;
    const conversion = document.querySelector('#conversion');
    const allowConversion = conversion.querySelector('input');
    const phone = document.querySelector('#phone input');
    const formFields = document.querySelector('#form-fields');
    const settings = () => plan.selectedOptions[0].dataset;
    const photoInput = item => item.querySelector('[data-key=photo]');
    const limit = () => Number(plan.selectedOptions[0].dataset.limit);
    const blockLimit = Number(sections.dataset.blockLimit);
    const blockTemplate = document.querySelector('#page-block-template');
    let untouched = !form.elements.revision;
    sections.addEventListener('input', () => untouched = false);

    function message(text) {
        feedback.textContent = text;
        feedback.hidden = !text;
    }

    function appendBlock(item, data = {}) {
        const block = blockTemplate.content.firstElementChild.cloneNode(true);
        block.querySelector('input').value = data.title ?? '';
        block.querySelector('textarea').value = data.content ?? '';
        item.querySelector('.blocks').append(block);
        return block;
    }

    function blockText(item) {
        return Array.from(item.querySelectorAll('.page-block'), block =>
            [block.querySelector('input').value, block.querySelector('textarea').value].filter(Boolean).join('\n')
        ).join('\n\n');
    }

    function updateBlocks(item, pageIndex) {
        const blocks = item.querySelector('.blocks');
        const body = item.querySelector('[data-key=content]');
        const info = plan.value === 'informativo';
        body.disabled = body.parentElement.hidden = info;
        if (!info) return;
        if (!blocks.childElementCount) appendBlock(item, {content: body.value});
        const count = blocks.childElementCount;
        item.querySelector('.block-count').textContent = count + ' de ' + blockLimit;
        item.querySelector('[data-block-action=add]').disabled = count >= blockLimit;
        Array.from(blocks.children).forEach((block, i) => {
            const prefix = 'sections[' + pageIndex + '][blocks][' + i + ']';
            block.querySelector('strong').textContent = 'Sección ' + (i + 1);
            block.querySelector('input').name = prefix + '[title]';
            block.querySelector('textarea').name = prefix + '[content]';
            block.querySelector('[data-block-action=up]').disabled = i === 0;
            block.querySelector('[data-block-action=down]').disabled = i === count - 1;
            block.querySelector('[data-block-action=remove]').disabled = count === 1;
        });
    }

    function updateSections() {
        message('');
        const count = sections.childElementCount;
        const unit = settings().unit;
        const singular = {páginas: 'página', fichas: 'ficha', secciones: 'sección'}[unit];
        const catalog = plan.value === 'catalogo';
        document.querySelector('#item-heading').textContent = unit[0].toUpperCase() + unit.slice(1);
        document.querySelector('#item-help').textContent = ({
            informativo: 'Cada página admite hasta ' + blockLimit + ' secciones y necesita una ruta única en minúsculas, sin barras. La primera página abre el sitio.',
            catalogo: 'Una foto por ficha, hasta 4 MB. Si dejas el precio vacío aparecerá «Consultar precio». Cada consulta es simulada.',
            landing: 'La primera sección abre la página. Marca una sección para el formulario. Cada línea de contenido puede ser un bloque.',
        })[plan.value] || 'La primera sección abre la página. Los enlaces se muestran en Contacto o en la última sección.';
        document.querySelector('#count').textContent = count + ' de ' + limit();
        add.textContent = '+ Añadir ' + singular;
        add.disabled = count >= limit();
        phone.disabled = phone.parentElement.hidden = plan.value === 'informativo';
        form.querySelectorAll('[data-for]').forEach(group => {
            group.hidden = group.dataset.for !== plan.value;
            group.querySelectorAll('input, select, textarea').forEach(input => input.disabled = group.hidden);
        });
        if (!sections.querySelector('[type=radio]:checked')) sections.lastElementChild.querySelector('[type=radio]').checked = true;
        Array.from(sections.children).forEach((item, index) => {
            item.querySelector('legend').textContent = singular[0].toUpperCase() + singular.slice(1) + ' ' + (index + 1);
            item.querySelector('.item-title').textContent = catalog ? 'Nombre' : plan.value === 'informativo' ? 'Título de la página' : 'Título';
            item.querySelector('.item-content').textContent = catalog ? 'Descripción breve' : 'Contenido';
            item.querySelector('textarea').maxLength = catalog ? 280 : 2500;
            item.querySelector('[type=radio]').value = index;
            item.querySelectorAll('[data-key]').forEach(input => {
                input.name = 'sections[' + index + '][' + input.dataset.key + ']';
            });
            if (catalog) photoInput(item).disabled = item.querySelector('.remove-photo input').checked;
            updateBlocks(item, index);
            item.querySelector('[data-action=up]').setAttribute('aria-label', 'Subir ' + singular);
            item.querySelector('[data-action=down]').setAttribute('aria-label', 'Bajar ' + singular);
            item.querySelector('[data-action=up]').disabled = index === 0;
            item.querySelector('[data-action=down]').disabled = index === count - 1;
            item.querySelector('[data-action=remove]').disabled = count === 1;
        });
    }

    function appendSection(section) {
        const item = template.content.firstElementChild.cloneNode(true);
        item.querySelectorAll('[data-key]').forEach(input => {
            if (input.type !== 'file') input.value = section[input.dataset.key] ?? '';
        });
        item.querySelector('[type=radio]').checked = sections.childElementCount === Number(sections.dataset.formIndex);
        section.blocks?.forEach(block => appendBlock(item, block));
        if (section.photo) {
            const image = item.querySelector('img');
            image.src = sections.dataset.photoUrl.replace('FILENAME', section.photo);
            const remove = item.querySelector('.remove-photo');
            image.hidden = remove.hidden = false;
            remove.addEventListener('change', () => photoInput(item).disabled = remove.querySelector('input').checked);
        }
        sections.append(item);
        return item;
    }

    JSON.parse(sections.dataset.initial).forEach(appendSection);
    updateSections();
    add.addEventListener('click', () => {
        if (sections.childElementCount >= limit()) return;
        untouched = false;
        const item = appendSection({title: '', content: ''});
        updateSections();
        item.querySelector('input').focus();
    });
    sections.addEventListener('click', event => {
        const blockAction = event.target.dataset.blockAction;
        if (blockAction) {
            const item = event.target.closest('fieldset');
            const blocks = item.querySelector('.blocks');
            let block = event.target.closest('.page-block');
            if (blockAction === 'add') {
                if (blocks.childElementCount >= blockLimit) return;
                block = appendBlock(item);
            }
            if (blockAction === 'up') block.previousElementSibling.before(block);
            if (blockAction === 'down') block.nextElementSibling.after(block);
            if (blockAction === 'remove') {
                if (blocks.childElementCount === 1 || !confirm('¿Quitar esta sección y su contenido?')) return;
                block.remove();
            }
            untouched = false;
            updateBlocks(item, Array.from(sections.children).indexOf(item));
            if (block.isConnected) block.querySelector('input').focus();
            return;
        }
        const action = event.target.dataset.action;
        if (!action) return;
        const item = event.target.closest('fieldset');
        if (action === 'up') item.previousElementSibling.before(item);
        if (action === 'down') item.nextElementSibling.after(item);
        if (action === 'remove') {
            if (!confirm('¿Quitar este elemento y su contenido?')) return;
            item.remove();
        }
        untouched = false;
        updateSections();
        if (item.isConnected) item.querySelector('input').focus();
    });
    plan.addEventListener('change', () => {
        const source = Array.from(plan.options).find(option => option.value === previousPlan);
        const incompatible = source.dataset.conversion;
        const items = Array.from(sections.children);
        const bodies = items.map(item => previousPlan === 'informativo' ? blockText(item) : item.querySelector('[data-key=content]').value);
        const maxLength = plan.value === 'catalogo' ? 280 : 2500;
        const hasData = previousPlan === 'landing' ||
            Array.from(sections.querySelectorAll('[data-key=path],[data-key=price],[data-key=photo],[data-key=upload]')).some(input => !input.disabled && input.value);
        let error;
        if (sections.childElementCount > limit()) {
            error = plan.selectedOptions[0].text + ' admite hasta ' + limit() + ' ' + settings().unit + '. Quita las sobrantes antes de cambiar de paquete.';
        } else if (plan.value === 'informativo' && phone.value.trim()) {
            error = 'Sitio informativo solo admite WhatsApp o correo. Quita el texto de Teléfono antes de cambiar.';
        } else if (bodies.some(text => text.length > maxLength)) {
            error = 'El paquete admite hasta ' + maxLength + ' caracteres por elemento. Acorta los textos antes de cambiar.';
        } else if (incompatible && (hasData || previousPlan === original) && !allowConversion.checked) {
            conversion.hidden = false;
            conversion.querySelector('span').textContent = 'Autorizo retirar ' + incompatible + ' al guardar en otro paquete. Conservar los títulos y textos.';
            error = 'El paquete destino no admite ' + incompatible + '. Revisa la autorización bajo Paquete antes de volver a elegir.';
        }
        if (error) {
            plan.value = previousPlan;
            message(error);
            return;
        }
        if (previousPlan === 'informativo') {
            items.forEach((item, i) => item.querySelector('[data-key=content]').value = bodies[i]);
        }
        if (plan.value === 'informativo') {
            items.forEach((item, i) => {
                if (blockText(item) !== bodies[i]) item.querySelector('.blocks').replaceChildren();
            });
        }
        if (previousPlan === original && allowConversion.checked) form.elements.convert_from.value = original;
        if (untouched) {
            const titles = {
                landing: ['Inicio', 'Servicios', 'Solicitar información'],
                informativo: ['Inicio', 'Servicios', 'Contacto'],
                catalogo: ['', '', ''],
            }[plan.value] || ['Presentación', 'Servicios', 'Contacto'];
            sections.querySelectorAll('[data-key=title]').forEach((input, i) => input.value = titles[i]);
        }
        conversion.hidden = true;
        allowConversion.checked = false;
        previousPlan = plan.value;
        updateSections();
    });
    formFields.addEventListener('change', event => {
        if (formFields.querySelectorAll(':checked').length > 4) {
            event.target.checked = false;
            message('El formulario admite hasta cuatro campos.');
        } else message('');
    });
    form.elements.cover.addEventListener('change', () => {
        const remove = form.elements.remove_cover;
        if (remove) {
            remove.checked = false;
            remove.disabled = form.elements.cover.files.length > 0;
        }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const isPreview = event.submitter?.value === 'preview';
        if (!isPreview && !wasVisible && status.value === 'visible' && !confirm('¿Publicar la demo para cualquier persona con su URL?')) return;
        message('');
        const data = new FormData(form);
        if (isPreview) data.delete('_method');
        const buttons = form.querySelectorAll('[name=intent]');
        buttons.forEach(button => button.disabled = true);
        try {
            const response = await fetch(isPreview ? form.dataset.previewUrl : form.action, {
                method: 'POST', body: data, headers: {Accept: 'application/json'},
            });
            if (response.redirected || response.status === 401 || response.status === 419) {
                message('La sesión venció. Vuelve a iniciar sesión.');
                return;
            }
            if (response.status === 413) {
                message('Las imágenes juntas superan el tamaño que acepta el servidor. Reduce su peso o carga las fotos en varios guardados.');
                return;
            }
            if (!response.ok) {
                const result = await response.json();
                message(Object.values(result.errors ?? {}).flat()[0] || result.message || 'No se pudo completar la operación.');
                return;
            }
            if (isPreview) {
                objectUrl = URL.createObjectURL(new Blob([await response.text()], {type: 'text/html;charset=utf-8'}));
                openPreview(objectUrl);
            } else {
                window.location.assign(form.dataset.index);
            }
        } catch {
            message('No se pudo completar la operación. Revisa tu conexión y vuelve a intentarlo.');
        } finally {
            buttons.forEach(button => button.disabled = false);
        }
    });
}

const editor = document.querySelector('#editor');
if (editor) initEditor(editor);
