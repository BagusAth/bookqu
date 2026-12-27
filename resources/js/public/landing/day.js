/**
 * One day of a business in five moments. The scroll position inside the track only chooses the moment; the clock then
 * runs to its hour by itself, so it never rests on a time that belongs to no moment. In every moment the phone plays
 * choose (1), press (2) and result (3), by time or by scrolling on, whichever comes first: somebody who stops sees it
 * finish, somebody in a hurry still gets the result. Buttons with the times scroll to a moment.
 */
import { countTo, prefersReducedMotion } from './motion.js';

const TIMES = [7 + 10 / 60, 10, 13, 19, 21];
const LAST = TIMES.length - 1;
/** The hour a narrow screen keeps in the middle at each moment. */
const FOCUS = [19, 13.5, 16.5, 19, 18.5];
/** The track in steps: a lead before the first moment, four steps, and a tail. The same 4.9 stands in day.css. */
const LEAD = 0.25;
const LENGTH = 4.9;
/** When a step of the phone starts: milliseconds in this moment, or the part of it that is scrolled. */
const STEPS = [[1, 450, 0.22], [2, 1050, 0.45], [3, 1650, 0.68]];
const PRESS_AFTER = 260;
const CLOCK_RUN = 700;

const between = (value) => Math.min(1, Math.max(0, value));

document.addEventListener('alpine:init', () => {
    window.Alpine.data('shopDay', (income) => {
        let waiting = false;
        let measured = null;
        let timers = [];
        let run = 0;
        let entered = -1;
        let stopCount = () => {};
        const later = (task, after) => timers.push(setTimeout(task, after));

        return {
            moment: 0,
            hour: TIMES[0],
            shownIncome: income,
            /** What the phone shows of this moment: 1 and 2 the finger moves, 1.5 and 2.5 it presses, 3 the result. */
            stage: 0,
            lifted: false,
            resting: false,

            init() {
                new ResizeObserver(() => {
                    measured = null;
                    this.follow();
                }).observe(document.body);
                this.$refs.hand.style.setProperty('--now', this.hour);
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
            /** Page position where the stage starts to stand still, and the pixels of one step. Reading them costs a layout. */
            get track() {
                if (! measured) {
                    const { track } = this.$refs;
                    const stage = track.firstElementChild;
                    measured = {
                        start: track.getBoundingClientRect().top + window.scrollY - (parseFloat(getComputedStyle(stage).top) || 0),
                        step: (track.offsetHeight - stage.offsetHeight) / LENGTH,
                        buttons: this.$root.querySelectorAll('.lp-day-rail button'),
                    };
                }

                return measured;
            },
            update() {
                const { start, step, buttons } = this.track;
                const steps = (window.scrollY - start) / step;
                const moment = Math.round(Math.min(LAST, Math.max(0, steps - LEAD)));
                const from = moment === 0 ? 0 : LEAD + moment - 0.5;
                const to = moment === LAST ? LENGTH : LEAD + moment + 0.5;
                const progress = between((steps - from) / (to - from));

                if (moment !== this.moment) {
                    this.moment = moment;
                    this.$root.style.setProperty('--focus', FOCUS[moment]);
                    this.runClock(TIMES[moment]);
                }
                buttons[moment].style.setProperty('--fill', progress.toFixed(3));

                if (window.scrollY < start - window.innerHeight * 0.35) {
                    this.leave();

                    return;
                }
                if (moment !== entered) {
                    this.enter(moment);
                }
                STEPS.forEach(([stage, , part]) => progress >= part && this.reach(stage));
            },
            /** Above the day: the first moment waits for the visitor. */
            leave() {
                if (entered !== -1) {
                    entered = -1;
                    timers.forEach(clearTimeout);
                    this.stage = 0;
                }
            },
            enter(moment) {
                entered = moment;
                timers.forEach(clearTimeout);
                timers = [];
                stopCount();
                this.resting = true;
                if (prefersReducedMotion()) {
                    this.stage = 3;

                    return;
                }
                this.stage = 0;
                if (moment === LAST) {
                    this.stage = 3;
                    stopCount = countTo(0, income, (amount) => { this.shownIncome = amount; }, 1100);

                    return;
                }
                STEPS.forEach(([stage, after]) => later(() => this.reach(stage), after));
            },
            reach(stage) {
                if (this.stage >= stage || entered !== this.moment) {
                    return;
                }
                this.stage = stage;
                if (stage === 3) {
                    later(() => { this.resting = true; }, 500);

                    return;
                }
                this.resting = false;
                this.point(stage);
                later(() => {
                    if (this.stage === stage) {
                        this.stage = stage + 0.5;
                        this.lifted = false;
                        later(() => {
                            this.lifted = true;
                            this.point(stage + 0.5);
                        }, 160);
                    }
                }, PRESS_AFTER);
            },
            /** Offsets instead of a rectangle: the screen may still be sliding in. */
            point(stage) {
                const { finger } = this.$refs;
                let part = this.$root.querySelector(`.lp-screen[data-on='true'] [data-tap='${stage}']`);
                if (! part || part.offsetWidth === 0) {
                    return;
                }
                // Beside the words of a wide button, so they stay readable.
                let x = part.offsetWidth * (part.offsetWidth > 150 ? 0.86 : 0.5);
                let y = part.offsetHeight / 2;
                for (; part && part !== finger.offsetParent; part = part.offsetParent) {
                    x += part.offsetLeft;
                    y += part.offsetTop;
                }
                finger.style.translate = `${x}px ${y}px`;
            },
            /** How far a moment has come: past ones are finished, coming ones have not begun. */
            at(moment) {
                if (this.moment === moment) {
                    return this.stage;
                }

                return this.moment > moment ? 3 : 0;
            },
            runClock(to) {
                const from = this.hour;
                const started = performance.now();
                const show = (hour) => {
                    this.hour = hour;
                    this.$refs.hand.style.setProperty('--now', hour.toFixed(3));
                };
                cancelAnimationFrame(run);
                if (prefersReducedMotion()) {
                    show(to);

                    return;
                }
                run = requestAnimationFrame(function step(now) {
                    const part = between((now - started) / CLOCK_RUN);
                    const eased = part < 0.5 ? 4 * part ** 3 : 1 - (2 - 2 * part) ** 3 / 2;
                    show(part === 1 ? to : from + (to - from) * eased);
                    if (part < 1) {
                        run = requestAnimationFrame(step);
                    }
                });
            },
            get clock() {
                const minutes = Math.round(this.hour * 60);

                return `${String(Math.floor(minutes / 60)).padStart(2, '0')}.${String(minutes % 60).padStart(2, '0')}`;
            },
            /** A booking is new in the moment it arrives in or moves, and done once its hour has passed. */
            stateOf(hour, arrival = -1) {
                if (this.moment === arrival && this.stage === 3) {
                    return 'new';
                }

                return this.hour >= hour + 1 ? 'done' : 'next';
            },
            go(moment) {
                const { start, step } = this.track;
                window.scrollTo({ top: start + (LEAD + moment) * step + 1, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
            },
        };
    });
});
