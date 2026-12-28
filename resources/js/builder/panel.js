// The selected block's settings form (client.builder.panel). Reports changes
// as they are typed, handles its repeaters and shows the server's errors.

const DELAY = 500;

export class Panel {
    /** @param on { change(uid, FormData), action(uid, name) } */
    constructor(root, empty, on) {
        this.root = root;
        this.empty = empty;
        this.on = on;
        this.uid = null;
        this.rows = 0;

        root.addEventListener('input', (e) => !e.target.closest('trix-toolbar') && this.changed());
        root.addEventListener('change', (e) => !e.target.closest('trix-toolbar') && this.changed());
        root.addEventListener('trix-change', () => this.changed());
        // Trix rewrites its HTML a little when it loads; that isn't an edit.
        root.addEventListener('trix-initialize', () => { this.saved = this.serialize(); });
        root.addEventListener('submit', (e) => e.preventDefault());
        root.addEventListener('click', (e) => this.click(e));
    }

    get form() {
        return this.root.querySelector('[data-panel-form]');
    }

    show(uid, html) {
        clearTimeout(this.timer);
        this.timer = null;
        this.uid = uid;
        this.root.innerHTML = html;
        this.empty.classList.add('hidden');
        this.saved = this.serialize();
    }

    clear() {
        clearTimeout(this.timer);
        this.timer = null;
        this.uid = null;
        this.root.replaceChildren();
        this.empty.classList.remove('hidden');
    }

    serialize() {
        return this.form ? new URLSearchParams(new FormData(this.form)).toString() : '';
    }

    changed() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.flush(), DELAY);
    }

    /** Report a waiting change now. */
    flush() {
        clearTimeout(this.timer);
        this.timer = null;
        if (!this.uid || !this.form) return;
        const now = this.serialize();
        if (now === this.saved) return;
        this.saved = now;
        const data = new FormData(this.form);
        // "config" only matters when nothing else fills it; PHP would let it clash with config[...].
        if ([...data.keys()].some((key) => key.startsWith('config['))) data.delete('config');
        this.on.change(this.uid, data);
    }

    /** Whether there is a change that hasn't been reported yet. */
    get waiting() {
        return this.timer != null;
    }

    /** Show errors ({"config.slides.0.image_url": [...]}) next to their fields; returns those without a field. */
    showErrors(errors) {
        this.root.querySelectorAll('[data-field-error]').forEach((el) => el.remove());
        const rest = [];
        Object.entries(errors).forEach(([key, messages]) => {
            const [first, ...parts] = key.split('.');
            const name = first + parts.map((part) => `[${part}]`).join('');
            const field = [...this.root.querySelectorAll('[data-field]')].find((el) => el.dataset.field === name);
            if (!field) return rest.push(...messages);
            const note = document.createElement('p');
            note.dataset.fieldError = '';
            note.className = 'text-[11px] font-semibold text-rose-600';
            note.textContent = messages[0];
            field.append(note);
        });
        return rest;
    }

    click(e) {
        const button = e.target.closest('button');
        if (!button) return;
        if (button.dataset.blockAction) return this.on.action(this.uid, button.dataset.blockAction);

        const row = button.closest('[data-repeater-row]');
        if ('repeaterAdd' in button.dataset) {
            const repeater = button.closest('[data-repeater]');
            const html = repeater.querySelector('[data-repeater-template]').innerHTML.replaceAll('__i__', `n${this.rows++}`);
            repeater.querySelector('[data-repeater-rows]').insertAdjacentHTML('beforeend', html);
        } else if ('repeaterRemove' in button.dataset) {
            row.remove();
        } else if (button.dataset.repeaterMove === 'up') {
            row.previousElementSibling?.before(row);
        } else if (button.dataset.repeaterMove === 'down') {
            row.nextElementSibling?.after(row);
        } else {
            return;
        }
        this.changed();
    }
}
