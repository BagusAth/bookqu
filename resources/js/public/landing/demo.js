/**
 * The demo of the public pages: a small BookQu. The visitor books as a customer on the phone and works as the owner in
 * the window beside it. Both read the same example bookings (demo-days.js); nothing leaves this browser tab.
 */
import { BUSINESSES } from './business.js';
import { count } from './count.js';
import { HOURS, KINDS, RUNNING, bookingsOf } from './demo-days.js';
import { EASE, countTo, prefersReducedMotion, rupiah } from './motion.js';

const PREFERRED_HOUR = 4;
const VISITOR = 'Maya';
const PROMO = { code: 'HEMAT10', percent: 10 };
const STATUS = { paid: 'Terkonfirmasi', completed: 'Selesai', cancelled: 'Dibatalkan', no_show: 'Tidak datang' };
const TASKS = [
    { key: 'book', label: 'Pesan satu jam', side: 'customer' },
    { key: 'move', label: 'Pindahkan jam', side: 'customer' },
    { key: 'walkin', label: 'Catat bayar tunai', side: 'owner', view: 'calendar' },
    { key: 'promo', label: 'Aktifkan promo', side: 'owner', view: 'promo' },
    { key: 'color', label: 'Ganti warna', side: 'owner', view: 'page' },
    { key: 'payout', label: 'Cairkan saldo', side: 'owner', view: 'money' },
];

document.addEventListener('alpine:init', () => {
    window.Alpine.data('bookingDemo', (providerPercent = 0) => ({
        hours: HOURS,
        tasks: TASKS,
        promoCode: PROMO.code,
        rupiah,

        // What both sides share
        bookings: [],
        closed: [],
        promo: false,
        color: '#5846DB',
        paidOut: 0,

        // The customer's phone
        side: 'customer',
        step: 'service',
        serviceIndex: 0,
        rowIndex: 0,
        hourIndex: PREFERRED_HOUR,
        customer: VISITOR,
        withExtra: false,
        withPromo: false,
        method: 'QRIS',
        paying: false,
        moving: false,
        ownId: null,

        // The owner's window
        view: 'home',
        filter: 'all',
        panel: null,
        cashName: '',
        copied: false,
        shownIncome: 0,
        notice: '',
        unread: 0,

        done: [],
        hint: '',

        init() {
            this.start();
            this.$watch('$store.business.type', () => this.start());
            this.$watch('panel', (now, before) => this.followPanel(now, before));
            this.$watch('income', (now, before) => {
                this.stopCounting?.();
                this.stopCounting = countTo(before, now, (amount) => { this.shownIncome = amount; }, 800);
            });
        },
        /** The keyboard follows into the side panel, and back to where it was opened. */
        followPanel(now, before) {
            if (now && ! before) {
                this.opener = document.activeElement;
                this.$nextTick(() => this.$refs.closePanel.focus({ preventScroll: true }));
            } else if (! now && before) {
                this.opener?.focus({ preventScroll: true });
            }
        },
        start() {
            Object.assign(this, {
                bookings: bookingsOf(this.$store.business.type), closed: ['1-6'], paidOut: 0, panel: null, ownId: null, unread: 0, promo: false,
                notice: 'Pesan satu jam di HP, dan booking-nya muncul di layar ini.',
            });
            this.newOrder();
            this.shownIncome = this.income;
        },

        // ── Shared facts ──
        get kind() {
            return KINDS[this.$store.business.type];
        },
        get picture() {
            return BUSINESSES[this.$store.business.type].picture;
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
            return this.moving ? this.canMove(this.own, row, hour) : this.isFree(row, hour);
        },
        firstFree(row) {
            const from = this.moving ? this.own.hour : PREFERRED_HOUR;
            const later = HOURS.findIndex((_, hour) => hour >= from && this.canPick(row, hour));

            return later === -1 ? HOURS.findIndex((_, hour) => this.canPick(row, hour)) : later;
        },
        freedText(booking, hour) {
            return this.kind.places ? `${booking.people} tempat pukul ${HOURS[hour]} kosong lagi.` : `Jam ${HOURS[hour]} kosong lagi.`;
        },
        find(id) {
            return this.bookings.find((booking) => booking.id === id);
        },
        serviceName(booking) {
            return this.kind.services[booking.service].name;
        },
        statusText(booking) {
            if (booking.refund === 'requested') {
                return 'Minta uang kembali';
            }

            if (booking.status === 'paid' && booking.hour < RUNNING) {
                return 'Perlu ditandai';
            }

            return booking.status === 'paid' && booking.hour === RUNNING ? 'Berlangsung' : STATUS[booking.status];
        },
        statusClass(booking) {
            if (this.needsAction(booking)) {
                return 'bg-bq-accent text-bq-ink';
            }

            return { paid: 'bg-bq-data-bg text-bq-data-text', completed: 'bg-bq-surface-2 text-bq-text-muted', cancelled: 'bg-bq-surface-2 text-bq-text-muted line-through', no_show: 'bg-bq-surface-2 text-bq-text-muted' }[booking.status];
        },

        // ── Customer ──
        get service() {
            return this.kind.services[this.serviceIndex];
        },
        get own() {
            return this.find(this.ownId);
        },
        get discount() {
            return this.promo && this.withPromo ? Math.round(this.service.price * PROMO.percent / 100) : 0;
        },
        get total() {
            return this.service.price + (this.withExtra ? this.kind.extra.price : 0) - this.discount;
        },
        newOrder() {
            Object.assign(this, { step: 'service', moving: false, paying: false, serviceIndex: 0, rowIndex: 0, withExtra: false, withPromo: false });
            this.hourIndex = this.firstFree(0);
        },
        chooseService(index) {
            this.serviceIndex = index;
            this.chooseRow(this.kind.places ? index : this.rowIndex);
            this.step = 'time';
        },
        chooseRow(row) {
            this.rowIndex = row;
            if (! this.canPick(row, this.hourIndex)) {
                this.hourIndex = this.firstFree(row);
            }
        },
        startMove() {
            this.moving = true;
            this.step = 'time';
            this.serviceIndex = this.own.service;
            this.rowIndex = this.own.row;
            this.hourIndex = this.firstFree(this.own.row);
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
            Object.assign(this.own, { row: this.rowIndex, hour: this.hourIndex });
            Object.assign(this, { moving: false, step: 'done', view: 'calendar', panel: null });
            this.tell(`${this.own.name} pindah dari ${HOURS[from]} ke ${HOURS[this.hourIndex]}. ${this.freedText(this.own, from)}`);
            this.finish('move');
        },
        async pay() {
            if (this.paying || ! this.isFree(this.rowIndex, this.hourIndex)) {
                return;
            }
            const type = this.$store.business.type;
            const order = { name: this.customer.trim() || VISITOR, row: this.rowIndex, hour: this.hourIndex, service: this.serviceIndex, amount: this.total, online: true, method: this.method, own: true };
            Object.assign(this, { paying: true, view: 'calendar', panel: null });
            await new Promise((resolve) => setTimeout(resolve, prefersReducedMotion() ? 0 : 450));
            await this.fly();
            if (! this.paying || type !== this.$store.business.type) {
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
            count('demo_booking');
            this.tell(`Booking baru, ${HOURS[order.hour]} di ${this.kind.rows[order.row]}. ${rupiah(order.amount)} lunas.`);
            this.finish('book');
            this.$nextTick(() => this.$refs.confirmed.focus({ preventScroll: true }));
        },
        askRefund() {
            this.own.refund = 'requested';
            Object.assign(this, { view: 'home', panel: null });
            this.tell(`${this.own.name} mengajukan pengembalian dana. Pemilik yang memutuskan.`);
        },
        /** The booking travels from the button on the phone to its hour in the owner's calendar. */
        async fly() {
            await this.$nextTick();
            const target = this.$root.querySelector(`[data-cell="${this.rowIndex}-${this.hourIndex}"]`);
            if (prefersReducedMotion() || ! target?.offsetParent) {
                return;
            }
            const from = this.$refs.pay.getBoundingClientRect();
            const to = target.getBoundingClientRect();
            const base = this.$root.getBoundingClientRect();
            const chip = document.createElement('span');
            chip.className = 'lp-chip bq-num';
            chip.ariaHidden = 'true';
            chip.textContent = HOURS[this.hourIndex];
            Object.assign(chip.style, { left: `${to.left - base.left}px`, top: `${to.top - base.top}px`, width: `${to.width}px`, height: `${to.height}px` });
            this.$root.append(chip);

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
            this.bookings.push({ id, code: `BQ-${4118 + id * 7}`, people: 1, status: 'paid', refund: null, own: false, ...booking });

            return id;
        },
        tell(text) {
            this.notice = text;
            if (! prefersReducedMotion()) {
                this.$refs.notice.animate([{ backgroundColor: '#FFB433' }, {}], { duration: 1400, easing: 'ease-out' });
            }
            this.unread += this.side === 'customer' ? 1 : 0;
        },
        show(side) {
            this.side = side;
            this.unread = side === 'owner' ? 0 : this.unread;
        },
        open(view) {
            Object.assign(this, { view, panel: null });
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
            const lists = { all: this.bookings, action: this.waiting, coming: this.coming, done: this.bookings.filter((booking) => ['completed', 'no_show'].includes(booking.status)) };

            return [...lists[this.filter]].sort((a, b) => a.hour - b.hour || a.row - b.row);
        },
        cellText(row, hour) {
            if (this.isClosed(row, hour)) {
                return 'Tutup';
            }
            const bookings = this.at(row, hour);
            if (bookings.length === 0) {
                return hour > RUNNING ? 'Kosong' : '';
            }

            return this.kind.places ? `${this.taken(row, hour)} dari ${this.kind.places} orang` : bookings[0].name;
        },
        /** The same cell on a narrow phone. */
        cellShort(row, hour) {
            return this.kind.places && this.at(row, hour).length > 0 ? `${this.taken(row, hour)}/${this.kind.places}` : this.cellText(row, hour);
        },
        cellNote(row, hour) {
            const [booking] = this.at(row, hour);

            return booking && ! this.kind.places ? this.serviceName(booking) : '';
        },
        cellState(row, hour) {
            const bookings = this.at(row, hour);
            if (bookings.some((booking) => booking.own)) {
                return 'own';
            }
            if (this.isClosed(row, hour)) {
                return 'closed';
            }

            return bookings.length === 0 ? 'free' : hour < RUNNING ? 'past' : 'taken';
        },
        openCell(row, hour) {
            const bookings = this.at(row, hour);
            if (bookings.length > 0 && ! this.kind.places) {
                this.panel = { type: 'booking', id: bookings[0].id };
            } else if (bookings.length > 0 || hour > RUNNING) {
                this.panel = { type: this.isClosed(row, hour) ? 'closed' : 'free', row, hour };
                this.cashName = '';
            }
        },
        get opened() {
            return this.panel?.type === 'booking' ? this.find(this.panel.id) : undefined;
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
            const service = this.kind.places ? row : 0;
            const name = this.cashName.trim() || 'Pelanggan';
            this.add({ name, row, hour, service, amount: this.kind.services[service].price, online: false, method: 'Tunai' });
            this.panel = null;
            this.tell(`${name} dicatat tunai pukul ${HOURS[hour]}. ${this.kind.places ? `Sisa ${this.kind.places - this.taken(row, hour)} tempat.` : 'Jam itu tertutup di halaman booking.'}`);
            this.keepChoiceFree();
            this.finish('walkin');
        },
        toggleClosed() {
            const key = `${this.panel.row}-${this.panel.hour}`;
            const wasClosed = this.closed.includes(key);
            this.closed = wasClosed ? this.closed.filter((cell) => cell !== key) : [...this.closed, key];
            this.tell(wasClosed ? `${this.openedPlace} dibuka lagi.` : `${this.openedPlace} ditutup. Pelanggan tidak bisa memilihnya.`);
            this.panel = null;
            this.keepChoiceFree();
        },
        /** The hour chosen on the phone may just have been taken by the owner. */
        keepChoiceFree() {
            if (! this.canPick(this.rowIndex, this.hourIndex)) {
                this.hourIndex = this.firstFree(this.rowIndex);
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
            this.tell(`Booking ${booking.name} dipindah ke ${HOURS[hour]}.`);
            this.keepChoiceFree();
            this.finish('move');
        },
        decideRefund(booking, percent) {
            booking.refund = percent === 0 ? 'refused' : 'approved';
            if (percent > 0) {
                booking.kept = booking.amount * (1 - percent / 100);
                booking.status = 'cancelled';
            }
            if (booking.own && this.moving) {
                Object.assign(this, { moving: false, step: 'done' });
            }
            this.panel = null;
            if (percent === 0) {
                this.tell(`Pengajuan ${booking.name} ditolak. Booking tetap berlaku.`);

                return;
            }
            const back = booking.online ? `${rupiah(booking.amount - booking.kept)} dikembalikan ke ${booking.name} lewat tim BookQu.` : `Booking ${booking.name} dibatalkan. Kembalikan uang tunainya langsung.`;
            this.tell(`${back} ${this.freedText(booking, booking.hour)}`);
        },
        get customers() {
            const visits = [12, 7, 3, 9, 1, 5, 2, 8, 4];

            return this.bookings.map((booking, index) => ({ ...booking, visits: visits[index] ?? 1 })).sort((a, b) => b.visits - a.visits).slice(0, 10);
        },
        togglePromo() {
            this.promo = ! this.promo;
            this.withPromo = false;
            this.tell(this.promo ? `Promo ${PROMO.code} aktif. Pelanggan melihatnya di halaman booking.` : `Promo ${PROMO.code} dimatikan.`);
            if (this.promo) {
                this.finish('promo');
            }
        },
        paint(color) {
            this.color = color;
            this.tell('Warna halaman booking berubah. Lihat di HP pelanggan.');
            this.finish('color');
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
            this.finish('payout');
        },
        /** Bookings per hour of an example month, with those of today on top. */
        get busy() {
            return HOURS.map((hour, index) => ({ hour, total: [14, 11, 19, 26, 34, 29, 12][index] + this.active.filter((booking) => booking.hour === index).length }));
        },
        get busiest() {
            return this.busy.reduce((best, item) => (item.total > best.total ? item : best));
        },
        get byService() {
            return this.kind.services.map((service, index) => ({ name: service.name, amount: this.bookings.filter((booking) => booking.service === index).reduce((sum, booking) => sum + this.stays(booking), 0) }));
        },

        // ── Things to try ──
        finish(key) {
            this.done = this.done.includes(key) ? this.done : [...this.done, key];
            this.hint = '';
        },
        attempt(task) {
            this.show(task.side);
            if (task.view) {
                this.open(task.view);
            }
            if (task.key === 'book') {
                this.newOrder();
            }
            if (task.key === 'move') {
                if (this.own?.status === 'paid') {
                    this.step = 'done';
                } else {
                    this.show('owner');
                    this.open('calendar');
                    this.notice = 'Tekan salah satu booking, lalu pilih jam baru.';
                }
            }
            this.hint = '';
            this.$nextTick(() => { this.hint = task.key; });
            clearTimeout(this.hintTimer);
            this.hintTimer = setTimeout(() => { this.hint = ''; }, 2600);
        },
    }));
});
