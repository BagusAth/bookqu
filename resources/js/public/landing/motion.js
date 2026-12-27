export const EASE = 'cubic-bezier(0.16, 1, 0.3, 1)';

export const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export const rupiah = (amount) => `${amount < 0 ? '-' : ''}Rp${Math.abs(Math.round(amount)).toLocaleString('id-ID')}`;

/** Counts from one amount to another and calls `show` for every frame. Returns a function that stops it. */
export const countTo = (from, to, show, duration = 500) => {
    if (prefersReducedMotion() || from === to) {
        show(to);
        return () => {};
    }

    const started = performance.now();
    let frame = requestAnimationFrame(function step(now) {
        const progress = Math.min(1, Math.max(0, now - started) / duration);
        show(from + (to - from) * (1 - (1 - progress) ** 3));
        if (progress < 1) {
            frame = requestAnimationFrame(step);
        }
    });

    return () => cancelAnimationFrame(frame);
};
