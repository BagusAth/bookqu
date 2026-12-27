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
