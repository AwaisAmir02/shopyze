/* The Themes screen: a full-screen preview of the store's own pages in a theme (client.themes.index). */
const dialog = document.getElementById('theme-preview');
const frame = dialog.querySelector('[data-preview-frame]');
const use = dialog.querySelector('[data-preview-use]');
let theme;

const press = (name, value) => dialog.querySelectorAll(`[data-preview-${name}]`).forEach((button) => {
    button.setAttribute('aria-pressed', String(button.getAttribute(`data-preview-${name}`) === value));
});

function showPage(page) {
    press('page', page);
    // The card links to .../<theme>/preview/home; replace() keeps the preview out of the browser history.
    frame.contentWindow.location.replace(theme.href.replace(/home$/, page));
}

document.querySelectorAll('[data-theme-preview]').forEach((link) => link.addEventListener('click', (e) => {
    if (e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    theme = link;
    dialog.querySelector('[data-preview-name]').textContent = link.dataset.name;
    use.hidden = 'noUse' in link.dataset;
    dialog.showModal();
    showPage('home');
}));

// The preview is a picture of the store: its links would leave the theme, and its forms are real.
frame.addEventListener('load', () => {
    for (const type of ['click', 'submit']) {
        frame.contentDocument.addEventListener(type, (e) => {
            if (type === 'submit' || e.target.closest('a')) {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);
    }
});

dialog.addEventListener('click', (e) => {
    const button = e.target.closest('button');
    if (!button) return;
    if (button.dataset.previewPage) showPage(button.dataset.previewPage);
    if (button.dataset.previewDevice) {
        press('device', button.dataset.previewDevice);
        frame.style.width = button.dataset.previewDevice === 'mobile' ? '390px' : '';
    }
    if ('previewClose' in button.dataset) dialog.close();
    if (button === use) {
        use.disabled = true;
        document.querySelector(`[data-theme-form="${theme.dataset.themePreview}"]`).requestSubmit();
    }
});
// A double click on Buy must not start two payments. Coming back with the Back button allows it again.
const buyForms = document.querySelectorAll('[data-theme-buy]');
const setBuying = (buying) => buyForms.forEach((form) => { form.querySelector('button').disabled = buying; });
buyForms.forEach((form) => form.addEventListener('submit', () => setBuying(true)));
window.addEventListener('pageshow', () => setBuying(false));

dialog.addEventListener('close', () => frame.contentWindow.location.replace('about:blank'));
