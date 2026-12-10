/**
 * api.js - one small wrapper around fetch() used by every page script.
 *
 * It adds the CSRF token header, sends/receives JSON, and turns any
 * failure (no network, 4xx, 5xx) into an ApiError with a readable message,
 * so page scripts only need one try/catch.
 */
'use strict';

const Api = (() => {
    const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content ?? '';

    const BASE_URL = meta('app-base');
    const CSRF_TOKEN = meta('csrf-token');

    // Some shared hosts block PATCH and DELETE. If that happens, set this to
    // true: requests are then sent as POST with an X-HTTP-Method-Override
    // header, which api/*.php understands.
    const USE_METHOD_OVERRIDE = false;

    class ApiError extends Error {
        constructor(message, status, fields = {}) {
            super(message);
            this.status = status;   // HTTP status code (0 = network failure)
            this.fields = fields;   // per-field validation messages from the server
        }
    }

    async function request(method, path, data) {
        let sentMethod = method;
        const headers = { 'Accept': 'application/json', 'X-CSRF-Token': CSRF_TOKEN };

        if (USE_METHOD_OVERRIDE && (method === 'PATCH' || method === 'DELETE')) {
            sentMethod = 'POST';
            headers['X-HTTP-Method-Override'] = method;
        }

        const options = { method: sentMethod, headers, credentials: 'same-origin' };
        if (data !== undefined) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(data);
        }

        let response;
        try {
            response = await fetch(BASE_URL + path, options);
        } catch {
            throw new ApiError('Could not reach the server. Check your connection and try again.', 0);
        }

        let payload = null;
        try {
            payload = await response.json();
        } catch {
            // Not JSON (e.g. a host error page). Handled below.
        }

        if (!response.ok) {
            const message = payload?.error ?? `The request failed (error ${response.status}).`;
            throw new ApiError(message, response.status, payload?.fields ?? {});
        }
        return payload;
    }

    return {
        ApiError,
        get:    (path)       => request('GET', path),
        post:   (path, data) => request('POST', path, data),
        patch:  (path, data) => request('PATCH', path, data),
        delete: (path)       => request('DELETE', path),
    };
})();
