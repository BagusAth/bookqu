/**
 * The example business of the public pages: its kind and name. The demo changes it, and the other examples, the
 * booking link and the early access form follow. It lives in this browser tab only and never reaches the server
 * by itself.
 */
import { rupiah } from './motion.js';

const KEY = 'bookqu-contoh-usaha';

export const BUSINESSES = {
    court: { name: 'Arena Juara', kind: 'Lapangan', picture: 'lapangan', price: 120000 },
    studio: { name: 'Ruang Suara', kind: 'Studio', picture: 'podcast', price: 150000 },
    barber: { name: 'Pangkas Rapi', kind: 'Barbershop', picture: 'salon', price: 60000 },
    class: { name: 'Sanggar Selaras', kind: 'Kelas', picture: 'kelas', price: 75000 },
    clinic: { name: 'Klinik Sehati', kind: 'Klinik', picture: 'klinik', price: 100000 },
};

/** Words visitors use for their business in the early access form, to pick the picture of the example page. */
const WORDS = [
    ['court', /lapangan|futsal|badminton|bulu ?tangkis|padel|tenis|basket|soccer|sport|olah ?raga/i],
    ['studio', /studio|podcast|foto|video|musik|rekam/i],
    ['barber', /barber|salon|rambut|pangkas|cukur|nail|spa|kecantikan/i],
    ['class', /kelas|kursus|yoga|pilates|gym|zumba|les|sanggar|bimbel/i],
    ['clinic', /klinik|dokter|gigi|terapi|konsul|psikolog|bidan/i],
];

const remembered = () => {
    try {
        const saved = JSON.parse(sessionStorage.getItem(KEY) ?? '{}');

        return { type: Object.hasOwn(BUSINESSES, saved.type) ? saved.type : 'court', typed: String(saved.typed ?? '').slice(0, 40), picked: saved.picked === true };
    } catch {
        return { type: 'court', typed: '', picked: false };
    }
};

document.addEventListener('alpine:init', () => {
    window.Alpine.store('business', {
        ...remembered(),
        /** How far the early access form is filled, 0 to 1. */
        filled: 0,
        rupiah,
        get picture() {
            return BUSINESSES[this.type].picture;
        },
        get price() {
            return BUSINESSES[this.type].price;
        },
        /** Name as the visitor typed it, otherwise the example name of this kind. */
        get name() {
            return this.typed.trim() || BUSINESSES[this.type].name;
        },
        get named() {
            return this.typed.trim() !== '';
        },
        get kind() {
            return BUSINESSES[this.type].kind;
        },
        get slug() {
            return this.name.toLowerCase().normalize('NFD').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'usaha-anda';
        },
        choose(type) {
            this.type = type;
            this.picked = true;
            this.remember();
        },
        /** The kind in the visitor's own words; unknown words change nothing. */
        describe(words) {
            const match = WORDS.find(([, pattern]) => pattern.test(words));
            if (match && match[0] !== this.type) {
                this.choose(match[0]);
            }
        },
        rename(name) {
            this.typed = name;
            this.remember();
        },
        remember() {
            try {
                sessionStorage.setItem(KEY, JSON.stringify({ type: this.type, typed: this.typed, picked: this.picked }));
            } catch {
                // Private browsing may refuse storage; the page works without it.
            }
        },
    });
});
