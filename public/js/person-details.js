import { readProfile, updateProfile, imageCount, IMAGE_LIMIT, DOCUMENT_LIMIT } from './person-store.js';

const $ = selector => document.querySelector(selector);
const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const bytes = size => size < 1024 * 1024 ? `${Math.ceil(size / 1024)} KB` : `${(size / 1024 / 1024).toFixed(1)} MB`;
const date = value => value ? new Date(value + 'T12:00:00').toLocaleDateString('es-MX', { day: 'numeric', month: 'long', year: 'numeric' }) : 'Sin fecha';
const family = () => window.JauFamily;
let activeId, profile, version = 0, busy = false;
let urls = [];
const blobUrl = blob => { const url = URL.createObjectURL(blob); urls.push(url); return url; };
const releaseUrls = () => { urls.forEach(url => URL.revokeObjectURL(url)); urls = []; };
const uid = () => crypto.randomUUID();
function detailLink(id, name) {
    return id ? `<a class="text-link" data-detail="${id}" href="${family().personUrl(id)}">${esc(name || family().getPerson(id)?.name || 'Ver persona')} ↗</a>` : 'Sin registrar';
}
function imageCard(image) {
    return `<a href="${blobUrl(image.blob)}" target="_blank" rel="noopener" class="memory-photo" title="Abrir ${esc(image.name)}"><img src="${blobUrl(image.blob)}" alt="${esc(image.name)}" loading="lazy"><span>${esc(image.name)} · ${bytes(image.blob.size)}</span></a>`;
}
function storyCard(story) {
    return `<article class="card memory-story"><div class="d-flex flex-wrap align-items-center justify-content-between ui-2"><span class="eyebrow">${date(story.date)}</span><span class="badge">${story.images.length} imágenes</span></div><h2 class="ui-3">${esc(story.title)}</h2><p class="ui-4 ui-5">${esc(story.text)}</p>${story.images.length ? `<div class="memory-gallery">${story.images.map(imageCard).join('')}</div>` : ''}</article>`;
}
function documentCard(doc) {
    return `<article class="memory-document"><div class="business-icon flex-shrink-0">▤</div><div class="ui-6 flex-grow-1"><h3>${esc(doc.title)}</h3><p class="ui-7 ui-8">${date(doc.date)} · ${esc(doc.name)} · ${bytes(doc.blob.size)}</p>${doc.description ? `<p class="ui-9 ui-5 ui-11">${esc(doc.description)}</p>` : ''}<a class="text-link ui-3 d-inline-block" href="${blobUrl(doc.blob)}" download="${esc(doc.name)}">Descargar documento ↓</a></div></article>`;
}
async function render(id) {
    activeId = Number(id);
    const token = ++version;
    releaseUrls();
    const person = family().getPerson(activeId);
    if (!person) { $('#app').innerHTML = `<section class="card empty"><h2>Esta persona no está registrada en este navegador.</h2><p class="ui-3">Los datos de esta demostración son locales.</p><a class="btn button secondary ui-15" href="${family().familyUrl}" data-go="familia">Volver a mi familia</a></section>`; return; }
    $('#app').innerHTML = '<div class="card empty" role="status">Cargando los recuerdos de esta persona…</div>';
    try {
        const loaded = await readProfile(id);
        if (token !== version || !family().isDetail(id)) return;
        profile = loaded;
        paint(person);
    } catch (error) {
        if (token === version && family().isDetail(id)) $('#app').innerHTML = `<section class="card empty"><h2>No se pudo abrir el archivo familiar</h2><p class="ui-3">${esc(error.message)}. Permite el almacenamiento local del navegador e intenta de nuevo.</p><button class="btn button secondary ui-4" data-memory-action="reload">Reintentar</button></section>`;
    }
}
function paint(person) {
    releaseUrls();
    const count = imageCount(profile);
    const hasEmail = Boolean(person.email);
    $('#app').innerHTML = `
        <a class="text-link ui-19 d-inline-block" href="${family().familyUrl}" data-go="familia">← Volver a mi familia</a>
        <section class="page-heading"><div><span class="eyebrow">HISTORIAS QUE NOS CONECTAN</span>${person.death?'<span class="mourning-tag" role="img" aria-label="Fallecido/a" title="Fallecido/a"></span>':''}<h1>${esc(person.name)}</h1><p>${esc(person.relation)} · ${esc(person.sex)}</p></div><button class="btn button" data-memory-action="story">＋ Agregar historia</button></section>
        <div class="person-layout"><aside class="ui-20"><section class="card ui-21"><h2>Su historia comienza aquí</h2><dl class="person-facts"><div><dt>Nacimiento</dt><dd>${date(person.birth)}</dd></div>${person.death?'<div><dt>Fallecimiento</dt><dd>'+date(person.death)+'</dd></div>':''}<div><dt>Lugar de origen</dt><dd>${esc(person.place) || 'Sin registrar'}</dd></div><div><dt>Ocupación</dt><dd>${esc(person.occupation) || 'Sin registrar'}</dd></div><div><dt>Madre</dt><dd>${detailLink(person.mother)}</dd></div><div><dt>Padre</dt><dd>${detailLink(person.father)}</dd></div></dl>${person.notes ? `<div class="profile-note"><span class="eyebrow">SEMBLANZA</span><p class="ui-3 ui-5">${esc(person.notes)}</p></div>` : ''}</section>
        <section class="card ui-21"><h2>Participar en familia</h2><p class="ui-3 ui-11">Guarda su correo para invitarle a compartir recuerdos cuando se habilite el acceso.</p><form id="person-email-form" class="ui-4 ui-28"><label class="field">Correo electrónico (opcional)<input class="form-control" type="email" name="email" value="${esc(person.email || '')}" maxlength="254" placeholder="familiar@correo.com" autocomplete="email"></label><button class="btn button secondary w-100">Guardar correo</button></form><button class="btn button ui-3 w-100" data-memory-action="invitation" ${hasEmail ? '' : 'disabled'}>Preparar invitación ↗</button><p class="form-note ui-3">El envío de invitaciones se habilitará con el login. Aún no se envían correos.</p></section>
        <section class="notice ui-31">Los recuerdos y archivos de esta demo se guardan en este navegador. No se comparten con otros dispositivos.</section></aside>
        <div class="ui-6 ui-33"><section class="card"><div class="card-head"><div><h2>Historias y recuerdos</h2><p>${profile.stories.length} historias · sin límite de historias · fecha opcional</p></div><span class="badge">${count} / ${IMAGE_LIMIT} imágenes</span></div><div class="ui-34 ui-35"><div class="ui-36 overflow-hidden rounded-pill ui-37"><div class="h-100 rounded-pill ui-38" style="width:${count / IMAGE_LIMIT * 100}%"></div></div><p class="ui-3 ui-8">Hasta 33 imágenes entre todas las historias. Optimización WebP sin pérdida, conservando la resolución; se mantiene el original si ya pesa menos.</p></div></section>
        <div class="ui-20">${profile.stories.length ? [...profile.stories].reverse().map(storyCard).join('') : `<section class="card empty"><span class="ui-42 ui-43">❧</span><h2 class="ui-4">Cada persona tiene algo que contar</h2><p class="ui-3">Una anécdota, un viaje o un momento que merece quedarse.</p><button class="btn button secondary ui-15" data-memory-action="story">Escribir la primera historia</button></section>`}</div>
        <section class="card"><div class="card-head"><div><h2>Artículos y documentos</h2><p>Cartas, escritos y documentos que forman parte de su vida.</p></div><span class="badge">${profile.documents.length} / ${DOCUMENT_LIMIT}</span></div><div class="ui-34 ui-48">${profile.documents.length ? profile.documents.map(documentCard).join('') : '<p class="ui-19 ui-11">Todavía no hay documentos de esta persona.</p>'}<button class="btn button secondary ui-4" data-memory-action="document" ${profile.documents.length >= DOCUMENT_LIMIT ? 'disabled' : ''}>＋ Agregar documento</button>${profile.documents.length >= DOCUMENT_LIMIT ? '<p class="form-note ui-3">Se alcanzó el máximo de 5 documentos.</p>' : ''}</div></section></div></div>`;
}
function modal(title, content) { family().modal(title, content); }
function personModalLink() { return `<a class="text-link" data-detail="${activeId}" href="${family().personUrl(activeId)}">Ver detalle de ${esc(family().getPerson(activeId)?.name)} ↗</a>`; }
function storyForm() {
    const remaining = IMAGE_LIMIT - imageCount(profile);
    modal('Agregar historia', `<form id="story-form" class="business-form"><label class="field">Título<input class="form-control" name="title" required maxlength="180" placeholder="Un recuerdo para compartir"></label><label class="field">Fecha de la historia (opcional)<input class="form-control" type="date" name="date"></label><label class="field">Historia<textarea name="text" required class="form-control ui-54" placeholder="Cuéntanos qué ocurrió…"></textarea></label><label class="field">Imágenes (opcional) · ${remaining} lugares disponibles<input class="form-control" type="file" name="images" accept="image/jpeg,image/png,image/webp" multiple ${remaining ? '' : 'disabled'}></label><p class="form-note">JPG, PNG y WebP estáticos, hasta 20 MB y 40 megapíxeles por imagen. Se optimizan sin pérdida y sin cambiar la resolución. Puedes guardar historias sin imágenes aunque hayas llegado al límite.</p><div class="memory-previews" id="story-previews"></div><p id="story-progress" class="ui-11 ui-56" role="status"></p><button class="btn button">Guardar historia</button>${personModalLink()}</form>`);
}
function documentForm() {
    if (profile.documents.length >= DOCUMENT_LIMIT) return family().toast('Esta persona ya tiene 5 documentos.');
    modal('Agregar artículo o documento', `<form id="document-form" class="business-form"><label class="field">Título<input class="form-control" name="title" required maxlength="180"></label><label class="field">Fecha (opcional)<input class="form-control" name="date" type="date"></label><label class="field">Descripción (opcional)<textarea class="form-control" name="description"></textarea></label><label class="field">Archivo<input class="form-control" type="file" name="document" accept=".pdf,.doc,.docx,.txt" required></label><p class="form-note">PDF, Word o texto. Máximo 5 documentos por persona y 20 MB por archivo.</p><button class="btn button">Guardar documento</button>${personModalLink()}</form>`);
}
function invitation() {
    const person = family().getPerson(activeId);
    if (!person?.email) return;
    modal('Invitación · vista previa', `<p class="ui-11">Para: <strong>${esc(person.email)}</strong></p><div class="profile-note"><h3>Compartamos nuestra historia en JauService</h3><p class="ui-3">Hola, ${esc(person.name)}. Queremos invitarte a conservar recuerdos, fotografías e historias de nuestra familia.</p></div><p class="form-note ui-4">Borrador de invitación. El envío y el enlace de participación estarán disponibles al implementar las cuentas de usuario.</p><div class="ui-15">${personModalLink()}</div>`);
}
function checkImageFile(file) {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) throw new Error(`${file.name}: selecciona una imagen JPG, PNG o WebP.`);
    if (!file.size || file.size > 20 * 1024 * 1024) throw new Error(`${file.name}: el máximo es de 20 MB por imagen.`);
}
async function optimize(file) {
    checkImageFile(file);
    // Animated PNG/WebP must not be silently flattened to a single frame.
    const data = new Uint8Array(await file.arrayBuffer());
    const marker = file.type === 'image/png' ? [97, 99, 84, 76] : file.type === 'image/webp' ? [65, 78, 73, 77] : null;
    if (marker && data.some((_, i) => marker.every((byte, j) => data[i + j] === byte))) throw new Error(`${file.name}: elige una imagen estática; no se convierten animaciones.`);
    return new Promise((resolve, reject) => {
        const worker = new Worker(new URL('./image-worker.js', import.meta.url), { type: 'module' });
        const timeout = setTimeout(() => { worker.terminate(); reject(new Error('La conversión tardó demasiado. Intenta con una imagen más pequeña.')); }, 120000);
        const finish = () => { clearTimeout(timeout); worker.terminate(); };
        worker.onmessage = ({ data }) => { finish(); if (data.error) reject(new Error(`${file.name}: ${data.error}`)); else resolve({ ...data, id: uid() }); };
        worker.onerror = () => { finish(); reject(new Error('No se pudo iniciar el conversor de imágenes. Intenta de nuevo.')); };
        worker.postMessage(file);
    });
}
async function persist(form, action) {
    if (busy) return;
    const personId = activeId;
    busy = true;
    const button = form.querySelector('button[type="submit"], button.button');
    const closeButton = $('#modal .icon-button');
    button.disabled = true;
    closeButton.disabled = true;
    form.setAttribute('aria-busy', 'true');
    try {
        await action(personId);
        if (family().isDetail(personId)) { $('#modal').close(); await render(personId); }
        family().toast('Guardado en el archivo de esta persona, en este navegador.');
    } catch (error) {
        const message = error.name === 'QuotaExceededError' ? 'No hay espacio suficiente en este navegador. No se guardaron los archivos.' : error.message;
        family().toast(message || 'No se pudo guardar. Intenta de nuevo.');
        const progress = form.querySelector('[role="status"]');
        if (progress) progress.textContent = message;
    } finally { busy = false; button.disabled = false; closeButton.disabled = false; form.removeAttribute('aria-busy'); }
}
document.addEventListener('cancel', event => { if (busy) event.preventDefault(); }, true);
document.addEventListener('click', event => {
    const link = event.target.closest('[data-detail]');
    if (link) { event.preventDefault(); if (!busy) family().openPerson(Number(link.dataset.detail)); return; }
    const action = event.target.closest('[data-memory-action]');
    if (action && !busy) ({ story: storyForm, document: documentForm, invitation, reload: () => render(activeId) })[action.dataset.memoryAction]?.();
});
document.addEventListener('submit', event => {
    const form = event.target;
    if (!['story-form', 'document-form', 'person-email-form'].includes(form.id)) return;
    event.preventDefault();
    const data = new FormData(form);
    if (form.id === 'person-email-form') {
        try { family().saveEmail(activeId, String(data.get('email') || '').trim()); paint(family().getPerson(activeId)); family().toast('Correo guardado.'); }
        catch (error) { family().toast(error.message); }
        return;
    }
    const title = String(data.get('title') || '').trim();
    if (!title) return family().toast('Escribe un título.');
    if (form.id === 'story-form') persist(form, async personId => {
        const text = String(data.get('text') || '').trim();
        if (!text) throw new Error('Escribe la historia que quieres conservar.');
        const files = data.getAll('images').filter(file => file.size);
        const current = await readProfile(personId);
        if (imageCount(current) + files.length > IMAGE_LIMIT) throw new Error('Esta selección supera el máximo de 33 imágenes por persona.');
        files.forEach(checkImageFile);
        const images = [];
        for (let i = 0; i < files.length; i++) {
            form.querySelector('#story-progress').textContent = `Optimizando imagen ${i + 1} de ${files.length} sin pérdida de calidad…`;
            images.push(await optimize(files[i]));
        }
        await updateProfile(personId, current => current.stories.push({ id: uid(), title, text, date: String(data.get('date') || ''), images, createdAt: new Date().toISOString() }));
    });
    if (form.id === 'document-form') persist(form, async personId => {
        const file = data.get('document');
        if (!file?.size || file.size > 20 * 1024 * 1024) throw new Error('Selecciona un documento de hasta 20 MB.');
        if (!/\.(pdf|doc|docx|txt)$/i.test(file.name)) throw new Error('Selecciona un archivo PDF, Word o texto.');
        await updateProfile(personId, current => current.documents.push({ id: uid(), title, description: String(data.get('description') || '').trim(), date: String(data.get('date') || ''), name: file.name, blob: file, createdAt: new Date().toISOString() }));
    });
});
document.addEventListener('change', event => {
    if (event.target.name !== 'images' || event.target.form?.id !== 'story-form') return;
    const files = [...event.target.files];
    const container = $('#story-previews');
    container.innerHTML = '';
    try {
        if (imageCount(profile) + files.length > IMAGE_LIMIT) throw new Error('Selecciona menos imágenes: el máximo total por persona es de 33.');
        files.forEach(checkImageFile);
        container.innerHTML = files.map(file => `<img class="ui-61 ui-62 ui-63 object-fit-cover" src="${blobUrl(file)}" alt="${esc(file.name)}">`).join('');
    } catch (error) { event.target.value = ''; family().toast(error.message); }
});
window.PersonDetails = { render, leave: () => { ++version; releaseUrls(); } };
window.dispatchEvent(new Event('person-details-ready'));
