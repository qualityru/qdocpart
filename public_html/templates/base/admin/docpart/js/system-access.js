(function () {
    'use strict';

    var tableEl = document.getElementById('example');
    if (!tableEl) {
        return;
    }

    var config = window.docpartSystemAccess || {};
    var accessByRoute = JSON.parse(JSON.stringify(config.accessByRoute || {}));
    var actorGroupIds = config.actorGroupIds || [];
    var selfLockRoutes = config.selfLockRoutes || ['page_admin_root', 'page_admin_system_access_edit'];
    var selfLockAlertMessage = config.selfLockAlertMessage || 'Нельзя себе закрыть доступ к данному разделу';
    var selectedRouteName = null;

    function zoneFromRow(row) {
        if (!row) {
            return null;
        }

        return row.getAttribute('data-route-zone') || null;
    }

    function routeNameFromRow(row) {
        if (!row) {
            return null;
        }

        return row.getAttribute('data-route-name') || null;
    }

    function isCheckboxDisabled(checkbox, zone) {
        if (!zone) {
            return true;
        }

        if (zone === 'client') {
            return false;
        }

        if (zone === 'admin') {
            return checkbox.getAttribute('data-in-admin-subtree') !== '1';
        }

        return true;
    }

    function collectEnabledSelection() {
        var ids = [];

        document.querySelectorAll('[data-system-access-group]:not(:disabled)').forEach(function (checkbox) {
            if (checkbox.checked) {
                ids.push(parseInt(checkbox.value, 10));
            }
        });

        return ids;
    }

    function isSelfLockRoute(routeName) {
        return selfLockRoutes.indexOf(routeName) !== -1;
    }

    function selectionIncludesActorGroup(groupIds) {
        return groupIds.some(function (groupId) {
            return actorGroupIds.indexOf(groupId) !== -1;
        });
    }

    function wouldLockOutActor(selection) {
        return !selectionIncludesActorGroup(selection);
    }

    function persistCurrentRouteSelection() {
        if (!selectedRouteName) {
            return;
        }

        accessByRoute[selectedRouteName] = collectEnabledSelection();
    }

    function applyGroupCheckboxes(zone, routeName) {
        var selectedIds = routeName ? (accessByRoute[routeName] || []) : [];
        var selectedSet = {};

        selectedIds.forEach(function (id) {
            selectedSet[id] = true;
        });

        document.querySelectorAll('[data-system-access-group]').forEach(function (checkbox) {
            var disable = isCheckboxDisabled(checkbox, zone);
            var groupId = parseInt(checkbox.value, 10);

            checkbox.disabled = disable;
            checkbox.checked = !disable && !!selectedSet[groupId];
        });
    }

    function selectRoute(row) {
        persistCurrentRouteSelection();
        selectedRouteName = routeNameFromRow(row);
        applyGroupCheckboxes(zoneFromRow(row), selectedRouteName);
    }

    function clearRouteSelection() {
        persistCurrentRouteSelection();
        selectedRouteName = null;
        applyGroupCheckboxes(null, null);
    }

    document.addEventListener('change', function (event) {
        var checkbox = event.target;
        if (!checkbox.matches('[data-system-access-group]') || checkbox.disabled || !selectedRouteName) {
            return;
        }

        if (!checkbox.checked && isSelfLockRoute(selectedRouteName)) {
            var uncheckedGroupId = parseInt(checkbox.value, 10);
            var isActorGroup = actorGroupIds.indexOf(uncheckedGroupId) !== -1;

            if (isActorGroup && wouldLockOutActor(collectEnabledSelection())) {
                checkbox.checked = true;
                alert(selfLockAlertMessage);
                return;
            }
        }

        accessByRoute[selectedRouteName] = collectEnabledSelection();
    });

    var table = new DataTable(tableEl, {
        select: 'single',
        language: {
            search: 'Поиск: ',
            lengthMenu: 'Показать _MENU_',
            info: 'Записи _START_–_END_ из _TOTAL_',
            paginate: { next: '→', previous: '←' }
        }
    });

    table.on('select', function (e, dt, type, indexes) {
        if (type !== 'row') {
            return;
        }

        selectRoute(dt.row(indexes[0]).node());
    });

    table.on('deselect', function () {
        clearRouteSelection();
    });

    clearRouteSelection();

    var formEl = document.getElementById('system-access-form');
    var payloadEl = document.getElementById('system-access-payload');
    if (formEl && payloadEl) {
        formEl.addEventListener('submit', function () {
            persistCurrentRouteSelection();
            payloadEl.value = JSON.stringify(accessByRoute);
        });
    }
})();
