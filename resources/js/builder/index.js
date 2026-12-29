// The page builder screen (client.builder.show): connects the palette, the
// canvas and the settings panel to the draft on the server. Every edit is
// saved to the draft; shoppers see it after Publish.
import { DraftApi } from './api';
import { Canvas, stepKey } from './canvas';
import { Outline } from './outline';
import { Panel } from './panel';

const root = document.getElementById('builder');
const $ = (selector) => root.querySelector(selector);
const $$ = (selector) => [...root.querySelectorAll(selector)];

let state = JSON.parse(root.dataset.state);
let unsaved = null; // message of the last edit the server refused, until it is fixed
let stopped = false; // the draft changed elsewhere: nothing more can be saved

const api = new DraftApi(root.dataset.baseUrl, state, (next) => {
    state = next;
    render();
});
const canvas = new Canvas($('[data-canvas]'), { select, move, add, step, load: () => { showFooter(); selectLinked(); } });
const panel = new Panel($('[data-panel]'), $('[data-panel-empty]'), { change, action });
const outline = new Outline($('[data-outline-list]'), {
    select: (uid) => { canvas.reveal(uid); select(uid); },
    move: (uid, before) => canvas.move(uid, before && canvas.find(before)),
});

const block = (uid) => state.blocks.find((b) => b.uid === uid);

function render() {
    $('[data-action="publish"]').disabled = stopped || !state.has_changes;
    $('[data-action="discard"]').disabled = stopped || !state.has_changes;
    $('[data-action="undo-publish"]').disabled = stopped || !state.can_undo;
    $('[data-live-changed]').classList.toggle('hidden', !(state.live_changed && state.has_changes));

    const hasPinned = state.blocks.some((b) => b.pinned);
    $$('[data-add-block]').forEach((button) => {
        button.disabled = stopped || ('pinned' in button.dataset && hasPinned)
            || ('single' in button.dataset && state.blocks.some((b) => b.type === button.dataset.addBlock));
        button.draggable = !button.disabled;
    });

    const movable = state.blocks.filter((b) => !b.pinned).map((b) => b.uid);
    const index = movable.indexOf(panel.uid);
    const set = (name, disabled) => {
        const button = $(`[data-block-action="${name}"]`);
        if (button) button.disabled = disabled;
    };
    outline.render(state.blocks, panel.uid);
    $$('[data-step]').forEach((button) => { button.disabled = stopped || !state.steps[button.dataset.step]; });
    set('up', index <= 0);
    set('down', index === movable.length - 1);

    if (!stopped && !unsaved) status(state.has_changes ? 'Draft saved. Not published yet.' : 'Everything is published.');
}

function status(message) {
    $('[data-status]').textContent = message;
}

function alertUser(message) {
    $('[data-alert]').textContent = message ?? '';
    $('[data-alert]').classList.toggle('hidden', !message);
}

/** Send a change; shows what went wrong and answers null if it failed. */
async function send(method, path, body, onError) {
    if (stopped) return null;
    status('Saving…');
    try {
        const result = await api.send(method, path, body);
        alertUser(null);
        return result;
    } catch (error) {
        if (error.reason === 'revision') {
            stopped = true;
            render();
            status('Not saved.');
            alertUser(error.message);
            const reload = document.createElement('button');
            reload.type = 'button';
            reload.className = 'ml-2 underline font-bold';
            reload.textContent = 'Reload';
            reload.addEventListener('click', () => { unsaved = null; location.reload(); });
            $('[data-alert]').append(reload);
        } else if (!onError?.(error)) {
            status('Not saved.');
            alertUser(error.status ? error.message : 'Could not reach the server. Check your connection and try again.');
        }
        return null;
    }
}

function show(view) {
    root.dataset.view = view;
    $$('[data-pane]').forEach((pane) => {
        const active = pane.dataset.pane === view;
        pane.classList.toggle('hidden', !active);
        // From lg up all three are always there.
        pane.classList.toggle('lg:block', !active && pane.dataset.pane !== 'canvas');
        pane.classList.toggle('lg:flex', pane.dataset.pane === 'canvas');
    });
    $$('[data-show-view]').forEach((tab) => tab.setAttribute('aria-pressed', String(tab.dataset.showView === view)));
}

/** Leaving a form whose last edit was refused would lose that edit: ask. */
function mayLeavePanel() {
    if (!unsaved) return true;
    if (!confirm(`Your last change wasn’t saved: ${unsaved}\n\nLeave without it?`)) return false;
    unsaved = null;
    alertUser(null);
    return true;
}

async function settle() {
    panel.flush();
    await api.queue;
}

async function select(uid) {
    if (uid === panel.uid) return show('panel');
    await settle();
    if (!mayLeavePanel()) return;
    await openPanel(uid);
    show('panel');
}

/** The footer is at the end of the page: start there. */
function showFooter() {
    if (root.dataset.context !== 'footer') return;
    root.dataset.context = '';
    canvas.end.scrollIntoView({ block: 'end' });
}

/** Open the block the page was linked to (?block=...), once. */
function selectLinked() {
    const uid = root.dataset.select;
    delete root.dataset.select;
    if (!uid || !block(uid)) return;
    canvas.reveal(uid);
    select(uid);
}

async function openPanel(uid) {
    canvas.mark(uid);
    try {
        const html = await api.panel(uid);
        if (canvas.selected !== uid) return; // another block was clicked meanwhile
        panel.show(uid, html);
        render();
    } catch (error) {
        alertUser('Could not load this block’s settings. Please try again.');
    }
}

function closePanel() {
    canvas.mark(null);
    panel.clear();
    unsaved = null;
    outline.render(state.blocks, null);
}

async function change(uid, data) {
    const result = await send('PATCH', `blocks/${uid}`, data, (error) => {
        if (error.status !== 422) return false;
        const messages = Object.values(error.errors).flat();
        unsaved = messages[0] ?? error.message;
        status('Not saved.');
        const rest = panel.uid === uid ? panel.showErrors(error.errors) : messages;
        alertUser(rest[0]);
        return true;
    });
    if (!result) return;
    unsaved = null;
    if (panel.uid === uid) panel.showErrors({});
    canvas.replace(uid, result.html);
    render();
}

async function move() {
    await settle();
    const pinned = state.blocks.filter((b) => b.pinned).map((b) => b.uid);
    if (!await send('POST', 'reorder', { order: [...pinned, ...canvas.uids] })) canvas.reload();
}

async function add(type, preset, before) {
    await settle();
    if (!mayLeavePanel()) return;
    const result = await send('POST', 'blocks', { type, preset, before });
    if (!result) return;
    if (block(result.uid).pinned) {
        canvas.scrollTo = 0;
        canvas.frame.contentWindow.scrollTo(0, 0);
        canvas.reload();
    } else {
        canvas.insert(result.html, before);
        canvas.reveal(result.uid);
    }
    await openPanel(result.uid);
    show('panel');
}

async function action(uid, name) {
    if (name === 'up' || name === 'down') return canvas.nudge(uid, name === 'up' ? -1 : 1);

    const { pinned, is_enabled: enabled, label } = block(uid);
    if (name === 'toggle') {
        await settle();
        const result = await send('PATCH', `blocks/${uid}`, { is_enabled: enabled ? 0 : 1 });
        if (!result) return;
        $('[data-block-action="toggle"]').textContent = enabled ? 'Show' : 'Hide';
        pinned ? canvas.reload() : canvas.replace(uid, result.html);
    }
    if (name === 'duplicate') {
        await settle();
        if (!mayLeavePanel()) return;
        const uids = canvas.uids;
        const result = await send('POST', `blocks/${uid}/duplicate`);
        if (!result) return;
        canvas.insert(result.html, uids[uids.indexOf(uid) + 1] ?? null);
        canvas.reveal(result.uid);
        await openPanel(result.uid);
    }
    if (name === 'delete') {
        if (!confirm(`Delete this ${label} block?`)) return;
        await settle();
        if (!await send('DELETE', `blocks/${uid}`)) return;
        closePanel();
        pinned ? canvas.reload() : canvas.remove(uid);
        show('canvas');
        render();
    }
}

/** Undo or redo the last change of the draft. */
async function step(name) {
    await settle();
    if (unsaved) {
        // The refused edit is what Undo takes back.
        if (name === 'undo' && panel.uid) await openPanel(panel.uid);
        unsaved = null;
        alertUser(null);
        return render();
    }
    if (!state.steps[name] || !await send('POST', name)) return;
    const uid = panel.uid;
    canvas.reload();
    if (uid && block(uid)) await openPanel(uid);
    else if (uid) closePanel();
    status(name === 'undo' ? 'Undone.' : 'Done again.');
}

$$('[data-step]').forEach((button) => button.addEventListener('click', () => step(button.dataset.step)));
document.addEventListener('keydown', (e) => {
    const name = stepKey(e);
    if (!name) return;
    e.preventDefault();
    step(name);
});

/** Publish, undo or discard. A 409 means live edits would be replaced: ask, then repeat with force. */
async function run(name, force = false) {
    const conflict = (error) => {
        if (error.reason === 'live_changed') {
            status('Not published.');
            if (confirm(`${error.message}\n\nContinue?`)) setTimeout(() => run(name, true));
            return true;
        }
        const messages = Object.values(error.errors).flat();
        if (!messages.length) return false;
        status('Not published.');
        alertUser(messages.join('\n'));
        const uid = Object.keys(error.errors)[0].replace(/^blocks\./, '');
        if (block(uid)) {
            canvas.reveal(uid);
            openPanel(uid);
        }
        return true;
    };
    const result = await send('POST', name, force ? { force: 1 } : {}, conflict);
    if (!result) return;

    if (name !== 'publish') {
        closePanel();
        canvas.reload();
        render();
    }
    status({
        publish: 'Published. Your store is up to date.',
        discard: 'Changes discarded.',
        'undo-publish': state.has_changes ? 'Last publish undone. Your newer draft changes are kept.' : 'Last publish undone.',
    }[name]);
}

const questions = {
    discard: 'Discard all changes since the last publish? Undo brings them back.',
    'undo-publish': 'Put the live page back to how it was before the last publish?',
};

$$('[data-action]').forEach((button) => button.addEventListener('click', async () => {
    const name = button.dataset.action;
    await settle();
    if (name === 'publish' && unsaved) return alertUser(`Fix this first: ${unsaved}`);
    if (questions[name] && !confirm(questions[name])) return;
    await run(name);
}));

$$('[data-add-block]').forEach((button) => {
    const { addBlock: type, preset } = button.dataset;
    const pinned = 'pinned' in button.dataset;
    // A click adds after the selected block, or at the end.
    button.addEventListener('click', () => {
        const uids = canvas.uids;
        const index = uids.indexOf(panel.uid);
        add(type, preset, index < 0 ? null : uids[index + 1] ?? null);
    });
    button.addEventListener('dragstart', (e) => canvas.start(e, { type, preset, pinned }));
    button.addEventListener('dragend', () => canvas.stop());
});

$$('[data-show-view]').forEach((tab) => tab.addEventListener('click', () => show(tab.dataset.showView)));

$$('[data-device]').forEach((button) => button.addEventListener('click', () => {
    canvas.frame.style.maxWidth = button.dataset.device === 'mobile' ? '390px' : '';
    $$('[data-device]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
}));

window.addEventListener('beforeunload', (e) => {
    if (panel.waiting || api.pending || unsaved) e.preventDefault();
});

show('canvas');
render();
