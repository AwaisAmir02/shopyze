/**
 * The form where the store writes an order (client/orders/lines.blade.php):
 * products are looked up and added as lines, the server works out the totals.
 *   <form data-order-form data-quote="url"> [data-lookup="url"] [data-lines='[…]'] [data-total="tax"] …
 */
import { initCounter } from './counter';

const money = (value) => (Math.round(value * 100) / 100).toFixed(2);

/** A search box with suggestions: <div data-lookup="url"><input type="search"><div data-found hidden></div></div> */
export function initLookup(box, choose, offline = () => null) {
    const input = box.querySelector('input');
    const panel = box.querySelector('[data-found]');
    let timer, request;
    const close = () => (panel.hidden = true);

    const search = async () => {
        request?.abort();
        const { signal } = (request = new AbortController());
        try {
            const response = await fetch(`${box.dataset.lookup}${box.dataset.lookup.includes('?') ? '&' : '?'}${new URLSearchParams({ q: input.value.trim() })}`, { signal, headers: { Accept: 'application/json' } });
            if (!response.ok) return close();
            show(await response.json());
        } catch (error) {
            const found = signal.aborted ? null : offline(input.value.trim());
            if (found) show(found);
            else if (!signal.aborted) close();
        }
    };
    const show = (found) => {
        panel.replaceChildren(...found.map((entry) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'block w-full text-left px-4 py-2 hover:bg-surface focus:bg-surface focus:outline-none';
            const about = document.createElement('span');
            about.className = 'block text-xs text-muted';
            about.textContent = entry.about;
            button.append(entry.label, about);
            button.addEventListener('click', () => {
                choose(entry);
                input.value = '';
                close();
                input.focus();
            });
            return button;
        }));
        if (!found.length) panel.innerHTML = '<p class="px-4 py-3 text-muted">Nothing found.</p>';
        panel.hidden = false;
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        if (!input.value.trim()) return close();
        timer = setTimeout(search, 250);
    });
    box.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target === input) event.preventDefault();
        if (event.key === 'Escape') close();
        if (panel.hidden || !['ArrowDown', 'ArrowUp'].includes(event.key)) return;
        const stops = [input, ...panel.querySelectorAll('button')];
        const next = stops.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1);
        stops[(next + stops.length) % stops.length].focus();
        event.preventDefault();
    });
    document.addEventListener('click', (event) => box.contains(event.target) || close());
}

function initOrderForm(form) {
    const list = form.querySelector('[data-lines]');
    const template = form.querySelector('[data-line-template]');
    let next = 0, timer, request, counter = null;

    const rows = () => [...list.querySelectorAll('[data-line]')];
    const field = (row, name) => row.querySelector(`[data-field="${name}"]`);

    const showTotals = (totals) => form.querySelectorAll('[data-total]').forEach((el) => (el.textContent = totals?.[el.dataset.total] ?? '—'));
    const quote = async () => {
        request?.abort();
        const { signal } = (request = new AbortController());
        const data = new FormData(form);
        data.delete('_method'); // the form itself may be a PUT
        try {
            const response = rows().length ? await fetch(form.dataset.quote, { method: 'POST', signal, body: data, headers: { Accept: 'application/json' } }) : null;
            showTotals(response?.ok ? await response.json() : null);
        } catch (error) {
            if (!signal.aborted) showTotals(counter && rows().length ? counter.totals(rows().map((row) => field(row, 'qty').value * field(row, 'price').value)) : null);
        }
    };
    const refresh = () => {
        rows().forEach((row) => (row.querySelector('[data-line-total]').textContent = money(field(row, 'qty').value * field(row, 'price').value)));
        form.querySelector('[data-no-lines]').hidden = rows().length > 0;
        clearTimeout(timer);
        timer = setTimeout(quote, 300);
    };

    const add = (line) => {
        const same = rows().find((row) => field(row, 'product_id').value == line.product_id && field(row, 'variant_id').value == (line.variant_id ?? ''));
        if (same) {
            field(same, 'qty').value = Number(field(same, 'qty').value) + 1;
            return refresh();
        }
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[data-field]').forEach((input) => {
            input.name = `lines[${next}][${input.dataset.field}]`;
            input.value = input.dataset.field === 'price' ? money(line.price) : (line[input.dataset.field] ?? '');
        });
        next++;
        row.querySelectorAll('[data-of]').forEach((el) => el.setAttribute('aria-label', `${el.dataset.of} ${line.label}`));
        row.querySelector('[data-label]').textContent = line.label;
        row.querySelector('img').src = line.image;
        list.append(row);
        refresh();
    };

    JSON.parse(list.dataset.lines).forEach(add);
    list.addEventListener('click', (event) => {
        event.target.closest('[data-remove]')?.closest('[data-line]').remove();
        refresh();
    });
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    const clear = () => {
        list.replaceChildren();
        refresh();
    };
    if (form.dataset.offline) counter = initCounter(form, { add, clear, count: () => rows().length });
    initLookup(form.querySelector('[data-find-product]'), add, (text) => counter?.find(text));
    const customers = form.querySelector('[data-find-customer]');
    if (customers) {
        initLookup(customers, ({ fill }) => {
            Object.entries(fill).forEach(([name, value]) => form.elements[name] && (form.elements[name].value = value ?? ''));
            refresh();
        });
    }
    refresh();
}

export function initOrderForms(root = document) {
    root.querySelectorAll('[data-order-form]').forEach(initOrderForm);
}
