// The canvas: the draft rendered as a storefront page in a same-origin
// iframe, so its document is handled directly from here. Blocks are selected
// by clicking and moved with native drag and drop, like the lists in
// ../sortable-list.js; palette blocks are dragged in from the editor's page.

const BLOCK = '[data-builder-block]';
const EDGE = 60; // px from the top/bottom edge where dragging scrolls

/** "undo" or "redo" for their keys; null for others, and while typing in a field, which has its own undo. */
export function stepKey(e) {
    if (!(e.ctrlKey || e.metaKey) || e.altKey || e.target.closest?.('input, textarea, select, [contenteditable], trix-editor')) return null;
    const key = e.key.toLowerCase();
    if (key === 'z') return e.shiftKey ? 'redo' : 'undo';

    return key === 'y' ? 'redo' : null;
}

export class Canvas {
    /**
     * @param frame the iframe
     * @param on    { select(uid), move(uids), add(type, preset, beforeUid), step(name), load() }
     */
    constructor(frame, on) {
        this.frame = frame;
        this.on = on;
        this.selected = null;
        this.drag = null; // { uid } or { type, preset, pinned }
        this.scrollTo = 0;
        frame.addEventListener('load', () => this.attach());
        // The iframe may have finished before this script ran.
        if (this.doc?.readyState === 'complete' && this.end) queueMicrotask(() => this.attach());
    }

    get doc() {
        return this.frame.contentDocument;
    }

    /** The marker after the last block. */
    get end() {
        return this.doc?.querySelector('[data-builder-end]');
    }

    /** The blocks that can be reordered (not the pinned hero). */
    get blocks() {
        return this.end ? [...this.end.parentElement.children].filter((el) => el.matches(BLOCK)) : [];
    }

    get uids() {
        return this.blocks.map((el) => el.dataset.builderBlock);
    }

    find(uid) {
        return this.doc?.querySelector(`[data-builder-block="${CSS.escape(uid)}"]`);
    }

    reload() {
        this.scrollTo = this.frame.contentWindow?.scrollY ?? 0;
        this.frame.contentWindow.location.reload();
    }

    attach() {
        const doc = this.doc;
        if (!doc || doc._builder || !this.end) return;
        doc._builder = true;

        // Capture phase: nothing on the page itself may react.
        doc.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const block = e.target.closest(BLOCK);
            if (block) this.on.select(block.dataset.builderBlock);
        }, true);
        doc.addEventListener('submit', (e) => e.preventDefault(), true);
        doc.addEventListener('keydown', (e) => {
            const name = stepKey(e);
            if (!name) return;
            e.preventDefault();
            this.on.step(name);
        });

        doc.addEventListener('dragstart', (e) => {
            const block = e.target.closest?.(BLOCK);
            if (!block || !block.draggable) return e.preventDefault();
            this.start(e, { uid: block.dataset.builderBlock });
            block.toggleAttribute('data-dragging', true);
        });
        doc.addEventListener('dragover', (e) => this.over(e));
        doc.addEventListener('drop', (e) => this.drop(e));
        doc.addEventListener('dragend', () => this.stop());
        doc.documentElement.addEventListener('dragleave', (e) => {
            if (!e.relatedTarget) this.line?.remove();
        });

        this.frame.contentWindow.scrollTo(0, this.scrollTo);
        this.mark(this.selected);
        this.on.load();
    }

    /** Begin dragging; also called for palette buttons. */
    start(event, drag) {
        this.drag = drag;
        event.dataTransfer.effectAllowed = 'copyMove';
        event.dataTransfer.setData('text/plain', drag.uid ?? drag.type); // Firefox needs data to drag
    }

    over(e) {
        if (!this.drag) return;
        e.preventDefault();

        const win = this.frame.contentWindow;
        if (e.clientY < EDGE) win.scrollBy(0, -20);
        if (e.clientY > win.innerHeight - EDGE) win.scrollBy(0, 20);

        if (!this.drag.pinned) this.showLine(this.targetAt(e.clientY));
    }

    drop(e) {
        if (!this.drag) return;
        e.preventDefault();
        const { uid, type, preset } = this.drag;
        const before = this.targetAt(e.clientY);
        this.stop();

        if (type) {
            this.on.add(type, preset, before?.dataset.builderBlock ?? null);
        } else {
            this.move(uid, before);
        }
    }

    stop() {
        this.drag = null;
        this.line?.remove();
        this.doc?.querySelectorAll('[data-dragging]').forEach((el) => el.removeAttribute('data-dragging'));
    }

    /** The block a drop at this height goes before; null = after the last one. */
    targetAt(y) {
        return this.blocks.find((el) => {
            const box = el.getBoundingClientRect();
            return y < box.top + box.height / 2;
        }) ?? null;
    }

    showLine(before) {
        if (this.line?.ownerDocument !== this.doc) {
            this.line = this.doc.createElement('div');
            this.line.dataset.builderDropLine = '';
        }
        const box = (before ?? this.end).getBoundingClientRect();
        const win = this.frame.contentWindow;
        Object.assign(this.line.style, {
            left: `${box.left + win.scrollX}px`, width: `${box.width}px`, top: `${box.top + win.scrollY - 10}px`,
        });
        this.doc.body.append(this.line);
    }

    /** Move a block in front of another (null = last) and report the new order. */
    move(uid, before) {
        const block = this.find(uid);
        const order = this.uids.join();
        (before ?? this.end).before(block);
        if (this.uids.join() !== order) this.on.move(this.uids);
    }

    /** Move a block one place up (-1) or down (1). */
    nudge(uid, by) {
        const list = this.blocks;
        const index = list.findIndex((el) => el.dataset.builderBlock === uid);
        const to = index + by;
        if (index < 0 || to < 0 || to >= list.length) return;
        this.move(uid, by < 0 ? list[to] : list[to + 1] ?? null);
        this.find(uid).scrollIntoView({ block: 'nearest' });
    }

    insert(html, before) {
        (before ? this.find(before) : this.end).before(this.element(html));
    }

    replace(uid, html) {
        this.find(uid)?.replaceWith(this.element(html));
        this.mark(this.selected);
    }

    remove(uid) {
        this.find(uid)?.remove();
    }

    mark(uid) {
        this.selected = uid;
        this.doc?.querySelectorAll('[data-selected]').forEach((el) => el.removeAttribute('data-selected'));
        if (uid) this.find(uid)?.toggleAttribute('data-selected', true);
    }

    reveal(uid) {
        this.find(uid)?.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }

    element(html) {
        const template = this.doc.createElement('template');
        template.innerHTML = html.trim();
        return template.content.firstElementChild;
    }
}
