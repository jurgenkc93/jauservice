(() => {
    'use strict';
    const $ = (selector, parent = document) => parent.querySelector(selector);
    const {clients, jobs, options, statuses, base, periods} = JSON.parse($('#state').textContent);
    let {quotes} = JSON.parse($('#state').textContent);
    const currency = new Intl.NumberFormat('es-MX', {style: 'currency', currency: 'MXN'});
    const money = cents => currency.format(cents / 100);
    const editor = $('#editor'), form = $('#record'), share = $('#share'), lines = $('#lines');
    const field = name => form.elements.namedItem(name);
    const clientById = id => clients.find(c => c.id === id);
    const clientJobs = id => jobs.filter(j => j.client_id === id);
    let tab = location.hash === '#clientes' ? 'clients' : 'jobs', editing, sharing, kind, filterClient;
    const notice = $('#notice');
    function notify(message) {
        notice.textContent = message;
        notice.hidden = false;
        setTimeout(() => notice.hidden = true, 4800);
    }
    function element(tag, text, style = '') {
        const node = document.createElement(tag);
        node.className = style;
        node.textContent = text;
        return node;
    }
    function button(text, click, style) {
        const node = element('button', text, style);
        node.onclick = click;
        return node;
    }
    function render() {
        const showJobs = tab === 'jobs';
        document.querySelectorAll('[data-tab]').forEach(b => b.setAttribute('aria-pressed', b.dataset.tab === tab));
        $('#filter').hidden = !showJobs;
        const root = $('#records'), search = $('#search').value.trim().toLowerCase();
        const status = showJobs && $('#filter').value;
        $('#by-client').hidden = !filterClient;
        if (filterClient) $('#by-client').textContent = filterClient.name + '  ×';
        root.replaceChildren();
        for (const record of showJobs ? jobs : clients) {
            const client = showJobs ? clientById(record.client_id) : record;
            if (filterClient && client.id !== filterClient.id) continue;
            if (status && record.status !== status) continue;
            const text = [client.name, client.email, client.phone, record.title, record.quote?.folio,
                ...(record.items || []).map(i => i.name)].join(' ');
            if (!text.toLowerCase().includes(search)) continue;
            const row = element('article', '', showJobs ? 'job' : 'client');
            const title = element('div', '', 'identity');
            const info = element('div', '');
            info.append(element('strong', showJobs ? record.title : client.name),
                element('small', showJobs ? client.name : [client.phone, client.email].filter(Boolean).join(' · ')));
            title.append(element('span', client.name.slice(0, 1).toUpperCase(), 'avatar'), info);
            row.append(title);
            const actions = element('div', '', 'actions');
            if (showJobs) {
                const {totals, folio} = record.quote;
                const note = element('div', '');
                note.append(element('span', statuses[record.status], 'pill ' + record.status));
                if (record.items.length) note.append(element('small', folio + (record.expired ? ' · Vencida' : record.url ? ' · Pública' : ' · Privada')));
                const prices = element('div', '', 'prices');
                if (!record.items.length) prices.append(element('small', 'Sin cotizar'));
                else {
                    for (const period of Object.keys(periods)) {
                        if (!record.items.some(item => item.period === period)) continue;
                        prices.append(element('strong', money(totals[period]) + ' · ' + periods[period]));
                        if (record.quote.discounts[period]) prices.append(element('small', 'Descuento −' + money(record.quote.discounts[period])));
                    }
                }
                const pkg = record.items.find(i => i.package);
                if (pkg) info.append(element('small', pkg.name));
                row.append(note, prices);
                actions.append(button('Editar', () => edit('jobs', record)));
                if (record.items.length) {
                    const link = element('a', 'Ver PDF ↗', 'button');
                    link.href = record.preview;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    actions.append(link);
                    actions.append(button('Descargar PDF', () => {
                        try { window.JauJobPdf.save(record.quote); }
                        catch { notify('No se pudo generar el PDF. Intenta desde Ver PDF.'); }
                    }));
                    if (!record.expired || record.url) actions.append(button(record.url ? 'Ver liga' : 'Compartir', () => openShare(record), 'soft'));
                }
                if (record.interactive_quote_id) {
                    const source = element('a', 'Cotización vinculada ↗');
                    source.href = quotes.find(quote => quote.id === record.interactive_quote_id)?.url || '';
                    if (source.href && quotes.some(quote => quote.id === record.interactive_quote_id)) info.append(source);
                }
                actions.append(button('Eliminar trabajo', () => removeRecord('jobs', record), 'danger'));
            } else {
                const count = clientJobs(client.id).length;
                const countLabel = count + (count === 1 ? ' trabajo' : ' trabajos');
                row.append(count ? button(countLabel + ' →', () => selectTab('jobs', client)) : element('span', countLabel));
                actions.append(button('Editar', () => edit('clients', client)),
                    button('Nuevo trabajo', () => edit('jobs', null, client.id), 'soft'),
                    button('Eliminar cliente', () => removeRecord('clients', client), 'danger'));
            }
            row.append(actions);
            root.append(row);
        }
        const empty = $('#empty');
        empty.hidden = !!root.childElementCount;
        const filtering = search || status || filterClient;
        $('h2', empty).textContent = filtering ? 'Sin resultados' : showJobs ? 'Registra tu primer trabajo' : 'Agrega tu primer cliente';
        $('p', empty).textContent = filtering ? 'Prueba con otro nombre o estado.' : showJobs ?
            'Elige un paquete, ajusta los importes y comparte una cotización.' : 'Guarda sus datos para usarlos en futuras cotizaciones.';
        $('#start').textContent = filtering ? 'Limpiar filtros' : showJobs ? 'Nuevo trabajo' : 'Nuevo cliente';
        $('#start').onclick = () => filtering ? selectTab(tab) : edit(tab);
    }
    function selectTab(next, client = null) {
        filterClient = client;
        tab = next;
        history.replaceState(null, '', next === 'clients' ? '#clientes' : '#trabajos');
        $('#search').value = $('#filter').value = '';
        render();
    }
    $('#by-client').onclick = () => selectTab('jobs');
    document.querySelectorAll('[data-tab]').forEach(b => b.onclick = () => selectTab(b.dataset.tab));
    $('#search').oninput = $('#filter').onchange = render;
    $('[data-client]').onclick = () => edit('clients');
    $('[data-job]').onclick = () => edit('jobs');
    document.querySelectorAll('[data-close]').forEach(b => b.onclick = () => b.closest('dialog').close());

    // Keep the original selects as the form values and share one popup across dynamic rows.
    const results = element('ul', '', 'job-options');
    results.id = 'job-options';
    results.hidden = true;
    results.setAttribute('role', 'listbox');
    editor.append(results);
    const normalize = text => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();
    let picker = null, active = -1;
    function syncPicker(select) {
        const input = select.previousElementSibling;
        if (!input || !input.matches('[role=combobox]')) return;
        select.parentElement.hidden = select.hidden;
        if (picker === select) {
            showMatches(input.value);
            return;
        }
        input.value = !select.value && (select.name === 'client_id' || ['linked-quote', 'service'].includes(select.id))
            ? '' : select.selectedOptions[0]?.text || '';
        input.title = input.value;
        input.setCustomValidity('');
    }
    function closePicker() {
        if (!picker) return;
        const select = picker, input = select.previousElementSibling;
        picker = null;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        results.hidden = true;
        results.replaceChildren();
        syncPicker(select);
    }
    function positionOptions() {
        if (!picker) return;
        const box = editor.getBoundingClientRect();
        const rect = picker.parentElement.getBoundingClientRect();
        const body = $('.body', editor).getBoundingClientRect();
        if (rect.bottom <= body.top || rect.top >= body.bottom) return closePicker();
        const above = rect.top - box.top, below = box.bottom - rect.bottom;
        const up = below < 220 && above > below;
        const width = Math.min(Math.max(rect.width, 245), box.width - 24);
        Object.assign(results.style, {
            width: width + 'px', left: Math.min(rect.left - box.left, box.width - width - 12) + 'px',
            maxHeight: Math.min(255, (up ? above : below) - 14) + 'px',
            top: up ? 'auto' : rect.bottom - box.top + 5 + 'px',
            bottom: up ? box.bottom - rect.top + 5 + 'px' : 'auto'
        });
    }
    function highlight(index) {
        results.children[active]?.classList.remove('highlight');
        active = index;
        const item = results.children[index], input = picker.previousElementSibling;
        if (!item) return input.removeAttribute('aria-activedescendant');
        item.classList.add('highlight');
        input.setAttribute('aria-activedescendant', item.id);
        item.scrollIntoView({block:'nearest'});
    }
    function showMatches(query) {
        const words = normalize(query).split(/\s+/);
        results.replaceChildren();
        let selected = -1;
        for (const option of picker.options) {
            if (option.disabled || (!option.value && ['linked-quote', 'service'].includes(picker.id))) continue;
            const group = option.closest('optgroup')?.label;
            const label = group ? group + ' · ' + option.text : option.text;
            const text = normalize(label);
            if (!words.every(word => text.includes(word))) continue;
            const item = element('li', label);
            item.id = 'job-option-' + option.index;
            item.dataset.index = option.index;
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', option.selected);
            if (option.selected) selected = results.childElementCount;
            results.append(item);
        }
        const count = results.childElementCount;
        if (!count) results.append(element('li', 'Sin coincidencias', 'no-match'));
        results.hidden = false;
        results.scrollTop = 0;
        positionOptions();
        if (picker) highlight(query && count ? 0 : selected);
    }
    function choose(item) {
        if (!picker || !item?.hasAttribute('data-index')) return;
        const select = picker;
        select.selectedIndex = Number(item.dataset.index);
        closePicker();
        select.dispatchEvent(new Event('change', {bubbles:true}));
        syncPicker(select);
        select.previousElementSibling.blur();
    }
    results.onmousedown = e => e.preventDefault();
    results.onclick = e => choose(e.target.closest('[role=option]'));
    $('.body', editor).addEventListener('scroll', positionOptions);
    window.addEventListener('resize', positionOptions);
    editor.addEventListener('close', closePicker);
    function searchable(select) {
        if (select.disabled) return;
        const wrap = element('span', '', 'job-picker');
        const input = document.createElement('input');
        input.type = 'text';
        input.autocomplete = 'off';
        input.placeholder = select.dataset.search;
        input.setAttribute('aria-label', input.placeholder);
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', results.id);
        select.before(wrap);
        wrap.append(input, select);
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        select.addEventListener('change', () => syncPicker(select));
        select.addEventListener('invalid', e => {
            e.preventDefault();
            input.focus();
            input.setCustomValidity('Elige una cotización de la lista.');
            input.reportValidity();
        });
        function open(query = '') {
            if (picker === select) return;
            closePicker();
            picker = select;
            input.value = query;
            input.setAttribute('aria-expanded', 'true');
            results.setAttribute('aria-label', input.placeholder);
            wrap.scrollIntoView({block:'nearest'});
            showMatches(query);
        }
        input.onfocus = input.onclick = () => open();
        input.onblur = closePicker;
        input.oninput = e => {
            e.stopPropagation();
            input.setCustomValidity('');
            if (picker === select) showMatches(input.value);
            else open(input.value);
        };
        input.onkeydown = e => {
            if (e.isComposing) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                open();
                const count = results.querySelectorAll('[role=option]').length;
                if (count) highlight(e.key === 'ArrowDown' ? (active + 1) % count : (active <= 0 ? count : active) - 1);
            } else if (picker && e.key === 'Enter') {
                e.preventDefault();
                choose(results.children[active]);
            } else if (picker && e.key === 'Escape') {
                e.preventDefault();
                closePicker();
                input.select();
            }
        };
        syncPicker(select);
    }
    form.querySelectorAll('select[data-search]').forEach(searchable);

    function toggle(id, show) {
        $(id).hidden = $(id).disabled = !show;
    }
    field('client_id').onchange = () => toggle('#contact', !field('client_id').value);
    function edit(type, record = null, clientId = '') {
        editing = record;
        kind = type;
        form.reset();
        const project = type === 'jobs';
        toggle('#project', project);
        toggle('#pricing', project);
        $('#totals').hidden = !project;
        $('#remove').hidden = !record;
        $('#warning').hidden = !record?.url;
        $('#editor-title').textContent = (record ? 'Editar ' : 'Nuevo ') + (project ? 'trabajo' : 'cliente');
        $('[role=alert]', form).hidden = true;
        for (const key of ['title','status','name','phone','email','internal_notes','valid_until','terms']) {
            if (record?.[key] != null) field(key).value = record[key];
        }
        field('client_id').value = record?.client_id || clientId;
        field('client_id').onchange();
        $('#package [data-legacy]')?.remove();
        const selected = record?.items?.find(i => i.package);
        if (selected && !options[selected.source]) {
            const legacy = new Option(selected.name + ' (retirado)', selected.source);
            legacy.dataset.legacy = 'true';
            $('#package').add(legacy);
        }
        $('#package').value = selected?.source || '';
        lines.replaceChildren();
        for (const item of record?.items || []) addLine(item);
        $('#quote-mode').value = record ? (record.interactive_quote_id ? 'existing' : 'manual') : 'existing';
        fillQuotes(record?.interactive_quote_id ? record.interactive_quote_id + ':' + record.quote_proposal : '');
        updateQuoteMode();
        recalc();
        form.querySelectorAll('select[data-search]').forEach(syncPicker);
        editor.showModal();
        $('.body', editor).scrollTop = 0;
        field(project ? 'title' : 'name').focus();
    }
    const selectedPackage = () => options[$('#package').value];
    function addLine(item) {
        const row = $('#line').content.firstElementChild.cloneNode(true);
        const source = item.source || '';
        row.dataset.source = source;
        const meta = item.package ? selectedPackage() : selectedPackage()?.services[source];
        const concept = $('.concept', row);
        concept.value = item.name || '';
        concept.readOnly = !!source;
        const fixed = meta?.price.match(/^\$([\d,]+(?:\.\d{1,2})?)(?:\/mes| por intervención| MXN)?$/i);
        $('.amount', row).value = item.cents != null ? ((item.original_cents ?? item.cents)/100).toFixed(2) :
            fixed ? fixed[1].replaceAll(',', '') : meta?.price === 'Gratis' ? '0' : '';
        $('.period', row).value = item.period || (/\/mes/i.test(meta?.price) ? 'monthly' : 'once');
        $('.discount-type', row).value = item.discount_type || 'fixed';
        $('.discount-value', row).value = item.discount_value ?? ((item.discount_cents || 0) / 100).toFixed(2);
        $('small', row).textContent = meta ? 'Catálogo · ' + meta.price : '';
        if (meta?.detail) {
            const info = element('details', '');
            info.append(element('summary', 'Ver servicio'), element('small', meta.detail));
            row.firstElementChild.after(info);
        }
        if (item.package) {
            $('button', row).hidden = true;
            $('.period', row).disabled = true;
            lines.prepend(row);
        } else {
            $('button', row).onclick = () => { row.remove(); recalc(); };
            lines.append(row);
        }
        row.querySelectorAll('select[data-search]').forEach(searchable);
        recalc();
        return row;
    }
    function recalc() {
        const totals = {}, savings = {}, chosen = new Set();
        for (const row of lines.children) {
            const price = Number($('.amount', row).value.replace(',', '.'));
            const cents = Number.isFinite(price) ? Math.round(price * 100) : 0;
            const value = Number($('.discount-value', row).value.replace(',', '.'));
            const percent = $('.discount-type', row).value === 'percent';
            const discount = percent ? Math.round(cents * value / 100) : Math.round(value * 100);
            $('.discount-value', row).setCustomValidity(discount < 0 || discount > cents || (percent && value > 100) ? 'El descuento supera el importe o el 100 %.' : '');
            $('.line-total', row).textContent = 'Descuento −' + money(discount) + ' · Total ' + money(cents - discount);
            const period = $('.period', row).value;
            totals[period] = (totals[period] || 0) + cents - discount;
            savings[period] = (savings[period] || 0) + discount;
            chosen.add(row.dataset.source);
        }
        $('#totals').textContent = Object.keys(totals).map(period => periods[period] + ' ' + money(totals[period]) + (savings[period] ? ' (descuento −' + money(savings[period]) + ')' : '')).join(' · ');
        const service = $('#service');
        service.replaceChildren(new Option('＋ Añadir servicio del catálogo', ''));
        for (const [source,item] of Object.entries(selectedPackage()?.services || {})) {
            if (chosen.has(source)) continue;
            if (item.group === 'maintenance' && [...chosen].some(s => s.includes('/maintenance/'))) continue;
            service.add(new Option(item.name + ' · ' + item.price, source));
        }
        service.hidden = service.options.length < 2;
        syncPicker(service);
    }
    $('#package').onchange = () => {
        const previous = $('.line[data-source]:not([data-source=""])', lines);
        const last = previous && options[previous.dataset.source];
        if (previous && !confirm('Se reemplazarán el paquete y los servicios del catálogo. Los conceptos libres se conservarán. ¿Continuar?')) {
            $('#package').value = previous.dataset.source;
            return;
        }
        for (const row of [...lines.children]) if (row.dataset.source) row.remove();
        const pkg = selectedPackage();
        if (pkg) addLine({package:true, name:pkg.name, source:$('#package').value});
        if (!field('terms').value || field('terms').value === last?.scope) field('terms').value = pkg?.scope || '';
        recalc();
    };
    $('#service').onchange = () => {
        const source = $('#service').value;
        if (source) addLine({source, name:selectedPackage().services[source].name});
    };
    $('#custom').onclick = () => $('.concept', addLine({})).focus();
    lines.oninput = recalc;
    lines.onchange = recalc;

    function fillQuotes(selected = $('#linked-quote').value) {
        const select = $('#linked-quote');
        select.replaceChildren(new Option('Selecciona una cotización emitida', ''));
        for (const quote of quotes) {
            const proposals = quote.snapshot.proposals || [quote.snapshot];
            proposals.forEach((proposal, index) => {
                if (proposal.estimate || (quote.acceptedProposal && quote.acceptedProposal !== index + 1)) return;
                select.add(new Option(quote.folio + ' · Propuesta ' + (index + 1) + ' · ' + proposal.title, quote.id + ':' + (index + 1)));
            });
        }
        if (selected && ![...select.options].some(option => option.value === selected) && editing?.interactive_quote_id) {
            select.add(new Option('Conservar cotización vinculada', selected));
        }
        select.value = selected;
    }
    function linkedSelection() {
        const [id, proposal] = $('#linked-quote').value.split(':').map(Number);
        const quote = quotes.find(quote => quote.id === id);
        return {id, proposal, quote, snapshot: quote && (quote.snapshot.proposals?.[proposal - 1] || quote.snapshot)};
    }
    function updateLinkedSummary() {
        const {snapshot} = linkedSelection();
        const root = $('#linked-summary');
        root.replaceChildren();
        if (snapshot) {
            for (const line of snapshot.lines) {
                root.append(element('span', line.name + ' · ' + periods[line.period] + ' · ' + money(line.min) + (line.discount ? ' · Descuento ' + line.discount + ': −' + money(line.discountMin) : '')), document.createElement('br'));
            }
            for (const total of Object.values(snapshot.totals)) {
                if (total.savings) root.append(element('span', 'Subtotal ' + total.subtotal + ' · Descuento −' + total.savings), document.createElement('br'));
                root.append(element('strong', total.label + ' · Total ' + total.text), document.createElement('br'));
            }
            if (!field('title').value) field('title').value = snapshot.title;
        } else if (editing?.interactive_quote_id && $('#linked-quote').value) {
            root.textContent = 'Se conservarán los importes y descuentos de la cotización vinculada.';
        }
    }
    function updateQuoteMode() {
        const linked = $('#quote-mode').value !== 'manual';
        toggle('#manual-pricing', !linked);
        $('#quote-link').hidden = !linked;
        $('#linked-quote').required = linked;
        syncPicker($('#linked-quote'));
        $('#new-quote').hidden = $('#quote-mode').value !== 'new';
        field('terms').readOnly = field('valid_until').readOnly = linked;
        $('#totals').hidden = linked || kind !== 'jobs';
        updateLinkedSummary();
    }
    $('#quote-mode').onchange = updateQuoteMode;
    $('#linked-quote').onchange = updateLinkedSummary;
    async function refreshQuotes() {
        const priorIds = new Set(quotes.map(quote => quote.id));
        try {
            const response = await fetch(base + '/cotizaciones-disponibles', {headers:{Accept:'application/json'}});
            if (!response.ok) throw Error('No se pudieron actualizar las cotizaciones. Revisa tu sesión.');
            quotes = await response.json();
            fillQuotes();
            const fresh = quotes.find(quote => !priorIds.has(quote.id));
            if ($('#quote-mode').value === 'new' && fresh) {
                const option = [...$('#linked-quote').options].find(option => option.value.startsWith(fresh.id + ':'));
                if (option) $('#linked-quote').value = option.value;
            }
            syncPicker($('#linked-quote'));
            updateLinkedSummary();
        } catch (error) { notify(error.message); }
    }
    $('#refresh-quotes').onclick = refreshQuotes;
    window.addEventListener('focus', () => { if (editor.open && kind === 'jobs') refreshQuotes(); });

    async function request(path, method, data) {
        const res = await fetch(base + path, {method, headers:{
            'X-CSRF-TOKEN': $('meta[name=csrf-token]').content, 'Content-Type':'application/json', Accept:'application/json',
        }, body:JSON.stringify(data)});
        const result = await res.json().catch(() => ({}));
        if (!res.ok) throw Error(Object.values(result.errors || {}).flat()[0] ||
            ([409,422].includes(res.status) && result.message) || 'No se pudo guardar. Revisa tu sesión y recarga el panel.');
        return result;
    }
    async function save(remove) {
        const error = $('[role=alert]', form);
        const project = kind === 'jobs';
        const path = (project ? '/trabajos' : '') + (editing ? '/' + editing.id : '');
        const data = Object.fromEntries(new FormData(form));
        if (editing) data.revision = editing.revision;
        if (project) data.items = $('#quote-mode').value === 'manual' ? [...lines.children].map(row => ({
            source:row.dataset.source, name:$('.concept', row).value,
            amount:$('.amount', row).value.replace(',', '.'), period:$('.period', row).value,
            discount_type:$('.discount-type', row).value, discount_value:$('.discount-value', row).value.replace(',', '.'),
        })) : [];
        if (project && $('#quote-mode').value !== 'manual') {
            const {id, proposal} = linkedSelection();
            data.interactive_quote_id = id;
            data.quote_proposal = proposal;
            delete data.terms;
            delete data.valid_until;
        }
        const submit = $('button[type=submit]', form);
        submit.disabled = $('#remove').disabled = true;
        try {
            const result = await request(path, remove ? 'DELETE' : editing ? 'PUT' : 'POST', data);
            sessionStorage.setItem('jobs-notice', remove ? 'Registro eliminado' :
                result.revoked ? 'Cambios guardados. La liga anterior quedó desactivada.' : 'Cambios guardados');
            selectTab(kind);
            location.reload();
        } catch (e) {
            error.textContent = e.message;
            error.hidden = false;
        } finally {
            submit.disabled = $('#remove').disabled = false;
        }
    }
    form.onsubmit = e => { e.preventDefault(); save(false); };
    $('#remove').onclick = () => {
        if (confirm(kind === 'jobs' ? '¿Eliminar el trabajo y su liga? La cotización vinculada se conservará. Esta acción es permanente.' : '¿Eliminar este cliente? Esta acción es permanente.')) save(true);
    };
    async function removeRecord(type, record) {
        const hasJobs = type === 'clients' && clientJobs(record.id).length;
        if (hasJobs) {
            notify('Este cliente tiene trabajos. Reasígnalos o elimínalos primero.');
            return;
        }
        if (!confirm(type === 'jobs' ? '¿Eliminar este trabajo y desactivar su liga? La cotización vinculada se conservará.' : '¿Eliminar este cliente? Esta acción es permanente.')) return;
        try {
            await request((type === 'jobs' ? '/trabajos' : '') + '/' + record.id, 'DELETE', {revision:record.revision});
            const records = type === 'jobs' ? jobs : clients;
            records.splice(records.indexOf(record), 1);
            sessionStorage.setItem('jobs-notice', 'Registro eliminado.');
            selectTab(type);
            location.reload();
        } catch (error) { notify(error.message); }
    }

    const feedback = $('#share [role=status]');
    function openShare(job) {
        sharing = job;
        $('#share-title').textContent = job.title + ' · ' + job.recipient;
        $('#preview').href = job.preview;
        $('#shared').hidden = !job.url;
        $('#publish').hidden = !!job.url || job.expired;
        $('#url').value = job.url || '';
        $('#whatsapp').href = 'https://wa.me/?text=' + encodeURIComponent('Te comparto la cotización de ' + job.title + ' de JauService. ' + job.url);
        feedback.textContent = job.expired ? 'La cotización venció y la liga ya no está disponible.' : '';
        $('#copy').hidden = $('#whatsapp').hidden = job.expired;
        if (!share.open) share.showModal();
    }
    async function publish(active) {
        const job = sharing;
        $('#publish').disabled = $('#revoke').disabled = true;
        try {
            const result = await request('/trabajos/' + job.id + '/liga', active ? 'POST' : 'DELETE', {revision:job.revision});
            Object.assign(job, result);
            render();
            if (sharing === job && share.open) {
                openShare(job);
                feedback.textContent = active ? 'Liga lista para compartir.' : 'La liga anterior ya no permite el acceso.';
            }
        } catch(e) { feedback.textContent = e.message; }
        finally { $('#publish').disabled = $('#revoke').disabled = false; }
    }
    $('#publish').onclick = () => publish(true);
    $('#revoke').onclick = () => { if (confirm('¿Desactivar la liga pública?')) publish(false); };
    $('#copy').onclick = async () => {
        try {
            await navigator.clipboard.writeText(sharing.url);
            feedback.textContent = 'Liga copiada.';
        } catch {
            $('#url').select();
            feedback.textContent = 'Copia la liga seleccionada.';
        }
    };
    render();
    const message = sessionStorage.getItem('jobs-notice');
    if (message) notify(message);
    sessionStorage.removeItem('jobs-notice');
})();
