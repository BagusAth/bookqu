/** Marks `[data-reveal]` once it is well in view; resources/css/public/landing/landing.css holds the movement. */
const parts = document.querySelectorAll('[data-reveal]');

if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
            entry.target.classList.add('is-in');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -18% 0px' });
    parts.forEach((part) => observer.observe(part));
} else {
    parts.forEach((part) => part.classList.add('is-in'));
}
