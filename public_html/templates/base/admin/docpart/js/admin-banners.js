/**
 * Баннеры админки Docpart: async snapshot + dismiss по contentHash (localStorage).
 */
(function () {
    'use strict';

    var config = window.docpartAdminBanners;
    if (!config || !config.endpoint || !config.route) {
        return;
    }

    var mount = document.getElementById('admin-banners-root');
    var pageHead = document.getElementById('page-head-box');
    var storageKey = 'admin_banner_dismissed';

    if (!mount) {
        return;
    }

    function readDismissedHashes() {
        try {
            var raw = window.localStorage.getItem(storageKey);
            if (!raw) {
                return [];
            }

            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed.filter(function (value) {
                return typeof value === 'string' && value !== '';
            }) : [];
        } catch (error) {
            return [];
        }
    }

    function writeDismissedHash(hash) {
        var dismissed = readDismissedHashes();
        if (dismissed.indexOf(hash) !== -1) {
            return;
        }

        dismissed.push(hash);
        window.localStorage.setItem(storageKey, JSON.stringify(dismissed));
    }

    function renderBanner(item) {
        var article = document.createElement('article');
        article.className = 'admin-banner card mb-3';
        article.dataset.bannerCode = item.code;
        article.dataset.contentHash = item.contentHash;

        var body = document.createElement('div');
        body.className = 'card-body position-relative';

        var dismissButton = document.createElement('button');
        dismissButton.type = 'button';
        dismissButton.className = 'admin-banner__dismiss btn btn-link btn-sm position-absolute top-0 end-0';
        dismissButton.title = config.dismissLabel || '';
        dismissButton.setAttribute('aria-label', config.dismissLabel || '');
        dismissButton.innerHTML = '<i class="fa-thin fa-xmark" aria-hidden="true"></i>';

        dismissButton.addEventListener('click', function () {
            writeDismissedHash(item.contentHash);
            article.remove();
            if (mount.children.length === 0) {
                mount.remove();
            }
        });

        var content = document.createElement('div');
        content.className = 'admin-banner__content';
        content.innerHTML = item.html;

        body.appendChild(dismissButton);
        body.appendChild(content);
        article.appendChild(body);

        return article;
    }

    function render(items) {
        var dismissed = readDismissedHashes();
        var visibleItems = items.filter(function (item) {
            return dismissed.indexOf(item.contentHash) === -1;
        });

        mount.innerHTML = '';

        if (visibleItems.length === 0) {
            mount.remove();
            return;
        }

        visibleItems.forEach(function (item) {
            mount.appendChild(renderBanner(item));
        });

        if (pageHead && mount.nextElementSibling !== pageHead) {
            pageHead.parentNode.insertBefore(mount, pageHead);
        }
    }

    var snapshotUrl = config.endpoint + (config.endpoint.indexOf('?') === -1 ? '?' : '&')
        + 'route=' + encodeURIComponent(config.route);

    fetch(snapshotUrl, {
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
        },
    })
        .then(function (response) {
            var contentType = response.headers.get('content-type') || '';

            if (!response.ok) {
                throw new Error('Banner snapshot HTTP ' + response.status);
            }

            if (contentType.indexOf('application/json') === -1) {
                throw new Error('Banner snapshot returned non-JSON response');
            }

            return response.json();
        })
        .then(function (payload) {
            var items = [];
            if (payload && payload.ok === true && payload.data && Array.isArray(payload.data.items)) {
                items = payload.data.items;
            } else if (payload && Array.isArray(payload.items)) {
                items = payload.items;
            }
            render(items);
        })
        .catch(function (error) {
            console.error('[admin-banners]', error);
            mount.remove();
        });
}());
