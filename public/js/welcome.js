(() => {
    'use strict';
    const hero = document.querySelector('.hero');
    const scene = hero.querySelector('.scene');
    const night = document.querySelector('#night');
    const motion = document.querySelector('#motion');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const menu = document.querySelector('#menu');
    const links = document.querySelector('#mobile-links');

    function setMenu(open) {
        links.hidden = !open;
        menu.setAttribute('aria-expanded', String(open));
    }
    menu.addEventListener('click', () => setMenu(links.hidden));
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) setMenu(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !links.hidden) {
            setMenu(false);
            menu.focus();
        }
    });
    matchMedia('(max-width:760px)').addEventListener('change', () => setMenu(false));

    night.addEventListener('click', () => {
        const active = document.body.classList.toggle('night');
        night.setAttribute('aria-pressed', String(active));
        night.querySelector('span').textContent = night.title = active ? 'Modo día' : 'Modo noche';
        night.setAttribute('aria-label', night.title);
    });
    motion.addEventListener('click', () => {
        const paused = document.body.classList.toggle('paused');
        motion.setAttribute('aria-pressed', String(paused));
        motion.title = paused ? 'Reanudar animaciones' : 'Pausar animaciones';
        motion.setAttribute('aria-label', motion.title);
    });
    hero.addEventListener('pointermove', event => {
        if (event.pointerType !== 'mouse' || reduced.matches || document.body.classList.contains('paused')) return;
        scene.style.setProperty('--x', (innerWidth / 2 - event.clientX) * .014 + 'px');
        scene.style.setProperty('--y', (innerHeight / 2 - event.clientY) * .012 + 'px');
    });
    function particles(selector, count, start, height, size) {
        const layer = scene.querySelector(selector);
        for (let i = 0; i < count; i++) {
            const dot = document.createElement('i');
            dot.style.left = Math.random() * 100 + '%';
            dot.style.top = start + Math.random() * height + '%';
            dot.style.width = dot.style.height = 1 + Math.random() * size + 'px';
            dot.style.animationDelay = -Math.random() * 10 + 's';
            dot.style.animationDuration = 4 + Math.random() * 6 + 's';
            layer.append(dot);
        }
    }
    particles('.stars', 85, 0, 48, 1.8);
    particles('.lights', 32, 69, 36, 4);

    const selectors = document.querySelector('.selectors');
    const demos = document.querySelectorAll('.spaces article');
    function showSpace(space) {
        for (const button of selectors.children) {
            button.setAttribute('aria-pressed', String(button.dataset.space === space));
        }
        for (const demo of demos) demo.hidden = demo.id !== 'demo-' + space;
    }
    selectors.hidden = false;
    showSpace('familia');
    for (const button of document.querySelectorAll('[data-space]')) {
        button.addEventListener('click', () => showSpace(button.dataset.space));
    }

    const people = document.querySelectorAll('[data-story]');
    for (const person of people) {
        person.addEventListener('click', () => {
            for (const node of people) node.setAttribute('aria-pressed', String(person === node));
            document.querySelector('blockquote').textContent = person.dataset.story;
        });
    }
    const list = document.querySelector('.checklist');
    function countTasks() {
        const count = list.querySelectorAll(':checked').length;
        const progress = list.querySelector('progress');
        progress.value = count;
        list.querySelector('output').value = count + ' de ' + progress.max;
    }
    list.addEventListener('change', countTasks);
    const costs = document.querySelector('#costs');
    const pesos = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', maximumFractionDigits: 0 });
    function balance() {
        document.querySelector('#expense').value = pesos.format(costs.valueAsNumber);
        document.querySelector('#total').value = pesos.format(8000 - costs.valueAsNumber);
    }
    costs.addEventListener('input', balance);
    window.addEventListener('pageshow', () => {
        countTasks();
        balance();
    });
})();
