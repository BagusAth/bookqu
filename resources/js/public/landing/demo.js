/**
 * The demo of the public pages: a small BookQu. The visitor books as a customer on the phone and works as the owner in
 * the window beside it. Both read the same example bookings (demo-days.js); nothing leaves this browser tab.
 * The story that plays it by itself is in demo-story.js and works through the same buttons as the visitor.
 */
import { BUSINESSES } from './business.js';
import { count } from './count.js';
import { BUSY, HALF_YEAR, HOURS, KINDS, MONTH_BEFORE, NEXT_DAYS, RUNNING, TODAY, VISITS, WEEK, WEEKS, bookingsOf, endOf, reviewsOf } from './demo-days.js';
import { story } from './demo-story.js';
import { EASE, countTo, prefersReducedMotion, rupiah } from './motion.js';

const VISITOR = 'Maya';
const WALK_IN = 'Joko';
const COLOR = '#5746D9';
const PROMO = { code: 'HEMAT10', percent: 10 };
const STATUS = { paid: 'Terkonfirmasi', completed: 'Selesai', cancelled: 'Dibatalkan', no_show: 'Tidak datang' };

/** Stands in for a booking whose card is about to close: the texts on it are still worked out once after the booking is gone. */
const GONE = { name: '', code: '', row: 0, hour: 0, service: 0, people: 1, amount: 0, status: 'cancelled', refund: null, method: '' };
const REPLIES = { thanks: (name) => `Terima kasih, ${name}. Sampai jumpa lagi!`, sorry: (name) => `Maaf, ${name}. Kami perbaiki sebelum kunjungan berikutnya.` };

/** Merges with the getters intact; a spread would replace them by their value of that moment. */
const combine = (...parts) => parts.reduce((whole, part) => Object.defineProperties(whole, Object.getOwnPropertyDescriptors(part)), {});

document.addEventListener('alpine:init', () => {
    window.Alpine.data('bookingDemo', (providerPercent = 0, pictures = '') => combine(story(), {
        hours: HOURS,
        today: TODAY,
        nextDays: NEXT_DAYS,
        months: HALF_YEAR,
        pictures,
        providerPercent,
        endOf,
        /** The month as a board: hours down, weekdays across. Level 0 is a quiet hour. */
        heatCells: BUSY.flatMap((levels, hour) => [{ key: `${hour}`, hour: '', text: HOURS[hour] }, ...levels.map((level, day) => ({ key: `${hour}-${day}`, level, text: level === 0 ? 'sepi' : '' }))]),
        promoCode: PROMO.code,
        rupiah,

        // What both sides share. `type` changes together with the bookings, never before them.
        type: 'court',
        bookings: [],
        closed: [],
        promo: false,
        color: COLOR,
        look: 'modern',
        /** Services the owner switched off, and whether the extra is on offer. */
        hidden: [],
        extraOn: true,
        quietPromo: false,
        reviews: [],
        paidOut: 0,

        // The customer's phone
        side: 'customer',
        step: 'time',
        serviceIndex: 0,
        rowIndex: 0,
        hourIndex: -1,
        customer: VISITOR,
        withExtra: false,
        withPromo: false,
        method: 'QRIS',
        /** The visitor pressed a day that the example does not play. */
        otherDay: false,
        paying: false,
        payments: 0,
        moving: false,
        ownId: null,

        // The owner's window
        view: 'home',
        filter: 'all',
        panel: null,
        cashName: '',
        reply: '',
        replyKind: 'thanks',
        shownIncome: 0,
        notice: '',
        /** News on the side that a phone does not show at the moment. */
        unread: { customer: 0, owner: 0 },

        init() {
            // Kept, because `$root` is gone for a button that its own press removes.
            this.section = this.$root;
            this.start();
            this.lookAt(0);
            this.$watch('panel', (now, before) => this.followPanel(now, before));
            this.$watch('income', (now, before) => {
                this.stopCounting?.();
                this.stopCounting = countTo(before, now, (amount) => { this.shownIncome = amount; }, 800);
            });
            this.waitForVisitor();
        },
        /** The keyboard follows into the side panel, and back to where it was opened. Never while the story acts. */
        followPanel(now, before) {
            if (now && ! before) {
                this.opener = this.acting ? null : document.activeElement;
                if (! this.acting) {
                    this.$nextTick(() => this.$refs.closePanel.focus({ preventScroll: true }));
                }
            } else if (! now && before && ! this.acting && (document.activeElement === document.body || this.$refs.panel.contains(document.activeElement))) {
                this.opener?.focus({ preventScroll: true });
            }
        },
        start() {
            const type = this.$store.business.type;
            this.section.querySelectorAll('.lp-chip').forEach((chip) => chip.remove());
            Object.assign(this, {
                type, bookings: bookingsOf(type), closed: ['1-6'], paidOut: 0, ownId: null, promo: false, color: COLOR, customer: VISITOR, method: 'QRIS',
                look: 'modern', hidden: [], extraOn: true, quietPromo: false, reviews: reviewsOf(type),
                view: 'home', filter: 'all', panel: null, unread: { customer: 0, owner: 0 }, payments: this.payments + 1, notice: `${TODAY.full}, pukul 16.10`,
            });
            this.suggest('thanks');
            this.newOrder();
            this.shownIncome = this.income;
        },
        /** The kind of business the visitor presses: the picture fades over, and the story begins again with it. */
        choose(type) {
            if (type !== this.type) {
                this.fadePhone();
            }
            this.$store.business.choose(type);
            this.play(0);
            this.comeIntoView(this.$refs.kinds);
        },
        /** The phone comes up anew with the other kind of business. */
        fadePhone() {
            if (! prefersReducedMotion()) {
                this.$refs.screen.animate({ opacity: [0, 1] }, { duration: 420, easing: 'cubic-bezier(.4, 0, .2, 1)' });
            }
        },

        // ── Shared facts ──
        get kind() {
            return KINDS[this.type];
        },
        get picture() {
            return BUSINESSES[this.type].picture;
        },
        pictureOf(row) {
            return `${this.pictures}/${this.kind.pictures[row] ?? this.picture}.svg`;
        },
        get initials() {
            const words = this.$store.business.name.trim().split(/\s+/);

            return (words.length > 1 ? words[0][0] + words[1][0] : words[0].slice(0, 2)).toUpperCase();
        },
        until(booking) {
            return endOf(booking.hour, this.kind.services[booking.service]?.minutes ?? 60);
        },
        /** Each row is a service of its own: a court, a studio, a class. */
        get rowIsService() {
            return this.kind.places !== undefined;
        },
        /** Several people share an hour. */
        get isShared() {
            return this.kind.places > 1;
        },
        get active() {
            return this.bookings.filter((booking) => booking.status !== 'cancelled');
        },
        at(row, hour) {
            return this.active.filter((booking) => booking.row === row && booking.hour === hour);
        },
        taken(row, hour) {
            return this.at(row, hour).reduce((sum, booking) => sum + booking.people, 0);
        },
        isClosed(row, hour) {
            return this.closed.includes(`${row}-${hour}`);
        },
        /** Free for one more booking: still ahead, open, and with places for everyone in it. */
        isFree(row, hour, people = 1) {
            return hour > RUNNING && ! this.isClosed(row, hour) && this.taken(row, hour) + people <= (this.kind.places ?? 1);
        },
        canMove(booking, row, hour) {
            return ! (booking.row === row && booking.hour === hour) && this.isFree(row, hour, booking.people);
        },
        /** An hour the customer can choose now, for a new booking or for the one being moved. */
        canPick(row, hour) {
            if (this.rowIsService && this.hidden.includes(row) && ! this.moving) {
                return false;
            }

            return this.moving ? this.canMove(this.own, row, hour) : this.isFree(row, hour);
        },
        freedText(booking, hour) {
            return this.isShared ? `${booking.people} tempat pukul ${HOURS[hour]} kosong lagi.` : `Jam ${HOURS[hour]} kosong lagi.`;
        },
        find(id) {
            return this.bookings.find((booking) => booking.id === id);
        },
        /** A row of the former kind may still be on screen for a moment after a switch, with a service this kind does not have. */
        serviceName(booking) {
            return this.kind.services[booking.service]?.name ?? '';
        },
        /** What was booked and with whom, or on which court. */
        serviceAndRow(booking) {
            return this.rowIsService ? this.serviceName(booking) : `${this.serviceName(booking)}, ${this.kind.rows[booking.row]}`;
        },
        statusText(booking) {
            if (booking.refund === 'requested') {
                return 'Minta uang kembali';
            }

            if (booking.status === 'paid' && booking.hour < RUNNING) {
                return 'Belum ditutup';
            }

            return booking.status === 'paid' && booking.hour === RUNNING ? 'Berlangsung' : STATUS[booking.status];
        },
        /** The tones of `lp-demo-badge`; the same meanings as in the owner's portal. */
        statusTone(booking) {
            if (this.needsAction(booking)) {
                return 'wait';
            }

            return booking.status !== 'paid' ? 'past' : booking.hour === RUNNING ? 'now' : 'sure';
        },

        // ── Customer ──
        get service() {
            return this.kind.services[this.serviceIndex];
        },
        get own() {
            return this.find(this.ownId);
        },
        get shownOwn() {
            return this.own ?? GONE;
        },
        get discount() {
            return this.promo && this.withPromo ? Math.round(this.service.price * PROMO.percent / 100) : 0;
        },
        get total() {
            return this.service.price + (this.withExtra && this.extraOn ? this.kind.extra.price : 0) - this.discount;
        },
        newOrder() {
            Object.assign(this, { step: 'service', moving: false, paying: false, serviceIndex: 0, rowIndex: 0, hourIndex: -1, withExtra: false, withPromo: false, otherDay: false });
        },
        chooseService(index) {
            this.serviceIndex = index;
            this.hourIndex = -1;
            this.chooseRow(this.rowIsService ? index : this.rowIndex);
            this.step = 'time';
        },
        chooseRow(row) {
            this.rowIndex = row;
            this.keepChoiceFree();
        },
        /** A new customer opens the hours of this row. */
        lookAt(row, hour = -1) {
            this.newOrder();
            if (this.rowIsService && this.hidden.includes(row)) {
                return;
            }
            this.chooseService(this.rowIsService ? row : 0);
            this.chooseRow(row);
            this.hourIndex = hour;
            this.keepChoiceFree();
        },
        /** The customer is in the middle of something that the owner's actions must not take away. */
        get isBusy() {
            return ['data', 'pay'].includes(this.step) || this.paying || this.moving;
        },
        startMove() {
            Object.assign(this, { moving: true, step: 'time', serviceIndex: this.own.service, rowIndex: this.own.row, hourIndex: -1 });
        },
        /** What the hour says below its time. */
        hourNote(hour) {
            if (hour <= RUNNING) {
                return 'Lewat';
            }
            if (! this.canPick(this.rowIndex, hour)) {
                return this.moving && this.own.row === this.rowIndex && this.own.hour === hour ? 'Sekarang' : 'Penuh';
            }

            return this.isShared ? `${this.kind.places - this.taken(this.rowIndex, hour)} tempat` : `sampai ${endOf(hour, this.service.minutes)}`;
        },
        get freeHours() {
            return HOURS.filter((_, hour) => this.canPick(this.rowIndex, hour)).length;
        },
        back() {
            const to = { time: this.moving ? 'done' : 'service', data: 'time', pay: 'data', review: this.own ? 'done' : 'service' }[this.step];
            Object.assign(this, { step: to, moving: false });
        },
        get screenTitle() {
            if (this.step === 'done') {
                return this.shownOwn.status === 'cancelled' ? 'Booking dibatalkan' : this.shownOwn.status === 'completed' ? 'Terima kasih sudah datang' : this.shownOwn.refund === 'requested' ? 'Pengajuan terkirim' : this.shownOwn.moved ? 'Jadwal sudah diubah' : 'Pembayaran berhasil';
            }

            return { service: 'Pilih layanan', time: this.moving ? 'Ubah jadwal' : 'Pilih jadwal', data: 'Data & pembayaran', pay: 'Pembayaran', review: 'Ulasan' }[this.step];
        },
        /** One of the three steps of a booking, or 0 for a screen outside them. */
        get screenStep() {
            return this.moving ? 0 : { service: 1, time: 2, data: 3 }[this.step] ?? 0;
        },
        confirmTime() {
            if (! this.canPick(this.rowIndex, this.hourIndex)) {
                return;
            }
            if (! this.moving) {
                this.step = 'data';

                return;
            }
            const from = this.own.hour;
            Object.assign(this.own, { row: this.rowIndex, hour: this.hourIndex, moved: true });
            Object.assign(this, { moving: false, step: 'done' });
            this.open('calendar');
            this.tell(`${this.own.name} pindah dari ${HOURS[from]} ke ${HOURS[this.hourIndex]}. ${this.freedText(this.own, from)}`);
            this.halo(`cell-${this.own.row}-${this.own.hour}`);
        },
        async pay() {
            if (this.paying || ! this.isFree(this.rowIndex, this.hourIndex)) {
                return;
            }
            const payment = ++this.payments;
            const byVisitor = ! this.acting;
            const order = { name: this.customer.trim() || VISITOR, row: this.rowIndex, hour: this.hourIndex, service: this.serviceIndex, amount: this.total, online: true, method: this.method, own: true, withPromo: this.discount > 0 };
            this.paying = true;
            this.open('calendar');
            await new Promise((resolve) => setTimeout(resolve, prefersReducedMotion() ? 0 : 450));
            await this.fly();
            if (payment !== this.payments) {
                return;
            }
            if (! this.isFree(order.row, order.hour)) {
                this.paying = false;
                this.step = 'time';
                this.keepChoiceFree();

                return;
            }

            const id = this.add(order);
            Object.assign(this, { paying: false, step: 'done', ownId: id });
            this.tell(`Booking baru, ${HOURS[order.hour]} di ${this.kind.rows[order.row]}. ${rupiah(order.amount)} lunas.`);
            if (byVisitor) {
                count('demo_booking');
                this.$nextTick(() => this.$refs.confirmed?.focus({ preventScroll: true }));
            }
        },
        askRefund() {
            this.own.refund = 'requested';
            this.open('home');
            this.tell(`${this.own.name} mengajukan pengembalian dana. Pemilik yang memutuskan.`);
        },
        /** The booking travels from the button on the phone to its hour in the owner's calendar. */
        async fly() {
            await this.$nextTick();
            const target = this.part(`cell-${this.rowIndex}-${this.hourIndex}`);
            if (prefersReducedMotion() || ! target?.offsetParent) {
                return;
            }
            const from = this.$refs.pay.getBoundingClientRect();
            const to = target.getBoundingClientRect();
            const base = this.section.getBoundingClientRect();
            const chip = document.createElement('span');
            chip.className = 'lp-chip bq-num';
            chip.ariaHidden = 'true';
            chip.textContent = HOURS[this.hourIndex];
            Object.assign(chip.style, { left: `${to.left - base.left}px`, top: `${to.top - base.top}px`, width: `${to.width}px`, height: `${to.height}px` });
            this.section.append(chip);

            const x = from.left + from.width / 2 - (to.left + to.width / 2);
            const y = from.top + from.height / 2 - (to.top + to.height / 2);
            const flight = chip.animate(
                [
                    { transform: `translate(${x}px, ${y}px) scale(1.1)`, opacity: 0 },
                    { transform: `translate(${x}px, ${y - 24}px) scale(1.15)`, opacity: 1, offset: 0.18 },
                    { transform: `translate(${x * 0.4}px, ${y * 0.4 - 70}px) scale(1.2) rotate(3deg)`, opacity: 1, offset: 0.6 },
                    { transform: 'none', opacity: 1 },
                ],
                { duration: 950, easing: EASE, fill: 'forwards' },
            );
            // A page in the background pauses its animations; the booking must finish anyway.
            await Promise.race([flight.finished.catch(() => {}), new Promise((resolve) => setTimeout(resolve, 1300))]);
            chip.remove();
        },

        // ── Owner ──
        add(booking) {
            const id = this.bookings.length + 1;
            this.bookings.push({ id, code: `BKQ-${4118 + id * 7}`, people: 1, status: 'paid', refund: null, own: false, moved: false, ...booking });

            return id;
        },
        /** News for the owner. `forCustomer` when the phone changes with it. */
        tell(text, forCustomer = false) {
            this.notice = text;
            if (! prefersReducedMotion()) {
                this.$refs.notice.animate([{ backgroundColor: '#FFB433' }, {}], { duration: 1800, easing: 'ease-out' });
            }
            if (this.side === 'customer') {
                this.unread.owner++;
            } else if (forCustomer && ! this.showsBoth) {
                this.unread.customer++;
            }
        },
        show(side) {
            this.side = side;
            this.unread[side] = 0;
            this.bringMenu();
        },
        open(view) {
            Object.assign(this, { view, panel: null });
            this.$refs.view.scrollTop = 0;
            this.bringMenu();
            // The phone shows what this page changes, unless the customer is in the middle of a booking.
            if (view === 'reviews' && ! this.isBusy) {
                this.step = 'review';
            }
            if (view === 'page' && ! this.isBusy && (this.step !== 'time' || this.hourIndex === -1)) {
                this.lookAt(2, 5);
            }
            if (view === 'services' && ! this.isBusy) {
                this.newOrder();
            }
            if (view === 'promo' && ! this.isBusy) {
                this.lookAt(0, HOURS.reduce((last, _, hour) => (this.isFree(0, hour) ? hour : last), -1));
                this.confirmTime();
            }
        },
        /** What the page of the owner is called, or what it says today. */
        get heading() {
            const shop = this.customers.filter((person) => person.visits > 2).length;

            return {
                home: `${this.active.length} booking hari ini`, calendar: 'Kalender', list: 'Booking', customers: `${this.customers.length} pelanggan, ${shop} tetap`,
                services: `${this.kind.services.length - this.hidden.length} layanan aktif`, page: 'Halaman Booking', promo: 'Promo', reviews: 'Ulasan', money: 'Pembayaran', report: `Pendapatan naik ${this.growth}% dari bulan lalu`, more: 'Semua menu',
            }[this.view];
        },
        get runningCount() {
            return this.active.filter((booking) => booking.hour === RUNNING && booking.status === 'paid').length;
        },
        get running() {
            return this.active.find((booking) => booking.hour === RUNNING && booking.status === 'paid');
        },
        get shownRunning() {
            return this.running ?? { ...GONE, row: 1 };
        },
        /** How full each day of the owner's week is; today follows the bookings. */
        get week() {
            const places = this.kind.places ?? 1;
            const today = Math.round(this.active.reduce((sum, booking) => sum + booking.people, 0) / (HOURS.length * this.kind.rows.length * places) * 100);

            return WEEK.map((date) => (date.today ? { ...date, filled: today } : date));
        },
        notToday() {
            this.notice = 'Contoh ini memainkan satu hari, yaitu hari ini.';
        },
        /** "Catat booking" opens the first hour that is still free. */
        recordNew() {
            this.open('calendar');
            for (let hour = RUNNING + 1; hour < HOURS.length; hour++) {
                const row = this.kind.rows.findIndex((_, index) => this.isFree(index, hour));
                if (row !== -1) {
                    this.openCell(row, hour);

                    return;
                }
            }
            this.notice = 'Hari ini sudah penuh.';
        },
        async bringMenu() {
            await this.$nextTick();
            this.bring(this.part(`menu-${this.view}`));
        },
        /** The phone shows the hours of the row that the owner is about to change. */
        followHours(row, hour) {
            if (! this.isBusy) {
                this.lookAt(row);
                this.halo(`hour-${hour}`);
            }
        },
        /** The phone shows the visitor's own booking after the owner changed it. */
        followOwn(booking, part) {
            if (booking.own && ! this.paying) {
                Object.assign(this, { moving: false, step: 'done' });
                this.halo(part);
            }
        },
        get income() {
            return this.bookings.reduce((sum, booking) => sum + this.stays(booking), 0);
        },
        /** What the business keeps of a booking: all of it, or the part that was not refunded. */
        stays(booking) {
            return booking.status === 'cancelled' ? booking.kept ?? 0 : booking.amount;
        },
        /** Paid and over, or waiting for the owner's decision about the money. */
        needsAction(booking) {
            return booking.refund === 'requested' || (booking.status === 'paid' && booking.hour < RUNNING);
        },
        get waiting() {
            return this.bookings.filter((booking) => this.needsAction(booking));
        },
        get coming() {
            return this.active.filter((booking) => booking.status === 'paid' && booking.hour >= RUNNING).sort((a, b) => a.hour - b.hour || a.row - b.row);
        },
        get listed() {
            const lists = { all: this.bookings.filter((booking) => ! this.needsAction(booking)), action: [], coming: this.coming, done: this.bookings.filter((booking) => ['completed', 'no_show'].includes(booking.status)) };

            return [...lists[this.filter]].sort((a, b) => a.hour - b.hour || a.row - b.row);
        },
        cellText(row, hour) {
            if (this.isClosed(row, hour)) {
                return 'Tutup';
            }
            const bookings = this.at(row, hour);
            if (bookings.length === 0) {
                return hour > RUNNING ? 'Kosong' : 'Lewat';
            }

            return this.isShared ? `${this.taken(row, hour)}/${this.kind.places}` : bookings[0].name;
        },
        cellNote(row, hour) {
            const bookings = this.at(row, hour);
            const own = bookings.find((booking) => booking.own);
            if (own) {
                return this.isShared ? own.name : own.moved ? 'Pindah' : 'Baru';
            }

            return bookings.length === 0 || this.isClosed(row, hour) ? '' : this.isShared ? 'orang' : '';
        },
        cellState(row, hour) {
            const bookings = this.at(row, hour);
            if (bookings.some((booking) => booking.own)) {
                return 'own';
            }
            if (this.isClosed(row, hour)) {
                return 'closed';
            }
            if (bookings.length === 0) {
                return hour > RUNNING ? 'free' : 'past';
            }
            if (hour > RUNNING) {
                return 'taken';
            }

            return hour === RUNNING ? 'now' : bookings.some((booking) => this.needsAction(booking)) ? 'wait' : 'done';
        },
        openCell(row, hour) {
            const bookings = this.at(row, hour);
            if (bookings.length > 0 && ! this.isShared) {
                this.panel = { type: 'booking', id: bookings[0].id };
            } else if (bookings.length > 0 || hour > RUNNING) {
                this.panel = { type: this.isClosed(row, hour) ? 'closed' : 'free', row, hour };
                this.cashName = WALK_IN;
            }
        },
        get opened() {
            return this.panel?.type === 'booking' ? this.find(this.panel.id) : undefined;
        },
        get shownBooking() {
            return this.opened ?? GONE;
        },
        /** Everyone in the opened hour, for a business that fills places. */
        get joined() {
            return this.panel?.type === 'free' ? this.at(this.panel.row, this.panel.hour) : [];
        },
        get openedPlace() {
            const spot = this.opened ?? this.panel;

            return spot ? `${HOURS[spot.hour]}, ${this.kind.rows[spot.row]}` : '';
        },
        recordCash() {
            const { row, hour } = this.panel;
            if (! this.isFree(row, hour)) {
                return;
            }
            this.followHours(row, hour);
            this.addCash(this.cashName.trim() || WALK_IN, row, hour);
            this.panel = null;
            this.keepChoiceFree();
            this.tell(`${this.bookings.at(-1).name} dicatat tunai pukul ${HOURS[hour]}. ${this.isShared ? `Sisa ${this.kind.places - this.taken(row, hour)} tempat.` : 'Jam itu tertutup di halaman booking.'}`, true);
        },
        addCash(name, row, hour) {
            const service = this.rowIsService ? row : 0;
            this.add({ name, row, hour, service, amount: this.kind.services[service].price, online: false, method: 'Tunai' });
        },
        toggleClosed() {
            const { row, hour } = this.panel;
            const key = `${row}-${hour}`;
            const wasClosed = this.closed.includes(key);
            this.followHours(row, hour);
            this.closed = wasClosed ? this.closed.filter((cell) => cell !== key) : [...this.closed, key];
            this.tell(wasClosed ? `${this.openedPlace} dibuka lagi.` : `${this.openedPlace} ditutup. Pelanggan tidak bisa memilihnya.`, true);
            this.panel = null;
            this.keepChoiceFree();
        },
        /** The hour chosen on the phone may just have been taken by the owner. */
        keepChoiceFree() {
            if (! this.canPick(this.rowIndex, this.hourIndex)) {
                this.hourIndex = -1;
            }
        },
        mark(booking, status) {
            booking.status = status;
            this.panel = null;
            this.tell(status === 'completed' ? `Booking ${booking.name} selesai.` : `${booking.name} ditandai tidak datang.`);
        },
        moveTo(hour) {
            const booking = this.opened;
            if (! this.canMove(booking, booking.row, hour)) {
                return;
            }
            booking.hour = hour;
            this.panel = null;
            this.tell(`Booking ${booking.name} dipindah ke ${HOURS[hour]}.`, booking.own);
            this.keepChoiceFree();
            this.followOwn(booking, 'own-time');
        },
        decideRefund(booking, percent) {
            booking.refund = percent === 0 ? 'refused' : 'approved';
            if (percent > 0) {
                booking.kept = booking.amount * (1 - percent / 100);
                booking.status = 'cancelled';
            }
            this.followOwn(booking, 'own-amount');
            this.panel = null;
            if (percent === 0) {
                this.tell(`Pengajuan ${booking.name} ditolak. Booking tetap berlaku.`, booking.own);

                return;
            }
            const back = booking.online ? `${rupiah(booking.amount - booking.kept)} dikembalikan ke ${booking.name} lewat tim BookQu.` : `Booking ${booking.name} dibatalkan. Kembalikan uang tunainya langsung.`;
            this.tell(`${back} ${this.freedText(booking, booking.hour)}`, booking.own);
        },
        /** One line per name, those who come most often first. */
        get customers() {
            const people = new Map();
            this.bookings.forEach((booking, index) => {
                const months = VISITS[index] ?? [0, 0, 0, 0, 0, 1];
                if (! people.has(booking.name)) {
                    const visits = months.reduce((sum, month) => sum + month, 0);
                    people.set(booking.name, { id: booking.id, name: booking.name, months, visits, spent: visits * this.kind.services[booking.service].price, usual: this.kind.rows[booking.row] });
                }
            });

            return [...people.values()].sort((a, b) => b.visits - a.visits);
        },
        greet() {
            this.tell('Pesan untuk Putri siap dikirim lewat WhatsApp Anda.');
        },
        /** A service switched off leaves the customer's page at once; its bookings stay. */
        toggleService(index) {
            const wasHidden = this.hidden.includes(index);
            this.hidden = wasHidden ? this.hidden.filter((item) => item !== index) : [...this.hidden, index];
            if (! this.moving && ! this.paying && this.step !== 'done') {
                this.newOrder();
            }
            const { name } = this.kind.services[index];
            this.tell(wasHidden ? `${name} tampil lagi di halaman pelanggan.` : `${name} tidak tampil lagi di halaman pelanggan.`, true);
            this.halo(`service-${index}`);
        },
        toggleExtra() {
            this.extraOn = ! this.extraOn;
            this.withExtra = false;
            this.tell(`${this.kind.extra.name} ${this.extraOn ? 'ditawarkan lagi' : 'tidak ditawarkan lagi'} saat pelanggan mengisi data.`, true);
        },
        filledOf(index) {
            return [72, 64, 41][index];
        },
        dress(look) {
            this.look = look;
            this.tell('Gaya halaman booking berubah.', true);
        },
        // ── Reviews ──
        get unanswered() {
            return this.reviews.filter((review) => ! review.reply).length;
        },
        /** The review on the customer's phone. */
        get shownReview() {
            return this.reviews[0] ?? { name: '', place: '', when: '', stars: 0, text: '', reply: '', row: 0 };
        },
        suggest(kind) {
            Object.assign(this, { replyKind: kind, reply: REPLIES[kind](this.shownReview.name) });
        },
        sendReply(review) {
            const text = this.reply.trim();
            if (! text) {
                return;
            }
            review.reply = text;
            if (! this.isBusy) {
                this.step = 'review';
            }
            this.tell(`Balasan untuk ${review.name} sudah tampil.`, true);
            this.halo('reply');
        },
        togglePromo() {
            this.promo = ! this.promo;
            this.withPromo = false;
            this.tell(this.promo ? `Promo ${PROMO.code} aktif. Pelanggan melihatnya di halaman booking.` : `Promo ${PROMO.code} dimatikan.`, true);
            if (this.promo) {
                this.halo('code');
            }
        },
        get promoUsed() {
            return 18 + this.bookings.filter((booking) => booking.withPromo).length;
        },
        toggleQuiet() {
            this.quietPromo = ! this.quietPromo;
            this.tell(this.quietPromo ? 'Promo jam sepi mulai besok, setiap pukul 15.00.' : 'Promo jam sepi dimatikan.');
        },
        paint(color) {
            this.color = color;
            this.tell('Warna halaman booking berubah.', true);
            if (! prefersReducedMotion()) {
                this.$refs.phone.animate({ boxShadow: [`0 0 0 0 ${color}`, `0 0 0 18px ${color}00`] }, { duration: 800, easing: 'ease-out' });
            }
        },
        /** What one online payment adds to the balance on Premium. The payment fee of a refunded booking stays with the owner. */
        net(booking) {
            return this.stays(booking) - Math.ceil(booking.amount * providerPercent / 100);
        },
        get balance() {
            return this.bookings.filter((booking) => booking.online).reduce((sum, booking) => sum + this.net(booking), 0) - this.paidOut;
        },
        payOut() {
            const amount = this.balance;
            this.paidOut += amount;
            this.tell(`Pencairan ${rupiah(amount)} diajukan. Tim BookQu memeriksa, lalu mentransfernya.`);
        },
        /** Newest first: what came in online. */
        get movements() {
            return this.bookings.filter((booking) => booking.online).reverse().slice(0, 6);
        },
        get cash() {
            return this.bookings.filter((booking) => ! booking.online && booking.status !== 'cancelled');
        },
        /** Four weeks of an example month, at the prices of this business; today is part of the last one. */
        get weeks() {
            const { price } = this.kind.services[0];

            return WEEKS.map((count, index) => count * price + (index === WEEKS.length - 1 ? this.income : 0));
        },
        get monthIncome() {
            return this.weeks.reduce((sum, week) => sum + week, 0);
        },
        get growth() {
            return Math.round((this.monthIncome / (MONTH_BEFORE * this.kind.services[0].price) - 1) * 100);
        },
        get byService() {
            const shares = this.kind.services.length === 2 ? [58, 42] : [46, 33, 21];

            return this.kind.services.map(({ name }, index) => ({ name, share: shares[index], amount: Math.round(this.monthIncome * shares[index] / 100000) * 1000 }));
        },
        /** 5400000 reads "5,4 jt". */
        millions(amount) {
            return `${(amount / 1000000).toFixed(1).replace('.', ',')} jt`;
        },
    }));
});
