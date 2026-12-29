import '../shared/alpine.js';

// The browser puts typed text back after Back or a reload without telling Alpine. Tell it, so a page never
// shows one thing and works with another (a search box with text above an unfiltered list).
window.addEventListener('pageshow', event => {
    if (event.persisted) return;
    document.querySelectorAll('input, textarea, select').forEach(field => {
        if (![...field.attributes].some(({ name }) => name.startsWith('x-model'))) return;
        const chosen = field.matches('select, [type=checkbox], [type=radio]');
        if (field.type === 'radio' && !field.checked) return;
        field.dispatchEvent(new Event(chosen ? 'change' : 'input', { bubbles: true }));
    });
});

// A field with `data-needed` says in our own words, below the field, what is missing. The browser's own bubble
// speaks the language of the browser. The server still checks every value.
const reasonOf = field => document.getElementById(field.dataset.reason ?? `${field.id}-error`);
document.addEventListener('invalid', event => {
    const field = event.target;
    const reason = field.dataset.needed ? reasonOf(field) : null;
    if (!reason) return;
    event.preventDefault();
    reason.textContent = field.dataset.needed;
    reason.className = 'sf-field-error';
    reason.hidden = false;
    field.setAttribute('aria-invalid', 'true');
    if (field.form.querySelector(':invalid:not(fieldset)') === field) field.focus();
}, true);
document.addEventListener('input', ({ target: field }) => {
    if (!field.dataset?.needed) return;
    reasonOf(field).hidden = true;
    field.form.querySelectorAll(`[name="${field.name}"]`).forEach(same => same.removeAttribute('aria-invalid'));
});
