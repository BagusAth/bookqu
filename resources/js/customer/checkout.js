document.addEventListener('alpine:init', () => {
    Alpine.data('customerCheckout', config => ({
        ...config,
        initialTotal: config.total,
        storageKey: 'bookqu_saved_customer:' + config.slug,
        // What was typed in this tab, so changing the time does not empty the form. Gone with the tab.
        draftKey: 'bookqu_checkout_draft:' + config.slug,
        display: null,
        // What the order costs without the refused promo code, shown beside the reason.
        fallback: null,
        promoInput: config.voucherCode,
        noteOpen: Boolean(config.note),
        fieldErrors: { name: '', email: '', phone: '' },
        // The customer already pressed the button; the form follows as soon as the total is known.
        submitWhenReady: false,
        quoteKey: JSON.stringify({ peserta: 1, voucher_code: '', selected_addons: [] }),
        quotePending: false,
        quoteError: '',
        promoError: '',
        quoteTimer: null,
        request: null,
        remember: false,
        hasSavedContact: false,
        submitting: false,

        init() {
            this.quantities = Object.fromEntries(this.addOnOptions.map(item => [item.id, Number(config.quantities[item.id]) || 0]));
            // The messages below the fields replace the browser's own bubbles.
            this.$refs.form.noValidate = true;
            this.restoreDraft();
            try {
                const saved = JSON.parse(localStorage.getItem(this.storageKey) ?? 'null');
                if (saved && typeof saved === 'object') {
                    this.name ||= typeof saved.name === 'string' ? saved.name : '';
                    this.email ||= typeof saved.email === 'string' ? saved.email : '';
                    this.phone ||= typeof saved.phone === 'string' ? saved.phone : '';
                    this.remember = this.hasSavedContact = true;
                }
            } catch {
                // Storage may be unavailable in private or restricted browsers.
            }

            this.$watch('contactDraft', draft => this.storeDraft(draft));
            this.$watch('quoteInput', () => this.queueQuote());
            this.queueQuote();
        },

        destroy() {
            clearTimeout(this.quoteTimer);
            this.request?.abort();
        },

        get contactDraft() {
            return JSON.stringify({
                name: this.name, email: this.email, phone: this.phone, note: this.note,
                participants: this.participants, quantities: this.quantities,
            });
        },

        restoreDraft() {
            try {
                const draft = JSON.parse(sessionStorage.getItem(this.draftKey) ?? 'null');
                ['name', 'email', 'phone', 'note'].forEach(field => {
                    if (typeof draft?.[field] === 'string') this[field] ||= draft[field];
                });
                this.noteOpen ||= Boolean(this.note);
                // After a refused form the server already gave back what was sent.
                if (this.refused || !draft) return;
                this.participants = Math.min(this.maxParticipants, Math.max(1, Number(draft.participants) || 1));
                this.addOnOptions.forEach(item => {
                    this.quantities[item.id] = Math.max(0, Number(draft.quantities?.[item.id]) || 0);
                });
            } catch {
                // Storage may be unavailable in private or restricted browsers.
            }
        },

        // Removed by the paid page, once the order exists.
        storeDraft(draft) {
            try {
                sessionStorage.setItem(this.draftKey, draft);
            } catch {
                // The form still works without it.
            }
        },

        get selectedAddOns() {
            return this.addOnOptions
                .filter(item => Number(this.quantities[item.id]) > 0)
                .map(item => ({ id: item.id, quantity: Number(this.quantities[item.id]) }));
        },

        get quoteInput() {
            return { peserta: this.participants, voucher_code: this.voucherCode, selected_addons: this.selectedAddOns };
        },

        get ready() {
            return !this.quotePending && JSON.stringify(this.quoteInput) === this.quoteKey;
        },

        get shown() {
            return this.promoError ? this.fallback : this.display;
        },

        get totalLabel() {
            if (this.promoError && this.fallback) return this.fallback.total;
            if (this.ready) return this.display?.total ?? this.initialTotal;
            return this.quoteError ? '—' : 'Menghitung…';
        },

        get promoApplied() {
            return Boolean(this.ready && this.voucherCode && this.display?.promo);
        },

        get submitLabel() {
            if (this.promoError) return 'Lanjut tanpa promo';
            return this.totalLabel === 'Rp0' ? 'Buat reservasi' : 'Lanjut ke pembayaran';
        },

        applyPromo() {
            this.voucherCode = this.promoInput;
        },

        removePromo() {
            this.promoInput = this.voucherCode = '';
        },

        get feedback() {
            if (this.promoError || (this.voucherCode && !this.quoteError)) return '';
            if (this.quoteError) return this.quoteError;
            return this.ready ? '' : 'Tunggu sampai total pesanan selesai dihitung.';
        },

        queueQuote() {
            clearTimeout(this.quoteTimer);
            this.request?.abort();
            this.quoteError = this.promoError = '';
            const input = JSON.stringify(this.quoteInput);
            this.quotePending = input !== this.quoteKey;
            if (this.quotePending) this.quoteTimer = setTimeout(() => this.refreshQuote(input), 400);
            else this.sendWhenReady();
        },

        async refreshQuote(input) {
            const request = new AbortController();
            this.request = request;
            try {
                const response = await fetch(this.quoteUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.$refs.checkoutToken.value },
                    body: input,
                    signal: request.signal,
                });
                const data = await response.json();
                if (request.signal.aborted || input !== JSON.stringify(this.quoteInput)) return;
                if (!response.ok) {
                    this.submitWhenReady = false;
                    this.fallback = data.display || null;
                    this.promoError = data.errors?.voucher_code?.[0] || '';
                    if (this.promoError) return;
                    this.quoteError = Object.values(data.errors || {}).flat()[0] || 'Harga tidak dapat dihitung. Coba lagi.';
                    return;
                }
                this.display = data.display;
                this.$refs.checkoutFingerprint.value = data.checkout_fingerprint;
                this.quoteKey = input;
            } catch {
                if (request.signal.aborted) return;
                this.submitWhenReady = false;
                this.quoteError = 'Harga tidak dapat dihitung. Coba lagi.';
            } finally {
                if (!request.signal.aborted) {
                    this.quotePending = false;
                    this.sendWhenReady();
                }
            }
        },

        forgetContact() {
            try {
                localStorage.removeItem(this.storageKey);
            } catch {
                return;
            }
            this.remember = this.hasSavedContact = false;
        },

        sendWhenReady() {
            if (!this.submitWhenReady || !this.ready) return;
            this.submitWhenReady = false;
            // The hidden fields follow the values on the next tick.
            this.$nextTick(() => this.$refs.form.requestSubmit());
        },

        // One message below each field that is not right yet; the first one gets the focus.
        checkFields() {
            this.fieldErrors = {
                name: this.name.length >= 2 ? '' : 'Tulis nama lengkap Anda.',
                email: /^[^\s@]+@[^\s@]+\.[^\s@.]{2,}$/.test(this.email) ? '' : 'Tulis email yang lengkap, misalnya nama@gmail.com.',
                phone: /^\+?(?:\d[\s-]?){9,14}\d$/.test(this.phone) ? '' : 'Tulis nomor WhatsApp 10 sampai 15 angka, misalnya 081234567890.',
            };
            const first = Object.keys(this.fieldErrors).find(field => this.fieldErrors[field]);
            if (first) document.getElementById({ name: 'namapelanggan', email: 'email', phone: 'nomorhp' }[first]).focus();
            return !first;
        },

        submit(event) {
            if (this.submitting || !this.checkFields()) {
                event.preventDefault();
                return;
            }
            const withoutPromo = Boolean(this.promoError);
            if (withoutPromo || !this.ready || this.promoInput !== this.voucherCode) {
                event.preventDefault();
                this.submitWhenReady = true;
                if (withoutPromo) this.removePromo();
                else if (this.promoInput !== this.voucherCode) this.applyPromo();
                else if (this.quoteError) this.queueQuote();
                return;
            }
            if (this.remember) {
                try {
                    localStorage.setItem(this.storageKey, JSON.stringify({ name: this.name, email: this.email, phone: this.phone }));
                } catch {
                    // Booking can continue when browser storage is unavailable.
                }
            }
            this.submitting = true;
        },
    }));
});
