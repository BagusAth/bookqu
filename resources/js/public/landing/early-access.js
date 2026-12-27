/**
 * The early access form and the example beside it are one: the name and the kind of business show on the booking page
 * while the visitor types. The form also takes over what was chosen in the demo, and names what is missing below each
 * field. The server stays the judge of every value; without JavaScript the browser checks the form itself.
 */
import { BUSINESSES } from './business.js';

const typeOf = (label) => Object.keys(BUSINESSES).find((type) => BUSINESSES[type].kind.toLowerCase() === label.trim().toLowerCase());

document.addEventListener('alpine:init', () => {
    window.Alpine.data('earlyAccessForm', (errors = {}) => ({
        errors,
        /** The chosen button: a kind of BUSINESSES, `other`, or nothing yet. */
        choice: '',
        sending: false,
        init() {
            const business = this.$store.business;
            const { business_name: name, business_type: kind } = this.$root.elements;
            this.$root.noValidate = true;
            name.addEventListener('input', () => business.rename(name.value));
            if (name.value !== '') {
                business.rename(name.value);
            } else if (business.named) {
                name.value = business.typed;
            }
            if (kind.value !== '') {
                this.choice = typeOf(kind.value) ?? 'other';
                business.describe(kind.value);
            } else if (business.picked) {
                this.choose(business.type);
            }
            this.focusFirstError();
        },
        choose(type) {
            const kind = this.$root.elements.business_type;
            const wasOther = this.choice === 'other';
            this.choice = type;
            delete this.errors.business_type;
            if (type !== 'other') {
                kind.value = BUSINESSES[type].kind;
                this.$store.business.choose(type);
            } else if (! wasOther) {
                kind.value = '';
                this.$nextTick(() => kind.focus());
            }
        },
        /** Checks the whole form and shows every message at once. */
        submit(event) {
            this.errors = Object.fromEntries([...this.$root.querySelectorAll('[data-missing]')]
                .filter((input) => input.value.trim() === '' || ! input.checkValidity())
                .map((input) => [input.name, input.dataset.missing]));
            if (this.sending || Object.keys(this.errors).length > 0) {
                event.preventDefault();
                this.focusFirstError();

                return;
            }
            this.sending = true;
        },
        focusFirstError() {
            const field = [...this.$root.querySelectorAll('[data-missing]')].find((input) => this.errors[input.name]);
            if (field) {
                this.$nextTick(() => (field.offsetParent ? field : this.$refs.kinds.querySelector('button')).focus());
            }
        },
    }));
});
