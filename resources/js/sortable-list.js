/**
 * Reorderable lists for the store admin (homepage sections, page sections,
 * menus). Markup:
 *
 *   <div data-sortable data-reorder-url="..." [data-reorder-extra='{"page_id":3}']>
 *     <div data-id="12" draggable="true"> ... <button data-move="up"> <button data-move="down"> ... </div>
 *   </div>
 *
 * Lists may nest (a row can contain its own [data-sortable] list, e.g. a menu
 * dropdown); each list only moves its direct rows.
 *
 * Rows can be dragged (native HTML5 DnD) or moved with the up/down buttons.
 * Each change is saved in the background (fetch, JSON) and the list updates
 * in place; if the save fails the previous order is restored and an error
 * is shown, so the page never navigates away.
 */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function rows(list) {
    return [...list.children].filter((el) => el.dataset.id);
}

function refreshButtons(list) {
    const all = rows(list);
    all.forEach((row, i) => {
        // Only this row's own buttons, not those of rows nested inside it.
        const own = (sel) => [...row.querySelectorAll(sel)].filter((b) => b.closest('[data-id]') === row);
        own('[data-move="up"]').forEach((b) => (b.disabled = i === 0));
        own('[data-move="down"]').forEach((b) => (b.disabled = i === all.length - 1));
    });
}

function flash(list, message, ok) {
    let note = list.parentElement.querySelector(':scope > [data-sortable-status]');
    if (!note) {
        note = document.createElement('p');
        note.dataset.sortableStatus = '';
        note.setAttribute('role', 'status');
        note.className = 'px-4 py-2 text-xs font-semibold';
        list.after(note);
    }
    note.textContent = message;
    note.classList.toggle('text-emerald-700', ok);
    note.classList.toggle('text-rose-700', !ok);
    clearTimeout(note._t);
    if (ok) note._t = setTimeout(() => (note.textContent = ''), 4000);
}

async function save(list, previous) {
    const body = new FormData();
    rows(list).forEach((row) => body.append('order[]', row.dataset.id));
    const extra = list.dataset.reorderExtra ? JSON.parse(list.dataset.reorderExtra) : {};
    Object.entries(extra).forEach(([k, v]) => body.append(k, v));

    try {
        const res = await fetch(list.dataset.reorderUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body,
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error(String(res.status));
        flash(list, 'Order saved.', true);
    } catch (e) {
        previous.forEach((row) => list.appendChild(row));
        refreshButtons(list);
        flash(list, 'Could not save the new order. Please reload the page and try again.', false);
    }
}

function change(list, mutate) {
    const previous = rows(list);
    mutate();
    refreshButtons(list);
    if (rows(list).some((row, i) => row !== previous[i])) save(list, previous);
}

export function initSortable(list) {
    if (list._sortable) return;
    list._sortable = true;
    let dragged = null;

    list.addEventListener('click', (e) => {
        const button = e.target.closest('[data-move]');
        const row = button?.closest('[data-id]');
        if (!row || row.parentElement !== list) return;
        e.preventDefault();
        change(list, () => {
            if (button.dataset.move === 'up' && row.previousElementSibling?.dataset.id) row.previousElementSibling.before(row);
            if (button.dataset.move === 'down' && row.nextElementSibling?.dataset.id) row.nextElementSibling.after(row);
        });
    });

    list.addEventListener('dragstart', (e) => {
        const row = e.target.closest?.('[data-id]');
        if (!row || row.parentElement !== list) return;
        dragged = { row, previous: rows(list) };
        e.dataTransfer.effectAllowed = 'move';
        row.classList.add('opacity-40');
    });
    list.addEventListener('dragover', (e) => {
        if (!dragged) return;
        e.preventDefault();
        const target = e.target.closest('[data-id]');
        if (!target || target === dragged.row || target.parentElement !== list) return;
        const after = rows(list).indexOf(dragged.row) < rows(list).indexOf(target);
        after ? target.after(dragged.row) : target.before(dragged.row);
    });
    list.addEventListener('dragend', () => {
        if (!dragged) return;
        dragged.row.classList.remove('opacity-40');
        const { previous } = dragged;
        dragged = null;
        refreshButtons(list);
        if (rows(list).some((row, i) => row !== previous[i])) save(list, previous);
    });

    refreshButtons(list);
}

export function initAllSortables(root = document) {
    root.querySelectorAll('[data-sortable]').forEach(initSortable);
}
