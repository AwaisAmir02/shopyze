/**
 * The arrow next to an item of the store's header menu. Its dropdown opens when the
 * mouse is over it; the arrow is for touch and the keyboard. On phones the bar
 * scrolls sideways and would cut a dropdown off: there it opens the item in the menu
 * panel instead.
 */
import { openDrawer } from './drawers';

export function initNavDropdowns() {
    const dropdowns = [...document.querySelectorAll('[data-nav-dropdown]')];
    if (!dropdowns.length) return;
    const isWide = window.matchMedia('(min-width: 48rem)');
    const show = (dropdown, isOpen) => {
        dropdown.toggleAttribute('data-open', isOpen);
        dropdown.querySelector('[data-nav-toggle]').setAttribute('aria-expanded', isOpen);
    };
    const closeAll = (except) => dropdowns.forEach((dropdown) => dropdown !== except && show(dropdown, false));

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-nav-toggle]');
        const dropdown = event.target.closest('[data-nav-dropdown]');
        closeAll(dropdown);
        if (!toggle) return;
        if (isWide.matches) return show(dropdown, !dropdown.hasAttribute('data-open'));
        const item = document.querySelector(`#categories-drawer [data-nav-item="${toggle.dataset.navToggle}"]`);
        if (item) item.open = true;
        openDrawer('categories-drawer');
    });
    document.addEventListener('focusin', (event) => closeAll(event.target.closest('[data-nav-dropdown]')));
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const open = dropdowns.find((dropdown) => dropdown.hasAttribute('data-open'));
        if (open?.contains(document.activeElement)) open.querySelector('[data-nav-toggle]').focus();
        closeAll();
    });
}
