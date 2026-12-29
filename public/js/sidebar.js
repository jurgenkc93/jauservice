(() => {
    const sidebar = document.querySelector('body > .sidebar');
    const nav = sidebar.querySelector('nav');
    // Keep the current link visible without moving the document or losing a deep link.
    function reveal() {
        const active = nav.querySelector('a.active');
        if (!active) return;
        nav.querySelectorAll('a[aria-current]').forEach(link => link.removeAttribute('aria-current'));
        active.setAttribute('aria-current', 'page');
        const link = active.getBoundingClientRect();
        const strip = nav.getBoundingClientRect();
        if (link.left < strip.left || link.right > strip.right) {
            nav.scrollLeft += link.left - strip.left - (strip.width - link.width) / 2;
        }
        const panel = sidebar.getBoundingClientRect();
        // El estudio ocupa la parte superior del menú y tiene su propia navegación.
        if (sidebar.querySelector('#studio-menu')) return;
        if (link.top < panel.top || link.bottom > panel.bottom) {
            sidebar.scrollTop += link.top - panel.top - (panel.height - link.height) / 2;
        }
    }
    new MutationObserver(reveal).observe(nav, {subtree:true, attributes:true, attributeFilter:['class']});
    new ResizeObserver(reveal).observe(nav);
    document.fonts.ready.then(reveal);
    reveal();
})();
