/**
 * The early access form and the phone beside it are one: the name and the kind of business appear on the booking page,
 * and every field that is filled in adds a part of it. The form also takes over what was chosen in the demo, until the
 * visitor types their own.
 */
const FIELDS = ['full_name', 'business_name', 'business_type', 'email', 'whatsapp_number'];

document.addEventListener('alpine:init', () => {
    window.Alpine.data('earlyAccessForm', () => ({
        init() {
            const business = this.$store.business;
            const { business_name: name, business_type: kind } = this.$root.elements;
            if (name.value !== '') {
                business.rename(name.value);
            }
            if (kind.value !== '') {
                business.describe(kind.value);
            }
            let ownKind = kind.value !== '';
            name.addEventListener('input', () => business.rename(name.value));
            kind.addEventListener('input', () => {
                ownKind = kind.value !== '';
                business.describe(kind.value);
            });
            this.$root.addEventListener('input', () => this.measure());
            this.$watch('$store.business.typed', () => {
                if (name.value !== business.typed) {
                    name.value = business.typed;
                }
                this.measure();
            });
            const followKind = () => {
                if (! ownKind && business.picked) {
                    kind.value = business.kind;
                }
                this.measure();
            };
            this.$watch('$store.business.type', followKind);
            if (business.named) {
                name.value = business.name;
            }
            followKind();
        },
        /** Only what the browser accepts counts, so the page is complete when the form can be sent. */
        measure() {
            const done = FIELDS.filter((field) => {
                const input = this.$root.elements[field];

                return input.value.trim() !== '' && input.checkValidity();
            }).length;
            this.$store.business.filled = done / FIELDS.length;
        },
    }));
});
