/**
 * Shared UI behavior. Native dialogs provide modal semantics, keyboard
 * focus containment and Escape handling. No business actions run here.
 */
document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const toggle = event.target.closest('[data-sipanda-password-toggle]');
    if (toggle) {
        const field = toggle.closest('[data-sipanda-password]');
        const input = field?.querySelector('input');
        if (!input || input.disabled) return;

        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

        const show = toggle.querySelector('[data-sipanda-password-show]');
        const hide = toggle.querySelector('[data-sipanda-password-hide]');
        if (show) show.hidden = visible;
        if (hide) hide.hidden = !visible;
        return;
    }

    const opener = event.target.closest('[data-modal-open]');
    if (opener) {
        const dialog = document.getElementById(opener.dataset.modalOpen);
        if (dialog instanceof HTMLDialogElement && dialog.hasAttribute('data-sipanda-modal') && !dialog.open) {
            dialog.showModal();
            dialog.addEventListener('close', () => opener.focus(), { once: true });
        }
        return;
    }

    const closer = event.target.closest('[data-modal-close]');
    const dialog = closer?.closest('dialog[data-sipanda-modal]');
    if (dialog instanceof HTMLDialogElement && dialog.open) dialog.close();
});

document.addEventListener('submit', (event) => {
    const submitter = event.submitter;
    if (!(submitter instanceof HTMLButtonElement) || !submitter.hasAttribute('data-double-submit')) return;
    submitter.disabled = true;
    submitter.setAttribute('aria-busy', 'true');
});
