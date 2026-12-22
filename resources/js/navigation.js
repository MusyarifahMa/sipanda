/**
 * Navigation behavior is independent of the existing password and modal handlers.
 * No authentication, authorization, search request, or credential persistence.
 */
const desktop = window.matchMedia('(min-width: 64rem)');
const drawerOpeners = new WeakMap();

function closeDrawer(drawer) {
    if (drawer instanceof HTMLDialogElement && drawer.open) drawer.close();
}

function closeProfiles(except = null) {
    document.querySelectorAll('details[data-sipanda-profile][open]').forEach((profile) => {
        if (profile !== except) profile.open = false;
    });
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const opener = event.target.closest('[data-sipanda-drawer-open]');
    if (opener) {
        const drawer = document.getElementById(opener.getAttribute('aria-controls'));
        if (drawer instanceof HTMLDialogElement && drawer.hasAttribute('data-sipanda-drawer') && !drawer.open && !desktop.matches) {
            closeProfiles();
            drawer.showModal();
            drawerOpeners.set(drawer, opener);
            opener.setAttribute('aria-expanded', 'true');
        }
        return;
    }

    const drawer = event.target.closest('dialog[data-sipanda-drawer]');
    if (drawer) {
        if (event.target.closest('[data-sipanda-drawer-close]')) {
            closeDrawer(drawer);
            return;
        }

        // Backdrop clicks are retargeted to the dialog itself.
        if (event.target === drawer) {
            const rect = drawer.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom) {
                closeDrawer(drawer);
            }
        }
    }

    closeProfiles(event.target.closest('details[data-sipanda-profile]'));
});

// The close event does not bubble; capture it, including native Escape closes.
document.addEventListener('close', (event) => {
    const drawer = event.target;
    if (!(drawer instanceof HTMLDialogElement) || !drawer.hasAttribute('data-sipanda-drawer')) return;

    const opener = drawerOpeners.get(drawer);
    if (opener) {
        opener.setAttribute('aria-expanded', 'false');
        if (opener.isConnected && !desktop.matches) opener.focus();
        else document.getElementById('main-content')?.focus();
        drawerOpeners.delete(drawer);
    }
}, true);

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !(event.target instanceof Element)) return;

    const profile = event.target.closest('details[data-sipanda-profile][open]');
    if (profile) {
        event.preventDefault();
        profile.open = false;
        profile.querySelector('summary')?.focus();
    }
});

document.addEventListener('focusin', (event) => {
    if (!(event.target instanceof Element)) return;
    closeProfiles(event.target.closest('details[data-sipanda-profile]'));
});

desktop.addEventListener('change', (event) => {
    if (!event.matches) return;
    document.querySelectorAll('dialog[data-sipanda-drawer][open]').forEach(closeDrawer);
});

// Preview-only forms use method="dialog" as a no-network fallback.
// Native constraint validation occurs before the submit event.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.hasAttribute('data-sipanda-preview-login')) {
        event.preventDefault();
        const status = form.querySelector('[data-sipanda-login-status]');
        if (status) status.hidden = false;
    } else if (form.hasAttribute('data-sipanda-preview-search')) {
        event.preventDefault();
        const status = form.querySelector('[data-sipanda-search-status]');
        if (status) {
            status.textContent = 'Pencarian belum terhubung.';
            status.classList.remove('sr-only');
            status.classList.add('absolute', 'top-full', 'mt-1', 'rounded-control', 'border', 'border-border', 'bg-surface', 'px-2', 'py-1', 'text-caption');
        }
    }
});
