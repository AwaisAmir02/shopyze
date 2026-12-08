// Media library picker: one <dialog id="media-picker"> per client page
// (client.partials.media-picker). It browses and searches the store's
// library, uploads on the spot, and hands the chosen asset back.
//
// Two ways to open it:
//   - markup: a [data-media-pick] button inside a [data-media-field] wrapper
//     fills that wrapper's [data-media-input] (delegated, so rows added later
//     by JS work too);
//   - code: window.ShopyzeMedia.open(asset => { ... }) (the Trix editor uses
//     this to insert library images).

let dialog;
let onSelect = null;
let nextUrl = null;
let searchTimer = null;

const $ = (sel) => dialog.querySelector(sel);
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function status(message, kind = 'info') {
    const el = $('[data-picker-status]');
    el.textContent = message;
    el.className = 'px-5 pt-3 text-xs ' + (kind === 'error' ? 'text-rose-700' : kind === 'ok' ? 'text-emerald-700' : 'text-slate-500');
    el.classList.toggle('hidden', !message);
}

function tile(asset) {
    const button = document.createElement('button');
    button.type = 'button';
    button.dataset.assetUrl = asset.url;
    button.title = `${asset.name}${asset.width ? ` (${asset.width}×${asset.height})` : ''}`;
    button.className = 'group text-left rounded-lg border border-slate-200 hover:border-indigo-500 hover:ring-2 hover:ring-indigo-200 overflow-hidden bg-white';
    const img = document.createElement('img');
    img.src = asset.url;
    img.alt = asset.name;
    img.loading = 'lazy';
    img.className = 'w-full aspect-square object-contain bg-slate-50';
    const caption = document.createElement('span');
    caption.textContent = asset.name;
    caption.className = 'block truncate px-1.5 py-1 text-[10px] text-slate-500';
    button.append(img, caption);
    button.addEventListener('click', () => choose(asset));
    return button;
}

async function load(url, replace) {
    const grid = $('[data-picker-grid]');
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const json = await response.json();
        if (replace) grid.replaceChildren();
        json.data.forEach((asset) => grid.append(tile(asset)));
        nextUrl = json.next_page_url;
        $('[data-picker-more]').classList.toggle('hidden', !nextUrl);
        $('[data-picker-empty]').classList.toggle('hidden', grid.children.length > 0);
    } catch (e) {
        status('Could not load the media library. ' + e.message, 'error');
    }
}

function reload() {
    const url = new URL(dialog.dataset.indexUrl, location.origin);
    const q = $('[data-picker-search]').value.trim();
    if (q) url.searchParams.set('q', q);
    return load(url, true);
}

async function upload(files) {
    if (!files.length) return;
    const body = new FormData();
    [...files].forEach((file) => body.append('files[]', file));
    status(`Uploading ${files.length} image${files.length > 1 ? 's' : ''}…`);
    try {
        const response = await fetch(dialog.dataset.uploadUrl, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        });
        const json = await response.json().catch(() => ({}));
        const errors = json.errors ? (Array.isArray(json.errors) ? json.errors : Object.values(json.errors).flat()) : [];
        const uploaded = json.data ?? [];
        $('[data-picker-search]').value = '';
        await reload();
        if (errors.length) {
            status((uploaded.length ? `Uploaded ${uploaded.length}. ` : '') + errors.join(' '), 'error');
        } else if (!response.ok) {
            status(json.message || `Upload failed (HTTP ${response.status}).`, 'error');
        } else {
            status(`Uploaded ${uploaded.length} image${uploaded.length > 1 ? 's' : ''}. Click one to use it.`, 'ok');
        }
    } catch (e) {
        status('Upload failed. ' + e.message, 'error');
    }
}

function choose(asset) {
    const callback = onSelect;
    close();
    callback?.(asset);
}

function close() {
    onSelect = null;
    if (dialog.open) dialog.close();
}

export function openMediaPicker(callback) {
    if (!dialog) return;
    onSelect = callback;
    status('');
    $('[data-picker-search]').value = '';
    dialog.showModal();
    reload();
}

function fillField(field, url) {
    const input = field.querySelector('[data-media-input]');
    input.value = url;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

function syncPreview(field) {
    const input = field.querySelector('[data-media-input]');
    const preview = field.querySelector('[data-media-preview]');
    if (!preview) return;
    const url = input.value.trim();
    preview.classList.toggle('hidden', !url);
    if (url) preview.src = url;
    else preview.removeAttribute('src');
}

export function initMediaPicker() {
    dialog = document.getElementById('media-picker');
    if (!dialog) return;

    $('[data-picker-close]').addEventListener('click', close);
    dialog.addEventListener('click', (e) => { if (e.target === dialog) close(); }); // backdrop
    dialog.addEventListener('close', () => { onSelect = null; });
    $('[data-picker-more]').addEventListener('click', () => nextUrl && load(nextUrl, false));
    $('[data-picker-search]').addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(reload, 250);
    });
    $('[data-picker-upload]').addEventListener('change', (e) => {
        upload(e.target.files);
        e.target.value = '';
    });

    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-media-pick]');
        if (!button) return;
        const field = button.closest('[data-media-field]');
        if (!field) return;
        e.preventDefault();
        openMediaPicker((asset) => fillField(field, asset.url));
    });
    document.addEventListener('input', (e) => {
        const field = e.target.matches?.('[data-media-input]') && e.target.closest('[data-media-field]');
        if (field) syncPreview(field);
    });

    window.ShopyzeMedia = { open: openMediaPicker };
}
