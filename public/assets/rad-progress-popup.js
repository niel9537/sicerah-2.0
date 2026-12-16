(() => {
    const dialog = document.querySelector('[data-rad-progress]');
    if (!dialog || !dialog.showModal) return;
    const key = 'sicerah-rad-progress-visited-v1';
    try { if (sessionStorage.getItem(key)) return; sessionStorage.setItem(key, '1'); } catch (_) {}
    const show = () => {
        dialog.showModal();
        requestAnimationFrame(() => dialog.classList.add('rad-progress-visible'));
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', show, { once: true });
    else show();
    dialog.querySelector('[data-rad-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
})();
