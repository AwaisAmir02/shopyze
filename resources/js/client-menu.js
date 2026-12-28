/*
 * The menu of the store admin and the super admin on small screens: a button
 * opens and closes it. From the md breakpoint up the menu is always there
 * (layouts/client, layouts/admin).
 */
export function initClientMenu() {
    const toggle = document.querySelector('[data-menu-toggle]');
    if (!toggle) return;
    const sidebar = toggle.closest('aside');

    const show = (open) => {
        sidebar.toggleAttribute('data-open', open);
        toggle.setAttribute('aria-expanded', String(open));
    };

    toggle.addEventListener('click', () => show(!sidebar.hasAttribute('data-open')));
    sidebar.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.hasAttribute('data-open')) {
            show(false);
            toggle.focus();
        }
    });
}
