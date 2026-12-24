/*
 * One warning for every long owner form: leaving the page while a change is not saved asks first.
 *
 * Put `data-guard` on the form. Its fields are compared with how they stood when the owner started, so undoing a change
 * by hand is no change. `data-guard="edited"` is for a form the server refused: what it shows is not saved yet.
 * A form that keeps its own state says so with x-bind:data-dirty="(…).toString()".
 * A link with `data-discard` ("Batalkan perubahan") is the answer already, so it does not ask again.
 *
 * Links ask in the shared confirm dialog. Closing the tab, reloading and the back button can only use the browser's own question.
 */
const start = new WeakMap();
let touched = false;
let leaving = false;

const forms = () => Array.from(document.querySelectorAll('form[data-guard]'));

function values(form) {
    return JSON.stringify(Array.from(new FormData(form))
        .filter(([name]) => name !== '_token')
        .map(([name, value]) => [name, value instanceof File ? value.name + ':' + value.size : value]));
}

function isDirty(form) {
    if (form.dataset.dirty !== undefined) return form.dataset.dirty === 'true';
    if (form.dataset.guard === 'edited') return true;
    return start.has(form) && start.get(form) !== values(form);
}

const unsaved = () => !leaving && forms().some(isDirty);
const remember = () => forms().forEach((form) => start.set(form, values(form)));

// Alpine fills some fields while it starts, so the starting point is taken after that and once more at the first touch.
document.addEventListener('alpine:initialized', () => setTimeout(() => { if (!touched) remember(); }, 0));
for (const type of ['pointerdown', 'keydown', 'focusin']) {
    document.addEventListener(type, (event) => {
        if (touched || !event.isTrusted) return;
        touched = true;
        remember();
    }, true);
}

// Runs after the page's own handlers: a link that opens the dock has stopped its click by then.
window.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if ((link.target && link.target !== '_self') || link.hasAttribute('download')) return;
    const target = new URL(link.href, window.location.href);
    if (!target.protocol.startsWith('http')) return;
    if (target.hash && target.href.split('#')[0] === window.location.href.split('#')[0]) return;
    if (!unsaved()) return;
    if (link.hasAttribute('data-discard')) {
        leaving = true;
        return;
    }
    event.preventDefault();
    window.dispatchEvent(new CustomEvent('open-confirm', {
        detail: {
            title: 'Buang perubahan?',
            message: 'Perubahan di halaman ini belum disimpan.',
            confirmText: 'Buang perubahan',
            cancelText: 'Lanjut mengisi',
            trigger: link,
            action() {
                leaving = true;
                window.location.assign(target.href);
            },
        },
    }));
});

window.addEventListener('beforeunload', (event) => {
    if (!unsaved()) return;
    event.preventDefault();
    event.returnValue = true;
});

// Sending the form is not leaving it. A preview in a new tab saves nothing.
window.addEventListener('submit', (event) => {
    if (event.defaultPrevented || !event.target.matches('form[data-guard]')) return;
    if ((event.submitter?.getAttribute('formtarget') || event.target.target) === '_blank') return;
    leaving = true;
    // The request never left (offline, or a stopped load): the changes are still here.
    setTimeout(() => { leaving = false; }, 8000);
});
// A form saved in the background announces it before it reloads the page.
window.addEventListener('owner-saved', () => { leaving = true; });
window.addEventListener('pageshow', () => { leaving = false; });
