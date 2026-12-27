/**
 * First screen: the hours of one example day as a dial (desktop) or a wheel (phone and tablet). The hours and the hand
 * come in with CSS; here three bookings arrive once, and after that the visitor can press a free hour. On the wheel
 * `turn` is the place of the hour that stands on top.
 */
import { EASE, prefersReducedMotion } from './motion.js';

const FIRST = 7;
const REST = 15;
const WHEEL_STEP = 19.3;
const WHEEL_RADIUS = 372 / 390;
const LANDS_FIRST = 16;
const ARRIVALS = [[LANDS_FIRST, 'Rini', 2500], [11, 'Maya', 6200], [20, 'Eka', 9400]];

document.addEventListener('alpine:init', () => {
    window.Alpine.data('openingDial', (day) => {
        let start = null;
        let moved = false;

        return {
            day,
            hours: Object.keys(day).map(Number),
            latest: LANDS_FIRST,
            aim: null,
            turn: LANDS_FIRST - FIRST,
            held: false,
            touched: false,

            init() {
                if (prefersReducedMotion()) {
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
                ARRIVALS.forEach(([hour, name, after]) => setTimeout(() => {
                    if (! this.touched && ! this.day[hour] && ! document.hidden) {
                        this.book(hour, name);
                    }
                }, after));
            },
            clock: (hour) => `${String(hour).padStart(2, '0')}.00`,
            get free() {
                return Object.values(this.day).filter((name) => ! name).length;
            },
            /** The hand points at the start of the hour under the pointer, beside its text, and otherwise rests on "now". */
            get handAngle() {
                return ((this.aim === null ? REST : this.aim) - FIRST) * (180 / this.hours.length) - 90;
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
            look(hour, event) {
                if (event.target.matches(':focus-visible')) {
                    this.aim = hour;
                    this.turn = hour - FIRST;
                }
            },
            choose(hour) {
                if (moved) {
                    return;
                }
                this.touched = true;
                this.turn = hour - FIRST;
                if (! this.day[hour]) {
                    this.book(hour, 'Anda');
                }
            },
            book(hour, name) {
                this.day[hour] = name;
                this.latest = hour;
                this.$nextTick(() => this.sendTicket(hour));
            },
            /** The ticket flies out of its hour to its place in the corner. */
            sendTicket(hour) {
                const { ticket } = this.$refs;
                ticket.style.opacity = '';
                const piece = [...this.$root.querySelectorAll(`[data-hour="${hour}"]`)].find((one) => one.getBoundingClientRect().width > 0);
                if (! piece || prefersReducedMotion()) {
                    return;
                }
                const from = piece.getBoundingClientRect();
                const to = ticket.getBoundingClientRect();
                const x = from.left + from.width / 2 - to.left - to.width / 2;
                const y = from.top + from.height / 2 - to.top - to.height / 2;
                ticket.animate([
                    { transform: `translate(${x}px, ${y}px) rotate(-14deg) scale(.25)`, opacity: 0 },
                    { transform: `translate(${x * 0.75}px, ${y * 0.75 - 40}px) rotate(-10deg) scale(.7)`, opacity: 1, offset: 0.3 },
                    { transform: 'rotate(5deg)', opacity: 1 },
                ], { duration: 900, easing: EASE });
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
