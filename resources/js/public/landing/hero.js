/**
 * First screen: the hours of one example day as a dial (desktop) or a wheel (phone and tablet). The hours and the hand
 * come in with CSS; here one booking arrives, and then the hand points at a free hour three times and rests there. The
 * first press, key or free hour under the pointer ends that for good. On the wheel `turn` is the place of the hour that
 * stands on top.
 */
import { EASE, prefersReducedMotion } from './motion.js';

const FIRST = 7;
const REST = 15;
const WHEEL_STEP = 19.3;
const WHEEL_RADIUS = 372 / 390;
const LANDS_FIRST = 16;
const LANDS_AFTER = 2500;
/** Free hours the hint points at, and when. The wheel turns to its hour, so those lie close together. */
const HINTS = { dial: [15, 13, 20], wheel: [15, 13, 11] };
const HINT_FIRST = 6000;
const HINT_EVERY = 5000;

document.addEventListener('alpine:init', () => {
    window.Alpine.data('openingDial', (day) => {
        let start = null;
        let moved = false;
        let hinting = 0;
        let inView = true;
        let tickets = 0;

        return {
            day,
            hours: Object.keys(day).map(Number),
            latest: LANDS_FIRST,
            /** The hour on the ticket; it follows once the former ticket has faded. */
            ticketHour: LANDS_FIRST,
            /** The hour under the pointer or with the focus, the hour the hint points at, and the one it lights up. */
            aim: null,
            pointed: null,
            lit: null,
            /** The hour the Tab key comes to, and the one the visitor booked last. */
            stop: HINTS.dial[0],
            mine: null,
            turn: LANDS_FIRST - FIRST,
            held: false,
            touched: false,

            init() {
                if (prefersReducedMotion()) {
                    this.pointed = this.lit = HINTS.dial[0];
                    this.turn = this.lit - FIRST;

                    return;
                }
                this.day[LANDS_FIRST] = null;
                this.turn = 1;
                this.$refs.ticket.style.opacity = 0;
                setTimeout(() => {
                    if (! this.touched) {
                        this.turn = LANDS_FIRST - FIRST;
                    }
                }, 500);
                setTimeout(() => {
                    if (this.mine) {
                        // The visitor was faster: their own ticket stays.
                        this.day[LANDS_FIRST] ??= 'Rini';
                    } else {
                        this.book(LANDS_FIRST, 'Rini');
                    }
                }, LANDS_AFTER);
                new IntersectionObserver(([entry]) => { inView = entry.intersectionRatio >= 0.5; }, { threshold: 0.5 }).observe(this.$root);
                hinting = setTimeout(() => this.hint(0), HINT_FIRST);
            },
            /** Out of view or in a hidden tab the hint waits instead of moving unseen. */
            hint(count) {
                const wheel = this.$refs.ticket.offsetWidth === 0;
                const hour = HINTS[wheel ? 'wheel' : 'dial'][count];
                if (hour === undefined) {
                    return;
                }
                if (! inView || document.hidden) {
                    hinting = setTimeout(() => this.hint(count), 1000);

                    return;
                }
                this.lit = null;
                this.pointed = hour;
                this.turn = hour - FIRST;
                hinting = setTimeout(() => {
                    this.lit = hour;
                    hinting = setTimeout(() => this.hint(count + 1), HINT_EVERY);
                }, wheel ? 500 : 350);
            },
            stopHint() {
                clearTimeout(hinting);
                this.pointed = null;
                this.lit = null;
            },
            clock: (hour) => `${String(hour).padStart(2, '0')}.00`,
            get free() {
                return Object.values(this.day).filter((name) => ! name).length;
            },
            /** The hand points at the start of the hour under the pointer, beside its text, and otherwise rests on "now". */
            get handAngle() {
                return ((this.aim ?? this.pointed ?? REST) - FIRST) * (180 / this.hours.length) - 90;
            },
            stateOf(hour) {
                if (! this.day[hour]) {
                    return 'free';
                }
                if (hour === this.latest) {
                    return 'new';
                }

                return this.day[hour] === 'Anda' ? 'own' : 'taken';
            },
            hover(hour) {
                this.aim = hour;
                if (! this.day[hour]) {
                    this.stopHint();
                }
            },
            look(hour, event) {
                this.stop = hour;
                if (event.target.matches(':focus-visible')) {
                    this.stopHint();
                    this.aim = hour;
                    this.turn = hour - FIRST;
                }
            },
            /** Arrow keys walk over the hours; only one of them is a stop for the Tab key. */
            walk(event) {
                const last = this.hours.at(-1);
                const to = { ArrowLeft: Math.max(FIRST, this.stop - 1), ArrowRight: Math.min(last, this.stop + 1), Home: FIRST, End: last }[event.key];
                if (to !== undefined) {
                    event.preventDefault();
                    event.currentTarget.querySelector(`[data-hour="${to}"]`).focus({ preventScroll: true });
                }
            },
            choose(hour) {
                if (moved) {
                    return;
                }
                this.touched = true;
                this.turn = hour - FIRST;
                if (! this.day[hour]) {
                    this.mine = hour;
                    this.book(hour, 'Anda');
                }
            },
            book(hour, name) {
                this.day[hour] = name;
                this.latest = hour;
                this.sendTicket(hour);
            },
            /** The former ticket fades, then the new one flies out of its hour to its place in the corner. */
            async sendTicket(hour) {
                const { ticket } = this.$refs;
                const mine = ++tickets;
                const moves = ! prefersReducedMotion() && ticket.offsetWidth > 0;
                if (moves && ticket.style.opacity !== '0') {
                    await ticket.animate({ opacity: 0 }, { duration: 180, easing: 'ease-out' }).finished.catch(() => {});
                }
                if (mine !== tickets) {
                    return;
                }
                ticket.style.opacity = 0;
                this.ticketHour = hour;
                await this.$nextTick();
                ticket.style.opacity = '';
                const piece = [...this.$root.querySelectorAll(`[data-hour="${hour}"]`)].find((one) => one.getBoundingClientRect().width > 0);
                if (! piece || ! moves) {
                    return;
                }
                ticket.getAnimations().forEach((animation) => animation.cancel());
                const from = piece.getBoundingClientRect();
                const to = ticket.getBoundingClientRect();
                const x = from.left + from.width / 2 - to.left - to.width / 2;
                const y = from.top + from.height / 2 - to.top - to.height / 2;
                ticket.animate([{ transform: `translate(${x}px, ${y}px) rotate(-10deg) scale(.4)` }, { transform: 'rotate(5deg)' }], { duration: 1100, easing: EASE });
                ticket.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 350, easing: 'ease-out' });
            },
            grab(event) {
                start = { x: event.clientX, turn: this.turn, radius: event.currentTarget.getBoundingClientRect().width * WHEEL_RADIUS };
                moved = false;
            },
            drag(event) {
                if (! start) {
                    return;
                }
                const way = event.clientX - start.x;
                if (! moved && Math.abs(way) < 7) {
                    return;
                }
                moved = true;
                this.held = true;
                this.touched = true;
                this.turn = Math.min(this.hours.length - 1, Math.max(0, start.turn - (way / start.radius) * (180 / Math.PI) / WHEEL_STEP));
            },
            release() {
                if (! start) {
                    return;
                }
                start = null;
                this.held = false;
                this.turn = Math.round(this.turn);
                setTimeout(() => { moved = false; }, 0);
            },
        };
    });
});
