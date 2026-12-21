// The preview is sandboxed. The parent binds the same simulation used by the public demo.
function bindExampleContact(doc) {
    const form = doc.querySelector('[data-example-contact]');
    if (!form) return;
    const response = form.querySelector('[role=status]');
    form.addEventListener('invalid', () => response.hidden = true, true);
    form.addEventListener('input', event => {
        response.hidden = true;
        event.target.setCustomValidity('');
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        for (const input of form.querySelectorAll('input, textarea')) {
            input.setCustomValidity(input.value.trim() ? '' : 'Escribe un valor de ejemplo.');
        }
        if (!form.reportValidity()) return;
        form.reset();
        response.hidden = false;
    });
}
bindExampleContact(document);
