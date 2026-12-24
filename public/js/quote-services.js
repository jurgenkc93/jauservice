// Same compatibility checks for the public wizard and the administrative table.
window.quoteServices = function (product, variant, selected, external) {
    const entries = Object.entries;
    const services = () => product?.services || {};
    const included = s => s.state === 'included' || (s.publication && variant?.published);
    const optional = s => s?.state === 'optional' && !included(s);
    const active = id => selected.has(id) || (services()[id] && !optional(services()[id]));
    const hasPublication = () => variant?.published || entries(services()).some(([id, s]) => s.publication && active(id));
    const allowExternal = () => !hasPublication() && Object.values(services()).some(s => s.needsSite);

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

    return {included, optional, active, hasPublication, allowExternal, blocked};
};
