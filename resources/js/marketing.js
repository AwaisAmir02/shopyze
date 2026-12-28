// The platform's own website. The phone menu is a <details>, so it opens
// without this file; this only closes it the ways people expect.
const menu = document.querySelector('.site-menu');

if (menu) {
    document.addEventListener('click', (e) => {
        if (!menu.contains(e.target) || e.target.closest('a')) menu.open = false;
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
}

// Signup: suggest the store address from the store name.
const storeName = document.getElementById('store_name');
const slug = document.getElementById('slug');

storeName?.addEventListener('input', () => {
    slug.value = storeName.value
        .toLowerCase()
        .trim()
        .replace(/[^\w\s-]/g, '')
        .replace(/[\s_]+/g, '-')
        .replace(/^-+|-+$/g, '');
});
