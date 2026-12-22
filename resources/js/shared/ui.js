/*
 * Shared UI building blocks (dialog/sheet focus trap, clipboard copy, toast queue).
 *
 * Loaded before Alpine starts so `alpine:init` registers the behaviours in time.
 * Existing Alpine names (`ownerDialog`, `ownerCopyText`, `ownerToasts`, `ownerDialogBehaviour`)
 * are kept for backward compatibility across Blade views and tests.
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
                (this.focusables()[0] || panel).focus();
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
                (initial || []).forEach((toast) => this.add(toast.type, toast.message));
            },

            add(type, message, action = null) {
                if (!message) return;
                const id = ++this.nextId;
                this.toasts.push({ id, type: type || 'success', message: String(message), action });
                setTimeout(() => this.remove(id), action ? 10000 : 5000);
            },

            remove(id) {
                this.toasts = this.toasts.filter((toast) => toast.id !== id);
            },
        }));
    });
})();
