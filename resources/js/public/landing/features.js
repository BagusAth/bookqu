/** The small examples in the feature blocks of the public home. Example data; nothing is sent or stored. */
import { countTo, prefersReducedMotion } from './motion.js';

const PAYERS = ['Rini', 'Bayu', 'Nadia', 'Oki', 'Eka', 'Dimas'];

document.addEventListener('alpine:init', () => {
    /** Two customers want the same hour: whoever pays first gets it, and the other one is offered the next hour. */
    window.Alpine.data('sampleRace', () => ({
        names: ['Nadia', 'Eka'],
        winner: null,
        news: 'Dua orang ingin jam 19.00. Tekan salah satu, siapa yang membayar dahulu?',
        resultOf(index) {
            return this.winner === null ? 'open' : (index === this.winner ? 'won' : 'late');
        },
        labelOf(index) {
            return { open: 'Bayar 19.00', won: '19.00 lunas', late: 'Pilih 20.00' }[this.resultOf(index)];
        },
        press(index, root) {
            this.winner = index;
            this.news = `${this.names[index]} mendapat jam 19.00. Di HP ${this.names[1 - index]}, jam itu langsung tertutup.`;
            if (! prefersReducedMotion()) {
                root.querySelectorAll('.lp-race-phone')[1 - index].animate([0, -7, 6, -4, 2, 0].map((x) => ({ transform: `translateX(${x}px)` })), { duration: 380, delay: 250 });
            }
        },
        again() {
            this.winner = null;
            this.news = 'Coba lagi. Kali ini siapa yang membayar dahulu?';
        },
    }));

    /** Every way to pay adds a line and an amount to the same list. */
    window.Alpine.data('sampleLedger', () => {
        let next = 3;
        let stop = () => {};

        return {
            lines: [{ id: 2, name: PAYERS[2], method: 'Virtual account' }, { id: 1, name: PAYERS[1], method: 'QRIS' }, { id: 0, name: PAYERS[0], method: 'E-wallet' }],
            count: 3,
            shown: 0,
            init() {
                this.shown = this.count * this.$store.business.price;
                this.$watch('$store.business.type', () => this.countUp());
            },
            pay(method) {
                this.lines = [{ id: next, name: PAYERS[next % PAYERS.length], method }, ...this.lines].slice(0, 3);
                next += 1;
                this.count += 1;
                this.countUp();
            },
            countUp() {
                stop();
                stop = countTo(this.shown, this.count * this.$store.business.price, (amount) => { this.shown = amount; }, 600);
            },
        };
    });
});
