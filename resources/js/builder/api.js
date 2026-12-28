// The draft's server API (Client\BuilderController). Changes run one at a
// time, each on the revision the previous one produced.

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export class ApiError extends Error {
    constructor(status, body) {
        super(body.message || `The server answered with an error (${status}).`);
        this.status = status;
        this.reason = body.reason; // "revision" or "live_changed" on a 409
        this.errors = body.errors ?? {};
    }
}

export class DraftApi {
    /** @param onState called with the draft's new state after every change */
    constructor(baseUrl, state, onState) {
        this.baseUrl = baseUrl;
        this.revision = state.revision;
        this.onState = onState;
        this.queue = Promise.resolve();
        this.pending = 0;
    }

    /** Queue a change. body: FormData or a plain object of strings, or arrays of strings. */
    send(method, path, body = {}) {
        this.pending++;
        const run = async () => {
            const data = body instanceof FormData ? body : toFormData(body);
            data.set('_method', method);
            data.set('revision', this.revision);
            const state = await this.request(path, { method: 'POST', body: data });
            this.revision = state.revision;
            this.onState(state);
            return state;
        };
        const result = this.queue.then(run).finally(() => this.pending--);
        this.queue = result.catch(() => {});
        return result;
    }

    async panel(uid) {
        const response = await fetch(`${this.baseUrl}/blocks/${uid}`, { credentials: 'same-origin' });
        if (!response.ok) throw new ApiError(response.status, {});
        return response.text();
    }

    async request(path, options) {
        const response = await fetch(`${this.baseUrl}/${path}`, {
            ...options,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
        });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new ApiError(response.status, body);
        return body;
    }
}

function toFormData(values) {
    const data = new FormData();
    Object.entries(values).forEach(([key, value]) => {
        if (Array.isArray(value)) value.forEach((item) => data.append(`${key}[]`, item));
        else if (value !== null && value !== undefined) data.append(key, value);
    });
    return data;
}
