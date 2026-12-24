(() => {
    'use strict';
    const $ = selector => document.querySelector(selector);
    const config = JSON.parse($('#config').textContent);
    const {packages, families, creditRange} = config.catalog;
    const prior = config.selection;
    const escape = value => String(value ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#39;');
    const entries = Object.entries;
    const steps = ['¿Qué necesitas?', 'Elige tu paquete y modalidad', 'Personaliza tu paquete', 'Revisa tu cotización'];
    const options = $('#options');
    const selected = new Map((prior?.services || []).map(row => [row.id, Number(row.quantity)]));
    let family = prior?.family || '', pkg = prior?.package || '', mode = prior?.mode || '';
    let external = !!prior?.external, diagnostic = prior?.diagnostic || '';
    let step = 0, result = null, saving = false, serial = 0, timer;
    const product = () => packages[pkg];
    const variant = () => product()?.modes[mode];
    const services = () => product()?.services || {};
    const included = s => s.state === 'included' || (s.publication && variant()?.published);
    const optional = s => s?.state === 'optional' && !included(s);
    const active = id => selected.has(id) || (services()[id] && !optional(services()[id]));
    const hasPublication = () => variant()?.published || entries(services()).some(([id, s]) => s.publication && active(id));
    const allowExternal = () => !hasPublication() && Object.values(services()).some(s => s.needsSite);
    const selection = () => ({family, package: pkg, mode, external, diagnostic: diagnostic || null,
        services: Array.from(selected, ([id, quantity]) => ({id, quantity}))});
    const price = v => escape(v || 'Pendiente de cotización');
    const inform = (el, message) => {
        el.textContent = message;
        el.hidden = !message;
    };

    function blocked(id, s) {
        if (external && s.publication) return 'Ya indicaste que publicarás por tu cuenta.';
        if (s.needsSite && !hasPublication() && !external) return 'Requiere un sitio publicado o por publicar.';
        for (const need of s.requires) {
            if (!active(need)) return 'Requiere ' + (services()[need]?.name || 'un servicio no disponible') + '.';
        }
        for (const [key, other] of entries(services())) {
            if (key === id || !active(key)) continue;
            if (s.excludes.includes(key) || other.excludes.includes(id) ||
                (s.group === 'maintenance' && other.group === 'maintenance')) {
                return 'Incompatible con ' + other.name + '.';
            }
        }
        return '';
    }

    function prune() {
        const removed = [];
        for (const [id, count] of selected) {
            const s = services()[id];
            if (!optional(s) || (!s.multiple && count !== 1)) {
                selected.delete(id);
                removed.push(id);
            }
        }
        if (external && !allowExternal()) {
            external = false;
            removed.push('publicación externa');
        }
        if (diagnostic && (!product()?.development || !creditRange)) {
            diagnostic = '';
            removed.push('diagnóstico');
        }
        // Removing a prerequisite may invalidate further dependent choices.
        let changed;
        do {
            changed = false;
            for (const id of selected.keys()) {
                if (blocked(id, services()[id])) {
                    selected.delete(id);
                    removed.push(id);
                    changed = true;
                }
            }
        } while (changed);
        if (removed.length) {
            const names = removed.map(id => Object.values(packages).find(p => p.services[id])?.services[id].name || id);
            inform($('#changes'), 'Retiramos las opciones que ya no corresponden al proyecto · ' + names.join(', '));
        }
    }

    function choice(data, title, detail, amount, selected, number) {
        return '<button class="choice" ' + data + ' aria-pressed="' + selected + '"><i aria-hidden="true">' +
            (selected ? '✓' : number) + '</i><span><strong>' + escape(title) + '</strong><small>' + escape(detail) +
            '</small>' + (amount ? '<em>' + amount + '</em>' : '') + '</span></button>';
    }

    function packagesView() {
        return entries(packages).filter(([, p]) => p.family === family).map(([id, p], index) => {
            const modes = entries(p.modes).map(([key, m]) => choice(
                'data-package="' + escape(id) + '" data-mode="' + escape(key) + '"',
                p.name + (m.name ? ' · ' + m.name : ''), p.result,
                price(m.price) + (p.term ? ' · ' + escape(p.term) : ''), pkg === id && mode === key, index + 1
            )).join('');
            return modes + '<details><summary>Alcance de ' + escape(p.name) + '</summary><p>' +
                escape(p.scope) + '</p><p>' + escape(p.modeDetail) + '</p></details>';
        }).join('') || '<p>Sin paquetes disponibles en esta categoría.</p>';
    }

    function servicesView() {
        const rows = entries(services());
        let html = '<p>' + escape(product().name + ' · ' + (variant().name || variant().price || 'Bajo cotización')) + '</p>';
        if (variant().published) html += '<p>La publicación inicial ya está incluida.</p>';
        if (product().development && creditRange) {
            html += '<label>Diagnóstico técnico ya pagado en MXN (opcional)<input type="number" id="diagnostic" min="' +
                creditRange.min / 100 + '" max="' + creditRange.max / 100 + '" step=".01" value="' +
                escape(diagnostic) + '"></label><p>Si ya pagaste el diagnóstico (' +
                price(packages['sistemas/diagnostico'].modes.base?.price) + '), se descuenta una sola vez del desarrollo, sujeto a comprobación.</p>';
        }
        if (allowExternal()) {
            html += '<label class="tick"><input id="external" type="checkbox"' + (external ? ' checked' : '') +
                '>Mi sitio ya está publicado o lo publicaré por mi cuenta.</label>';
        }
        if (!rows.length && !product().development) html += '<p>Este paquete no requiere elegir adicionales. Puedes continuar al resumen.</p>';
        for (const group of new Set(rows.map(([, s]) => s.group))) {
            const items = rows.filter(([, s]) => s.group === group);
            html += '<h3>' + escape(group === 'extras' ? 'Servicios adicionales' : items[0][1].label) + '</h3>';
            for (const [id, s] of items) {
                const checked = selected.has(id);
                const reason = blocked(id, s);
                const amount = included(s) ? 'Incluido' : escape(s.unit) + ' · ' + escape(s.periodLabel);
                if (!optional(s)) {
                    html += '<p><strong>' + escape(s.name) + '</strong> · ' + (included(s) ? '' : 'Obligatorio · ') + amount +
                        '<small>' + escape(s.detail) + '</small></p>';
                    continue;
                }
                html += '<div><label class="choice"><input type="checkbox" data-service="' + escape(id) + '"' +
                    (checked ? ' checked' : reason ? ' disabled' : '') + '><span><strong>' + escape(s.name) +
                    '</strong><small>' + escape(s.detail) + '</small><em>' + amount + '</em>' +
                    (reason ? '<small>' + escape(reason) + '</small>' : '') + '</span></label>';
                if (checked && s.multiple) {
                    html += '<label class="quantity">Cantidad<input type="number" data-count="' + escape(id) +
                        '" min="1" max="999" required value="' + selected.get(id) + '"></label>';
                }
                html += '</div>';
            }
        }
        if (family === 'sitios') html += '<p>La conexión usa un dominio existente. La gestión se cotiza aparte. La adquisición o renovación se paga directamente al registrador.</p>';
        return html;
    }

    function summary() {
        if (!result) return '';
        return '<p>' + escape(result.kind) + ' · ' + escape(result.family) + '</p>' +
            result.lines.map(line => '<div class="item"><strong>' + escape(line.name) + ' · ' + escape(line.text) +
                '</strong><small>' + escape(line.label) + ' · ' + line.quantity + ' × ' + escape(line.unit) +
                '</small><small>' + escape(line.detail) + '</small></div>').join('') +
            '<h3>Alcance y condiciones</h3>' + result.terms.map(term => '<p class="term">' + escape(term) + '</p>').join('') +
            '<p>Vigencia de ' + result.months + (result.months === 1 ? ' mes calendario' : ' meses calendario') +
            ' desde la emisión. Al emitir podrás descargar el PDF.' +
            (result.estimate ? ' Se requiere confirmar la propuesta antes de contratar.' : '') + '</p>';
    }

    function controls() {
        const enabled = [!!family, !!variant(), !!result, !!result];
        document.querySelectorAll('[data-step]').forEach((button, i) => {
            button.disabled = saving || (i > 0 && !enabled[i - 1]);
            if (i === step) button.setAttribute('aria-current', 'step');
            else button.removeAttribute('aria-current');
        });
        $('#back').hidden = !step;
        $('#back').disabled = saving;
        $('#draft').hidden = step !== 3;
        $('#next').disabled = $('#draft').disabled = saving || !enabled[step];
        $('#next').textContent = step < 3 ? 'Continuar →' : result?.estimate ? 'Emitir estimación' : 'Emitir cotización';
    }

    function render(focus = false) {
        $('#question').textContent = steps[step];
        options.innerHTML = [
            () => entries(families).map(([id, f], i) => choice('data-family="' + escape(id) + '"', f.name, f.goal, '', id === family, i + 1)).join(''),
            packagesView, servicesView, summary
        ][step]();
        controls();
        if (focus) {
            $('#question').focus({preventScroll: true});
            $('.steps').scrollIntoView({block: 'start'});
        }
    }

    async function post(url, data) {
        const response = await fetch(url, {
            method: 'POST', headers: {'Content-Type':'application/json', Accept:'application/json',
                'X-CSRF-TOKEN': $('meta[name=csrf-token]').content}, body: JSON.stringify(data)
        });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(response.status === 429 ? 'Espera un minuto y vuelve a intentarlo.' :
            response.status >= 500 ? 'El cálculo no está disponible. Intenta de nuevo.' :
            Object.values(body.errors || {})[0]?.[0] || body.message || 'Recarga la página para continuar.');
        return body;
    }

    function calculate() {
        const request = ++serial;
        clearTimeout(timer);
        result = null;
        controls();
        inform($('#failure'), '');
        const totals = $('#totals');
        if (!variant()) {
            totals.innerHTML = '<p>Elige un paquete para ver los importes por periodicidad.</p>';
            return;
        }
        const invalid = options.querySelector('input:invalid');
        if (invalid && step === 2) {
            totals.textContent = 'Revisa tu selección.';
            inform($('#failure'), invalid.id === 'diagnostic' ?
                'El diagnóstico debe estar dentro del rango indicado, con hasta dos decimales.' :
                'Usa una cantidad entera entre 1 y 999.');
            return;
        }
        totals.textContent = 'Calculando…';
        timer = setTimeout(async () => {
            try {
                const data = await post(config.calculate, {selection: selection()});
                if (request !== serial) return;
                result = data;
                totals.innerHTML = '<p>' + escape(data.title) + ' · ' + escape(data.kind) + '</p>' +
                    Object.values(data.totals).map(t => '<div class="sum"><span>' + escape(t.label) +
                        '</span><strong>' + escape(t.text) + '</strong></div>').join('');
                controls();
            } catch (e) {
                if (request !== serial) return;
                totals.textContent = 'Revisa tu selección.';
                inform($('#failure'), e.message);
            }
        }, 140);
    }

    async function save(intent) {
        if (!result || saving) return;
        saving = true;
        controls();
        try {
            const data = await post(config.save, {...config.origin, selection: selection(), intent, fingerprint: result.fingerprint});
            location.assign(data.url);
        } catch (e) {
            saving = false;
            controls();
            inform($('#failure'), e.message);
        }
    }

    function go(index) {
        step = index;
        render(true);
    }
    document.querySelectorAll('[data-step]').forEach(btn => btn.onclick = () => go(Number(btn.dataset.step)));
    $('#back').onclick = () => go(step - 1);
    $('#next').onclick = () => step === 3 ? save('issue') : go(step + 1);
    $('#draft').onclick = () => save('draft');
    options.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const resetPackage = button.dataset.family && pkg;
        if (button.dataset.family && family !== button.dataset.family) {
            family = button.dataset.family;
            pkg = mode = '';
        } else if (button.dataset.package) {
            pkg = button.dataset.package;
            mode = button.dataset.mode;
        } else return;
        inform($('#changes'), resetPackage ? 'Al cambiar de categoría, retiramos el paquete anterior. Elige uno nuevo.' : '');
        prune();
        calculate();
        render();
        options.querySelector('[aria-pressed=true]')?.focus({preventScroll:true});
    });
    options.addEventListener('change', ({target}) => {
        if (target.id === 'external') external = target.checked;
        else if (target.dataset.service) {
            if (target.checked) selected.set(target.dataset.service, 1);
            else selected.delete(target.dataset.service);
        } else return;
        inform($('#changes'), '');
        prune();
        const selector = target.id ? '#external' : '[data-service="' + CSS.escape(target.dataset.service) + '"]';
        render();
        calculate();
        options.querySelector(selector)?.focus({preventScroll:true});
    });
    options.addEventListener('input', ({target}) => {
        if (target.dataset.count) selected.set(target.dataset.count, Number(target.value));
        else if (target.id === 'diagnostic') diagnostic = target.validity.badInput ? '?' : target.value;
        else return;
        calculate();
    });
    if (prior) {
        if (!families[family]) family = '';
        if (!family || product()?.family !== family || !variant()) {
            pkg = mode = '';
            inform($('#changes'), 'El paquete o la modalidad ya no están disponibles. Elige una opción vigente.');
        }
        prune();
        step = variant() ? 2 : family ? 1 : 0;
    }
    render();
    calculate();
})();
