(() => {
    const dialog = document.querySelector('[data-rad-progress]');
    if (!dialog || !dialog.showModal) return;
    const show = () => {
        if (!dialog.open) dialog.showModal();
        requestAnimationFrame(() => dialog.classList.add('rad-progress-visible'));
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', show, { once: true });
    else show();
    dialog.querySelector('[data-rad-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
})();
