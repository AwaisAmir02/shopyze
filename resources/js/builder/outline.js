// The list of the page's sections next to the canvas: click one to open it,
// drag it to move it. The pinned hero stays first. Follows the draft's state.

export class Outline {
    /** @param on { select(uid), move(uid, beforeUid) } */
    constructor(list, on) {
        this.list = list;
        this.on = on;
        this.dragged = null;

        list.addEventListener('click', (e) => {
            const row = e.target.closest('[data-outline]');
            if (row) on.select(row.dataset.outline);
        });
        list.addEventListener('dragstart', (e) => {
            this.dragged = e.target.closest('[data-outline][draggable="true"]');
            if (!this.dragged) return;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', this.dragged.dataset.outline);
            this.dragged.classList.add('opacity-40');
        });
        list.addEventListener('dragover', (e) => {
            const row = e.target.closest?.('[data-outline][draggable="true"]');
            if (!this.dragged) return;
            e.preventDefault();
            if (!row || row === this.dragged) return;
            const box = row.getBoundingClientRect();
            e.clientY < box.top + box.height / 2 ? row.before(this.dragged) : row.after(this.dragged);
        });
        list.addEventListener('drop', (e) => this.dragged && e.preventDefault());
        list.addEventListener('dragend', () => {
            const row = this.dragged;
            this.dragged = null;
            if (!row) return;
            row.classList.remove('opacity-40');
            on.move(row.dataset.outline, row.nextElementSibling?.dataset.outline ?? null);
        });
    }

    render(blocks, selected) {
        if (this.dragged) return;
        const focused = document.activeElement?.dataset?.outline;
        this.list.replaceChildren(...blocks.map((block) => {
            const row = document.createElement('button');
            row.type = 'button';
            row.dataset.outline = block.uid;
            row.draggable = !block.pinned;
            row.className = 'w-full flex items-center gap-2 px-2.5 py-2 rounded-lg border border-transparent text-left text-xs hover:bg-surface aria-pressed:bg-accent-soft aria-pressed:border-accent-line';
            row.setAttribute('aria-pressed', String(block.uid === selected));
            const text = document.createElement('span');
            text.className = `flex-1 min-w-0 ${block.is_enabled ? '' : 'opacity-50'}`;
            const name = document.createElement('span');
            name.className = 'block font-semibold text-ink truncate';
            name.textContent = block.title || block.label;
            text.append(name);
            const note = [block.title ? block.label : null, block.is_enabled ? null : 'Hidden'].filter(Boolean).join(' · ');
            if (note) {
                const small = document.createElement('span');
                small.className = 'block text-[11px] text-muted truncate';
                small.textContent = note;
                text.append(small);
            }
            row.append(text);

            return row;
        }));
        if (focused) this.list.querySelector(`[data-outline="${CSS.escape(focused)}"]`)?.focus();
    }
}
