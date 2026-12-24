// Halaman Booking, tab Halaman depan: the frame shows the real customer page, rendered by the server from the
// unsaved fields, so what the owner sees is what customers get. Nothing is stored by the preview.
document.addEventListener('alpine:init', () => {
    const WIDTHS = { phone: 390, desktop: 1280 };
    // The frame is a picture: no links, no scrollbar, and without the "Pratinjau" note of the full page.
    const FRAME_STYLE = '<style>[data-preview-note]{display:none!important}a,button{pointer-events:none}html{scrollbar-width:none}</style></head>';

    window.Alpine.data('ownerLanding', ({ fields, published, edited, previewUrl }) => ({
        ...fields,
        published,
        previewUrl,
        saved: null,
        html: '',
        failed: false,
        device: 'phone',
        scale: 0.7,
        timer: null,
        request: 0,

        init() {
            this.saved = edited ? '' : this.snapshot;
            this.$watch('snapshot', () => {
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.refresh(), 350);
            });
            this.refresh();
            this.observer = new ResizeObserver(() => this.fit());
            this.observer.observe(this.$refs.frame);
        },
        destroy() {
            clearTimeout(this.timer);
            this.observer?.disconnect();
        },

        get snapshot() { return JSON.stringify([this.template, this.headline.trim(), [...this.sections].sort(), String(this.banner)]); },
        get dirty() { return this.snapshot !== this.saved; },
        get frameWidth() { return WIDTHS[this.device]; },

        fit() { this.scale = this.$refs.frame.clientWidth / this.frameWidth; },
        show(device) {
            this.device = device;
            this.$nextTick(() => this.fit());
        },

        async refresh() {
            const request = ++this.request;
            const body = new FormData();
            body.append('_token', this.$root.querySelector('[name=_token]').value);
            body.append('action', 'save');
            body.append('template', this.template);
            body.append('headline', this.headline);
            body.append('banner_asset_id', this.banner);
            this.sections.forEach((section) => body.append('sections[]', section));
            try {
                const response = await fetch(this.previewUrl, { method: 'POST', body, headers: { Accept: 'application/json' } });
                if (!response.ok || response.redirected) throw new Error('preview failed');
                const html = await response.text();
                if (request !== this.request) return;
                this.html = html.replace('</head>', FRAME_STYLE);
                this.failed = false;
            } catch {
                if (request === this.request) this.failed = true;
            }
        },
    }));
});
