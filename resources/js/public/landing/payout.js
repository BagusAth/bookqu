/** Price slider: picks one of the examples prepared by the server and counts to its amount. */
import { countTo, prefersReducedMotion, rupiah } from './motion.js';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('payoutExample', (examples, start) => {
        let stop = () => {};
        let amount = examples[start].basic.net;

        return {
            index: start,
            plan: 'basic',
            shown: rupiah(amount),
            settled: rupiah(amount),
            get example() {
                return examples[this.index];
            },
            init() {
                this.$watch('index', () => this.update());
                this.$watch('plan', () => this.update());
            },
            update() {
                stop();
                if (! prefersReducedMotion()) {
                    this.$refs.receipt.animate([{ transform: 'translateY(-22px)' }, { transform: 'none' }], { duration: 320, easing: 'steps(6)' });
                }
                const { net } = this.example[this.plan];
                this.settled = rupiah(net);
                stop = countTo(amount, net, (value) => {
                    amount = value;
                    this.shown = rupiah(value);
                }, 350);
            },
        };
    });
});
