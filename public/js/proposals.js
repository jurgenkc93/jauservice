(() => {
    'use strict';
    const $ = selector => document.querySelector(selector);
    const config = JSON.parse($('#config').textContent);
    const {families, packages, creditRange} = config.catalog;
    const root = $('#proposals');
    const saveButtons = document.querySelectorAll('[data-save]');
    const blank = () => ({package:'', family:'', mode:'', services:[], discounts:[], external:false, diagnostic:null});
    const proposals = config.selection?.proposals || [blank()];
    const choices = Object.entries(packages).flatMap(([id, p]) =>
        Object.entries(p.modes).map(([mode, m]) => ({id, mode, family:p.family,
            label:[p.name, m.name, m.price || 'Pendiente de cotización'].filter(Boolean).join(' · ')})));
    const escape = value => String(value ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#39;');
    const message = (id, text = '') => {
        $(id).textContent = text;
        $(id).hidden = !text;
    };
    let timer, serial = 0, result;
    const rules = p => {
        const product = packages[p.package];
        return window.quoteServices(product, product?.modes[p.mode], new Set(p.services.map(s => s.id)), p.external);
    };

    function reconcile(p) {
        const product = packages[p.package];
        if (!product?.modes[p.mode]) {
            if (p.package) message('#changes', 'Un paquete o modalidad ya no está disponible. Elige otro antes de continuar.');
            Object.assign(p, blank());
            return;
        }
        const removed = [];
        const keep = test => {
            p.services = p.services.filter(row => {
                if (test(row)) return true;
                removed.push(product.services[row.id]?.name || Object.values(packages).find(x => x.services[row.id])?.services[row.id].name || row.id);
                return false;
            });
        };
        const options = rules(p);
        keep(row => options.optional(product.services[row.id]) && (product.services[row.id].multiple || Number(row.quantity) === 1));
        if (p.external && !rules(p).allowExternal()) {
            p.external = false;
            removed.push('publicación externa');
        }
        if (p.diagnostic && (!product.development || !creditRange)) {
            p.diagnostic = null;
            removed.push('abono del diagnóstico');
        }
        let count;
        do {
            count = p.services.length;
            const current = rules(p);
            keep(row => !current.blocked(row.id, product.services[row.id]));
        } while (p.services.length !== count);
        const current = rules(p);
        p.discounts = (p.discounts || []).filter(d => {
            const s = product.services[d.id];
            if (d.id === p.package && product.modes[p.mode].discountable) return true;
            if (s?.discountable && !current.included(s) && current.active(d.id)) return true;
            if (d.value) removed.push('descuento');
            return false;
        });
        if (removed.length) message('#changes', 'Se retiraron los conceptos que ya no aplican · ' + removed.join(', '));
    }

    function row(p, id, name, price, multiple, removable, discountable = true) {
        const discount = p.discounts.find(d => d.id === id);
        const quantity = p.services.find(s => s.id === id)?.quantity ?? 1;
        return `<tr data-id="${escape(id)}">
            <td><strong>${escape(name)}</strong><small data-period></small></td>
            <td data-label="Cantidad">${multiple ? `<input data-quantity type="number" aria-label="Cantidad de ${escape(name)}" min="1" max="999" value="${escape(quantity)}">` : '1'}</td>
            <td data-label="Unitario" data-unit>${escape(price || 'Pendiente de cotización')}</td>
            <td data-label="Descuento">${discountable ? `<div class="discount">
                <input data-value type="number" min="0" step="0.01" placeholder="0" aria-label="Descuento de ${escape(name)}" value="${escape(discount?.value)}">
                <select data-type aria-label="Tipo de descuento de ${escape(name)}"><option value="percent">%</option><option value="fixed" ${discount?.type === 'fixed' ? 'selected' : ''}>MXN</option></select>
            </div>` : '—'}</td>
            <td data-label="Importe"><strong data-net>—</strong></td>
            <td>${removable ? `<button class="danger" data-remove aria-label="Quitar ${escape(name)}">Quitar</button>` : ''}</td>
        </tr>`;
    }

    function table(p) {
        const product = packages[p.package];
        const mode = product.modes[p.mode];
        const current = rules(p);
        const included = [], available = [];
        let rows = row(p, p.package, product.name, mode.price, false, false, mode.discountable);
        if (product.development && creditRange) {
            rows += `<tr class="credit"><td colspan="4"><label>Diagnóstico ya pagado (opcional, MXN)
                <input data-credit type="number" min="${creditRange.min/100}" max="${creditRange.max/100}" step="0.01" value="${escape(p.diagnostic)}"></label></td>
                <td colspan="2" data-id="credit"><strong data-net>—</strong></td></tr>`;
        }
        for (const [id, s] of Object.entries(product.services)) {
            if (current.included(s)) included.push(s.name);
            else if (current.active(id)) rows += row(p, id, s.name, s.unit, s.multiple && current.optional(s), current.optional(s), s.discountable);
            else {
                const reason = current.blocked(id, s);
                available.push(`<option value="${escape(id)}" ${reason ? 'disabled' : ''}>${escape([s.name, s.unit, s.periodLabel, reason].filter(Boolean).join(' · '))}</option>`);
            }
        }
        return `<table class="quote-lines">
            <thead><tr><th>Concepto</th><th>Cant.</th><th>Unitario</th><th>Descuento</th><th>Importe</th><th aria-label="Acciones"></th></tr></thead>
            <tbody>${rows}</tbody></table>
            ${included.length ? `<small>Incluido en el paquete · ${escape(included.join(', '))}</small>` : ''}
            <div class="quote-picker">
                ${available.length ? `<label>Agregar servicio<select data-service><option value="">+ Selecciona un servicio</option>${available.join('')}</select></label>` :
                    '<small>Sin servicios adicionales disponibles para este paquete.</small>'}
                ${current.allowExternal() ? `<label class="tick"><input data-external type="checkbox" ${p.external ? 'checked' : ''}>Sitio publicado o por publicar por cuenta del cliente</label>` : ''}
            </div>
            <div class="proposal-totals" aria-live="polite"></div>`;
    }

    function render() {
        root.innerHTML = proposals.map((p, i) => {
            const groups = Object.entries(families).map(([key, family]) => {
                const modes = choices.map((c, j) => c.family !== key ? '' :
                    `<option value="${j}" ${p.package === c.id && p.mode === c.mode ? 'selected' : ''}>${escape(c.label)}</option>`).join('');
                return modes ? `<optgroup label="${escape(family.name)}">${modes}</optgroup>` : '';
            });
            return `<section class="box stack" data-index="${i}">
                <div class="bar"><h2>Propuesta ${i + 1}</h2>${proposals.length > 1 ? '<button class="danger" data-delete>Quitar propuesta</button>' : ''}</div>
                <label>Paquete y modalidad<select data-package><option value="" disabled ${p.package ? '' : 'selected'}>Elige un paquete del catálogo</option>${groups.join('')}</select></label>
                ${p.package ? table(p) : ''}
            </section>`;
        }).join('');
        $('#another').disabled = proposals.length >= config.limit || proposals.some(p => !p.package);
        $('#another').textContent = proposals.length >= config.limit ? 'Máximo de ' + config.limit + ' propuestas' : '+ Agregar propuesta';
        preview();
    }

    async function post(url, data, method = 'POST') {
        const response = await fetch(url, {method, headers:{'Content-Type':'application/json', Accept:'application/json',
            'X-CSRF-TOKEN':$('meta[name=csrf-token]').content}, body:JSON.stringify(data)});
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload) throw new Error(payload?.message || 'No se pudo procesar la cotización. Vuelve a intentarlo.');
        return payload;
    }

    const selection = () => ({proposals:proposals.map(p => ({...p,
        discounts:p.discounts.filter(d => d.value !== '' && Number(d.value) !== 0)}))});

    function preview() {
        const version = ++serial;
        clearTimeout(timer);
        result = null;
        message('#failure');
        saveButtons.forEach(b => b.disabled = true);
        root.querySelectorAll('[data-net]').forEach(el => el.textContent = '—');
        root.querySelectorAll('.proposal-totals').forEach(el => el.textContent = 'Calculando…');
        const filled = proposals.filter(p => p.package);
        if (!filled.length) return;
        timer = setTimeout(async () => {
            try {
                const payload = await post(config.calculate, {selection:{proposals:selection().proposals.filter(p => p.package)}});
                if (version !== serial) return;
                payload.proposals.forEach((proposal, index) => {
                    const box = root.children[proposals.indexOf(filled[index])];
                    for (const line of proposal.lines) {
                        const tr = box.querySelector('[data-id="' + CSS.escape(line.id) + '"]');
                        tr.querySelector('[data-net]').textContent = line.text;
                        if (line.id !== 'credit') {
                            tr.querySelector('[data-unit]').textContent = line.unit;
                            tr.querySelector('[data-period]').textContent = line.label;
                        }
                    }
                    box.querySelector('.proposal-totals').innerHTML = `<span>${escape(proposal.kind)} · MXN</span>` +
                        Object.values(proposal.totals).map(t => `<div>${escape(t.label)}
                        ${t.savings ? `<small>Subtotal ${escape(t.subtotal)} · Descuento ${escape(t.savings)}</small>` : ''}
                        <strong>${escape(t.text)}</strong></div>`).join('');
                });
                if (filled.length === proposals.length) {
                    result = payload;
                    saveButtons.forEach(b => b.disabled = false);
                }
            } catch (error) {
                if (version !== serial) return;
                root.querySelectorAll('.proposal-totals').forEach(el => el.textContent = 'Revisa los importes.');
                message('#failure', error.message);
            }
        }, 200);
    }

    root.addEventListener('change', event => {
        const el = event.target;
        if (!el.matches('[data-package],[data-service],[data-external]')) return;
        const p = proposals[el.closest('section').dataset.index];
        message('#changes');
        if (el.matches('[data-package]')) {
            const choice = choices[Number(el.value)];
            if (p.mode !== choice.mode && p.discounts.some(d => d.id === p.package && d.value)) {
                p.discounts = p.discounts.filter(d => d.id !== p.package);
                message('#changes', 'Se retiró el descuento del paquete al cambiar la modalidad.');
            }
            Object.assign(p, {package:choice.id, mode:choice.mode, family:choice.family});
        } else if (el.matches('[data-service]')) {
            if (!el.value || rules(p).active(el.value)) return;
            p.services.push({id:el.value, quantity:1});
        } else p.external = el.checked;
        reconcile(p);
        render();
    });
    root.addEventListener('input', event => {
        const el = event.target;
        if (!el.matches('[data-quantity],[data-credit],[data-value],[data-type]')) return;
        const p = proposals[el.closest('section').dataset.index];
        const tr = el.closest('tr');
        const id = tr.dataset.id;
        if (el.matches('[data-quantity]')) p.services.find(s => s.id === id).quantity = el.value;
        else if (el.matches('[data-credit]')) p.diagnostic = el.value || null;
        else {
            p.discounts = p.discounts.filter(d => d.id !== id);
            p.discounts.push({id, type:tr.querySelector('[data-type]').value, value:tr.querySelector('[data-value]').value});
        }
        preview();
    });
    root.addEventListener('click', event => {
        const el = event.target;
        if (!el.matches('[data-delete],[data-remove]')) return;
        const index = Number(el.closest('section').dataset.index);
        message('#changes');
        if (el.matches('[data-delete]')) {
            if (proposals[index].package && !confirm('¿Quitar la propuesta ' + (index + 1) + '?')) return;
            proposals.splice(index, 1);
        } else {
            const p = proposals[index];
            p.services = p.services.filter(row => row.id !== el.closest('tr').dataset.id);
            reconcile(p);
        }
        render();
    });
    $('#another').onclick = () => {
        proposals.push(blank());
        render();
        root.lastElementChild.querySelector('select').focus();
    };
    saveButtons.forEach(button => button.onclick = async () => {
        if (!result) return;
        saveButtons.forEach(b => b.disabled = true);
        root.inert = true;
        $('#another').disabled = true;
        try {
            const response = await post(config.save, {selection:selection(), ...config.origin, intent:button.dataset.save, fingerprint:result.fingerprint});
            location.assign(response.url);
        } catch (error) {
            root.inert = false;
            $('#another').disabled = proposals.length >= config.limit;
            saveButtons.forEach(b => b.disabled = false);
            message('#failure', error.message);
        }
    });
    const form = $('#validity form');
    form.onsubmit = async event => {
        event.preventDefault();
        const button = form.querySelector('button');
        button.disabled = true;
        try {
            const data = await post(form.action, {months:form.elements.months.value, revision:form.elements.revision.value}, 'PUT');
            form.elements.revision.value = data.revision;
            $('#validity span').textContent = data.months + (data.months === 1 ? ' mes' : ' meses');
            $('#validity').open = false;
            message('#changes', 'Vigencia actualizada para las próximas cotizaciones.');
            preview();
        } catch (error) {
            message('#changes', error.message);
        } finally {
            button.disabled = false;
        }
    };
    proposals.forEach(reconcile);
    render();
})();
