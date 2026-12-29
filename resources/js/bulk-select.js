/**
 * Ticking rows of a list to act on them together. See
 * components/portal/bulk-bar.blade.php for the markup. A button with
 * data-confirm="Delete {count} products?" asks first.
 */
export function initBulkSelect(root = document) {
    root.querySelectorAll('[data-bulk-bar]').forEach((bar) => {
        const items = [...root.querySelectorAll(`[data-bulk-item][form="${bar.id}"]`)];
        const all = root.querySelector('[data-bulk-all]');
        const ticked = () => items.filter((item) => item.checked).length;

        const refresh = () => {
            const count = ticked();
            bar.hidden = count === 0;
            bar.querySelector('[data-bulk-count]').textContent = count;
            if (all) {
                all.checked = count > 0 && count === items.length;
                all.indeterminate = count > 0 && count < items.length;
            }
        };

        items.forEach((item) => item.addEventListener('change', refresh));
        all?.addEventListener('change', () => {
            items.forEach((item) => (item.checked = all.checked));
            refresh();
        });
        bar.addEventListener('submit', (e) => {
            const question = e.submitter?.dataset.confirm;
            if (question && !window.confirm(question.replace('{count}', ticked()))) e.preventDefault();
        });

        // The browser may restore ticks when coming back to the page.
        refresh();
        window.addEventListener('pageshow', refresh);
    });
}
