/**
 * Products with a number each, looked up and added as rows (client/partials/goods-list.blade.php):
 *   <div data-goods-list="items"> [data-lookup="url"] [data-goods='[…]'] [data-goods-none] <template>a row</template> </div>
 * Its fields are called items[0][product_id] and so on.
 */
import { initLookup } from './order-form';

export function initGoodsLists(root = document) {
    root.querySelectorAll('[data-goods-list]').forEach((box) => {
        const list = box.querySelector('[data-goods]');
        const template = box.querySelector('template');
        const total = box.querySelector('[data-goods-total]');
        let next = 0;

        const rows = () => [...list.children];
        const field = (row, name) => row.querySelector(`[data-field="${name}"]`);
        const refresh = () => {
            box.querySelector('[data-goods-none]').hidden = rows().length > 0;
            if (total) total.textContent = rows().reduce((sum, row) => sum + field(row, 'qty').value * field(row, 'cost').value, 0).toFixed(2);
        };
        const add = (line) => {
            const same = rows().find((row) => field(row, 'product_id').value == line.product_id && field(row, 'variant_id').value == (line.variant_id ?? ''));
            if (same) {
                field(same, 'qty').value = Number(field(same, 'qty').value) + 1;
                return refresh();
            }
            const row = template.content.firstElementChild.cloneNode(true);
            row.querySelectorAll('[data-field]').forEach((input) => {
                input.name = `${box.dataset.goodsList}[${next}][${input.dataset.field}]`;
                input.value = line[input.dataset.field] ?? '';
            });
            next++;
            row.querySelectorAll('[data-of]').forEach((el) => el.setAttribute('aria-label', `${el.dataset.of} ${line.label}`));
            row.querySelector('[data-label]').textContent = line.label;
            list.append(row);
            refresh();
        };

        JSON.parse(list.dataset.goods).forEach(add);
        box.addEventListener('input', refresh);
        list.addEventListener('click', (event) => {
            event.target.closest('[data-remove]')?.closest('[data-row]').remove();
            refresh();
        });
        initLookup(box.querySelector('[data-lookup]'), add);
        refresh();
    });
}
