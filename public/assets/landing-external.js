(() => {
    const section = document.querySelector('[data-external-publications]');
    if (!section) return;
    const load = async () => {
        try {
            const response = await fetch(section.dataset.url, { headers: { Accept: 'text/html' } });
            if (!response.ok) throw new Error('Publications unavailable');
            section.querySelector('[data-publications-content]').innerHTML = await response.text();
        } catch (_) {
            section.querySelector('[data-publications-content]').hidden = true;
            section.querySelector('[data-publications-error]').hidden = false;
        }
    };
    if (!('IntersectionObserver' in window)) { load(); return; }
    const observer = new IntersectionObserver(entries => {
        if (!entries.some(entry => entry.isIntersecting)) return;
        observer.disconnect();
        load();
    }, { rootMargin: '200px' });
    observer.observe(section);
})();
