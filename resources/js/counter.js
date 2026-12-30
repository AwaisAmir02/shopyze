/**
 * Selling at the counter (client/orders/in-person.blade.php): a field for a
 * barcode scanner, and sales without a connection. What can't be sent stays
 * in this browser and goes out when the server can be reached again. Every
 * sale has a key, so the server writes it down once however often it is sent.
 */
const PRODUCTS = 'counter-products', SALES = 'counter-sales';
const RETRY = 30000, PATIENCE = 15000;
const JSON_ONLY = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

const read = (key) => {
    try {
        return JSON.parse(localStorage.getItem(key)) ?? [];
    } catch {
        return [];
    }
};
/** False when the browser has no room, or keeps nothing. */
const write = (key, value) => {
    try {
        localStorage.setItem(key, JSON.stringify(value));
        return true;
    } catch {
        return false;
    }
};
const cents = (value) => Math.round((value + Number.EPSILON) * 100) / 100;

/** crypto.randomUUID() is missing on pages without https. */
const newKey = () => {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    return [...bytes].map((byte, i) => ([4, 6, 8, 10].includes(i) ? '-' : '') + byte.toString(16).padStart(2, '0')).join('');
};

/** The page of a session that ended is no JSON: that counts as refused too. */
async function ask(url, options = {}) {
    const response = await fetch(url, { ...options, headers: JSON_ONLY, signal: AbortSignal.timeout(PATIENCE) });
    const body = response.headers.get('Content-Type')?.includes('json') ? await response.json() : null;
    return { ok: response.ok && body !== null, status: response.status, body };
}

/** @param lines {add(line), clear(), count()} of the order form */
export function initCounter(form, lines) {
    const scan = form.querySelector('[data-scan]');
    const say = form.querySelector('[data-scan-text]');
    const box = form.querySelector('[data-sales]');
    const text = form.querySelector('[data-sales-text]');
    const list = form.querySelector('[data-sales-list]');
    const send = form.querySelector('[data-sales-send]');
    const button = form.querySelector('button[type=submit]');
    const money = (value) => form.dataset.money + value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let busy = false, why = '', sent = [];

    // Scanning
    const same = (a, b) => a !== '' && a.toLowerCase() === b.toLowerCase();
    const withSku = (offers, sku) => {
        const variants = offers.filter((offer) => same(offer.skus[0], sku));
        return variants.length ? variants : offers.filter((offer) => same(offer.skus[1], sku));
    };
    const lookUp = async (sku) => {
        const known = withSku(read(PRODUCTS), sku);
        if (known.length) return known;
        try {
            const { ok, body } = await ask(`${form.querySelector('[data-find-product]').dataset.lookup}?${new URLSearchParams({ sku })}`);
            return ok ? withSku(body, sku) : [];
        } catch {
            return [];
        }
    };
    scan.addEventListener('keydown', async (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault(); // it must not record the sale
        const sku = scan.value.trim();
        if (!sku) return;
        scan.value = '';
        const found = await lookUp(sku);
        if (found.length === 1) {
            lines.add(found[0]);
            say.textContent = `Added: ${found[0].label}`;
        } else if (found.length) {
            const search = form.querySelector('[data-find-product] input');
            search.value = sku;
            search.dispatchEvent(new Event('input', { bubbles: true }));
            say.textContent = `${sku} comes in ${found.length} variants. Choose one below, or give each variant its own SKU.`;
        } else {
            say.textContent = `No product or variant has the SKU ${sku}.`;
        }
    });

    // Sales that wait
    const show = () => {
        const sales = read(SALES);
        box.hidden = !sales.length && !sent.length && navigator.onLine;
        text.textContent = !navigator.onLine
            ? `You are offline. Keep this page open and go on selling: sales are kept in this browser and sent later.${sales.length ? ` Waiting: ${sales.length}.` : ''}`
            : sales.length ? `${sales.length} ${sales.length === 1 ? 'sale is' : 'sales are'} not sent yet. ${why}` : 'All sales are sent.';
        send.hidden = !sales.length;
        const row = (words, error, action) => {
            const item = document.createElement('li');
            item.className = 'py-2 flex flex-wrap items-center justify-between gap-2';
            const label = document.createElement('span');
            label.textContent = words;
            if (error) {
                const problem = document.createElement('strong');
                problem.className = 'block text-rose-700';
                problem.textContent = error;
                label.append(problem);
            }
            item.append(label, action);
            return item;
        };
        list.replaceChildren(...sales.map((sale) => {
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'underline font-semibold';
            remove.textContent = 'Discard';
            remove.addEventListener('click', () => {
                if (!confirm('Discard this sale? It is not recorded anywhere else.')) return;
                drop(sale.key);
                show();
            });
            return row(`${new Date(sale.at).toLocaleString()} · ${sale.items} · ${sale.total}`, sale.error, remove);
        }), ...sent.map((sale) => {
            const link = document.createElement('a');
            link.href = sale.receipt;
            link.target = '_blank';
            link.className = 'underline font-semibold';
            link.textContent = 'Print receipt';
            return row(`Sent: order #${sale.number}`, '', link);
        }));
    };
    const drop = (key) => write(SALES, read(SALES).filter((sale) => sale.key !== key));

    const sync = async (all = false) => {
        if (busy) return;
        busy = true;
        try {
            // Also a token that is still good: the page can have been open for days.
            const { ok, body } = await ask(form.dataset.offline);
            if (!ok) {
                why = 'Open this page in a new tab and sign in, then press Send now.';
                return;
            }
            why = '';
            write(PRODUCTS, body.products);
            form.elements._token.value = body.token;
            // What was refused waits until somebody has done something about it.
            for (const sale of read(SALES).filter((sale) => all || !sale.error)) {
                const data = new FormData();
                sale.fields.forEach(([name, value]) => data.append(name, value));
                data.set('_token', body.token);
                const answer = await ask(form.action, { method: 'POST', body: data });
                if (answer.ok) {
                    drop(sale.key);
                    sent = [answer.body, ...sent].slice(0, 5);
                } else if (answer.status === 422) {
                    const error = Object.values(answer.body?.errors ?? {}).flat().join(' ') || 'It was refused.';
                    write(SALES, read(SALES).map((other) => (other.key === sale.key ? { ...other, error } : other)));
                } else {
                    why = 'The server did not take them. We will try again.';
                    return;
                }
            }
        } catch {
            // Still no connection.
        } finally {
            busy = false;
            show();
        }
    };

    const keep = (data) => {
        const total = form.querySelector('[data-total=total]').textContent;
        const sale = { key: data.get('key'), at: new Date().toISOString(), total, items: `${lines.count()} ${lines.count() === 1 ? 'product' : 'products'}`, fields: [...data].filter(([name]) => name !== '_token') };
        sale.fields.push(['sold_at', sale.at]);
        if (!write(SALES, [...read(SALES).filter((other) => other.key !== sale.key), sale])) {
            say.textContent = 'This browser has no room to keep the sale. Write it down, or wait for the connection.';
            return;
        }
        form.elements.key.value = newKey();
        ['name', 'email', 'phone', 'note'].forEach((name) => (form.elements[name].value = ''));
        form.elements.discount.value = 0;
        lines.clear();
        say.textContent = 'The sale is kept in this browser.';
        scan.focus();
        show();
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled) return;
        if (!lines.count()) return (say.textContent = 'Add at least one product.');
        if (form.elements.email.value && !form.elements.name.value) return form.elements.name.focus();
        const data = new FormData(form);
        button.disabled = true;
        try {
            const { ok, body } = await ask(form.action, { method: 'POST', body: data });
            if (ok) location.assign(body.url);
            else HTMLFormElement.prototype.submit.call(form); // the page that comes back says why
        } catch {
            keep(data);
            button.disabled = false;
        }
    });
    window.addEventListener('pageshow', () => (button.disabled = false));
    window.addEventListener('online', () => sync());
    window.addEventListener('offline', show);
    send.addEventListener('click', () => sync(true));
    setInterval(() => read(SALES).some((sale) => !sale.error) && sync(), RETRY);
    show();
    sync();

    return {
        /** What a search finds without a connection. */
        find: (words) => read(PRODUCTS).filter((offer) => [offer.label, ...offer.skus].some((value) => value.toLowerCase().includes(words.toLowerCase()))).slice(0, 10),
        /** The same sum as the server's (App\Services\Checkout\CartTotals). */
        totals: (amounts) => {
            const subtotal = cents(amounts.reduce((sum, amount) => sum + amount, 0));
            const discount = Math.min(subtotal, cents(Number(form.elements.discount.value) || 0));
            const tax = cents(((subtotal - discount) * (Number(form.elements.country_code.selectedOptions[0]?.dataset.rate) || 0)) / 100);
            return { subtotal: money(subtotal), discount: money(discount), tax: money(tax), total: money(cents(subtotal - discount + tax)) };
        },
    };
}
