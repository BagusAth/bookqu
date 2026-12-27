/**
 * The example day behind the demo: what each kind of business sells, and the bookings it starts with. One price list
 * and one list of bookings feed the customer's phone and every page of the owner, so all figures always agree.
 */
import { BUSINESSES } from './business.js';

export const HOURS = ['15.00', '16.00', '17.00', '18.00', '19.00', '20.00', '21.00'];
/** The example day stands still at 16.10: the first hour has passed and the second one is under way. */
export const RUNNING = 1;

/** Name, row, hour, service, paid online, booking state. Where each row is a service of its own, the service follows the row. */
const BOOKED = [
    ['Sari', 0, 0, 0, true, 'paid'], ['Raka', 2, 0, 0, false, 'completed'], ['Dimas', 1, 1, 0, true, 'paid'], ['Tono', 0, 2, 1, true, 'paid'], ['Oki', 2, 2, 0, true, 'paid'],
    ['Rini', 1, 3, 0, true, 'paid'], ['Bayu', 1, 4, 0, true, 'paid'], ['Tari', 2, 4, 1, false, 'paid'], ['Nadia', 0, 5, 0, true, 'paid'],
];
/** A class fills places, so several people share an hour. Name, class, hour, places, paid online, booking state. */
const JOINED = [
    ['Sari', 0, 0, 2, true, 'paid'], ['Raka', 2, 0, 1, false, 'completed'], ['Dimas', 1, 1, 2, true, 'paid'], ['Lia', 1, 1, 1, true, 'paid'], ['Tono', 0, 2, 2, true, 'paid'],
    ['Wati', 0, 2, 1, true, 'paid'], ['Oki', 2, 2, 3, true, 'paid'], ['Mira', 2, 2, 3, true, 'paid'], ['Gita', 2, 2, 2, true, 'paid'], ['Rini', 1, 3, 2, true, 'paid'],
    ['Bayu', 1, 4, 3, true, 'paid'], ['Hana', 1, 4, 3, true, 'paid'], ['Dewi', 1, 4, 2, true, 'paid'], ['Tari', 2, 4, 1, false, 'paid'], ['Nadia', 0, 5, 2, true, 'paid'],
];

/** One service per row, all at the price of this kind: each court, studio or class is booked by its own name. */
const perRow = (rows, price) => rows.map((name) => ({ name, minutes: 60, price }));
const COURTS = ['Lapangan 1', 'Lapangan 2', 'Lapangan 3'];
const STUDIOS = ['Studio A', 'Studio B', 'Studio C'];
const CLASSES = ['Yoga', 'Pilates', 'Zumba'];

/** `places` is how many people fit in one hour of a service. Without it the customer also chooses who serves them. */
export const KINDS = {
    court: { row: 'Lapangan', rows: COURTS, extra: { name: 'Sewa raket', price: 25000 }, places: 1, services: perRow(COURTS, BUSINESSES.court.price) },
    studio: { row: 'Studio', rows: STUDIOS, extra: { name: 'Rekam video', price: 75000 }, places: 1, services: perRow(STUDIOS, BUSINESSES.studio.price) },
    barber: {
        row: 'Staf', rows: ['Arya', 'Bagas', 'Damar'], extra: { name: 'Pijat kepala', price: 25000 },
        services: [{ name: 'Potong rambut', minutes: 45, price: BUSINESSES.barber.price }, { name: 'Potong dan cuci', minutes: 60, price: 85000 }],
    },
    class: { row: 'Kelas', rows: CLASSES, extra: { name: 'Sewa matras', price: 10000 }, places: 8, services: perRow(CLASSES, BUSINESSES.class.price) },
    clinic: {
        row: 'Dokter', rows: ['dr. Sinta', 'dr. Bima', 'dr. Citra'], extra: { name: 'Surat keterangan', price: 25000 },
        services: [{ name: 'Konsultasi', minutes: 30, price: BUSINESSES.clinic.price }, { name: 'Konsultasi dan periksa', minutes: 45, price: 175000 }],
    },
};

export const bookingsOf = (type) => {
    const kind = KINDS[type];

    const day = kind.places > 1
        ? JOINED.map(([name, row, hour, people, online, status]) => ({ name, row, hour, service: row, people, online, status }))
        : BOOKED.map(([name, row, hour, service, online, status]) => ({ name, row, hour, service: kind.places ? row : service, people: 1, online, status }));

    return day.map(({ name, row, hour, service, people, online, status }, index) => {
        return {
            id: index + 1, code: `BQ-${4118 + index * 7}`, name, row, hour, service, people, online, status,
            amount: kind.services[service].price * people, method: online ? ['QRIS', 'Virtual account', 'E-wallet'][index % 3] : 'Tunai', refund: null, own: false,
        };
    });
};
