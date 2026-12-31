/**
 * Docpart CSRF helper для mutating AJAX (fetch/XHR).
 * Токен — meta[name=csrf-token] (submit), заголовок — X-CSRF-Token.
 */
(function () {
    'use strict';

    var CSRF_HEADER = 'X-CSRF-Token';

    function getToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');

        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function withCsrfHeaders(headers) {
        var result = headers ? Object.assign({}, headers) : {};
        var token = getToken();

        if (token) {
            result[CSRF_HEADER] = token;
        }

        return result;
    }

    function isMutatingMethod(method) {
        var normalized = String(method || 'GET').toUpperCase();

        return normalized !== 'GET' && normalized !== 'HEAD' && normalized !== 'OPTIONS';
    }

    function fetchWithCsrf(url, options) {
        var opts = options ? Object.assign({}, options) : {};

        if (isMutatingMethod(opts.method)) {
            opts.headers = withCsrfHeaders(opts.headers);
        }

        if (!opts.credentials) {
            opts.credentials = 'same-origin';
        }

        return fetch(url, opts);
    }

    window.docpartCsrf = {
        headerName: CSRF_HEADER,
        getToken: getToken,
        withCsrfHeaders: withCsrfHeaders,
        fetch: fetchWithCsrf,
    };
}());
