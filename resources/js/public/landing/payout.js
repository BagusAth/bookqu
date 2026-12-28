/**
 * Price slider: picks one of the examples prepared by the server. The handle follows the finger between two prices and
 * glides to the nearest one; the amounts glide along and always come to rest on a real example.
 */
import { prefersReducedMotion, rupiah } from './motion.js';

/** Milliseconds in which most of the way is covered, whatever the refresh rate of the screen. */
const PACE = 110;

const amount = (label) => Number(label.replace(/\D/g, ''));
const amountsOf = (example, plan) => ({
    price: amount(example.price),
    provider: amount(example[plan].provider_fee),
    platform: amount(example[plan].platform_fee),
    net: example[plan].net,
});
const labels = ({ price, provider, platform, net }) => ({
    price: rupiah(price),
    provider: rupiah(provider),
    platform: `${Math.round(platform) > 0 ? '-' : ''}${rupiah(platform)}`,
    net: rupiah(net),
});

document.addEventListener('alpine:init', () => {
    window.Alpine.data('payoutExample', (examples, start) => {
        let now = amountsOf(examples[start], 'basic');
        let held = false;
        let frame = 0;
        let last = 0;

        return {
            index: start,
            /** Where the handle stands, also between two prices. */
            place: start,
            plan: 'basic',
            shown: labels(now),
            settled: rupiah(now.net),
            get example() {
                return examples[this.index];
            },
            init() {
                this.$refs.range.step = 'any';
                this.$watch('index', () => this.glide());
                this.$watch('plan', () => this.glide());
            },
            slide(value) {
                held = true;
                this.place = Number(value);
                this.index = Math.round(this.place);
            },
            rest() {
                held = false;
                this.glide();
            },
            /** The keyboard walks from price to price. */
            press(event) {
                const end = examples.length - 1;
                const to = {
                    ArrowLeft: this.index - 1, ArrowDown: this.index - 1, ArrowRight: this.index + 1, ArrowUp: this.index + 1,
                    PageDown: this.index - 4, PageUp: this.index + 4, Home: 0, End: end,
                }[event.key];
                if (to !== undefined) {
                    event.preventDefault();
                    held = false;
                    this.index = Math.min(end, Math.max(0, to));
                }
            },
            glide() {
                this.settled = rupiah(this.example[this.plan].net);
                if (! frame) {
                    last = performance.now();
                    frame = requestAnimationFrame((time) => this.step(time));
                }
            },
            step(time) {
                const goal = amountsOf(this.example, this.plan);
                const part = prefersReducedMotion() ? 1 : 1 - Math.exp(-Math.min(50, Math.max(0, time - last)) / PACE);
                last = time;
                let resting = true;
                Object.keys(goal).forEach((key) => {
                    now[key] += (goal[key] - now[key]) * part;
                    if (Math.abs(goal[key] - now[key]) < 50) {
                        now[key] = goal[key];
                    }
                    resting &&= now[key] === goal[key];
                });
                this.shown = labels(now);
                if (! held) {
                    this.place += (this.index - this.place) * part;
                    if (Math.abs(this.index - this.place) < 0.002) {
                        this.place = this.index;
                    }
                    this.$refs.range.value = this.place;
                    resting &&= this.place === this.index;
                }
                frame = resting ? 0 : requestAnimationFrame((next) => this.step(next));
            },
        };
    });
});
