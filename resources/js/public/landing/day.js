/**
 * One day of a business. The scroll position inside the track becomes a time of day: the clock rests at every moment and
 * runs between two of them. Buttons with the times scroll to a moment, so nothing depends on scrolling by hand.
 */
import { countTo, prefersReducedMotion } from './motion.js';

const TIMES = [7 + 10 / 60, 10, 13, 19, 21];
const BOOKINGS = 10;
/** The hour a narrow screen keeps in the middle at each moment. */
const FOCUS = [18.5, 13.5, 16.5, 19, 18.5];

document.addEventListener('alpine:init', () => {
    window.Alpine.data('shopDay', () => {
        let waiting = false;
        let stop = () => {};

        return {
            moment: 0,
            hour: TIMES[0],
            shownIncome: 0,

            init() {
                this.$watch('moment', (moment) => {
                    stop();
                    if (moment === TIMES.length - 1) {
                        stop = countTo(0, BOOKINGS * this.$store.business.price, (amount) => { this.shownIncome = amount; }, 1100);
                    }
                });
                this.update();
            },
            follow() {
                if (! waiting) {
                    waiting = true;
                    requestAnimationFrame(() => {
                        waiting = false;
                        this.update();
                    });
                }
            },
            /** Pixels of scroll between two moments. */
            get step() {
                return (this.$refs.track.offsetHeight - this.$refs.track.firstElementChild.offsetHeight) / (TIMES.length - 1);
            },
            get start() {
                return this.$refs.track.getBoundingClientRect().top - parseFloat(getComputedStyle(this.$refs.track.firstElementChild).top);
            },
            update() {
                const place = Math.min(TIMES.length - 1, Math.max(0, -this.start / this.step)) || 0;
                const from = Math.floor(place);
                const run = Math.min(1, Math.max(0, (place - from - 0.25) / 0.5));
                const eased = run * run * (3 - 2 * run);

                this.moment = Math.round(place);
                this.$root.style.setProperty('--focus', FOCUS[this.moment]);
                this.hour = TIMES[from] + ((TIMES[from + 1] ?? TIMES[from]) - TIMES[from]) * eased;
                this.$root.style.setProperty('--now', this.hour.toFixed(3));
            },
            get clock() {
                const minutes = Math.round(this.hour * 60);

                return `${String(Math.floor(minutes / 60)).padStart(2, '0')}.${String(minutes % 60).padStart(2, '0')}`;
            },
            stateOf(hour) {
                if (this.hour >= hour + 1) {
                    return 'done';
                }

                return this.hour >= hour ? 'now' : 'next';
            },
            go(moment) {
                window.scrollTo({ top: window.scrollY + this.start + moment * this.step + 1, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
            },
        };
    });
});
