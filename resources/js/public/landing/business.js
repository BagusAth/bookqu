/**
 * The example business of the public pages: its kind and name. The demo changes it, and the other examples, the
 * booking link and the early access form follow. It lives in this browser tab only and never reaches the server
 * by itself.
 */
import { rupiah } from './motion.js';

const KEY = 'bookqu-contoh-usaha';

export const BUSINESSES = {
    court: { name: 'Lapangan Juara', kind: 'Lapangan', service: 'Sewa lapangan', picture: 'lapangan', price: 120000 },
    studio: { name: 'Ruang Suara', kind: 'Studio', service: 'Sewa studio', picture: 'podcast', price: 150000 },
    barber: { name: 'Pangkas Rapi', kind: 'Barbershop', service: 'Potong rambut', picture: 'salon', price: 60000 },
    class: { name: 'Sanggar Selaras', kind: 'Kelas', service: 'Yoga', picture: 'kelas', price: 75000 },
    clinic: { name: 'Klinik Sehati', kind: 'Klinik', service: 'Konsultasi', picture: 'klinik', price: 100000 },
};

/**
 * Words visitors use for their business in the early access form, to pick the picture of the example page. The first
 * match counts. Without a kind the business is none of the examples, and only the picture follows the words.
 */
const WORDS = [
    { type: 'court', picture: 'futsal', pattern: /futsal|soccer|sepak ?bola/i },
    { type: 'court', pattern: /lapangan|badminton|bulu ?tangkis|padel|tenis|basket|voli|sport|olah ?raga/i },
    { type: 'studio', picture: 'foto', pattern: /foto/i },
    { type: 'studio', picture: 'musik', pattern: /musik|band/i },
    { type: 'studio', pattern: /studio|podcast|video|rekam/i },
    { type: 'barber', pattern: /barber|salon|rambut|pangkas|cukur|nail|\bspa\b|kecantikan|pijat/i },
    { type: 'class', pattern: /kelas|kursus|yoga|pilates|\bgym\b|zumba|\bles\b|sanggar|bimbel/i },
    { type: 'clinic', pattern: /klinik|dokter|gigi|terapi|konsul|psikolog|bidan/i },
    { picture: 'kendaraan', pattern: /mobil|motor|rental|bengkel|kendaraan/i },
    { picture: 'rapat', pattern: /rapat|meeting|co-?working/i },
    { picture: 'ruang', pattern: /\S/ },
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
        /** The match of WORDS while the visitor describes the business; forgotten when the page closes. */
        described: null,
        rupiah,
        get picture() {
            return this.described?.picture ?? BUSINESSES[this.type].picture;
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
        /** What a customer books in the example. */
        get service() {
            return this.described && ! this.described.type ? 'Layanan Anda' : BUSINESSES[this.type].service;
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
            this.described = null;
            this.remember();
        },
        /** The kind in the visitor's own words. */
        describe(words) {
            const match = WORDS.find(({ pattern }) => pattern.test(words)) ?? null;
            if (match?.type && match.type !== this.type) {
                this.choose(match.type);
            }
            this.described = match;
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
