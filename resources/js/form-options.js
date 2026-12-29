/**
 * Parts of a form that belong to one answer only:
 *   <div data-show-when="discount_type=fixed,percentage"> ... </div>
 * A hidden part's fields are switched off, so they neither block the form nor get sent.
 */
export function initShowWhen(root = document) {
    root.querySelectorAll('form').forEach((form) => {
        const parts = [...form.querySelectorAll('[data-show-when]')];
        if (!parts.length) return;

        const refresh = () => {
            const values = new FormData(form);
            const shown = (part) => {
                const [name, answers] = part.dataset.showWhen.split('=');
                return answers.split(',').includes(values.get(name));
            };
            parts.forEach((part) => {
                part.hidden = !shown(part);
                part.querySelectorAll('input, select, textarea').forEach((field) => (field.disabled = part.hidden));
            });
        };
        form.addEventListener('change', refresh);
        refresh();
        window.addEventListener('pageshow', refresh);
    });
}

/** Long lists of checkboxes with a box to find one: <div data-check-list> <input data-check-find> <label>...</label> </div> */
export function initCheckLists(root = document) {
    root.querySelectorAll('[data-check-list]').forEach((list) => {
        const find = list.querySelector('[data-check-find]');
        const rows = [...list.querySelectorAll('label')];
        const count = list.querySelector('[data-check-count]');
        const refresh = () => {
            const text = find.value.trim().toLowerCase();
            rows.forEach((row) => (row.hidden = !row.textContent.toLowerCase().includes(text)));
            if (count) count.textContent = rows.filter((row) => row.querySelector('input').checked).length;
        };
        find.addEventListener('input', refresh);
        find.addEventListener('keydown', (e) => e.key === 'Enter' && e.preventDefault());
        list.addEventListener('change', refresh);
        refresh();
        window.addEventListener('pageshow', refresh);
    });
}
