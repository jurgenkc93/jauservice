(() => {
    'use strict';
    const all = selector => Array.from(document.querySelectorAll(selector));
    const families = all('.family');
    const projectForm = document.querySelector('#formulario-proyecto');
    if (projectForm) {
        const button = projectForm.querySelector('button[type="submit"]');
        const label = button.querySelector('span');
        const idleText = label.textContent;
        projectForm.addEventListener('submit', () => {
            button.disabled = true;
            label.textContent = 'Enviando…';
        });
        window.addEventListener('pageshow', () => {
            button.disabled = false;
            label.textContent = idleText;
        });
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
