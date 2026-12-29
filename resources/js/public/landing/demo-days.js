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

/** Three pictures of one kind: the second and third are the same scene in other colours. */
const pictures = (name) => [name, `2/${name}`, `3/${name}`];

/** `places` is how many people fit in one hour of a service. Without it the customer also chooses who serves them. */
export const KINDS = {
    court: { row: 'Lapangan', rows: COURTS, pictures: ['lapangan', '2/futsal', '3/soccer'], review: 'Lapangannya bersih, lampunya terang.', extra: { name: 'Sewa raket', price: 25000 }, places: 1, services: perRow(COURTS, BUSINESSES.court.price) },
    studio: { row: 'Studio', rows: STUDIOS, pictures: pictures('podcast'), review: 'Ruangannya tenang, alatnya lengkap.', extra: { name: 'Rekam video', price: 75000 }, places: 1, services: perRow(STUDIOS, BUSINESSES.studio.price) },
    barber: {
        row: 'Staf', rows: ['Arya', 'Bagas', 'Damar'], pictures: pictures('salon'), review: 'Potongannya rapi, tidak perlu antre.', extra: { name: 'Pijat kepala', price: 25000 },
        services: [{ name: 'Potong rambut', minutes: 45, price: BUSINESSES.barber.price }, { name: 'Potong dan cuci', minutes: 60, price: 85000 }],
    },
    class: { row: 'Kelas', rows: CLASSES, pictures: pictures('kelas'), review: 'Instrukturnya sabar, kelasnya seru.', extra: { name: 'Sewa matras', price: 10000 }, places: 8, services: perRow(CLASSES, BUSINESSES.class.price) },
    clinic: {
        row: 'Dokter', rows: ['dr. Sinta', 'dr. Bima', 'dr. Citra'], pictures: pictures('klinik'), review: 'Penjelasannya jelas, tidak perlu antre.', extra: { name: 'Surat keterangan', price: 25000 },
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
            id: index + 1, code: `BKQ-${4118 + index * 7}`, name, row, hour, service, people, online, status,
            amount: kind.services[service].price * people, method: online ? ['QRIS', 'Virtual account', 'E-wallet'][index % 3] : 'Tunai', refund: null, own: false,
        };
    });
};

/** The hour a session of this length ends: 19.00 and 45 minutes is 19.45. */
export const endOf = (hour, minutes) => {
    const end = parseInt(HOURS[hour], 10) * 60 + minutes;

    return `${Math.floor(end / 60)}.${String(end % 60).padStart(2, '0')}`;
};

const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const DAYS_FULL = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
/** How full each weekday of the example is, Sunday first. */
const FILLED = [70, 52, 48, 45, 60, 82, 95];

const day = (offset) => {
    const date = new Date();
    date.setDate(date.getDate() + offset);

    return { today: offset === 0, name: DAYS[date.getDay()], number: date.getDate(), filled: FILLED[date.getDay()], full: `${DAYS_FULL[date.getDay()]}, ${date.getDate()} ${MONTHS[date.getMonth()]}`, short: `${DAYS[date.getDay()]}, ${date.getDate()} ${MONTHS[date.getMonth()]}` };
};
/** The example day is always the day of the visit. */
export const TODAY = day(0);
/** What the customer can choose from, and the owner's week from Monday to Sunday. */
export const NEXT_DAYS = [0, 1, 2, 3, 4].map(day);
export const WEEK = [0, 1, 2, 3, 4, 5, 6].map((index) => day(index - (new Date().getDay() + 6) % 7));
/** The names of the last six months, this one last. */
export const HALF_YEAR = [5, 4, 3, 2, 1, 0].map((back) => MONTHS[(new Date().getMonth() + 12 - back) % 12]);

/** How often the customers of the example day came in each of the last six months. Someone new came only now. */
export const VISITS = [[1, 2, 2, 2, 3, 2], [1, 1, 0, 2, 2, 1], [0, 0, 1, 0, 1, 1], [1, 1, 2, 1, 2, 2], [0, 0, 0, 0, 1, 1], [0, 0, 1, 1, 2, 1], [0, 0, 0, 1, 0, 1], [0, 1, 2, 2, 1, 2], [0, 1, 0, 1, 1, 1]];

/** An example month: how busy each hour is from Monday to Sunday (0 to 5), and the bookings per week. */
export const BUSY = [[1, 1, 0, 2, 2, 3, 3], [1, 1, 2, 2, 3, 4, 4], [2, 1, 2, 2, 3, 4, 4], [2, 3, 3, 4, 4, 4, 4], [3, 3, 3, 4, 4, 5, 4], [1, 2, 2, 3, 4, 4, 3], [1, 1, 1, 2, 3, 3, 1]];
export const WEEKS = [45, 51, 60, 72];
export const MONTH_BEFORE = 194;

export const reviewsOf = (type) => {
    const { rows, pictures: shown, review } = KINDS[type];

    return [
        { id: 1, name: 'Rini', row: 1, place: rows[1], picture: shown[1], when: 'kemarin', stars: 4, text: review, reply: '' },
        { id: 2, name: 'Tono', row: 0, place: rows[0], picture: shown[0], when: '3 hari lalu', stars: 5, text: 'Booking cepat, tidak perlu tanya jadwal lagi.', reply: 'Terima kasih, Tono!' },
    ];
};
