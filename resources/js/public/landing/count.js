/**
 * Counts visits to the public pages as totals per day. Only the event and a source from a fixed list are sent, each
 * event once per browser tab. A failure is silent and never affects the page.
 */
const URL_PATH = '/hitung';
const SOURCE_KEY = 'bookqu.count.source';
const SOURCES = ['langsung', 'google', 'instagram', 'whatsapp', 'badge', 'lainnya'];
const HOSTS = [
    ['google', /(^|\.)google\.[a-z]{2,3}(\.[a-z]{2})?$/],
    ['instagram', /(^|\.)instagram\.com$/],
    ['whatsapp', /(^|\.)(whatsapp\.com|wa\.me)$/],
];

/** Used when the browser refuses sessionStorage. */
const memory = new Map();

const read = (key) => {
    try {
        return sessionStorage.getItem(key) ?? memory.get(key) ?? null;
    } catch {
        return memory.get(key) ?? null;
    }
};

const write = (key, value) => {
    memory.set(key, value);
    try {
        sessionStorage.setItem(key, value);
    } catch {
        // The value stays in memory for this page.
    }
};

const isRefused = () => navigator.webdriver === true || navigator.doNotTrack === '1' || navigator.globalPrivacyControl === true;

const currentSource = () => {
    const given = new URLSearchParams(location.search).get('dari')?.toLowerCase();
    if (SOURCES.includes(given)) {
        return given;
    }
    if (! document.referrer) {
        return 'langsung';
    }
    try {
        const { hostname } = new URL(document.referrer);

        return hostname === location.hostname ? 'langsung' : (HOSTS.find(([, pattern]) => pattern.test(hostname))?.[0] ?? 'lainnya');
    } catch {
        return 'lainnya';
    }
};

/** The first source of the tab, so a visitor from Instagram stays one on the next page. */
const source = () => {
    const known = read(SOURCE_KEY);
    if (SOURCES.includes(known)) {
        return known;
    }
    const first = currentSource();
    write(SOURCE_KEY, first);

    return first;
};

const send = (body) => {
    if (navigator.sendBeacon?.(URL_PATH, body)) {
        return;
    }
    fetch(URL_PATH, { method: 'POST', body, keepalive: true, credentials: 'same-origin' }).catch(() => {});
};

export function count(event) {
    try {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const key = `bookqu.count.${event}`;
        if (! event || ! token || isRefused() || read(key)) {
            return;
        }
        write(key, '1');

        const body = new FormData();
        body.append('_token', token);
        body.append('event', event);
        body.append('source', source());
        send(body);
    } catch {
        // Counting is never worth an error on the page.
    }
}

count(document.documentElement.dataset.visit);
