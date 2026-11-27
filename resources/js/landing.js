const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const revealItems = document.querySelectorAll('[data-reveal]');

if (revealItems.length && !reducedMotion && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('js-reveal');
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });
    revealItems.forEach((item) => revealObserver.observe(item));
}

document.querySelectorAll('[data-count]').forEach((counter) => {
    const target = Number(counter.dataset.count);
    if (!Number.isFinite(target)) return;

    const suffix = counter.dataset.suffix || '';
    const render = (value) => { counter.textContent = `${value}${suffix}`; };

    if (reducedMotion || !('IntersectionObserver' in window)) {
        render(target);
        return;
    }

    const countObserver = new IntersectionObserver((entries, observer) => {
        if (!entries[0].isIntersecting) return;
        const start = performance.now();
        const duration = 850;
        const animate = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            render(Math.round(target * (1 - (1 - progress) ** 3)));
            if (progress < 1) requestAnimationFrame(animate);
        };
        requestAnimationFrame(animate);
        observer.disconnect();
    }, { threshold: 0.6 });

    countObserver.observe(counter);
});
