/**
 * Small JSON HTTP helper for the quote islands (slice 6). The endpoints are the admin's own
 * existing AJAX routes; nothing here knows a URL - the island config carries every route.
 */
export async function requestJson(url, { method = 'GET', csrf = null, body = null, params = null } = {}) {
    let target = url;

    if (params) {
        const query = new URLSearchParams();

        Object.entries(params).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') {
                query.append(key, value);
            }
        });

        const suffix = query.toString();

        if (suffix) {
            target += (target.includes('?') ? '&' : '?') + suffix;
        }
    }

    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    if (csrf) {
        headers['X-CSRF-TOKEN'] = csrf;
    }

    const init = { method, headers, credentials: 'same-origin' };

    if (body !== null) {
        headers['Content-Type'] = 'application/json';
        init.body = JSON.stringify(body);
    }

    const response = await fetch(target, init);
    const payload = await response.json().catch(() => ({}));

    if (! response.ok) {
        const message = (payload && (payload.message || payload.error)) || ('HTTP ' + response.status);

        throw new Error(message);
    }

    return payload;
}

export function flash(type, message) {
    if (window.emitter && message) {
        window.emitter.emit('add-flash', { type, message });
    }
}

export function confirmAction(action) {
    if (window.emitter) {
        window.emitter.emit('open-confirm-modal', { agree: action });

        return;
    }

    action();
}
