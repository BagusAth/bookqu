/*
 * Building blocks every role uses: dialog and sheet behaviour, forms that are sent once, copying a text and toasts.
 *
 * Loaded before Alpine starts, so `alpine:init` registers them in time, and before resources/js/owner/ui.js, which
 * extends the dialog behaviour. The names keep their `owner` prefix: views and tests use them.
 *
 *  - ownerDialog(id): focus moves into the dialog, Tab stays inside it, Escape closes it, and focus returns to the
 *    element that opened it. $dispatch('open-dialog', { id: 'my-dialog' }) opens it, close-dialog closes it.
 *  - ownerToasts(): window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: '…' } }))
 */
(function () {
    const FOCUSABLE = [
        'a[href]',
        'button:not([disabled])',
        'input:not([disabled]):not([type="hidden"])',
        'select:not([disabled])',
        'textarea:not([disabled])',
        '[tabindex]:not([tabindex="-1"])',
    ].join(',');

    const REFUSED = '[aria-invalid="true"]';

    // After a refused form: to the field that is wrong, or else to the message. Used by pages that send with fetch too.
    function showRefusal(root = document) {
        const seen = (selector) => Array.from(root.querySelectorAll(selector)).find((element) => element.getClientRects().length > 0 && !element.closest('[data-toasts]'));
        const target = seen(REFUSED) || seen('[data-field-error]') || seen('[role="alert"]');
        if (!target) return false;
        const box = target.getBoundingClientRect();
        if (box.top < 96 || box.bottom > window.innerHeight - 140) target.scrollIntoView({ block: 'center', behavior: 'instant' });
        if (target.matches('input, select, textarea, button')) target.focus({ preventScroll: true });
        return true;
    }
    window.showRefusal = showRefusal;

    function dialogBehaviour(id) {
        return {
            dialogId: id,
            open: false,
            returnTo: null,

            show(trigger) {
                this.returnTo = trigger instanceof HTMLElement ? trigger : document.activeElement;
                this.open = true;
                this.$nextTick(() => this.focusInside(0));
            },

            // The panel can still be hidden on the first tick (x-show on the panel itself), so retry shortly.
            // setTimeout rather than requestAnimationFrame: frames do not run while the tab is not painting.
            focusInside(attempt) {
                const panel = this.$refs.panel;
                if (!this.open || !panel) return;
                if (panel.getClientRects().length === 0) {
                    if (attempt < 60) setTimeout(() => this.focusInside(attempt + 1), 16);
                    return;
                }
                const items = this.focusables();
                const field = items.find((item) => item.matches(REFUSED)) || items.find((item) => item.matches('input, select, textarea'));
                (field || items[0] || panel).focus();
            },

            hide() {
                if (!this.open) return;
                this.open = false;
                this.$dispatch('dialog-closed', { id: this.dialogId });
                const target = this.returnTo;
                this.returnTo = null;
                if (target && typeof target.focus === 'function' && document.contains(target)) {
                    this.$nextTick(() => target.focus());
                }
            },

            focusables() {
                if (!this.$refs.panel) return [];
                return Array.from(this.$refs.panel.querySelectorAll(FOCUSABLE))
                    .filter((element) => element.getClientRects().length > 0);
            },

            trap(event) {
                if (event.key !== 'Tab') return;
                const items = this.focusables();
                if (items.length === 0) {
                    event.preventDefault();
                    this.$refs.panel?.focus();
                    return;
                }
                const first = items[0];
                const last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },

            onOpenEvent(event) {
                if (event.detail && event.detail.id === this.dialogId) this.show(event.detail.trigger);
            },

            onCloseEvent(event) {
                if (!event.detail || !event.detail.id || event.detail.id === this.dialogId) this.hide();
            },
        };
    }

    // A form that leaves the page is sent once: a second click while it is on its way does nothing.
    window.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || form.method !== 'post' || form.target === '_blank') return;
        if (form.dataset.sent) {
            event.preventDefault();
            return;
        }
        form.dataset.sent = '1';
        setTimeout(() => delete form.dataset.sent, 8000);
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach((form) => delete form.dataset.sent));

    // Shared with components that extend the dialog behaviour in their own x-data (confirm dialog).
    window.ownerDialogBehaviour = dialogBehaviour;

    document.addEventListener('alpine:init', () => {
        window.Alpine.data('ownerDialog', (id) => dialogBehaviour(id));

        // BQ-142: copy a ready-made text (promotion materials) with a toast as feedback.
        window.Alpine.data('ownerCopyText', (text) => ({
            copied: false,

            async copy() {
                try {
                    await navigator.clipboard.writeText(text);
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 2000);
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: 'Teks disalin.' } }));
                } catch (error) {
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: 'Teks tidak dapat disalin. Salin secara manual.' } }));
                }
            },
        }));

        window.Alpine.data('ownerToasts', (initial) => ({
            toasts: [],
            nextId: 0,

            init() {
                (initial || []).forEach((toast) => {
                    if (!toast.field) return this.add(toast.type, toast.message);
                    // Wait for a dialog or form that opens again, then look whether the message is on the page already.
                    setTimeout(() => {
                        const written = Array.from(document.querySelectorAll('[data-field-error], [role="alert"], .text-bq-danger'))
                            .some((element) => element.getClientRects().length > 0 && element.textContent.includes(toast.message));
                        if (!written) this.add(toast.type, toast.message);
                        showRefusal();
                    }, 250);
                });
            },

            add(type, message, action = null) {
                if (!message) return;
                const id = ++this.nextId;
                const kind = type || 'success';
                // The first sentence is the message; anything after it is the detail below.
                const [, title, detail] = String(message).trim().match(/^(.+?[.!?])\s+(\S.*)$/s) || [null, String(message).trim(), ''];
                this.toasts.push({ id, type: kind, title: title.replace(/\.$/, ''), detail: detail.replace(/\.$/, ''), action });
                if (kind === 'success') setTimeout(() => this.remove(id), action ? 10000 : 6000);
            },

            remove(id) {
                this.toasts = this.toasts.filter((toast) => toast.id !== id);
            },
        }));
    });
})();
