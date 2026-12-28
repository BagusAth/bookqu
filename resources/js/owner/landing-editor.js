// The landing page editor (D-036, owner-portal.md §8.9). The draft lives here while the owner works; every change is
// saved after a short pause and the server answers with the page as customers would see it. Nothing is public until
// published. A method used from the "Pilihan lain" menu must not share a name with ownerMenu (ui.js: open, items, show,
// close, leave, move), because the menu is the nearer scope and wins.
// Undo and redo step through whole drafts and are saved like any other change.
document.addEventListener('alpine:init', () => {
    const WIDTHS = { phone: 390, desktop: 1280 };
    const HISTORY = 60;
    // A phone with its keyboard open or on its side.
    const SHORT = 512;
    const NOT_SAVED = 'Perubahan terakhir belum tersimpan. Isian Anda tetap ada di sini.';
    const OFFLINE = 'Tidak ada koneksi. Isian Anda tetap ada di sini. Periksa internet, lalu coba lagi.';
    // fetch() rejects with a TypeError when the request never got an answer; its text is the browser's own.
    const isOffline = (error) => error instanceof TypeError;
    const copy = (value) => JSON.parse(JSON.stringify(value));
    const other = (keys, current) => {
        const rest = keys.filter((key) => key !== current);
        return rest[Math.floor(Math.random() * rest.length)] ?? current;
    };

    window.Alpine.data('landingEditor', ({ html, urls, ...config }) => ({
        ...config,
        initialHtml: html,
        tab: 'template',
        section: null,
        device: window.matchMedia('(min-width: 56rem)').matches ? 'desktop' : 'phone',
        status: 'saved',
        problem: NOT_SAVED,
        failedAction: 'save',
        short: false,
        saving: false,
        waiting: false,
        timer: null,
        past: [],
        future: [],
        lastChange: { key: null, at: 0 },
        dragged: null,
        uploading: false,
        settled: false,
        picked: null,
        cardsRevision: config.revision,
        cardsStale: false,

        init() {
            this.observer = new ResizeObserver(() => this.fit());
            this.observer.observe(this.$refs.canvas);
            this.$watch('device', () => this.fit());
            const view = window.visualViewport ?? window;
            this.measure = () => {
                const short = (window.visualViewport?.height ?? window.innerHeight) < SHORT;
                if (short === this.short) return;
                this.short = short;
                // The room for the fields changed, so the one being filled is brought back into it.
                this.$nextTick(() => { if (this.$refs.panel.contains(document.activeElement)) document.activeElement.scrollIntoView({ block: 'center' }); });
            };
            view.addEventListener('resize', this.measure);
            this.measure();
            // Leaving while a change is on its way asks first; the browser only allows its own question here.
            this.guard = (event) => {
                if (this.status === 'saved') return;
                event.preventDefault();
                event.returnValue = true;
            };
            window.addEventListener('beforeunload', this.guard);
        },
        destroy() {
            this.observer?.disconnect();
            window.removeEventListener('beforeunload', this.guard);
            (window.visualViewport ?? window).removeEventListener('resize', this.measure);
            clearTimeout(this.timer);
        },

        // ── Changes ──
        /** One step for undo. Typing in one field within a short time is one step. */
        change(mutate, key = null) {
            const now = Date.now();
            if (key === null || key !== this.lastChange.key || now - this.lastChange.at > 1500) {
                this.past = [...this.past.slice(1 - HISTORY), JSON.stringify(this.design)];
            }
            this.lastChange = { key, at: now };
            this.future = [];
            mutate(this.design);
            this.queue();
        },
        step(from, to) {
            if (!this[from].length) return;
            this[to].push(JSON.stringify(this.design));
            this.design = JSON.parse(this[from].pop());
            this.lastChange = { key: null, at: 0 };
            if (this.section && !this.current) this.section = null;
            this.queue();
        },
        undo() { this.step('past', 'future'); },
        redo() { this.step('future', 'past'); },
        shortcut(event) {
            // Inside a field the browser undoes the typing itself.
            if (!(event.ctrlKey || event.metaKey) || event.target.closest('input, textarea')) return;
            const key = event.key.toLowerCase();
            if (key !== 'z' && key !== 'y') return;
            event.preventDefault();
            if (key === 'y' || event.shiftKey) this.redo(); else this.undo();
        },

        // ── Saving ──
        queue() {
            if (this.status === 'outdated') return;
            this.status = 'saving';
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.send('save'), 450);
        },
        async send(action) {
            if (this.status === 'outdated') return false;
            if (this.saving) {
                // One request at a time: the next one starts from the revision this one gives back.
                if (action === 'save') { this.waiting = true; return false; }
                await new Promise((resolve) => { const wait = setInterval(() => { if (!this.saving) { clearInterval(wait); resolve(); } }, 60); });
            }
            clearTimeout(this.timer);
            this.saving = true;
            this.waiting = false;
            this.status = 'saving';
            // Hiding the page carries the draft too, so a change made just before it is never lost.
            const sent = JSON.stringify(this.design);
            try {
                const response = await fetch(urls.save, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ action, revision: this.revision, design: ['discard', 'reset'].includes(action) ? null : this.design }),
                });
                const answer = await response.json().catch(() => ({}));
                if (response.status === 409) {
                    this.status = 'outdated';
                    return false;
                }
                if (!response.ok || !answer.design) throw new Error(answer.message || '');
                const replaced = action === 'discard' || action === 'reset';
                if (replaced) {
                    this.past = [...this.past, sent];
                    this.future = [];
                    this.design = answer.design;
                    this.section = null;
                }
                for (const key of ['revision', 'published', 'publishedAt', 'hasChanges', 'colors', 'empty']) this[key] = answer[key];
                this.status = 'saved';
                this.draw(answer.html);
                this.cardsStale = true;
                // The cards wait until their tab opens, unless the whole design was replaced in front of them.
                if (replaced && this.tab === 'template') this.refreshCards();
                if (answer.message) this.toast('success', answer.message);
                if (!replaced && JSON.stringify(this.design) !== sent) this.waiting = true;
                return true;
            } catch (error) {
                this.status = 'failed';
                // The red line says it and holds "Coba lagi", which repeats what the owner asked for.
                this.failedAction = action;
                this.problem = isOffline(error) ? OFFLINE : (error.message || NOT_SAVED);
                return false;
            } finally {
                this.saving = false;
                if (this.waiting && this.status === 'saved') this.queue();
            }
        },
        toast(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        reload() {
            window.removeEventListener('beforeunload', this.guard);
            window.location.reload();
        },
        ask(action, title, message, confirmText, trigger, tone = 'danger') {
            this.$dispatch('open-confirm', { title, message, confirmText, tone, trigger, action: () => this.send(action) });
        },
        /** Links out of the editor wait until the last change is saved. */
        async finish(event) {
            if (this.status === 'saved') return;
            event.preventDefault();
            const { href, target } = event.currentTarget;
            if (await this.send('save') || this.status === 'saved') {
                if (target === '_blank') window.open(href, '_blank', 'noopener'); else window.location.assign(href);
            } else if (this.status === 'failed') {
                this.$nextTick(() => this.$refs.retry?.focus());
            }
        },

        // ── Preview ──
        get frameWidth() { return WIDTHS[this.device]; },
        fit() {
            const { clientWidth, clientHeight } = this.$refs.canvas;
            if (!clientWidth || !clientHeight) return;
            // Low canvas (the editor on a phone): show the title and the button, not only the top of the page.
            const scale = Math.min(1, clientWidth / this.frameWidth, this.device === 'phone' ? Math.max(0.5, clientHeight / 480) : 1);
            Object.assign(this.$refs.frame.style, { width: `${this.frameWidth}px`, height: `${clientHeight / scale}px`, transform: `scale(${scale})`, left: `${Math.max(0, (clientWidth - this.frameWidth * scale) / 2)}px` });
        },
        ready() {
            const page = this.$refs.frame.contentDocument;
            if (!page?.body) return;
            // Links in the preview choose the part they belong to; they never leave the page.
            page.addEventListener('click', (event) => {
                event.preventDefault();
                const part = event.target.closest?.('[data-section]');
                if (part) this.open(part.dataset.section, event.target.closest('[data-field]')?.dataset.field);
                else if (event.target.closest?.('.btn')) this.open('hero', 'button');
            }, true);
            page.addEventListener('submit', (event) => event.preventDefault(), true);
            // The opening motion plays once; a page drawn again after a change stands still.
            setTimeout(() => { this.settled = true; }, 2500);
        },
        draw(markup) {
            const page = this.$refs.frame.contentDocument;
            if (!markup || !page?.body) return;
            const next = new DOMParser().parseFromString(markup, 'text/html');
            const { scrollX, scrollY } = page.defaultView;
            const fonts = next.querySelector('[data-landing-fonts]').getAttribute('href');
            const link = page.querySelector('[data-landing-fonts]');
            if (link.getAttribute('href') !== fonts) link.setAttribute('href', fonts);
            page.body.className = next.body.className + (this.settled ? ' still' : '');
            page.body.setAttribute('style', next.body.getAttribute('style'));
            // Copied first: adopting a node takes it out of the live list.
            page.body.replaceChildren(...[...next.body.childNodes].map((node) => page.adoptNode(node)));
            page.defaultView.scrollTo({ left: scrollX, top: scrollY, behavior: 'instant' });
            this.mark();
        },
        mark(scroll = false) {
            const page = this.$refs.frame.contentDocument;
            page?.querySelectorAll('.picked').forEach((node) => node.classList.remove('picked'));
            if (!this.section) return;
            const part = page?.querySelector(`[data-section="${this.section}"]`);
            if (!part) return;
            const field = this.picked && Array.from(part.querySelectorAll('[data-field]')).find((node) => node.dataset.field === this.picked);
            (field || part).classList.add('picked');
            if (scroll) part.scrollIntoView({ block: 'start', behavior: 'instant' });
        },

        // ── Template ──
        cardUrl(template) { return `${urls.preview}?frame=1&template=${template}&v=${this.cardsRevision}`; },
        refreshCards() {
            this.cardsRevision = this.revision;
            this.cardsStale = false;
        },
        openTab(tab) {
            this.tab = tab;
            this.section = null;
            this.mark();
            if (tab === 'template' && this.cardsStale) this.refreshCards();
            this.$nextTick(() => { this.$refs.panel.scrollTop = 0; });
        },
        /** The same rule as LandingDesign::withTemplate(): what the owner set stays, untouched looks follow. */
        useTemplate(template) {
            if (template === this.design.template) return;
            this.change((design) => {
                const former = this.templates[design.template];
                const next = this.templates[template];
                for (const key of ['font', 'corners', 'button']) if (design.theme[key] === former[key]) design.theme[key] = next[key];
                const untouched = design.sections.length === former.sections.length
                    && design.sections.every((item, index) => item.type === former.sections[index] && item.visible === !former.hidden.includes(item.type));
                if (untouched) {
                    design.sections = next.sections.map((type) => ({ ...design.sections.find((item) => item.type === type), visible: !next.hidden.includes(type) }));
                }
                design.template = template;
            });
        },
        shuffle() {
            this.change((design) => {
                const palette = this.palettes[other(Object.keys(this.palettes), this.palette)];
                design.theme.colors = { primary: palette.primary, accent: palette.accent, companion: palette.companion };
                design.theme.font = other(Object.keys(this.fonts), design.theme.font);
                design.theme.corners = other(Object.keys(this.corners), design.theme.corners);
                design.theme.button = other(Object.keys(this.buttons), design.theme.button);
            });
        },

        // ── Look ──
        color(name) { return this.design.theme.colors[name] ?? this.colors[name]; },
        get palette() {
            return Object.keys(this.palettes).find((key) => ['primary', 'accent', 'companion'].every((name) => this.palettes[key][name] === this.color(name))) ?? null;
        },
        usePalette(key) {
            const { primary, accent, companion } = this.palettes[key];
            this.change((design) => { design.theme.colors = { primary, accent, companion }; });
        },
        setColor(name, value) { this.change((design) => { design.theme.colors[name] = value.toUpperCase(); }, `color-${name}`); },
        useBrandColor() { this.change((design) => { design.theme.colors = { primary: null, accent: null, companion: null }; }); },
        get usesBrandColor() { return Object.values(this.design.theme.colors).every((value) => value === null); },
        setTheme(key, value) { if (this.design.theme[key] !== value) this.change((design) => { design.theme[key] = value; }); },
        templateLook() {
            const { font, corners, button } = this.templates[this.design.template];
            this.change((design) => { Object.assign(design.theme, { font, corners, button }); });
        },

        // ── Sections ──
        get current() { return this.design.sections.find((item) => item.id === this.section) ?? null; },
        label(item) { return item.content.title && item.type === 'free' ? item.content.title : this.types[item.type].label; },
        summary(item) {
            if (this.empty.includes(item.id)) return this.emptyNotes[item.type]?.text ?? 'Belum ada isi.';
            if (item.id === 'hero') return 'Selalu di atas';
            const layouts = this.types[item.type].layouts;
            return Object.keys(layouts).length > 1 ? layouts[item.layout] : '';
        },
        open(id, field = null) {
            this.tab = 'sections';
            this.section = id;
            this.picked = field;
            this.mark(!field);
            this.$nextTick(() => {
                this.$refs.panel.scrollTop = 0;
                const input = field && this.$refs.panel.querySelector(`[data-edit="${field}"]`);
                if (input) {
                    input.scrollIntoView({ block: 'center' });
                    input.focus({ preventScroll: true });
                } else {
                    this.$refs.heading?.focus({ preventScroll: true });
                }
            });
        },
        close() {
            const id = this.section;
            this.section = null;
            this.picked = null;
            this.mark();
            this.$nextTick(() => document.getElementById(`section-${id}`)?.focus());
        },
        edit(mutate, key = null) { this.change(() => mutate(this.current), key && `${this.section}-${key}`); },
        toggle(id) { this.change((design) => { const item = design.sections.find((row) => row.id === id); item.visible = !item.visible; }); },
        move(id, by, button) {
            const from = this.design.sections.findIndex((item) => item.id === id);
            const to = from + by;
            if (from < 1 || to < 1 || to >= this.design.sections.length) return;
            this.change((design) => { design.sections.splice(to, 0, ...design.sections.splice(from, 1)); });
            // The row was drawn in another place: keep the focus on its arrow, or on the other one at the end of the list.
            const arrows = button.parentElement;
            this.$nextTick(() => { (button.disabled ? arrows.querySelector('[data-move]:not(:disabled)') : button)?.focus(); });
        },
        dragStart(id, event) {
            this.dragged = { id, before: JSON.stringify(this.design) };
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', id);
        },
        dragOver(id) {
            if (!this.dragged || id === this.dragged.id || id === 'hero') return;
            const rows = this.design.sections;
            const to = rows.findIndex((item) => item.id === id);
            const from = rows.findIndex((item) => item.id === this.dragged.id);
            rows.splice(to, 0, ...rows.splice(from, 1));
        },
        dragEnd() {
            if (!this.dragged) return;
            const { before } = this.dragged;
            this.dragged = null;
            if (before === JSON.stringify(this.design)) return;
            this.past = [...this.past.slice(1 - HISTORY), before];
            this.future = [];
            this.queue();
        },
        get canAdd() { return this.design.sections.filter((item) => item.type === 'free').length < this.maxFree; },
        add() {
            const taken = this.design.sections.map((item) => item.id);
            const id = Array.from({ length: this.maxFree }, (_, index) => `free-${index + 1}`).find((candidate) => !taken.includes(candidate));
            if (!id) return;
            this.change((design) => {
                const place = design.sections.findIndex((item) => item.type === 'location');
                design.sections.splice(place < 1 ? design.sections.length : place, 0, { id, type: 'free', visible: true, layout: 'left', tone: 'auto', content: { title: '', text: '', images: [] } });
            });
            this.open(id, 'title');
        },
        remove() {
            const id = this.section;
            this.close();
            this.change((design) => { design.sections = design.sections.filter((item) => item.id !== id); });
        },

        // ── Texts: a field shows the ready-made text until the owner writes their own; the same text again means "ready-made". ──
        readyMade(key) { return this.defaults[this.current?.type]?.[key] ?? ''; },
        textOf(key) { return this.current?.content[key] || this.readyMade(key); },
        setText(key, value) {
            const text = value.trim() === this.readyMade(key).trim() ? '' : value;
            this.edit((item) => { item.content[key] = text; }, key);
        },
        fieldLabel(key) {
            if (key === 'text') return ['about', 'free'].includes(this.current.type) ? 'Cerita' : 'Kalimat pendek';
            return { title: 'Judul', button: 'Tulisan tombol' }[key];
        },
        /** Fill a field without disturbing the one being typed in. */
        fill(input, value) { if (document.activeElement !== input && input.value !== value) input.value = value; },

        get items() {
            const own = this.current?.content.items;
            const ready = this.defaults[this.current?.type]?.items ?? [];
            if (this.current?.type !== 'steps') return own ?? ready;
            return ready.map((item, index) => ({ title: own?.[index]?.title || item.title, text: own?.[index]?.text || item.text }));
        },
        setItem(index, key, value) {
            const items = copy(this.items);
            items[index][key] = value;
            this.edit((item) => { item.content.items = items; }, `item-${index}-${key}`);
        },
        addItem() {
            this.edit((item) => { item.content.items = [...copy(this.items), { title: '', text: '' }]; });
            this.$nextTick(() => this.$refs.panel.querySelector(`[data-item="${this.items.length - 1}"]`)?.focus());
        },
        removeItem(index) { this.edit((item) => { item.content.items = copy(this.items).filter((_, place) => place !== index); }); },

        // ── Pictures and records ──
        get imageLimit() { return this.imageLimits[this.current?.type] ?? 0; },
        get chosenImages() { return this.current?.content.images ?? []; },
        toggleImage(id) {
            const chosen = this.chosenImages;
            if (!chosen.includes(id) && this.imageLimit > 1 && chosen.length >= this.imageLimit) {
                this.toast('warning', `Paling banyak ${this.imageLimit} gambar. Lepas satu gambar dulu.`);
                return;
            }
            this.edit((item) => {
                if (chosen.includes(id)) item.content.images = chosen.filter((image) => image !== id);
                else item.content.images = this.imageLimit === 1 ? [id] : [...chosen, id];
            });
        },
        async upload(event) {
            const input = event.target;
            const file = input.files[0];
            input.value = '';
            if (!file) return;
            const section = this.section;
            this.uploading = true;
            try {
                const body = new FormData();
                body.append('file', file);
                const response = await fetch(urls.media, { method: 'POST', body, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
                const answer = await response.json().catch(() => ({}));
                if (!response.ok || !answer.id) throw new Error(response.status === 413 ? 'Gambar ini lebih besar dari 10 MB. Kecilkan dulu, lalu coba lagi.' : answer.message);
                this.images.unshift(answer);
                if (this.section === section && (this.imageLimit === 1 || this.chosenImages.length < this.imageLimit)) this.toggleImage(answer.id);
            } catch (error) {
                this.toast('error', isOffline(error) || !error.message ? 'Gambar belum terunggah. Periksa internet, lalu coba lagi.' : error.message);
            } finally {
                this.uploading = false;
            }
        },
        toggleService(id) {
            const chosen = this.current.content.serviceIds;
            if (!chosen.includes(id) && chosen.length >= this.maxServices) {
                this.toast('warning', `Paling banyak ${this.maxServices} layanan. Lepas satu layanan dulu.`);
                return;
            }
            this.edit((item) => { item.content.serviceIds = chosen.includes(id) ? chosen.filter((service) => service !== id) : [...chosen, id]; });
        },
    }));
});
