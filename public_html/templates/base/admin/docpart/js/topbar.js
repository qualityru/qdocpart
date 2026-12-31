/**
 * Топbar Docpart: единый AJAX snapshot + render.
 * applySnapshot() — точка обновления для polling и будущего WebSocket push.
 */
(function () {
    'use strict';

    var config = window.docpartTopbar;
    if (!config || !config.endpoint) {
        return;
    }

    var pollIntervalMs = config.pollIntervalMs || 90000;
    var LOGOUT_FORM_ID = 'docpart-logout-form';
    var container = document.getElementById('topbar-docpart-panel');
    var lastItems = [];

    if (!container) {
        return;
    }

    var BREAKPOINT_CLASS = {
        always: 'd-flex',
        sm: 'd-none d-sm-flex',
        md: 'd-none d-md-flex',
        lg: 'd-none d-lg-flex',
        xl: 'd-none d-xl-flex',
        xxl: 'd-none d-xxl-flex',
    };

    var BREAKPOINT_MIN_PX = {
        always: 0,
        sm: 576,
        md: 768,
        lg: 992,
        xl: 1200,
        xxl: 1400,
    };

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatCount(count) {
        if (count > 99) {
            return '99+';
        }

        return String(count);
    }

    function formatText(text) {
        return escapeHtml(text).replace(/\n/g, '<br>');
    }

    function warningIcon(sign) {
        if (sign === 'info') {
            return '<i class="fa-thin fa-circle-info topbar-item__warning-sign" aria-hidden="true"></i>';
        }

        if (sign === 'attention') {
            return '<i class="fa-thin fa-triangle-exclamation topbar-item__warning-sign" aria-hidden="true"></i>';
        }

        return '';
    }

    function visibilityClass(item) {
        if (item.debugShow) {
            return 'd-flex topbar-item--debug';
        }

        var key = item.visibleFrom || 'xl';

        return BREAKPOINT_CLASS[key] || BREAKPOINT_CLASS.xl;
    }

    function isItemVisibleAtWidth(item, width) {
        if (item.debugShow) {
            return true;
        }

        var key = item.visibleFrom || 'xl';
        var minWidth = BREAKPOINT_MIN_PX[key];

        if (typeof minWidth !== 'number') {
            minWidth = BREAKPOINT_MIN_PX.xl;
        }

        return width >= minWidth;
    }

    function updatePanelVisibility(items) {
        var width = window.innerWidth;
        var anyVisible = items.some(function (item) {
            return isItemVisibleAtWidth(item, width);
        });

        container.classList.toggle('d-none', !anyVisible);
        container.classList.toggle('d-flex', anyVisible);
    }

    function renderLogoutItem(item) {
        var iconStyle = item.iconStyle || 'fa-thin';
        var iconClass = item.iconClass || '';
        var iconColorStyle = item.iconColor ? ' style="color:' + escapeHtml(item.iconColor) + ';"' : '';
        var backgroundStyle = item.background ? 'background-color:' + item.background + ';' : '';
        var textColorStyle = item.background === '#f00' ? 'color:#fff;' : (item.background ? 'color:#000;' : '');
        var linkStyle = backgroundStyle + textColorStyle;
        var title = item.title ? ' title="' + escapeHtml(item.title) + '"' : '';
        var textHtml = item.hasText && item.text
            ? '<span class="topbar-item__text">' + formatText(item.text) + '</span>'
            : '';
        var wideClass = item.hasText ? ' topbar-item--wide' : '';

        return (
            '<div class="topbar-item ' + visibilityClass(item) + ' topbar-docpart-item topbar-docpart-item--logout' + wideClass +
                '" data-topbar-code="logout" data-visible-from="' + escapeHtml(item.visibleFrom || 'xl') + '">' +
                '<button type="submit" form="' + LOGOUT_FORM_ID + '" class="topbar-link topbar-docpart-panel__link border-0 bg-transparent p-0"' + title +
                    (linkStyle ? ' style="' + escapeHtml(linkStyle) + '"' : '') + '>' +
                    '<i class="' + escapeHtml(iconStyle + ' ' + iconClass) + '"' + iconColorStyle + '></i>' +
                    textHtml +
                '</button>' +
            '</div>'
        );
    }

    function renderItem(item) {
        if (item.code === 'logout') {
            if (!document.getElementById(LOGOUT_FORM_ID)) {
                return '';
            }

            return renderLogoutItem(item);
        }

        var iconStyle = item.iconStyle || 'fa-thin';
        var iconClass = item.iconClass || '';
        var iconColorStyle = item.iconColor ? ' style="color:' + escapeHtml(item.iconColor) + ';"' : '';
        var backgroundStyle = item.background ? 'background-color:' + item.background + ';' : '';
        var textColorStyle = item.background === '#f00' ? 'color:#fff;' : (item.background ? 'color:#000;' : '');
        var linkStyle = backgroundStyle + textColorStyle;
        var tag = item.clickable && item.url ? 'a' : 'span';
        var href = item.clickable && item.url ? ' href="' + escapeHtml(item.url) + '"' : '';
        var target = item.linkTarget ? ' target="' + escapeHtml(item.linkTarget) + '"' : '';
        var rel = item.linkTarget === '_blank' ? ' rel="noopener noreferrer"' : '';
        var title = item.title ? ' title="' + escapeHtml(item.title) + '"' : '';
        var counterHtml = '';

        if (typeof item.counter === 'number' && item.counter > 0) {
            counterHtml = '<span class="topbar-item__badge">' + formatCount(item.counter) + '</span>';
        }

        var textHtml = item.hasText && item.text
            ? '<span class="topbar-item__text">' + formatText(item.text) + '</span>'
            : '';

        var wideClass = item.hasText ? ' topbar-item--wide' : '';

        return (
            '<div class="topbar-item ' + visibilityClass(item) + ' topbar-docpart-item' + wideClass +
                '" data-topbar-code="' + escapeHtml(item.code) + '" data-visible-from="' + escapeHtml(item.visibleFrom || 'xl') + '"' +
                (item.debugShow ? ' data-debug-show="1"' : '') + '>' +
                '<' + tag + ' class="topbar-link topbar-docpart-panel__link"' + href + target + rel + title +
                    (linkStyle ? ' style="' + escapeHtml(linkStyle) + '"' : '') + '>' +
                    '<i class="' + escapeHtml(iconStyle + ' ' + iconClass) + '"' + iconColorStyle + '></i>' +
                    textHtml +
                    counterHtml +
                    warningIcon(item.warningSign) +
                '</' + tag + '>' +
            '</div>'
        );
    }

    function applySnapshot(snapshot) {
        if (!snapshot || !Array.isArray(snapshot.items)) {
            return;
        }

        lastItems = snapshot.items;
        container.innerHTML = lastItems.map(renderItem).join('');
        updatePanelVisibility(lastItems);
    }

    function fetchSnapshot() {
        fetch(config.endpoint, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('topbar snapshot failed');
                }

                return response.json();
            })
            .then(function (payload) {
                var snapshot = payload && payload.ok === true && payload.data ? payload.data : payload;
                applySnapshot(snapshot);
            })
            .catch(function () {
                /* тихий fallback */
            });
    }

    var resizeTimer;
    window.addEventListener('resize', function () {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(function () {
            if (lastItems.length > 0) {
                updatePanelVisibility(lastItems);
            }
        }, 100);
    });

    window.docpartTopbarApplySnapshot = applySnapshot;

    fetchSnapshot();
    window.setInterval(fetchSnapshot, pollIntervalMs);
})();
