/**
 * Lets a mouse wheel glide instead of jump. Touch, trackpads, the keyboard and the scroll bar keep the browser's own
 * movement, and so does everyone who asked for less motion.
 */
import { prefersReducedMotion } from './motion.js';

/** Milliseconds in which most of the way is covered, whatever the refresh rate of the screen. */
const PACE = 120;

/** A wheel turns in steps of 120; a trackpad sends small and uneven ones, and is smooth by itself. */
const isWheel = (event) => event.deltaMode === 0 && event.deltaX === 0 && Math.abs(event.deltaY) >= 50 && Math.abs(event.wheelDeltaY ?? 0) % 120 === 0;

/** Whether something under the pointer, such as the owner's screen in the demo, can still scroll this way itself. */
const scrollsInside = (event) => {
    for (let part = event.target; part instanceof Element && part !== document.body && part !== document.documentElement; part = part.parentElement) {
        if (part.scrollHeight > part.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(part).overflowY)
            && (event.deltaY < 0 ? part.scrollTop > 0 : part.scrollTop + part.clientHeight < part.scrollHeight - 1)) {
            return true;
        }
    }

    return false;
};

if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    let target = 0;
    let place = 0;
    let frame = 0;
    let last = 0;

    const step = (now) => {
        // Something else moved the page (a link, a key): give way.
        if (Math.abs(window.scrollY - place) > 3) {
            frame = 0;

            return;
        }
        place += (target - place) * (1 - Math.exp(-Math.min(50, now - last) / PACE));
        last = now;
        if (Math.abs(target - place) < 0.6) {
            place = target;
        }
        window.scrollTo({ top: place, behavior: 'instant' });
        frame = place === target ? 0 : requestAnimationFrame(step);
    };

    window.addEventListener('wheel', (event) => {
        if (event.defaultPrevented || event.ctrlKey || event.shiftKey || ! isWheel(event) || prefersReducedMotion() || scrollsInside(event)) {
            return;
        }
        event.preventDefault();
        if (! frame) {
            place = window.scrollY;
            target = place;
            last = performance.now();
        }
        target = Math.min(document.documentElement.scrollHeight - window.innerHeight, Math.max(0, target + event.deltaY));
        frame ||= requestAnimationFrame(step);
    }, { passive: false });
}
