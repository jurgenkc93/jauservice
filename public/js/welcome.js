(() => {
    'use strict';
    const all = selector => Array.from(document.querySelectorAll(selector));
    const families = all('.family');
    const projectForm = document.querySelector('#formulario-proyecto');
    if (projectForm && window.fetch && window.FormData) {
        const button = projectForm.querySelector('button[type="submit"]');
        const label = button.querySelector('span');
        const idleText = label.textContent;
        const success = projectForm.querySelector('.form-success');
        const failure = projectForm.querySelector('.form-error');
        const restore = () => {
            button.disabled = false;
            label.textContent = idleText;
        };
        const showError = message => {
            failure.textContent = message;
            failure.hidden = false;
        };
        projectForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (button.disabled) return;
            button.disabled = true;
            label.textContent = 'Enviando…';
            success.hidden = failure.hidden = true;
            for (const error of projectForm.querySelectorAll('.field-error')) error.remove();
            for (const field of projectForm.querySelectorAll('[aria-invalid]')) {
                field.removeAttribute('aria-invalid');
                field.removeAttribute('aria-describedby');
            }
            try {
                const response = await fetch(projectForm.action, {
                    method: 'POST', body: new FormData(projectForm),
                    headers: {Accept: 'application/json'}, redirect: 'error',
                });
                const data = await response.json().catch(() => ({}));
                if (response.ok && data.sent === true) {
                    for (const field of projectForm.querySelectorAll('[required]')) field.value = '';
                    success.hidden = false;
                } else if (response.status === 422 && data.errors) {
                    for (const field of projectForm.querySelectorAll('[required]')) {
                        const message = data.errors[field.name]?.[0];
                        if (!message) continue;
                        const error = document.createElement('p');
                        error.id = field.id + '-error';
                        error.className = 'field-error';
                        error.textContent = message;
                        field.after(error);
                        field.setAttribute('aria-invalid', 'true');
                        field.setAttribute('aria-describedby', error.id);
                    }
                    showError('Revisa los campos marcados.');
                } else if (response.status === 419) {
                    showError('La sesión venció. Copia tu mensaje y recarga la página antes de enviarlo.');
                } else if ([429, 503].includes(response.status) && data.message) {
                    showError(data.message);
                } else {
                    showError('No pudimos confirmar el envío. Inténtalo más tarde o escríbenos por WhatsApp.');
                }
            } catch {
                showError('Se perdió la conexión. Conservamos tu mensaje en el formulario.');
            } finally {
                restore();
            }
        });
        window.addEventListener('pageshow', restore);
    }

    function filter(family) {
        for (const section of families) section.hidden = !!family && family !== section.id;
        for (const link of all('.filters a')) {
            if ((link.dataset.family || null) === family) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        }
        for (const link of all('.show-all')) link.hidden = !family;
    }

    function followHash() {
        const id = location.hash.slice(1);
        if (families.some(section => section.id === id)) filter(id);
        else if (id === 'paquetes' || !id) filter(null);
    }
    for (const link of all('[data-family], [data-all], .top a[href="#paquetes"]')) {
        link.addEventListener('click', () => filter(link.dataset.family || null));
    }
    window.addEventListener('hashchange', followHash);
    followHash();

    const links = all('.top nav a');
    const sections = links.map(link => document.querySelector(link.hash));
    function trackSection() {
        const atEnd = scrollY + innerHeight >= document.documentElement.scrollHeight - 2;
        const current = atEnd ? sections.at(-1) : sections.filter(s => s.getBoundingClientRect().top < innerHeight * .35).at(-1);
        links.forEach((link, index) => {
            if (sections[index] === current) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    }
    window.addEventListener('scroll', trackSection, {passive:true});
    window.addEventListener('resize', trackSection);
    trackSection();

    if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const reveal = new IntersectionObserver(entries => {
            for (const entry of entries) if (entry.isIntersecting) {
                entry.target.classList.add('arrive');
                reveal.unobserve(entry.target);
            }
        });
        for (const element of all('.path, #catalog-title, .family-title, .package, .contact h2')) reveal.observe(element);
    }
})();
