/**
 * The demo tells itself: six steps in about half a minute, pressed by a drawn finger on the same buttons the visitor
 * uses. It plays only while it is in view, never presses again once the visitor touches the screens, and ends in short
 * scenes to choose from. Part of the `bookingDemo` component (demo.js).
 */
import { prefersReducedMotion } from './motion.js';

const RESULT = 2800;
const HOUR = 4;
const COLORS = ['#0369A1', '#B45309'];

/** Thrown inside a story that was replaced by another one, or that the visitor stopped. */
const STOPPED = Symbol('stopped');

const isNarrow = () => window.matchMedia('(max-width: 1023.98px)').matches;

/** `demo` is the component; `act` presses, waits and lights for this one run. */
const STEPS = [
    {
        line: () => 'Pelanggan memilih jam di link Anda.',
        async play(demo, act) {
            demo.show('customer');
            demo.lookAt(0);
            act.light('customer');
            await act.press(`hour-${HOUR}`, 700);
            if (! act.still) {
                await act.press('next');
            }
        },
    },
    {
        line: () => 'Lalu membayar.',
        async play(demo, act) {
            demo.show('customer');
            act.light('customer');
            await act.press('to-pay');
            await act.press('pay');
            act.light();
            while (demo.step !== 'done') {
                await act.wait(60);
            }
            await act.wait(700);
        },
    },
    {
        line: () => 'Booking langsung masuk ke kalender Anda.',
        async play(demo, act) {
            demo.show('owner');
            demo.open('calendar');
            act.light();
            await act.glow(`cell-0-${HOUR}`);
            await act.wait(RESULT);
        },
    },
    {
        line: (demo) => (demo.isShared ? 'Ada yang bayar tunai? Catat, tempatnya ikut terisi.' : 'Ada yang bayar tunai? Catat, jamnya ikut tertutup.'),
        async play(demo, act) {
            demo.show('owner');
            demo.open('calendar');
            demo.lookAt(0);
            act.light('owner');
            await act.press(`cell-0-${HOUR - 1}`);
            await act.press('record');
            if (demo.isShared) {
                await act.glow(`cell-0-${HOUR - 1}`);
            } else {
                act.light();
                await act.turnTo('customer', 900);
                await act.glow(`hour-${HOUR - 1}`);
            }
            await act.wait(RESULT);
        },
    },
    {
        line: () => 'Ganti warnanya, halaman pelanggan ikut berubah.',
        async play(demo, act) {
            demo.show('owner');
            demo.newOrder();
            demo.open('page');
            act.light();
            for (const color of COLORS) {
                await act.press(`color-${color}`);
                await act.wait(1300);
            }
            await act.wait(700);
        },
    },
    {
        line: () => 'Uang online terkumpul, Anda tinggal mengajukan pencairan.',
        async play(demo, act) {
            demo.show('owner');
            demo.open('money');
            act.light('owner');
            await act.wait(500);
            await act.press('payout');
            await act.wait(RESULT + 200);
        },
    },
];

/** After the story: one thing at a time, each from the same day with Maya's booking in it. */
const SCENES = {
    move: {
        line: () => 'Maya pindah dari 19.00 ke 21.00.',
        async play(demo, act) {
            demo.show('customer');
            demo.step = 'done';
            demo.open('calendar');
            await act.press('move');
            await act.press('hour-6');
            await act.press('next');
            await act.turnTo('owner', 1000);
            await act.glow('cell-0-6');
            await act.wait(RESULT);
        },
    },
    promo: {
        line: () => 'Harga di HP pelanggan ikut turun.',
        async play(demo, act) {
            demo.show('owner');
            demo.open('promo');
            await act.press('switch');
            await act.turnTo('customer', 800);
            await act.press('code');
            await act.glow('total');
            await act.wait(RESULT);
        },
    },
    refund: {
        line: () => 'Pelanggan meminta, Anda yang memutuskan.',
        async play(demo, act) {
            demo.show('customer');
            demo.step = 'done';
            await act.press('refund');
            await act.turnTo('owner', 900);
            await act.press('decide');
            await act.press('give-back');
            await act.turnTo('customer', 1400);
            await act.glow('own-amount');
            await act.wait(RESULT);
        },
    },
    review: {
        line: () => 'Balasan Anda langsung tampil di halaman pelanggan.',
        async play(demo, act) {
            demo.show('owner');
            demo.open('reviews');
            await act.press('send-reply', 900);
            await act.turnTo('customer', 900);
            await act.glow('reply');
            await act.wait(RESULT);
        },
    },
    busy: {
        line: () => 'Terlihat jam mana yang paling sering dipesan.',
        async play(demo, act) {
            demo.show('owner');
            act.light('owner');
            if (isNarrow()) {
                await act.press('menu-more');
            }
            await act.press('menu-report');
            await act.glow('busiest');
            await act.wait(RESULT + 800);
        },
    },
};

export const story = () => ({
    /** idle: not begun. play: running, or waiting for the visitor's press. pause: stopped. still: step by step, without movement. end: free. */
    state: 'idle',
    chapter: 0,
    scene: null,
    /** The story has been told; the scenes are on offer. */
    free: false,
    /** The story presses the buttons, not the visitor: no moving of the focus, no counting, nothing read aloud. */
    acting: false,
    touched: false,
    /** The side that has nothing to show now. */
    dim: '',
    /** Counts the runs, so that an older one notices it was replaced. */
    runs: 0,

    get line() {
        if (this.scene) {
            return SCENES[this.scene].line(this);
        }

        return this.state === 'end' ? 'Sekarang giliran Anda' : STEPS[this.chapter].line(this);
    },
    get leadLabel() {
        if (this.state === 'end') {
            return 'Ulangi';
        }
        if (this.state === 'play') {
            return this.acting ? 'Jeda' : 'Lanjutkan cerita';
        }

        return this.touched ? 'Lanjutkan cerita' : 'Putar';
    },
    /** On a phone the colours and the customer's page show together. */
    get showsBoth() {
        return this.side === 'owner' && this.view === 'page';
    },

    // ── Who leads ──
    waitForVisitor() {
        if (prefersReducedMotion()) {
            this.$nextTick(() => this.play(0));

            return;
        }
        let inView = false;
        let timer;
        const follow = () => {
            clearTimeout(timer);
            if (! inView || document.hidden) {
                if (this.state === 'play' && this.acting) {
                    this.stop();
                    this.away = true;
                }
            } else if (this.away || this.state === 'idle') {
                timer = setTimeout(() => {
                    if (this.away || this.state === 'idle') {
                        this.play(this.chapter, this.scene);
                    }
                }, 600);
            }
        };
        new IntersectionObserver(([entry]) => {
            // Between the two marks nothing changes, so a small scroll does not stop the story.
            if (entry.intersectionRatio >= .7 || entry.intersectionRatio < .4) {
                inView = entry.intersectionRatio >= .7;
                follow();
            }
        }, { threshold: [.4, .7] }).observe(this.section.querySelector('.lp-demo'));
        document.addEventListener('visibilitychange', follow);
    },
    /** Jeda, Putar, Lanjutkan cerita and Ulangi are one button. */
    lead() {
        if (this.state === 'play' && this.acting) {
            this.pause();
        } else if (this.state === 'end') {
            this.play(0);
        } else {
            this.play(this.chapter, this.scene);
        }
    },
    next() {
        if (this.chapter < STEPS.length - 1) {
            this.play(this.chapter + 1);

            return;
        }
        this.stop();
        this.prepare(STEPS.length);
        this.show('owner');
        this.open('money');
        this.finish();
        // This button is gone now; the keyboard stays with the one beside it.
        this.$refs.lead.focus({ preventScroll: true });
    },
    startScene(key) {
        this.play(0, key);
        this.comeIntoView(this.$refs.bar);
    },
    pause(touched = false) {
        this.stop();
        Object.assign(this, { state: 'pause', acting: false, touched });
    },
    /** A press by the visitor on one of the two screens. On the lit button it takes the story one step on; anywhere else the story stops. */
    touch(event) {
        if (! event.isTrusted || this.pressed?.contains(event.target)) {
            return;
        }
        if (this.state === 'play' && this.expected?.contains(event.target)) {
            this.pressed = this.expected;
            this.expected = null;
            this.acting = false;
            this.hideFinger();
            this.take();
        } else if (this.state === 'still') {
            this.stop();
        } else if (this.state !== 'end') {
            this.pause(this.state === 'play');
        }
    },

    // ── One run ──
    async play(at, scene = null) {
        this.stop();
        const run = ++this.runs;
        const still = prefersReducedMotion();
        Object.assign(this, { chapter: at, scene, state: still ? 'still' : 'play', acting: true, touched: false, free: scene !== null });
        this.prepare(scene ? 2 : at);
        const act = this.director(run, still);
        try {
            if (scene) {
                await SCENES[scene].play(this, act);
            } else {
                for (; ; this.chapter++) {
                    act.light();
                    this.clearGlow();
                    await act.wait(350);
                    await STEPS[this.chapter].play(this, act);
                    if (still || this.chapter === STEPS.length - 1) {
                        break;
                    }
                }
            }
        } catch (error) {
            if (error === STOPPED) {
                return;
            }
            throw error;
        }
        if (still) {
            this.acting = false;
            this.state = scene ? 'end' : 'still';
        } else {
            this.stop();
            this.finish();
        }
    },
    finish() {
        Object.assign(this, { state: 'end', acting: false, free: true });
    },
    stop() {
        this.runs++;
        Object.assign(this, { away: false, expected: null, pressed: null, dim: '' });
        this.hideFinger();
        this.clearGlow();
    },
    /** The facts as they stand after `done` steps, so any step can start, start again or be skipped. */
    prepare(done) {
        this.start();
        this.lookAt(0);
        if (done === 1) {
            this.hourIndex = HOUR;
            this.confirmTime();
        }
        if (done > 1) {
            this.ownId = this.add({ name: this.customer, row: 0, hour: HOUR, service: 0, amount: this.kind.services[0].price, online: true, method: this.method, own: true });
        }
        if (done === 2) {
            this.step = 'done';
        }
        if (done > 3) {
            this.addCash('Joko', 0, HOUR - 1);
        }
        if (done > 4) {
            this.color = COLORS.at(-1);
        }
        if (done === STEPS.length) {
            this.payOut();
        }
        this.unread = { customer: 0, owner: 0 };
    },
    director(run, still) {
        const live = () => {
            if (run !== this.runs) {
                throw STOPPED;
            }
        };
        const wait = async (time) => {
            // Without movement there is nothing to wait for but the screen itself.
            await new Promise((resolve) => setTimeout(resolve, still ? 40 : time));
            live();
        };
        const glow = async (name) => {
            await wait(50);
            const part = this.part(name);
            this.clearGlow();
            this.bring(part);
            part?.setAttribute('data-glow', '');

            return part;
        };
        const press = async (name, patience = 0) => {
            const target = await glow(name);
            if (still) {
                this.clearGlow();
                target.click();
                await wait(0);

                return;
            }
            const taken = new Promise((resolve) => { this.take = resolve; });
            this.expected = target;
            this.pressed = null;
            if (this.acting) {
                await Promise.race([taken, this.point(target, patience)]);
            } else {
                await taken;
            }
            live();
            await wait(320);
            this.hideFinger();
            this.clearGlow();
        };

        return {
            still, wait, glow, press,
            /** Only this side has something to show; without a side both do. */
            light: (side) => { this.dim = side === undefined ? '' : side === 'owner' ? 'customer' : 'owner'; },
            /** On a phone the other side comes forward, after a moment to see what happened here. */
            turnTo: async (side, time) => {
                if (isNarrow()) {
                    await wait(time);
                    this.show(side);
                    await wait(300);
                }
            },
        };
    },
    /** The finger moves to the button and presses it, unless the visitor is first. */
    async point(target, patience) {
        const finger = this.$refs.finger;
        const waiting = async (time) => {
            await new Promise((resolve) => setTimeout(resolve, time));

            return this.expected === target;
        };
        if (! await waiting(450 + patience)) {
            return;
        }
        const to = target.getBoundingClientRect();
        const base = this.section.getBoundingClientRect();
        const x = to.left - base.left + to.width * .7;
        const y = to.top - base.top + to.height * .62;
        // It comes from close by, not from where it last was.
        finger.style.transition = 'none';
        finger.style.translate = `${x + 50}px ${y + 70}px`;
        finger.getBoundingClientRect();
        finger.style.transition = '';
        finger.style.translate = `${x}px ${y}px`;
        finger.dataset.shown = '';
        if (! await waiting(720)) {
            return;
        }
        finger.dataset.press = '';
        if (! await waiting(150)) {
            return;
        }
        this.expected = null;
        target.click();
    },
    hideFinger() {
        delete this.$refs.finger?.dataset.press;
        delete this.$refs.finger?.dataset.shown;
    },

    // ── Showing where to look ──
    /** The visible element with this `data-part`. */
    part(name) {
        return [...this.section.querySelectorAll(`[data-part="${name}"]`)].find((element) => element.getClientRects().length > 0);
    },
    clearGlow() {
        this.section.querySelectorAll('[data-glow]').forEach((element) => element.removeAttribute('data-glow'));
    },
    /** Lights a part for a moment, after a change that the visitor made. The story lights its own. */
    async halo(name) {
        if (this.acting) {
            return;
        }
        await this.$nextTick();
        const part = this.part(name);
        part?.setAttribute('data-glow', '');
        setTimeout(() => part?.removeAttribute('data-glow'), RESULT);
    },
    /** Scrolls inside the screens only, so the page stays where the visitor put it. */
    bring(part) {
        const frame = part?.closest('.lp-demo-menu, .lp-demo-panel, .lp-demo-view, .lp-demo-step');
        if (! frame) {
            return;
        }
        const inner = part.getBoundingClientRect();
        const outer = frame.getBoundingClientRect();
        frame.scrollTop += Math.max(0, inner.bottom + 10 - outer.bottom) + Math.min(0, inner.top - 10 - outer.top);
        frame.scrollLeft += inner.left + inner.width / 2 - outer.left - outer.width / 2;
    },
    /** Where the screens do not fit below what was pressed, the page moves until `top` lies right under the top bar. */
    async comeIntoView(top) {
        await this.$nextTick();
        const bar = document.querySelector('header')?.getBoundingClientRect().bottom ?? 0;
        const room = top.getBoundingClientRect().top - Math.max(0, bar) - 12;
        const missing = this.$refs.stage.getBoundingClientRect().bottom + 12 - window.innerHeight;
        if (missing > 0 && room > 0) {
            window.scrollBy({ top: room, behavior: prefersReducedMotion() ? 'instant' : 'smooth' });
        }
    },
});
