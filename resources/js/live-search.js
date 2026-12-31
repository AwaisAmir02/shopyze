/**
 * A search box that shows results while typing: the one of the store admin's top bar
 * and those of the storefront. data-live-search is the address that gives the results
 * for ?q=. Without this script, Enter opens the results as a page.
 */
export function initLiveSearch() {
    document.querySelectorAll('[data-live-search]').forEach(start);
}

function start(form) {
    const input = form.querySelector('input');
    const panel = form.querySelector('[data-search-results]');
    let timer, request;

    const close = () => {
        clearTimeout(timer);
        request?.abort();
        panel.hidden = true;
    };

    const search = async () => {
        request?.abort();
        request = new AbortController();
        const { signal } = request;
        try {
            const url = `${form.dataset.liveSearch}?${new URLSearchParams({ q: input.value.trim(), list: 1 })}`;
            const response = await fetch(url, { signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok || response.redirected) return close();
            panel.innerHTML = await response.text();
            panel.hidden = false;
        } catch (error) {
            if (!signal.aborted) close();
        }
    };

    form.addEventListener('submit', close);
    input.addEventListener('input', () => {
        if (input.value.trim().length < 2) return close();
        clearTimeout(timer);
        timer = setTimeout(search, 250);
    });
    form.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            close();
            input.focus();
        }
        if (panel.hidden || !['ArrowDown', 'ArrowUp'].includes(event.key)) return;
        const stops = [input, ...panel.querySelectorAll('a')];
        const next = stops.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1);
        stops[(next + stops.length) % stops.length].focus();
        event.preventDefault();
    });
    form.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !form.contains(event.relatedTarget)) close();
    });
    document.addEventListener('click', (event) => {
        if (!form.contains(event.target)) close();
    });
}
