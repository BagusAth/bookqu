document.addEventListener('alpine:init', () => {
    async function json(url, options = {}) {
        const response = await fetch(url, { ...options, headers: { Accept: 'application/json', ...options.headers } })
            .catch(() => { throw new Error('Koneksi terputus. Periksa internet Anda, lalu coba lagi.'); });
        if (!response.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Permintaan gagal. Muat ulang halaman lalu coba lagi.');
        }
        const data = await response.json();
        if (!response.ok) {
            const messages = Object.values(data.errors ?? {}).flat();
            const error = new Error(messages.join(' ') || data.error || 'Permintaan tidak dapat diproses.');
            // Which field each message is about, so a form can put it there.
            error.fields = data.errors ?? (data.error_field ? { [data.error_field]: [data.error] } : {});
            throw error;
        }
        return data;
    }

    // Times show as 08.00 (Indonesian style, BQ-162) and are sent as 08:00.
    const shownTime = (time) => String(time ?? '').replace(':', '.');
    const sentTime = (time) => {
        const match = String(time ?? '').trim().match(/^(\d{1,2})[.:]?(\d{2})$/);
        return match ? `${match[1].padStart(2, '0')}:${match[2]}` : String(time ?? '').trim();
    };

    const toMinutes = (time) => {
        const match = sentTime(time).match(/^(\d{2}):(\d{2})$/);
        const minutes = match ? Number(match[1]) * 60 + Number(match[2]) : null;
        return minutes !== null && minutes <= 1440 && Number(match[2]) < 60 ? minutes : null;
    };
    // Where a shift ends on its opening day: one that closes at midnight or later fills the day to 24.00.
    const endOfDay = ({ opens_at, closes_at }) => {
        const [start, end] = [toMinutes(opens_at), toMinutes(closes_at)];
        return start !== null && end !== null && end < start ? 1440 : end;
    };
    const clock = (minutes) => String(Math.floor(minutes / 60)).padStart(2, '0') + '.' + String(minutes % 60).padStart(2, '0');

    Alpine.data('scheduleOpeningHours', (openingHours, unset = false) => ({
        nextKey: 0,
        edit: null,
        initial: '',
        days: {},
        closed: {},
        errors: [],
        // What is wrong per day: { messages, fields: ['0.opens_at'] }.
        problems: {},
        busy: false,
        dragged: false,
        held: null,
        // The fields under the days (automatic slots, days ahead) were touched.
        other: false,
        init() {
            for (let day = 1; day <= 7; day++) {
                this.days[day] = (openingHours[day] ?? []).map(interval => ({ opens_at: shownTime(interval.opens_at), closes_at: shownTime(interval.closes_at), key: ++this.nextKey }));
                this.closed[day] = this.days[day].length === 0;
            }
            this.initial = this.snapshot();
        },
        snapshot() {
            return JSON.stringify(Object.keys(this.days).map((day) => this.closed[day] ? [] : this.days[day].map(({ opens_at, closes_at }) => [opens_at, closes_at])));
        },
        get changed() {
            return this.initial !== this.snapshot();
        },
        // The bars share one scale: from the earliest opening to the latest closing of the week.
        get scale() {
            if (this.held) return this.held;
            const minutes = Object.keys(this.days).filter((day) => !this.closed[day]).flatMap((day) => this.days[day])
                .flatMap((interval) => [toMinutes(interval.opens_at), endOfDay(interval)]).filter((value) => value !== null);
            const from = Math.max(0, Math.floor(Math.min(540, ...minutes) / 60) - 1);
            const to = Math.min(24, Math.ceil(Math.max(1020, ...minutes) / 60) + 1);
            return { from, span: Math.max(1, to - from) };
        },
        get ticks() {
            const { from, span } = this.scale;
            const step = span > 14 ? 4 : 3;
            return Array.from({ length: Math.floor(span / step) + 1 }, (_, index) => ({
                label: String(from + index * step).padStart(2, '0') + '.00', left: (index * step * 100) / span,
            }));
        },
        // Where 09.00 to 17.00 would sit, while no day is open yet.
        get suggested() {
            const { from, span } = this.scale;
            return 'left:' + ((9 - from) * 100) / span + '%;width:' + 800 / span + '%';
        },
        segments(day) {
            const { from, span } = this.scale;
            return this.days[day].map((interval) => ({ key: interval.key, from: interval.opens_at, to: interval.closes_at, start: toMinutes(interval.opens_at), end: endOfDay(interval) }))
                .filter(({ start, end }) => start !== null && end !== null && end > start)
                .map((segment) => ({ ...segment, short: (segment.from + '–' + segment.to).replaceAll('.00', '').replace(/(^|–)0(\d)/g, '$1$2'), left: ((segment.start / 60 - from) * 100) / span, width: ((segment.end - segment.start) / 60 * 100) / span }));
        },
        // Moves one end of a bar in half hours. The scale stands still while dragging; ranges never cross or meet.
        drag(event, day, key, side) {
            event.preventDefault();
            const bar = event.target.closest('[data-hours-bar]').getBoundingClientRect();
            const ranges = [...this.days[day]].sort((a, b) => toMinutes(a.opens_at) - toMinutes(b.opens_at));
            const index = ranges.findIndex((interval) => interval.key === key);
            const interval = ranges[index];
            const scale = this.scale;
            const lowest = side === 'opens_at' ? (toMinutes(ranges[index - 1]?.closes_at) ?? scale.from * 60 - 30) + 30 : toMinutes(interval.opens_at) + 30;
            const highest = side === 'opens_at' ? endOfDay(interval) - 30 : (toMinutes(ranges[index + 1]?.opens_at) ?? (scale.from + scale.span) * 60 + 30) - 30;
            this.held = scale;
            const move = (pointer) => {
                this.dragged = true;
                const minutes = Math.round((scale.from + ((pointer.clientX - bar.left) / bar.width) * scale.span) * 2) * 30;
                interval[side] = clock(Math.max(lowest, Math.min(highest, minutes)));
            };
            const stop = () => {
                window.removeEventListener('pointermove', move);
                this.held = null;
                // The click that ends a drag must not open the day.
                setTimeout(() => { this.dragged = false; });
            };
            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', stop, { once: true });
            window.addEventListener('pointercancel', stop, { once: true });
        },
        summary(day) {
            if (this.closed[day]) return unset && this.allClosed ? 'Belum diatur' : 'Tutup';
            return this.days[day].map((interval) => (interval.opens_at || '…') + ' sampai ' + (interval.closes_at || '…')).join(', ');
        },
        get allClosed() {
            return Object.keys(this.days).every((day) => this.closed[day]);
        },
        fillWeek() {
            for (const day of Object.keys(this.days)) {
                this.days[day] = [{ key: ++this.nextKey, opens_at: '09.00', closes_at: '17.00' }];
                this.closed[day] = false;
            }
        },
        // A break splits the last open range in two; without a usable range an empty one is added.
        add(day) {
            const last = this.days[day].at(-1);
            const start = toMinutes(last?.opens_at);
            const end = toMinutes(last?.closes_at);
            if (start === null || end === null || end - start < 180) {
                this.days[day].push({ key: ++this.nextKey, opens_at: '', closes_at: '' });
                return;
            }
            const pause = start < 720 && end > 780 ? 720 : Math.floor((start + end) / 120) * 60;
            this.days[day].push({ key: ++this.nextKey, opens_at: clock(pause + 60), closes_at: last.closes_at });
            last.closes_at = clock(pause);
        },
        toggle(day) {
            if (this.closed[day]) return;
            if (this.days[day].length === 0) this.days[day].push({ key: ++this.nextKey, opens_at: '09.00', closes_at: '17.00' });
            this.edit = day;
        },
        copyToAll(source) {
            for (let day = 1; day <= 7; day++) {
                if (day === source) continue;
                this.days[day] = this.days[source].map(interval => ({ ...interval, key: ++this.nextKey }));
                this.closed[day] = this.closed[source];
            }
        },
        wrong(day, index, side) {
            const fields = this.problems[day]?.fields ?? [];
            return this.problems[day] && (fields.length === 0 || fields.includes(index + '.' + side)) ? 'true' : null;
        },
        // Messages about a day go to that day, the first one opens; the others stay above the save bar.
        refuse(errors, form) {
            const problems = {};
            for (const [key, messages] of Object.entries(errors)) {
                const [, day, field] = key.match(/^days\.([1-7])(?:\.(\d+\.\w+))?$/) ?? [];
                if (!day) {
                    this.errors.push(...messages);
                    continue;
                }
                problems[day] ??= { messages: [], fields: [] };
                problems[day].messages = [...new Set([...problems[day].messages, ...messages])];
                if (field) problems[day].fields.push(field);
            }
            this.problems = problems;
            const first = Object.keys(problems)[0];
            if (first) this.edit = Number(first);
            this.$nextTick(() => window.showRefusal(form));
        },
        async save(form) {
            this.busy = true;
            this.errors = [];
            this.problems = {};
            const fields = new FormData(form);
            const days = Object.fromEntries(Object.entries(this.days).map(([day, intervals]) => [
                day, this.closed[day] ? [] : intervals.map(({ opens_at, closes_at }) => ({ opens_at: sentTime(opens_at), closes_at: sentTime(closes_at) })),
            ]));
            const payload = { days, slot_open_days_ahead: fields.get('slot_open_days_ahead') || null };
            const autoOpenSlots = fields.get('auto_open_slots');
            if (autoOpenSlots === '1' || autoOpenSlots === '0') {
                payload.auto_open_slots = autoOpenSlots === '1';
            }
            try {
                const response = await fetch(form.action, {
                    method: 'PUT',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': fields.get('_token'),
                    },
                    body: JSON.stringify(payload),
                });
                if (response.headers.get('content-type')?.includes('application/json')) {
                    const data = await response.json();
                    if (response.ok && data.success === true) {
                        window.dispatchEvent(new CustomEvent('owner-saved'));
                        window.location.reload();
                        return;
                    }
                    if (data.errors) return this.refuse(data.errors, form);
                }
                this.refuse({ form: ['Jam buka gagal disimpan. Coba lagi.'] }, form);
            } catch {
                this.refuse({ form: ['Jam buka belum tersimpan karena koneksi terputus. Coba lagi.'] }, form);
            } finally {
                this.busy = false;
            }
        },
    }));

    Alpine.data('scheduleBulkPreview', (openingHours) => ({
        preview: null,
        checkedFields: '',
        started: false,
        error: '',
        // The message of each field that is wrong, by its name.
        problems: {},
        busy: false,
        openingChoices: [],
        openingWarning: '',
        chosen: '',
        timer: null,
        shownTime,
        // The dates are filled in already; the hours of that day follow.
        start(form) {
            if (this.started || !form.elements.tanggalmulai.value) return;
            this.started = true;
            if (form.elements.jammulai.value) this.changed(form);
            else this.useOpeningHours(form);
        },
        // Opened from a service or an empty day of the Slot tab: that service and those dates are filled in.
        prefill(form, { id, service, from, until }) {
            if (id !== 'slot-bulk' || !from) return;
            const choice = [...form.querySelectorAll('[name=idlayanan]')].find((field) => field.value === String(service));
            if (choice && !choice.checked) choice.click();
            const last = form.elements.tanggalselesai.max;
            form.elements.tanggalmulai.value = from;
            form.elements.tanggalselesai.value = last && until > last ? last : until;
            this.started = true;
            form.elements.jammulai.value = form.elements.jamselesai.value = '';
            this.useOpeningHours(form);
            this.changed(form);
        },
        // Every change counts the result again, once the form is complete.
        changed(form, settled = false) {
            this.preview = null;
            this.error = '';
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.check(form, settled), 350);
        },
        // A field that is filled in wrongly says so, but not while it is still being typed in. An empty one waits.
        findProblems(form, settled) {
            const said = { jammulai: 'Tulis jam seperti 08.00.', jamselesai: 'Tulis jam seperti 17.00 atau 24.00.', intervalslot: 'Isi 5 sampai 480 menit, kelipatan 5.' };
            this.problems = Object.fromEntries([...form.elements]
                .filter((field) => field.name && field.value !== '' && field.willValidate && !field.checkValidity() && (settled || field !== document.activeElement))
                .map((field) => [field.name, said[field.name] ?? field.validationMessage]));
        },
        get headline() {
            if (this.preview) return this.preview.to_create ? this.preview.to_create + ' slot baru akan dibuka' : (this.preview.days_count === 0 && this.preview.closed_count ? (this.preview.closed_count === 1 ? 'Tanggal ini tutup' : 'Semua tanggal ini tutup') : 'Tidak ada slot baru');
            if (this.busy) return 'Menghitung…';
            return Object.keys(this.problems).length ? 'Belum bisa dihitung' : 'Pratinjau';
        },
        get note() {
            if (!this.preview) return Object.keys(this.problems).length ? 'Perbaiki dulu kolom yang ditandai merah.' : 'Isi tanggal dan jam untuk melihat jumlah slot.';
            const { to_create, already_exist, closed_count, days_count } = this.preview;
            if (days_count === 0 && closed_count) return 'Pilih tanggal lain, atau buka lagi tanggalnya di tab Libur & tutup.';
            const skipped = [already_exist ? already_exist + ' slot sudah ada, tidak digandakan.' : '', closed_count ? closed_count + ' tanggal tutup dilewati.' : ''].filter(Boolean).join(' ');
            return (to_create ? 'Belum disimpan. Tekan tombolnya untuk membuka. ' : (skipped ? '' : 'Rentang jamnya lebih pendek dari jaraknya.')) + skipped;
        },
        useOpeningHours(form) {
            const value = form.elements.tanggalmulai.value;
            if (!value) {
                this.openingWarning = 'Pilih tanggal terlebih dahulu.';
                return;
            }
            const weekday = new Date(value + 'T00:00:00Z').getUTCDay() || 7;
            this.openingChoices = openingHours[weekday] || [];
            this.openingWarning = this.openingChoices.length ? '' : Object.keys(openingHours).length === 0 ? 'Jam buka belum diisi, jadi isi jamnya sendiri.' : 'Hari itu tutup menurut jam buka. Isi jamnya sendiri bila tetap ingin membuka slot.';
            if (this.openingChoices.length) this.applyOpeningHours(form, this.openingChoices[0]);
        },
        applyOpeningHours(form, interval) {
            this.chosen = interval.opens_at;
            form.elements.jammulai.value = shownTime(interval.opens_at);
            form.elements.jamselesai.value = shownTime(interval.closes_at);
            this.openingWarning = '';
            this.changed(form, true);
        },
        fingerprint(form) {
            return new URLSearchParams(new FormData(form)).toString();
        },
        canSave(form) {
            return !this.busy && this.preview?.to_create > 0 && this.checkedFields === this.fingerprint(form);
        },
        async check(form, settled = false) {
            if (this.busy) {
                this.changed(form, settled);
                return;
            }
            this.findProblems(form, settled);
            if (!form.checkValidity()) return;
            this.busy = true;
            const fields = this.fingerprint(form);
            try {
                const result = await json(form.dataset.previewUrl, { method: 'POST', body: new URLSearchParams(fields) });
                if (fields === this.fingerprint(form)) {
                    this.preview = result;
                    this.checkedFields = fields;
                }
            } catch (error) {
                const known = Object.entries(error.fields ?? {}).filter(([name]) => ['tanggalmulai', 'tanggalselesai', 'jammulai', 'jamselesai', 'intervalslot'].includes(name));
                this.problems = Object.fromEntries(known.map(([name, messages]) => [name, messages[0]]));
                this.error = known.length ? '' : error.message;
            } finally {
                this.busy = false;
            }
        },
    }));

    // The owner thinks in percent; the rule is stored as a multiplier (10% more = 1.1).
    Alpine.data('scheduleWeekendPrice', (initial) => ({
        ...initial,
        get value() {
            return this.type === 'fixed' ? this.fixed : (1 + (Number(this.percent) || 0) / 100).toFixed(2);
        },
        // SlotPricing does not apply a rule that would make the weekend free, so it is refused.
        get problem() {
            if (this.type === 'multiplier') return Number(this.percent) < -99 ? 'Potongan akhir pekan paling banyak 99%.' : '';
            return this.type === 'fixed' && this.fixed !== '' && Number(this.fixed) < 1 ? 'Harga akhir pekan paling sedikit Rp1.' : '';
        },
        get result() {
            const amount = this.type === 'fixed' ? Number(this.fixed) || 0 : this.base * Number(this.value);
            return 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(amount));
        },
    }));

    Alpine.data('schedulePriceSimulator', (serviceId = '') => ({
        serviceId,
        hours: [],
        // Why a day has no prices, or what to know about the prices shown (SimulateSlotPrices).
        status: '',
        message: '',
        error: '',
        busy: false,
        // Bars start at the lowest price minus a base height, so a small difference is still visible.
        get bars() {
            const prices = this.hours.map((hour) => hour.price);
            const low = Math.min(...prices);
            const high = Math.max(...prices);
            return this.hours.map((hour) => ({
                time: shownTime(hour.time), price: hour.price, raised: hour.price > low,
                height: high === low ? 70 : 55 + ((hour.price - low) * 45) / (high - low),
            }));
        },
        // One price all day needs a sentence, not a chart.
        get flat() {
            return this.hours.length > 0 && this.hours.every((hour) => hour.price === this.hours[0].price && hour.rule_label === this.hours[0].rule_label);
        },
        // Hours in a row with the same price and rule, as one line.
        get ranges() {
            const ranges = [];
            for (const hour of this.hours) {
                const last = ranges.at(-1);
                if (last && last.price === hour.price && last.label === hour.rule_label) last.to = shownTime(hour.time);
                else ranges.push({ from: shownTime(hour.time), to: shownTime(hour.time), price: hour.price, label: hour.rule_label, raised: hour.peak.length > 0 || ['override', 'special_date'].includes(hour.source) });
            }
            return ranges;
        },
        get groups() {
            const low = Math.min(...this.hours.map((hour) => hour.price));
            const groups = new Map();
            for (const hour of this.hours) {
                const key = hour.rule_label + hour.price;
                if (!groups.has(key)) groups.set(key, { label: hour.rule_label, price: hour.price, raised: hour.price > low });
            }
            return [...groups.values()];
        },
        get closed() {
            return ['closed', 'closed_date'].includes(this.status) && this.hours.length === 0;
        },
        rupiah: (amount) => 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(Number(amount) || 0)),
        // The hours are read when the panel opens; a day of the week chart brings its own date.
        opened(form, { id, date }) {
            if (id !== 'price-check') return;
            if (date) form.elements.tanggal.value = date;
            this.simulate(form);
        },
        async simulate(form) {
            if (this.busy) return;
            this.busy = true;
            this.hours = [];
            this.status = '';
            this.message = '';
            this.error = '';
            const params = new URLSearchParams(new FormData(form)).toString();
            try {
                const data = await json(form.action + '?' + params);
                if (params === new URLSearchParams(new FormData(form)).toString()) {
                    this.hours = data.hours;
                    this.status = data.status;
                    this.message = data.message ?? '';
                }
            } catch (error) {
                this.error = error.message;
            } finally {
                this.busy = false;
            }
        },
    }));
});
