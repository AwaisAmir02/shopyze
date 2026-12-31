/**
 * Panels that slide in from the side: <aside id data-drawer="left|right"> with
 * <div data-drawer-backdrop="id">, opened by [data-drawer-open="id"] and closed by
 * [data-drawer-close], a click next to them or Escape. The movement is in app.css.
 * One with data-drawer-until-lg is an ordinary part of the page on wide screens.
 */
let current = null;
let opener = null;

const show = (drawer, isOpen) => {
    drawer.toggleAttribute('data-open', isOpen);
    document.querySelector(`[data-drawer-backdrop="${drawer.id}"]`)?.toggleAttribute('data-open', isOpen);
    document.querySelectorAll(`[data-drawer-open="${drawer.id}"]`).forEach((button) => button.setAttribute('aria-expanded', isOpen));
    document.body.style.overflow = isOpen ? 'hidden' : '';
    // Only while it is open: a panel until lg is no dialog on wide screens.
    ['role', 'aria-modal', 'tabindex'].forEach((name, i) => (isOpen ? drawer.setAttribute(name, ['dialog', 'true', '-1'][i]) : drawer.removeAttribute(name)));
};

export function closeDrawer() {
    if (!current) return;
    show(current, false);
    current = null;
    opener?.focus({ preventScroll: true });
}

export function openDrawer(id) {
    const drawer = document.getElementById(id);
    if (!drawer || drawer === current) return;
    const from = document.activeElement;
    closeDrawer();
    [current, opener] = [drawer, from];
    show(drawer, true);
    drawer.focus({ preventScroll: true });
}

export function initDrawers() {
    window.ShopyzeDrawers = { open: openDrawer, close: closeDrawer };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-drawer-open]');
        if (button) {
            event.preventDefault();
            openDrawer(button.dataset.drawerOpen);
        } else if (event.target.closest('[data-drawer-close], [data-drawer-backdrop]')) {
            closeDrawer();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (!current) return;
        if (event.key === 'Escape') return closeDrawer();
        if (event.key !== 'Tab') return;
        // The keyboard stays in the open panel.
        const stops = [...current.querySelectorAll('a[href], button, input, select, summary')].filter((el) => !el.disabled && el.getClientRects().length);
        if (!stops.length) return;
        const here = document.activeElement;
        const isAtEnd = !current.contains(here) || (event.shiftKey ? [stops[0], current].includes(here) : here === stops.at(-1));
        if (isAtEnd) {
            event.preventDefault();
            stops.at(event.shiftKey ? -1 : 0).focus();
        }
    });

    window.matchMedia('(min-width: 64rem)').addEventListener('change', (query) => {
        if (query.matches && current?.hasAttribute('data-drawer-until-lg')) closeDrawer();
    });
}
