/*
 * The menu of the store admin and the super admin on small screens: a button
 * opens and closes it. From the md breakpoint up the menu is always there
 * (layouts/client, layouts/admin). The search box above it leaves only the
 * items whose name has every word that is typed.
 */
export function initClientMenu() {
    const toggle = document.querySelector('[data-menu-toggle]');
    if (!toggle) return;
    const sidebar = toggle.closest('aside');
    initFilter(sidebar);
    initStoreSwitcher(sidebar.querySelector('[data-store-switcher]'));

    const show = (open) => {
        sidebar.toggleAttribute('data-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        if (open) sidebar.querySelector('nav').showCurrent();
    };

    toggle.addEventListener('click', () => show(!sidebar.hasAttribute('data-open')));
    sidebar.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.hasAttribute('data-open')) {
            show(false);
            toggle.focus();
        }
    });
}

/** The list of the owner's stores is a <details>; it also closes on a click next to it and with Escape. */
function initStoreSwitcher(switcher) {
    if (!switcher) return;
    document.addEventListener('click', (e) => { if (!switcher.contains(e.target)) switcher.open = false; });
    switcher.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape' || !switcher.open) return;
        e.stopPropagation(); // the menu around it stays as it is
        switcher.open = false;
        switcher.querySelector('summary').focus();
    });
}

function initFilter(sidebar) {
    const input = sidebar.querySelector('[data-menu-filter]');
    const nav = sidebar.querySelector('nav');
    const empty = nav.querySelector('[data-menu-empty]');

    const filter = () => {
        const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
        let found = 0;
        for (const group of nav.querySelectorAll(':scope > div')) {
            const links = [...group.querySelectorAll('a')];
            links.forEach((link) => { link.hidden = !words.every((word) => link.textContent.toLowerCase().includes(word)); });
            const left = links.filter((link) => !link.hidden).length;
            group.hidden = left === 0;
            found += left;
        }
        empty.textContent = found ? '' : 'Nothing in the menu has that name.';
        if (!words.length) nav.showCurrent();
    };

    input.addEventListener('input', filter);
    input.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape' || input.value === '') return;
        // Clears the box first; the next Escape closes the menu on small screens.
        e.preventDefault();
        e.stopPropagation();
        input.value = '';
        filter();
    });
}
