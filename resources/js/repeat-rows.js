/**
 * Forms, or parts of one, with rows to add and remove (fields named rows[0][name] or similar):
 *   <form data-rows> <button data-rows-add> <div data-rows-list> rows [data-row] with [data-rows-remove] </div>
 *     <p data-rows-empty> <template>a new row, with __i__ for its number</template> </form>
 */
export function initRepeatRows(root = document) {
    root.querySelectorAll('[data-rows]').forEach((form) => {
        const list = form.querySelector('[data-rows-list]');
        const template = form.querySelector('template');
        let next = Math.max(-1, ...[...list.querySelectorAll('[data-row] [name]')].map((el) => parseInt(el.name.match(/\[(\d+)\]/)?.[1] ?? -1, 10))) + 1;
        const refresh = () => form.querySelector('[data-rows-empty]')?.classList.toggle('hidden', list.querySelector('[data-row]') !== null);

        form.querySelector('[data-rows-add]').addEventListener('click', () => {
            list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', next++));
            list.lastElementChild.querySelector('input, select')?.focus();
            refresh();
        });
        list.addEventListener('click', (e) => {
            e.target.closest('[data-rows-remove]')?.closest('[data-row]').remove();
            refresh();
        });
    });
}
