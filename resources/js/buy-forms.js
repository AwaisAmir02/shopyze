/* The Buy buttons of themes and plugins. A double click must not start two payments. */
export function initBuyForms() {
    const forms = document.querySelectorAll('[data-theme-buy], [data-plugin-buy]');
    if (!forms.length) return;

    const setBuying = (buying) => forms.forEach((form) => { form.querySelector('button').disabled = buying; });
    forms.forEach((form) => form.addEventListener('submit', () => setBuying(true)));
    // Coming back with the Back button allows it again.
    window.addEventListener('pageshow', () => setBuying(false));
}
