/*
 * Owner portal building blocks (BQ-129, owner-portal.md §9).
 *
 * Loaded before Alpine starts and after resources/js/shared/ui.js (dialog, toasts, copying a text). Provides:
 *  - ownerPanel(kind): the single booking/customer panel. Any entry point opens it with
 *      $dispatch('open-booking-panel', { url: '<json url>' })
 *      $dispatch('open-customer-panel', { url: '<json url>' })
 *    The JSON contract is documented in the panel components; values are rendered with
 *    x-text only, never as HTML. Both open in the dock (x-owner.dock): a column beside the page from
 *    1200 px, the whole content area below that. The address keeps the open record (#booking-12), so
 *    the back button and a reload work.
 *  - ownerDock(id): the same dock for other content, opened with open-dialog.
 */
import './unsaved.js';

(function () {
    const dialogBehaviour = (id) => window.ownerDialogBehaviour(id);
    const besidePage = window.matchMedia('(min-width: 75rem)');
    let pageScroll = 0;

    function dockBehaviour(id) {
        return {
            ...dialogBehaviour(id),

            show(trigger, { quiet = false } = {}) {
                if (trigger instanceof HTMLElement && !this.$refs.panel?.contains(trigger)) this.returnTo = trigger;
                if (!this.open) {
                    window.dispatchEvent(new CustomEvent('dock-opening', { detail: { id } }));
                    if (!document.body.dataset.dock) pageScroll = window.scrollY;
                    this.open = true;
                    document.body.dataset.dock = 'open';
                }
                if (!besidePage.matches) window.scrollTo(0, 0);
                if (!quiet) this.$nextTick(() => this.$refs.heading?.focus({ preventScroll: true }));
            },

            // Another dock takes the column.
            yieldTo(event) {
                if (event.detail.id === id || !this.open) return;
                this.open = false;
                this.returnTo = null;
            },

            hide() {
                if (!this.open) return;
                this.open = false;
                delete document.body.dataset.dock;
                const target = this.returnTo;
                this.returnTo = null;
                this.$dispatch('dialog-closed', { id });
                this.$nextTick(() => {
                    if (document.body.dataset.dock) return;
                    if (!besidePage.matches) window.scrollTo(0, pageScroll);
                    if (target && document.contains(target)) target.focus({ preventScroll: true });
                });
            },

            back() {
                this.hide();
            },
        };
    }

    // The first letters of the first two words; brackets and other signs do not count (App\Support\Initials).
    const initialsOf = (name) => (String(name || '').match(/[\p{L}\p{N}][^\s]*/gu) || ['?']).slice(0, 2).map((word) => [...word][0]).join('').toUpperCase();

    // Marks the row whose record the dock shows.
    function markOpenRow(url) {
        document.querySelectorAll('[data-dock-row]').forEach((row) => row.toggleAttribute('data-selected', url !== null && row.dataset.dockRow === url));
    }
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('ownerDock', (id) => ({
            ...dockBehaviour(id),
            init() {
                this.onHistory = () => this.hide();
                window.addEventListener('popstate', this.onHistory);
            },
            destroy() {
                window.removeEventListener('popstate', this.onHistory);
            },
        }));

        window.Alpine.data('ownerMenu', () => ({
            open: false,

            items() {
                return Array.from(this.$refs.items.querySelectorAll('[role="menuitem"]:not([disabled]):not([aria-disabled="true"])'))
                    .filter((item) => item.getClientRects().length > 0);
            },

            show(last = false) {
                this.open = true;
                this.$nextTick(() => {
                    // Open upwards when the space below, minus the phone navigation, is too small.
                    const menu = this.$refs.items;
                    menu.classList.remove('bq-menu-up');
                    menu.style.maxHeight = menu.style.overflowY = '';
                    const nav = document.getElementById('owner-bottom-nav')?.getBoundingClientRect();
                    const floor = nav && nav.height > 0 ? nav.top - 24 : window.innerHeight;
                    const box = menu.getBoundingClientRect();
                    if (box.bottom > floor) {
                        const trigger = this.$refs.trigger.getBoundingClientRect();
                        const [above, below] = [trigger.top - 72, floor - trigger.bottom];
                        menu.classList.toggle('bq-menu-up', above > box.height || above > below);
                        // On a very short screen neither side has room: the menu scrolls instead of going behind the navigation.
                        const room = Math.max(above, below) - 8;
                        if (box.height > room) Object.assign(menu.style, { maxHeight: Math.max(room, 96) + 'px', overflowY: 'auto' });
                    }
                    this.focusItem(last);
                });
            },

            close(restoreFocus = false) {
                if (!this.open) return;
                this.open = false;
                if (restoreFocus) this.$refs.trigger.focus();
            },

            leave(event) {
                if (!this.$refs.items.contains(event.relatedTarget)) this.close();
            },

            focusItem(last = false) {
                this.items().at(last ? -1 : 0)?.focus();
            },

            move(direction) {
                const items = this.items();
                const index = items.indexOf(document.activeElement);
                if (items.length) items[(index + direction + items.length) % items.length].focus();
            },
        }));

        // A form that opens in its place on the page (x-owner.inline-form).
        window.Alpine.data('ownerInline', (id, open) => ({
            ...dialogBehaviour(id),
            open,

            init() {
                if (open) this.$nextTick(() => this.reveal(0));
            },

            show(trigger) {
                this.returnTo = trigger instanceof HTMLElement ? trigger : document.activeElement;
                this.open = true;
                this.$nextTick(() => this.reveal(0));
            },

            // The form can still be hidden on the first tick, and a smooth scroll stops when the focus moves (Safari):
            // wait until it is there, put its head in view at once, then focus the field that is wrong or the first one.
            reveal(attempt) {
                const panel = this.$refs.panel;
                if (!this.open || !panel) return;
                if (panel.getClientRects().length === 0) {
                    if (attempt < 60) setTimeout(() => this.reveal(attempt + 1), 16);
                    return;
                }
                const box = panel.getBoundingClientRect();
                if (box.top < 72 || box.bottom > window.innerHeight - 72) panel.scrollIntoView({ block: 'start', behavior: 'instant' });
                const items = this.focusables();
                const refused = items.find((item) => item.matches('[aria-invalid="true"]'));
                (refused || items.find((item) => item.matches('input, select, textarea')) || items[0])?.focus({ preventScroll: !refused });
            },
        }));

        // Halaman Booking, Tampilan: the phone preview follows every choice; `dirty` shows the save bar.
        window.Alpine.data('ownerAppearance', ({ look, savedLook, images, templates, shapes, surfaces, colors, automaticPattern, colorsUrl }) => ({
            look, images, templates, shapes, surfaces, colors, automaticPattern, colorsUrl,
            saved: JSON.stringify(savedLook),
            get dirty() { return JSON.stringify(this.look) !== this.saved; },
            undo() { this.look = JSON.parse(this.saved); },
            image(id) { return this.images.find((item) => String(item.id) === String(id))?.url ?? null; },
            get pattern() { return this.look.header_pattern === 'auto' ? this.automaticPattern : this.look.header_pattern; },
            get template() {
                const match = Object.entries(this.templates).find(([, item]) => item.button_style === this.look.button_style && item.card_style === this.look.card_style && item.font_family === this.look.font_family);
                return match ? match[0] : 'custom';
            },
            applyTemplate(key) {
                const { button_style, card_style, font_family } = this.templates[key];
                Object.assign(this.look, { button_style, card_style, font_family });
            },
            get hex() { return /^#[0-9a-f]{6}$/i.test(this.look.theme_color) ? this.look.theme_color : null; },
            get colorNote() { return this.hex ? this.colors.note : 'Tulis kode warna seperti #0F766E.'; },
            // The server works out the colours, so this preview and the storefront never differ.
            init() {
                this.known = { [this.look.theme_color.toUpperCase()]: this.colors };
                this.$watch('hex', () => {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.loadColors(), 120);
                });
            },
            async loadColors() {
                const hex = this.hex?.toUpperCase();
                if (!hex) return;
                if (!this.known[hex]) {
                    const response = await fetch(this.colorsUrl + '?color=' + encodeURIComponent(hex), { headers: { Accept: 'application/json' } }).catch(() => null);
                    if (!response?.ok) return;
                    this.known[hex] = await response.json();
                }
                if (this.hex?.toUpperCase() === hex) this.colors = this.known[hex];
            },
            get previewStyle() {
                const shape = this.shapes[this.look.button_style] || this.shapes.rounded;
                const surface = this.surfaces[this.look.card_style] || this.surfaces.elevated;
                const font = String(this.look.font_family).replace(/[^A-Za-z ]/g, '');
                return [
                    this.colors.style.replace(/;$/, ''),
                    '--sf-radius-control:' + shape.control, '--sf-radius-tile:' + shape.tile, '--sf-radius-area:' + shape.area,
                    '--sf-radius-chip:' + shape.chip, '--sf-radius-card:' + shape.card, '--sf-radius-card-small:' + shape.cardSmall,
                    '--sf-shadow-card:' + surface.card, '--sf-shadow-raised:' + surface.raised,
                    'font-family:' + JSON.stringify(font) + ',system-ui,sans-serif',
                ].join(';');
            },
        }));

        // Gallery: choose or drop one picture, see it, then send it.
        window.Alpine.data('ownerGalleryUpload', (maxBytes) => ({
            file: null, preview: null, problem: '', over: false, sending: false,
            pick(files) {
                const file = files?.[0];
                if (!file) return;
                if (this.preview) URL.revokeObjectURL(this.preview);
                this.file = this.preview = null;
                if (!['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type)) this.problem = 'File ini bukan gambar JPG, PNG, WEBP, atau GIF.';
                else if (file.size > maxBytes) this.problem = 'Gambar ini lebih besar dari 10 MB. Kecilkan dulu, lalu coba lagi.';
                else { this.problem = ''; this.file = file; this.preview = URL.createObjectURL(file); }
                if (this.problem) this.$refs.file.value = '';
            },
            drop(event) {
                this.over = false;
                if (!event.dataTransfer.files.length) return;
                this.$refs.file.files = event.dataTransfer.files;
                this.pick(event.dataTransfer.files);
                this.$dispatch('open-dialog', { id: 'unggah' });
            },
            get size() {
                if (!this.file) return '';
                const [amount, unit, digits] = this.file.size < 1048576 ? [Math.max(1, this.file.size / 1024), ' KB', 0] : [this.file.size / 1048576, ' MB', 1];
                return new Intl.NumberFormat('id-ID', { maximumFractionDigits: digits }).format(amount) + unit;
            },
        }));

        // Create or change a promo: the ticket follows the fields.
        window.Alpine.data('ownerPromoForm', (initial) => ({
            ...initial,
            rupiah: (amount) => 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(Number(amount) || 0)),
            get discount() {
                const amount = Number(this.amount) || 0;
                if (!amount) return 'Isi nilainya';
                return this.type === 'percentage' ? 'Diskon ' + new Intl.NumberFormat('id-ID').format(amount) + '%' : 'Potongan ' + this.rupiah(amount);
            },
            get when() {
                const names = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                const days = [...this.days].map(Number).sort((a, b) => a - b).map((day) => names[day]);
                const parts = [days.length && days.length < 7 ? days.join(', ') : 'Setiap hari'];
                if (this.from && this.until) parts.push(this.from.replace(':', '.') + ' sampai ' + this.until.replace(':', '.'));
                return parts.join(', ');
            },
            // One service as an example of the price after the cut.
            get example() {
                const amount = Number(this.amount) || 0;
                const service = this.prices.find((item) => this.services.includes(String(item.id))) ?? (this.services.length ? null : this.prices[0]);
                if (!amount || !service || service.price < (Number(this.minimum) || 0)) return null;
                const cut = this.type === 'percentage' ? Math.min(service.price * amount / 100, Number(this.maximum) || Infinity) : amount;
                return { name: service.name, before: this.rupiah(service.price), after: this.rupiah(Math.max(0, service.price - cut)) };
            },
        }));

        // Add or change a service: the card customers see follows the fields.
        window.Alpine.data('ownerServiceForm', (initial) => ({
            ...initial,
            upload: null,
            uploadProblem: '',
            unitBefore: '',
            picked: initial.image !== '' ? initial.image : (initial.saved && !initial.removed ? 'saved' : 'default'),

            get scene() {
                const words = this.name.toLowerCase() + ' ';
                const match = Object.entries(this.scenes).find(([, stems]) => stems.some((stem) => words.includes(stem)));
                return this.scenePath + (match ? match[0] : 'ruang') + '.svg';
            },
            get picture() {
                if (this.picked === 'upload') return this.upload;
                if (this.picked === 'saved') return this.saved;
                return this.images[this.picked] ?? this.scene;
            },
            // Seats per slot, or the bookings that staff can serve side by side.
            get usesCapacity() {
                return this.mode === 'shared' || (this.mode === 'private' && this.hasStaff);
            },
            get priceLabel() {
                return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(this.price) || 0);
            },
            get summary() {
                const people = this.mode === 'private'
                    ? (Number(this.maxPeople) > 0 ? ', maksimal ' + this.maxPeople + ' orang' : '')
                    : (Number(this.capacity) > 1 ? ', sampai ' + this.capacity + ' orang' : '');
                return (this.duration || 0) + ' ' + (this.durationUnit.trim() || 'menit') + people;
            },
            choose(image, picked) {
                this.image = image;
                this.picked = picked;
                this.uploadProblem = '';
                this.$refs.file.value = '';
                if (this.upload) URL.revokeObjectURL(this.upload);
                this.upload = null;
            },
            useDefault() { this.choose('', 'default'); },
            useSaved() { this.choose('', 'saved'); },
            useImage(id) { this.choose(id, id); },
            // Checked before it is shown: a file that is not a picture never becomes a broken preview.
            async useUpload(file) {
                if (!file) return;
                this.uploadProblem = '';
                const url = URL.createObjectURL(file);
                const picture = new Image();
                picture.src = url;
                if (file.size > 10485760) this.uploadProblem = 'Gambar ini lebih besar dari 10 MB. Kecilkan dulu, lalu coba lagi.';
                else if (!['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type) || !await picture.decode().then(() => true, () => false)) this.uploadProblem = 'File ini bukan gambar JPG, PNG, atau WEBP.';
                if (this.uploadProblem) {
                    URL.revokeObjectURL(url);
                    this.$refs.file.value = '';
                    const problem = this.uploadProblem;
                    if (this.picked === 'upload') this.choose('', this.saved ? 'saved' : 'default');
                    this.uploadProblem = problem;
                    return;
                }
                if (this.upload) URL.revokeObjectURL(this.upload);
                this.upload = url;
                this.image = '';
                this.picked = 'upload';
            },
            // Shared is sold per person, so the unit follows; going back restores what was there.
            useUnitOf(mode) {
                if (mode === 'shared' && this.unit.trim().toLowerCase() !== 'orang') {
                    this.unitBefore = this.unit;
                    this.unit = 'orang';
                } else if (mode === 'private' && this.unit.trim().toLowerCase() === 'orang') {
                    this.unit = this.unitBefore || 'sesi';
                }
            },
        }));

        // The hours of the day grid: it opens at now, says when there are more hours to a side, and finds now again
        // after the page changed its width (`now` is a share of the day, null on another day).
        window.Alpine.data('ownerDayGrid', (now) => ({
            earlier: false,
            later: false,
            width: 0,
            init() {
                this.sizes = new ResizeObserver(() => {
                    const frame = this.$refs.frame;
                    if (frame.clientWidth !== this.width) {
                        this.width = frame.clientWidth;
                        if (now !== null) frame.scrollLeft = Math.max(0, (frame.scrollWidth - frame.clientWidth) * now);
                    }
                    this.look();
                });
                this.sizes.observe(this.$refs.frame);
            },
            destroy() {
                this.sizes.disconnect();
            },
            look() {
                const { scrollLeft, scrollWidth, clientWidth } = this.$refs.frame;
                this.earlier = scrollLeft > 4;
                this.later = scrollLeft + clientWidth < scrollWidth - 4;
            },
            step(direction) {
                this.$refs.frame.scrollLeft += direction * this.$refs.frame.clientWidth * 0.5;
            },
        }));

        // Calendar: one slot in the dock. The slot arrives with open-calendar-slot; saving refreshes the page's results.
        window.Alpine.data('ownerCalendarSlot', (id) => ({
            ...dockBehaviour(id),
            slot: null,
            busy: false,
            slotErrors: {},

            openSlot(event) {
                this.slot = event.detail.slot;
                this.slotErrors = {};
                this.show(event.detail.trigger);
            },

            async refresh() {
                const response = await fetch(window.location.href);
                if (!response.ok) throw new Error();
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const results = page.querySelector('[data-calendar-results]');
                if (!results) throw new Error();
                document.querySelector('[data-calendar-results]').replaceWith(document.importNode(results, true));
                return results;
            },

            async saveSlot(form, submitter) {
                if (this.busy || !this.slot) return;
                const current = this.slot.id;
                this.busy = true;
                this.slotErrors = {};
                try {
                    const response = await fetch(form.action, { method: 'POST', body: new FormData(form, submitter), headers: { Accept: 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) {
                        this.slotErrors = payload.errors || { slot: ['Perubahan slot tidak dapat disimpan.'] };
                        return;
                    }
                    const updated = (await this.refresh()).querySelector('[data-calendar-slot-id="' + current + '"]');
                    if (this.slot?.id === current) {
                        if (updated) this.slot = JSON.parse(updated.dataset.calendarSlot);
                        else this.hide();
                    }
                    this.$dispatch('toast', { type: 'success', message: payload.message });
                } catch {
                    this.slotErrors = { slot: ['Status slot belum dapat diperiksa. Muat ulang halaman ini.'] };
                } finally {
                    this.busy = false;
                }
            },
        }));

        // Keys click the visible control that carries them (`data-shortcut`), never while someone types or a dialog is open.
        window.Alpine.data('ownerShortcuts', () => ({
            enabled: true,

            init() {
                try { this.enabled = localStorage.getItem('owner-shortcuts') !== 'off'; } catch { /* storage is blocked: keep the default */ }
            },

            remember() {
                try { localStorage.setItem('owner-shortcuts', this.enabled ? 'on' : 'off'); } catch { /* only for this page */ }
            },

            press(event) {
                if (!this.enabled || event.defaultPrevented || event.repeat || event.ctrlKey || event.metaKey || event.altKey) return;
                if (event.target.closest?.('input, textarea, select, [contenteditable], [role=menu], [role=tablist], [role=dialog]')) return;
                if (Array.from(document.querySelectorAll('[aria-modal=true]')).some((dialog) => dialog.getClientRects().length > 0)) return;
                const key = event.key.toLowerCase();
                if (key === '?') {
                    this.$dispatch('open-dialog', { id: 'owner-shortcuts' });
                } else if (key === '/') {
                    const search = document.getElementById('owner-search');
                    if (!search) return;
                    search.focus();
                } else {
                    // A wide calendar scrolls sideways with the arrows first.
                    const frame = key.startsWith('arrow') ? event.target.closest?.('.bq-day-grid-frame') : null;
                    if (frame && frame.scrollWidth > frame.clientWidth + 1) return;
                    const control = Array.from(document.querySelectorAll('[data-shortcut]'))
                        .find((element) => element.dataset.shortcut === key && element.getClientRects().length > 0);
                    if (!control) return;
                    control.click();
                }
                event.preventDefault();
            },
        }));

        // Booking and customer details. `config.hash` names the record in the address, `config.url` is the
        // JSON address with __ID__ in place of the record.
        window.Alpine.data('ownerPanel', (id, config = {}) => ({
            ...dockBehaviour(id),
            loading: false,
            failed: false,
            data: null,
            lastEvent: null,
            requestNumber: 0,
            noteDirty: false,
            afterDiscard: null,

            init() {
                this.onHistory = () => {
                    const url = this.urlFromHash();
                    if (url) this.load({ detail: { url, fromHistory: true } });
                    else if (this.open) this.hide(null, true);
                };
                window.addEventListener('popstate', this.onHistory);
                // A record the page opened by itself must not take the place of the list when the window narrows.
                this.onNarrow = () => { if (!besidePage.matches && this.selfOpened) this.hide(); };
                besidePage.addEventListener('change', this.onNarrow);
                // An action inside the dock reloads the page: the same record opens again.
                // A form that answers in place (a note) prevents the submit and must not reopen anything.
                this.$el.addEventListener('submit', (event) => {
                    if (!event.defaultPrevented) sessionStorage.setItem('bq-dock', window.location.pathname + window.location.hash);
                });
                const kept = sessionStorage.getItem('bq-dock');
                if (kept?.startsWith(window.location.pathname + '#' + config.hash + '-')) {
                    sessionStorage.removeItem('bq-dock');
                    if (!window.location.hash) history.replaceState(null, '', kept.slice(window.location.pathname.length));
                }
                const url = this.urlFromHash();
                if (url) this.$nextTick(() => this.load({ detail: { url, fromHistory: true } }));
            },

            destroy() {
                besidePage.removeEventListener('change', this.onNarrow);
                window.removeEventListener('popstate', this.onHistory);
            },

            urlFromHash() {
                const prefix = '#' + config.hash + '-';
                if (!config.hash || !window.location.hash.startsWith(prefix)) return null;
                return config.url.replace('__ID__', window.location.hash.slice(prefix.length));
            },

            hashFor(url) {
                if (!config.hash) return null;
                const [before, after] = config.url.split('__ID__');
                const record = url.startsWith(before) ? url.slice(before.length, after ? url.lastIndexOf(after) : undefined) : null;
                return record ? '#' + config.hash + '-' + record : null;
            },

            initials(name) {
                return initialsOf(name);
            },

            yieldTo(event) {
                if (event.detail.id === id || !this.open) return;
                this.open = false;
                this.returnTo = null;
                this.requestNumber++;
            },

            hide(next = null, fromHistory = false) {
                if (this.noteDirty) {
                    this.afterDiscard = next;
                    this.$dispatch('open-confirm', {
                        title: 'Buang perubahan catatan?',
                        message: 'Perubahan catatan pelanggan belum disimpan.',
                        formId: 'discard-customer-note',
                        confirmText: 'Buang perubahan',
                    });
                    return;
                }
                dockBehaviour(id).hide.call(this);
                markOpenRow(null);
                // The step this panel added to the history goes with it, so Back is needed only once.
                if (!fromHistory && !next && window.history.state?.dock) history.back();
                else if (!fromHistory && window.location.hash) history.replaceState(null, '', window.location.pathname + window.location.search);
                next?.();
            },

            back() {
                if (window.history.state?.dock && !this.noteDirty) window.history.back();
                else this.hide();
            },

            discardNote() {
                const next = this.afterDiscard;
                this.afterDiscard = null;
                this.noteDirty = false;
                this.hide(next);
            },

            retry() {
                if (this.lastEvent) this.load(this.lastEvent);
            },

            async load(event) {
                const url = event.detail && event.detail.url;
                if (!url) return;
                if (this.noteDirty) {
                    this.hide(() => this.load(event));
                    return;
                }
                const { quiet = false, fromHistory = false, trigger } = event.detail;
                const requestNumber = ++this.requestNumber;
                this.lastEvent = { detail: { url, trigger } };
                this.data = null;
                this.failed = false;
                this.loading = true;
                this.show(trigger, { quiet });
                this.selfOpened = quiet;
                markOpenRow(url);
                const hash = this.hashFor(url);
                if (hash && !quiet && !fromHistory && window.location.hash !== hash) history.pushState({ dock: true }, '', hash);
                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (requestNumber !== this.requestNumber) return;
                    if (!response.ok) throw new Error('panel request failed');
                    this.data = await response.json();
                } catch (error) {
                    if (requestNumber === this.requestNumber) this.failed = true;
                } finally {
                    if (requestNumber === this.requestNumber) this.loading = false;
                }
            },
        }));

        // A list whose detail column is always in use: on wide screens the first record opens by itself.
        window.Alpine.data('ownerDockList', () => ({
            init() {
                if (!besidePage.matches || window.location.hash || document.body.dataset.dock) return;
                const row = this.$root.querySelector('[data-dock-row]');
                if (row) setTimeout(() => { if (!document.body.dataset.dock) this.$dispatch(row.dataset.dockEvent || 'open-booking-panel', { url: row.dataset.dockRow, quiet: true }); }, 0);
            },
        }));

        const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const jsonHeaders = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

        // Pengaturan, Kebijakan booking: the picture of what a customer may still do follows the numbers below it.
        window.Alpine.data('ownerPolicy', (start) => ({
            ...start,
            sending: false,
            follow(field) {
                if (field.name === 'refunds_enabled') this.refunds = field.checked;
                else if (field.name in start) this[field.name] = Math.max(0, Number(field.value) || 0);
            },
            // The example is the next Saturday at 13.00, minus the hours of the rule.
            when(hours) {
                const moment = new Date();
                moment.setDate(moment.getDate() + ((6 - moment.getDay() + 7) % 7 || 7));
                moment.setHours(13 - hours, 0, 0, 0);
                const day = moment.toLocaleDateString('id-ID', { weekday: 'long', ...(hours >= 144 ? { day: 'numeric', month: 'short' } : {}) });
                return day + ' ' + String(moment.getHours()).padStart(2, '0') + '.00';
            },
        }));

        // Asking for a payout in three steps (amount, account, check). The server decides; this only explains
        // early why an amount is refused, and sends the same request key again after a lost connection.
        window.Alpine.data('ownerPayout', (start) => ({
            ...start,
            payoutErrors: {},
            payoutUnconfirmed: false,
            payoutSubmitting: false,
            payoutPayload: null,

            get heading() {
                if (this.payoutUnconfirmed) return 'Kami belum yakin pengajuannya masuk';
                return ['Berapa yang dicairkan?', 'Ke rekening mana?', 'Sudah benar?'][this.step - 1];
            },
            get target() {
                return this.accounts.find((account) => String(account.id) === String(this.accountId));
            },
            formatted(value) {
                return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
            },
            typeAmount(input) {
                this.amount = input.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 12);
                input.value = this.amount === '' ? '' : this.formatted(this.amount);
            },
            // The button that was pressed goes away with its step, so the focus moves to the heading of the next one.
            goTo(step) {
                this.step = step;
                this.$nextTick(() => {
                    const heading = document.getElementById('cairkan-title');
                    if (!heading) return;
                    heading.tabIndex = -1;
                    heading.focus();
                });
            },
            // Why "Lanjut" is off (T-32); empty when the amount can be requested.
            amountProblem() {
                const amount = Number(this.amount);
                if (String(this.amount).trim() === '') return 'Isi jumlah yang ingin dicairkan.';
                if (!Number.isInteger(amount)) return 'Isi jumlah tanpa sen.';
                if (this.max < this.min) return 'Saldo belum mencapai minimal pencairan Rp' + this.formatted(this.min) + '.';
                if (amount < this.min) return 'Minimal pencairan Rp' + this.formatted(this.min) + '.';
                if (amount > this.max) return 'Paling banyak Rp' + this.formatted(this.max) + ' untuk pengajuan ini.';
                return '';
            },

            async submitPayout(form) {
                if (this.payoutSubmitting) return;
                this.payoutSubmitting = true;
                this.payoutErrors = {};
                this.payoutPayload ??= new FormData(form);
                let response;
                try {
                    response = await fetch(form.action, {
                        method: 'POST',
                        body: this.payoutPayload,
                        headers: jsonHeaders,
                        signal: AbortSignal.timeout(30000),
                    });
                    this.payoutUnconfirmed = response.status >= 500;
                    if (this.payoutUnconfirmed || response.status === 401 || response.status === 419) return;
                    this.payoutPayload = null;
                    if (response.status === 422) {
                        this.payoutErrors = (await response.json()).errors || {};
                        if (this.payoutErrors.jumlah) this.step = 1;
                        else if (this.payoutErrors.payout_account_id) this.step = 2;
                        this.$nextTick(() => window.showRefusal(document.getElementById('cairkan')));
                        return;
                    }
                    if (!response.ok) {
                        this.payoutErrors = { request_key: ['Pengajuan tidak dapat dikirim. Muat ulang halaman.'] };
                        return;
                    }
                    window.location.assign((await response.json()).redirect);
                } catch (error) {
                    this.payoutUnconfirmed = !response || error.name === 'TimeoutError' || error.name === 'AbortError';
                    if (!this.payoutUnconfirmed) {
                        this.payoutErrors = { request_key: ['Respons pengajuan tidak dapat dibaca. Muat ulang halaman.'] };
                    }
                } finally {
                    this.payoutSubmitting = false;
                    if (this.payoutUnconfirmed) {
                        this.step = 3;
                        setTimeout(() => document.getElementById('payout-retry')?.focus(), 60);
                    }
                }
            },
        }));

        // The customer note editor in the customer panel. One save at a time; the result is reported with a
        // toast and the panel keeps the saved text.
        window.Alpine.data('ownerCustomerNote', (customer) => ({
            text: customer.note || '',
            saving: false,

            async save() {
                if (this.saving) return;
                this.saving = true;
                const submitted = this.text;
                try {
                    const response = await fetch(customer.note_url, {
                        method: 'POST',
                        headers: { ...jsonHeaders, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                        body: JSON.stringify({ customer_identifier: customer.identifier, notes: submitted }),
                    });
                    if (response.status === 419 || response.status === 401) return;
                    if (!response.ok) throw new Error('note save failed');
                    customer.note = submitted;
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: 'Catatan disimpan.' } }));
                } catch (error) {
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: 'Catatan gagal disimpan. Isian Anda masih ada.', action: () => this.save() } }));
                } finally {
                    this.saving = false;
                }
            },
        }));

        // BQ-136 (AC-BRD-06): Beranda sections 2–4. Refreshed every 60 seconds only while the tab is
        // visible; the timer stops when it is hidden and the data refreshes once on return. The page
        // renders the data with x-text, never as HTML.
        window.Alpine.data('ownerDashboard', (initial, url, calendarUrl, bookingUrl = '') => ({
            live: initial,
            showFinished: false,
            showAll: false,
            openFree: '',
            failures: 0,
            timer: null,
            clockTimer: null,
            nowMinutes: 0,
            requestNumber: 0,

            get headline() {
                const count = this.live.today.filter((row) => !row.lapsed).length;
                if (count === 0) return 'Belum ada booking hari ini';
                const running = this.live.today.filter((row) => row.in_progress).length;
                return count + ' booking hari ini' + (running ? ', ' + running + ' sedang berlangsung' : '');
            },
            get current() {
                return this.live.today.find((row) => row.in_progress);
            },
            get upcoming() {
                return this.live.today.filter((row) => !row.lapsed && this.minutes(row.start) > this.nowMinutes);
            },
            // The big card: the running session, else the next one of today, else the first one after today.
            get hero() {
                const row = this.current || this.upcoming[0];
                if (row) {
                    return { ...row, label: row.in_progress ? 'Berlangsung sekarang' : 'Sesi berikutnya', running: row.in_progress, today: true,
                        when: row.in_progress ? 'Sampai ' + this.dotted(row.end) : 'Hari ini ' + this.dotted(row.start) };
                }
                const next = this.live.next;
                return next ? { ...next, label: 'Sesi berikutnya', when: next.day + ' ' + next.time, running: false, today: false } : null;
            },
            // Phone: what runs now, then the rest of the day with the first free hours in their place.
            get timeline() {
                const rows = this.upcoming.map((row) => ({ kind: 'booking', key: 'b' + row.id, at: this.minutes(row.start), row }));
                const free = new Map();
                this.freeSlots.forEach((slot) => free.set(slot.start, [...(free.get(slot.start) || []), slot]));
                const open = [...free.entries()].sort(([a], [b]) => a.localeCompare(b)).map(([start, slots]) => ({
                    kind: 'free', key: 'f' + start, at: this.minutes(start), start, url: slots[0].url, slots,
                    text: slots.length > 1 ? slots.length + ' layanan' : this.serviceName(slots[0]),
                }));
                return this.showAll ? this.inOrder(rows, open) : this.inOrder(rows.slice(0, 5), open.slice(0, 4));
            },
            inOrder(rows, open) {
                return [...rows, ...open].sort((a, b) => a.at - b.at);
            },
            // What the first five sessions and four free hours leave out, in words.
            get restText() {
                const rows = this.upcoming.length - 5;
                const open = new Set(this.freeSlots.map((slot) => slot.start)).size - 4;
                return [rows > 0 && rows + ' booking', open > 0 && open + ' jam kosong'].filter(Boolean).join(' dan ');
            },
            get running() {
                return this.live.today.filter((row) => !this.isOver(row) && (row.in_progress
                    || (['paid', 'pending'].includes(this.stateKey(row)) && !row.lapsed && this.minutes(row.start) <= this.nowMinutes)));
            },
            // The clock goes on between two refreshes, so a session can end before the server says so.
            isOver(row) {
                return this.endMinutes(row) <= this.nowMinutes;
            },
            // Over, but nobody said yet whether the customer came.
            get due() {
                return this.live.today.filter((row) => row.to_close || (this.isOver(row) && ['now', 'paid'].includes(this.stateKey(row))));
            },
            // Nothing left to do about these: they are folded away behind one line.
            get finished() {
                const open = new Set([...this.running, ...this.due, ...this.upcoming].map((row) => row.id));
                return this.live.today.filter((row) => !open.has(row.id));
            },
            get finishedText() {
                const count = (state) => this.finished.filter((row) => this.stateKey(row) === state).length;
                const done = count('done');
                const absent = count('off');
                const unpaid = this.finished.length - done - absent;
                return [done && done + ' selesai', absent && absent + ' tidak datang', unpaid && unpaid + ' waktu bayar habis'].filter(Boolean).join(', ');
            },
            get dueText() {
                const names = this.due.slice(0, 5).map((row) => row.short + ' ' + this.dotted(row.start));
                return names.join(', ') + (this.due.length > 5 ? ' dan ' + (this.due.length - 5) + ' lainnya' : '');
            },
            // Other sessions that run beside the one shown at the counter.
            get alsoRunning() {
                return this.running.filter((row) => row.id !== this.current?.id);
            },
            // What follows the session shown at the counter.
            get later() {
                return this.current ? this.upcoming : this.upcoming.slice(1);
            },
            get freeSlots() {
                return this.live.empty_slots || [];
            },
            // The board starts just before now and shows a few hours, so names and times stay readable.
            get view() {
                const { from, to } = this.live.board;
                const start = Math.max(from, Math.min(Math.floor((this.nowMinutes - 30) / 30) * 30, to - 120));
                return { from: start, to: Math.min(to, start + 300) };
            },
            get hours() {
                const hours = [];
                for (let hour = Math.ceil(this.view.from / 60) * 60; hour < this.view.to; hour += 60) hours.push(hour);
                return hours;
            },
            inView(row) {
                return this.minutes(row.start) < this.view.to && this.endMinutes(row) > Math.max(this.view.from, this.nowMinutes);
            },
            // Sessions that start after the last hour shown: counted, never silently left out.
            get beyond() {
                return this.upcoming.filter((row) => this.minutes(row.start) >= this.view.to).length;
            },
            // Services on the board of today without a session left.
            get quiet() {
                const busy = new Set([...this.running, ...this.upcoming].map((row) => row.service_id).concat(this.freeSlots.map((slot) => slot.service_id)));
                return this.live.board.services.filter((service) => !busy.has(service.id));
            },
            // Bookings of one service: people in the same session share a bar; sessions that overlap get lanes.
            get boardRows() {
                return this.live.board.services.map((service) => {
                    const sessions = new Map();
                    [...this.running, ...this.upcoming].filter((row) => row.service_id === service.id && this.inView(row)).forEach((row) => {
                        const key = row.start + row.end;
                        sessions.set(key, [...(sessions.get(key) || []), row]);
                    });
                    const laneEnds = [];
                    const bars = [...sessions.values()].map((rows) => {
                        const start = this.minutes(rows[0].start);
                        let lane = laneEnds.findIndex((end) => end <= start);
                        if (lane === -1) lane = laneEnds.length;
                        laneEnds[lane] = this.endMinutes(rows[0]);
                        return {
                            ...rows[0], lane, group: rows,
                            to_close: rows.some((row) => row.to_close),
                            in_progress: rows.some((row) => row.in_progress),
                            title: rows.length > 1 ? rows[0].short + ' +' + (rows.length - 1) : rows[0].customer,
                            short: rows[0].short + (rows.length > 1 ? ' +' + (rows.length - 1) : ''),
                            detail: this.dotted(rows[0].start) + '–' + this.dotted(rows[0].end),
                            names: rows.map((row) => row.customer).join(', '),
                        };
                    });
                    const free = this.freeSlots.filter((slot) => slot.service_id === service.id && this.inView(slot)
                        && !bars.some((bar) => this.minutes(slot.start) < this.endMinutes(bar) && this.minutes(bar.start) < this.endMinutes(slot)));
                    return { ...service, bars, free, lanes: Math.max(1, laneEnds.length) };
                }).filter((service) => service.bars.length || service.free.length);
            },

            serviceName(slot) {
                return this.live.board.services.find((service) => service.id === slot.service_id)?.name || 'layanan Anda';
            },
            // WhatsApp with today's open hours, ready to send to whoever the member picks.
            shareFree(slots, name = '') {
                const times = [...new Set(slots.map((slot) => this.dotted(slot.start)))].sort();
                const text = 'Hari ini masih ada jam kosong' + (name ? ' untuk ' + name : '') + ': ' + times.join(', ') + '.\nPesan di ' + bookingUrl;
                return 'https://wa.me/?text=' + encodeURIComponent(text);
            },
            figure(key) {
                return this.live.figures.find((figure) => figure.key === key);
            },
            minutes(time) {
                return Number(time.slice(0, 2)) * 60 + Number(time.slice(3, 5));
            },
            endMinutes(row) {
                const end = row.end ? this.minutes(row.end) : this.minutes(row.start) + 60;
                return end <= this.minutes(row.start) ? 1440 : end;
            },
            dotted(time) {
                return String(time || '').replace(':', '.');
            },
            clock(minutes) {
                return String(Math.floor(minutes / 60)).padStart(2, '0') + '.' + String(minutes % 60).padStart(2, '0');
            },
            at(minutes) {
                const { from, to } = this.view;
                return to > from ? Math.max(0, Math.min(100, (minutes - from) / (to - from) * 100)) : 0;
            },
            span(row, lane, lanes) {
                const left = this.at(this.minutes(row.start));
                const width = this.at(this.endMinutes(row)) - left;
                return 'left:calc(' + left + '% + 2px);width:calc(' + width + '% - 4px);'
                    + (lanes ? 'top:calc(' + (lane / lanes * 100) + '% + 4px);height:calc(' + (100 / lanes) + '% - 8px)' : '');
            },
            progress(row) {
                const start = this.minutes(row.start);
                return Math.max(4, Math.min(100, (this.nowMinutes - start) / (this.endMinutes(row) - start) * 100));
            },
            get nowOnBoard() {
                return this.nowMinutes >= this.view.from && this.nowMinutes <= this.view.to;
            },
            // The name of a running session starts beside the line of now, not under it.
            inset(row) {
                const start = Math.max(this.view.from, this.minutes(row.start));
                const past = this.nowMinutes - start;
                const length = Math.min(this.view.to, this.endMinutes(row)) - start;
                return past > 0 && past < length * 0.55 ? 'padding-left:calc(' + (past / (this.view.to - this.view.from) * 100) + '% + 8px)' : '';
            },
            width(row) {
                return this.at(this.endMinutes(row)) - this.at(this.minutes(row.start));
            },
            minutesLeft(row) {
                return Math.max(0, this.endMinutes(row) - this.nowMinutes);
            },
            stateLabel(row) {
                return row.to_close ? 'Belum ditutup' : (row.in_progress && row.status.tone === 'info' ? 'Berlangsung' : row.status.label);
            },
            stateKey(row) {
                if (row.in_progress) return 'now';
                if (row.to_close) return 'due';
                if (row.lapsed) return 'lapsed';
                return { success: 'done', warning: 'pending', info: 'paid' }[row.status.tone] || 'off';
            },
            dotClass(row) {
                if (row.in_progress) return 'bg-bq-accent ring-1 ring-bq-warning';
                if (row.to_close) return 'bg-bq-warning-dot';
                return { success: 'bg-bq-disabled', warning: 'border-2 border-bq-warning-dot bg-bq-surface', info: 'bg-bq-data' }[row.status.tone] || 'bg-bq-text-muted';
            },
            barClass(row) {
                if (row.in_progress) return 'bg-bq-accent text-bq-ink hover:ring-2 hover:ring-bq-ink/30';
                if (row.to_close) return 'bq-bar bq-block-due text-bq-ink hover:brightness-95';
                return {
                    success: 'bq-mark-done bq-bar bq-block-done hover:brightness-95',
                    warning: 'border-2 border-dashed border-bq-warning-dot bg-bq-surface text-bq-ink hover:bg-bq-accent-bg',
                    info: 'bq-bar text-bq-ink hover:brightness-95',
                }[row.status.tone] || (row.lapsed ? 'bq-bar bq-block-lapsed hover:brightness-95' : 'bq-mark-off bq-bar bq-block-off hover:brightness-95');
            },
            // A shared session has several bookings: the slot panel lists the people.
            open(row, trigger) {
                if (row.group?.length > 1) {
                    this.$dispatch('open-calendar-slot', { trigger, slot: {
                        id: 'beranda-' + row.id, service: row.service, picture: row.picture, time: row.time, dateLabel: 'Hari ini', state: 'Terisi',
                        bookings: row.group.map((guest) => ({ url: guest.panel_url, customer: guest.customer, statusLabel: this.stateLabel(guest) })),
                    } });
                } else this.$dispatch('open-booking-panel', { url: row.panel_url, trigger });
            },
            tick() {
                const now = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hour12: false }).format(new Date());
                this.nowMinutes = this.minutes(now);
            },

            init() {
                this.tick();
                this.clockTimer = setInterval(() => this.tick(), 30000);
                this.onVisibility = () => {
                    if (document.visibilityState === 'visible') {
                        this.refresh();
                        this.start();
                    } else {
                        this.stop();
                    }
                };
                document.addEventListener('visibilitychange', this.onVisibility);
                if (document.visibilityState === 'visible') this.start();
            },

            destroy() {
                this.stop();
                clearInterval(this.clockTimer);
                document.removeEventListener('visibilitychange', this.onVisibility);
            },

            start() {
                if (this.timer === null) this.timer = setInterval(() => this.refresh(), 60000);
            },

            stop() {
                if (this.timer !== null) clearInterval(this.timer);
                this.timer = null;
            },

            async refresh() {
                const requestNumber = ++this.requestNumber;
                try {
                    const response = await fetch(url, { headers: jsonHeaders });
                    if (requestNumber !== this.requestNumber || response.status === 401 || response.status === 419) return;
                    if (!response.ok) throw new Error('refresh failed');
                    const body = await response.json();
                    if (body && body.data) this.live = body.data;
                    this.failures = 0;
                } catch (error) {
                    // The last data stays and the next tick tries again; from the second failure in a row the page says so.
                    this.failures++;
                }
            },
        }));

        // BQ-136: the booking link card. Copy or share, then record the share for the new owner guide.
        // Time left to pay: minutes and seconds, and the share of the time that remains.
        window.Alpine.data('ownerCountdown', (from, until) => ({
            now: Date.now(),
            timer: null,
            init() { this.timer = setInterval(() => { this.now = Date.now(); }, 1000); },
            destroy() { clearInterval(this.timer); },
            get left() {
                const seconds = Math.max(0, Math.floor((until - this.now) / 1000));
                const minutes = Math.floor(seconds / 60);
                return seconds === 0 ? 'Habis' : (minutes >= 60 ? Math.floor(minutes / 60) + ' jam ' + (minutes % 60) + ' mnt' : minutes + '.' + String(seconds % 60).padStart(2, '0'));
            },
            get share() { return Math.max(0, Math.min(100, (until - this.now) / Math.max(1, until - from) * 100)); },
        }));

        window.Alpine.data('ownerBookingLink', (link, markUrl) => ({
            copied: false,
            canShare: typeof navigator.share === 'function',

            async copy() {
                try {
                    await navigator.clipboard.writeText(link.url);
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 2000);
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: 'Link booking disalin.' } }));
                    this.mark();
                } catch (error) {
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: 'Link tidak dapat disalin. Salin secara manual.' } }));
                }
            },

            async share() {
                try {
                    await navigator.share({ text: link.share_text, url: link.url });
                    this.mark();
                } catch (error) {
                    // The member closed the share sheet.
                }
            },

            mark() {
                fetch(markUrl, { method: 'POST', headers: { ...jsonHeaders, 'X-CSRF-TOKEN': csrfToken() } }).catch(() => {});
            },
        }));

        // BQ-128: global search. Results open the booking/customer panel when its endpoint exists,
        // otherwise the Booking or Pelanggan list filtered to the result. Stale responses are ignored.
        window.Alpine.data('ownerSearch', (url) => ({
            query: '',
            open: false,
            loading: false,
            failed: false,
            results: { bookings: [], customers: [], more: [] },
            initialsOf,
            requestNumber: 0,
            activeIndex: -1,

            // The typed words inside a result: [before, match, after].
            marked(text) {
                const at = text.toLowerCase().indexOf(this.query.trim().toLowerCase());
                return at < 0 || !this.query.trim() ? [text] : [text.slice(0, at), text.slice(at, at + this.query.trim().length), text.slice(at + this.query.trim().length)];
            },

            get entries() {
                return [
                    ...this.results.bookings.map(result => ({ result, kind: 'booking' })),
                    ...this.results.customers.map(result => ({ result, kind: 'customer' })),
                ];
            },

            get activeId() {
                return this.open && this.activeIndex >= 0 ? 'owner-search-option-' + this.activeIndex : null;
            },

            move(step) {
                if (this.loading || this.entries.length === 0) return;
                this.open = true;
                const last = this.entries.length - 1;
                if (this.activeIndex < 0) this.activeIndex = step > 0 ? 0 : last;
                else this.activeIndex = Math.max(0, Math.min(last, this.activeIndex + step));
                this.$nextTick(() => document.getElementById(this.activeId)?.scrollIntoView({ block: 'nearest' }));
            },

            async search() {
                const term = this.query.trim();
                const requestNumber = ++this.requestNumber;
                this.activeIndex = -1;
                this.results = { bookings: [], customers: [], more: [] };
                if (term.length < 2) {
                    this.open = false;
                    this.loading = false;
                    return;
                }
                this.open = true;
                this.loading = true;
                this.failed = false;
                try {
                    const target = new URL(url, window.location.origin);
                    target.searchParams.set('q', term);
                    const response = await fetch(target, { headers: jsonHeaders });
                    if (!response.ok) throw new Error('search failed');
                    const data = await response.json();
                    if (requestNumber !== this.requestNumber || this.query.trim() !== term) return;
                    this.results = { bookings: data.bookings || [], customers: data.customers || [], more: data.more || [] };
                } catch (error) {
                    if (requestNumber === this.requestNumber) this.failed = true;
                } finally {
                    if (requestNumber === this.requestNumber) this.loading = false;
                }
            },

            choose(result, kind) {
                this.close();
                if (result.panel_url) {
                    this.$dispatch(kind === 'booking' ? 'open-booking-panel' : 'open-customer-panel', { url: result.panel_url, trigger: this.$root.querySelector('[role=combobox]') });
                } else if (result.href) {
                    window.location.assign(result.href);
                }
            },

            openSelection() {
                if (!this.open || this.loading) return;
                const entry = this.entries[Math.max(this.activeIndex, 0)];
                if (entry) this.choose(entry.result, entry.kind);
            },

            close() {
                this.open = false;
                this.activeIndex = -1;
            },
        }));

        // BQ-128 (BQ-090 findings): one initialisation; the list loads when the dropdown opens;
        // the unread count is refreshed only while the tab is visible.
        window.Alpine.data('ownerBell', (config) => ({
            open: false,
            loading: false,
            loaded: false,
            items: [],
            unread: config.unread || 0,
            timer: null,

            init() {
                this.timer = setInterval(() => {
                    if (document.visibilityState === 'visible') this.refresh(true);
                }, 120000);
            },

            destroy() {
                clearInterval(this.timer);
            },

            toggle() {
                this.open = !this.open;
                if (this.open && !this.loaded) this.refresh(false);
            },

            async refresh(background) {
                if (!background) this.loading = true;
                try {
                    const target = new URL(config.listUrl, window.location.origin);
                    target.searchParams.set('limit', '8');
                    const response = await fetch(target, { headers: jsonHeaders });
                    if (!response.ok) return;
                    const data = await response.json();
                    if (!data.success) return;
                    this.unread = data.unread_count;
                    if (!background || this.loaded) {
                        this.items = data.data;
                        this.loaded = true;
                    }
                } catch (error) {
                    // The count stays as rendered; the full list is on the Notifikasi page.
                } finally {
                    this.loading = false;
                }
            },

            async openItem(item) {
                try {
                    const response = await fetch(config.readUrl.replace('__ID__', encodeURIComponent(item.id)), {
                        method: 'POST',
                        headers: { ...jsonHeaders, 'X-CSRF-TOKEN': csrfToken() },
                    });
                    if (response.ok) {
                        const result = await response.json();
                        window.location.assign(result.target);
                        return;
                    }
                } catch (error) {
                    // Keep the item accessible from the full notification centre.
                }
                window.location.assign(config.listUrl);
            },

            async markAllRead() {
                const before = { unread: this.unread, items: this.items };
                this.unread = 0;
                this.items = this.items.map((item) => ({ ...item, is_read: true }));
                try {
                    const response = await fetch(config.readAllUrl, { method: 'POST', headers: { ...jsonHeaders, 'X-CSRF-TOKEN': csrfToken() } });
                    if (!response.ok) throw new Error('read all failed');
                } catch (error) {
                    Object.assign(this, before);
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: 'Notifikasi belum ditandai dibaca. Coba lagi.' } }));
                }
            },
        }));

        window.Alpine.data('ownerWalkInForm', (slotsUrl, config) => ({
            date: config.date || config.today,
            service: String(config.service ?? ''),
            known: null,
            selectedIds: (config.slots ?? []).map(String),
            quantities: Object.fromEntries(Array.isArray(config.addOns) ? config.addOns.map(item => [item.id, item.quantity]) : []),
            participants: config.participants || 1,
            allServices: false,
            services: [],
            slots: [],
            next: {},
            customers: [],
            errors: {},
            conflict: null,
            loading: false,
            failed: false,
            saving: false,
            repeat: false,
            weeks: 4,
            preview: null,
            checking: false,
            repeatError: '',
            requestNumber: 0,
            searchNumber: 0,
            previewNumber: 0,

            get serviceSlots() {
                return this.slots.filter(slot => String(slot.service) === String(this.service));
            },
            get hasFree() {
                return this.serviceSlots.some(slot => slot.available);
            },
            // Why hours are crossed out, in the words of the server.
            get refusals() {
                return [...new Set(this.serviceSlots.filter(slot => !slot.available && slot.reason).map(slot => slot.reason.toLowerCase()))].join(', ');
            },
            get nextDay() {
                return this.next[this.service];
            },
            get pickedSlots() {
                return this.serviceSlots.filter(slot => this.isPicked(slot)).sort((a, b) => a.start.localeCompare(b.start));
            },
            // The chosen hours as one: the same person and the same seats must be free in all of them.
            get picked() {
                const slots = this.pickedSlots;
                if (!slots.length) return null;
                const staff = slots[0].staff.filter(person => slots.every(slot => slot.staff.some(item => item.id === person.id)));
                return {
                    start: slots[0].start,
                    end: slots[slots.length - 1].end,
                    available: slots.every(slot => slot.available),
                    seats_left: Math.min(...slots.map(slot => slot.seats_left)),
                    price: slots.reduce((sum, slot) => sum + slot.price, 0),
                    staff,
                    staffMissing: !staff.length && slots.some(slot => slot.staff.length),
                };
            },
            get range() {
                if (!this.picked) return '';
                return [this.picked.start, this.picked.end].filter(Boolean).map(this.dotted).join(' sampai ');
            },
            get length() {
                const slots = this.pickedSlots;
                if (!slots.length) return '';
                const minutes = time => Number(time.slice(0, 2)) * 60 + Number(time.slice(3, 5));
                const hourly = slots.every(slot => slot.end && (minutes(slot.end) - minutes(slot.start) + 1440) % 1440 === 60);
                return `${slots.length} ${hourly ? 'jam' : 'sesi'}`;
            },
            get slotError() {
                const field = Object.keys(this.errors).find(name => name === 'idschedule' || name.startsWith('schedule_ids'));
                return field ? this.errors[field][0] : '';
            },
            get canPick() {
                return Boolean(this.picked?.available) && !this.picked.staffMissing;
            },
            get conflicts() {
                return (this.preview?.meetings ?? []).filter(meeting => meeting.status === 'conflict').length;
            },
            get recordable() {
                return (this.preview?.meetings ?? []).length - this.conflicts;
            },
            get previewSummary() {
                if (!this.preview) return '';
                return this.conflicts ? `${this.recordable} pertemuan bisa dicatat, ${this.conflicts} bentrok.` : `Semua ${this.recordable} pertemuan bisa dicatat.`;
            },
            get canSave() {
                return !this.saving && !this.loading && this.canPick && (!this.repeat || (!this.checking && (!this.preview || this.recordable > 0)));
            },
            // A weekly booking is checked before it is recorded; until then the main button does the check.
            get submitLabel() {
                if (this.repeat && !this.preview) return this.checking ? 'Memeriksa…' : 'Periksa jadwal';
                return this.repeat && this.conflicts && this.recordable
                    ? `Catat ${this.recordable} pertemuan, lewati ${this.conflicts}` : 'Catat booking';
            },
            get addOns() {
                return this.serviceSlots[0]?.add_ons ?? [];
            },
            get selectedAddOns() {
                return this.addOns.filter(item => Number(this.quantities[item.id]) > 0);
            },
            // The chosen service stays visible when the list is cut.
            get shownServices() {
                const limit = window.innerWidth < 768 ? 4 : 10;
                if (this.allServices || this.services.length <= limit) return this.services;
                const first = this.services.slice(0, limit - 1);
                const chosen = this.services.find(item => String(item.id) === String(this.service));
                return [...first, chosen && !first.includes(chosen) ? chosen : this.services[limit - 1]];
            },
            get sessionPrice() {
                return this.picked ? this.picked.price * (this.capacity > 1 ? Math.max(1, Number(this.participants) || 1) : 1) : 0;
            },
            get addOnPrice() {
                return this.selectedAddOns.reduce((sum, item) => sum + item.price * Number(this.quantities[item.id]), 0);
            },
            get total() {
                return this.sessionPrice + this.addOnPrice;
            },
            get summary() {
                const service = this.services.find(item => String(item.id) === String(this.service))?.name ?? '';
                const session = `${service}, ${this.range} (${this.length})` + (this.repeat ? ', tiap pertemuan' : '');
                return this.addOnPrice ? session + '. Tambahan ' + this.rupiah(this.addOnPrice) : session;
            },
            dotted(time) {
                return String(time || '').replace(':', '.');
            },
            get capacity() {
                return this.services.find(service => String(service.id) === String(this.service))?.capacity ?? 1;
            },

            init() {
                if (slotsUrl) this.load();
            },
            chooseDate(date) {
                this.date = date;
                this.pick('');
                this.load();
            },
            chooseService(id) {
                this.service = String(id);
                this.quantities = {};
                this.pick('');
            },
            step(item, amount) {
                this.quantities[item.id] = Math.max(0, Math.min(9999, Number(this.quantities[item.id] || 0) + amount));
            },
            rupiah(value) {
                return 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);
            },
            pick(id = null) {
                this.select(id === null || id === '' ? [] : [id]);
            },
            select(ids) {
                this.selectedIds = ids.map(String);
                this.conflict = null;
                this.clearPreview();
            },
            isPicked(slot) {
                return this.selectedIds.includes(String(slot.id));
            },
            connected(slots) {
                return slots.every((slot, index) => index === 0 || slots[index - 1].end === slot.start);
            },
            // A neighbour extends the range, a chosen hour shortens it, any other hour starts a new range.
            toggle(slot) {
                const current = this.pickedSlots;
                const index = current.findIndex(item => item.id === slot.id);
                if (index >= 0) {
                    this.select((index === 0 ? current.slice(1) : current.slice(0, index)).map(item => item.id));
                    return;
                }
                const extended = [...current, slot].sort((a, b) => a.start.localeCompare(b.start));
                this.select((this.connected(extended) ? extended : [slot]).map(item => item.id));
            },
            clearPreview() {
                ++this.previewNumber;
                this.preview = null;
                this.checking = false;
                this.repeatError = '';
            },
            // Contact details do not change which dates are free, so they keep the checked schedule.
            changed(event) {
                if (!['namapelanggan', 'nomorhp', 'email', 'catatan'].includes(event.target.name)) this.clearPreview();
            },
            // Shows what was refused: the message may stand far above the button.
            refuse() {
                this.$nextTick(() => window.showRefusal(this.$root));
            },
            async check() {
                const form = this.$root;
                if (this.checking || !this.canPick || !form.elements.weeks.reportValidity()) return;
                this.clearPreview();
                const sequence = this.previewNumber;
                this.checking = true;
                this.errors = {};
                try {
                    const response = await fetch(config.previewUrl, { method: 'POST', body: new FormData(form), headers: jsonHeaders });
                    if (sequence !== this.previewNumber || response.status === 419 || response.status === 401) return;
                    const payload = await response.json();
                    if (sequence !== this.previewNumber) return;
                    if (response.status === 422) {
                        this.errors = payload.errors || {};
                        this.refuse();
                        return;
                    }
                    if (!response.ok) throw new Error();
                    this.preview = payload;
                    this.$nextTick(() => this.$refs.preview.scrollIntoView({ block: 'center' }));
                } catch {
                    if (sequence === this.previewNumber) {
                        this.repeatError = 'Jadwal belum dapat diperiksa. Isian Anda masih ada, coba lagi.';
                        this.refuse();
                    }
                } finally {
                    if (sequence === this.previewNumber) this.checking = false;
                }
            },
            async load() {
                const sequence = ++this.requestNumber;
                this.loading = Boolean(this.date);
                this.failed = false;
                if (!this.date) return;
                try {
                    const url = new URL(slotsUrl, window.location.origin);
                    url.searchParams.set('date', this.date);
                    url.searchParams.set('picker', '1');
                    const response = await fetch(url, { headers: jsonHeaders });
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    if (sequence !== this.requestNumber) return;
                    this.services = data.services;
                    this.slots = data.slots;
                    this.next = data.next || {};
                    const preferred = this.slots.find(slot => this.isPicked(slot));
                    this.service = String(preferred?.service ?? (this.service || (this.services.find(item => this.slots.some(slot => slot.available && slot.service === item.id)) || this.services[0])?.id || ''));
                    const kept = this.pickedSlots;
                    if (kept.length !== this.selectedIds.length || !kept.every(slot => slot.available)) this.selectedIds = [];
                } catch {
                    if (sequence !== this.requestNumber) return;
                    this.slots = [];
                    this.failed = true;
                } finally {
                    if (sequence === this.requestNumber) this.loading = false;
                }
            },
            async suggest(input) {
                const query = input.value.trim();
                const sequence = ++this.searchNumber;
                if (!config.searchUrl || query.length < 2) {
                    this.customers = [];
                    return;
                }
                try {
                    const url = new URL(config.searchUrl, window.location.origin);
                    url.searchParams.set('q', query);
                    const response = await fetch(url, { headers: jsonHeaders });
                    const data = response.ok ? await response.json() : {};
                    if (sequence === this.searchNumber && input.value.trim() === query) this.customers = data.customers || [];
                } catch {
                    if (sequence === this.searchNumber) this.customers = [];
                }
            },
            prefill(customer) {
                ++this.searchNumber;
                this.customers = [];
                this.known = customer.name ? customer : null;
                this.$refs.name.value = customer.name ?? customer.namapelanggan ?? '';
                this.$refs.phone.value = customer.phone ?? customer.nomorhp ?? '';
                this.$refs.email.value = customer.email ?? '';
            },
            async save(event) {
                if (!slotsUrl) return;
                event.preventDefault();
                if (!this.canSave) return;
                if (this.repeat && !this.preview) {
                    await this.check();
                    return;
                }
                const form = event.currentTarget;
                const fields = new FormData(form);
                const repeating = this.repeat;
                if (repeating && this.conflicts) fields.set('skip_conflicts', '1');
                const attempted = { range: this.range, start: this.dotted(this.picked.start), several: this.pickedSlots.length > 1 };
                this.saving = true;
                this.errors = {};
                this.conflict = null;
                this.repeatError = '';
                try {
                    const response = await fetch(repeating ? config.recurringUrl : form.action, { method: 'POST', body: fields, headers: jsonHeaders });
                    if (response.status === 419 || response.status === 401) return;
                    if (response.status === 409) {
                        const payload = await response.json();
                        if (repeating) {
                            this.preview = payload.meetings ? payload : null;
                            this.repeatError = payload.message || 'Jadwal berubah. Periksa lagi sebelum mencatat.';
                            this.refuse();
                            return;
                        }
                        this.selectedIds = [];
                        this.conflict = {
                            several: attempted.several,
                            title: attempted.several ? `Jam ${attempted.range} tidak bisa dicatat karena ada jam yang sudah terisi` : `Jam ${attempted.start} baru saja terisi booking lain`,
                            alternatives: payload.alternatives ?? [],
                        };
                        await this.load();
                        this.refuse();
                        return;
                    }
                    if (response.status === 422) {
                        this.errors = (await response.json()).errors || {};
                        this.refuse();
                        return;
                    }
                    if (!response.ok) throw new Error();
                    window.location.assign(config.doneUrl);
                } catch {
                    this.$dispatch('toast', { type: 'error', message: 'Status penyimpanan belum dapat diperiksa. Isian Anda masih ada.', action: () => this.$refs.submit.focus() });
                } finally {
                    this.saving = false;
                }
            },
        }));
    });
})();
