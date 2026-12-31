(() => {
  'use strict';
  const form = document.getElementById('tb-search');
  if (form) form.addEventListener('submit', event => {
    const field = document.getElementById('tb-query');
    const input = field.value.trim();
    if (!input) { event.preventDefault(); field.focus(); return; }
    const compact = input.toUpperCase().replace(/[\s-]/g, '');
    const plate = /^[ABEKMHOPCTYXАВЕКМНОРСТУХ]\d{3}[ABEKMHOPCTYXАВЕКМНОРСТУХ]{2}\d{2,3}$/u.test(compact);
    const vin = /^[A-HJ-NPR-Z0-9]{17}$/.test(compact);
    if (!plate && !vin) {
      if (/[А-Яа-яЁё\s]/u.test(input)) {
        event.preventDefault();
        window.location.assign('/shop/search?' + new URLSearchParams({search_string: input}).toString());
      }
      return;
    }
    event.preventDefault();
    const params = new URLSearchParams({task: 'vehicles', ft: plate ? 'findByPlate' : 'FindVehicle'});
    params.set(plate ? 'plateNumber' : 'identString', compact);
    window.location.assign('/katalog-laximo?' + params.toString());
  });
  const filterToggle = document.querySelector('.tb-mobile-filter-toggle');
  const filterPanel = document.getElementById('left_col');
  if (filterToggle && filterPanel) {
    if (window.innerWidth <= 850) filterPanel.classList.add('is-collapsed');
    filterToggle.setAttribute('aria-expanded', String(!filterPanel.classList.contains('is-collapsed')));
    filterToggle.addEventListener('click', () => {
      const collapsed = filterPanel.classList.toggle('is-collapsed');
      filterToggle.setAttribute('aria-expanded', String(!collapsed));
      filterToggle.innerHTML = `<span class="fa fa-filter" aria-hidden="true"></span> ${collapsed ? 'Показать фильтры' : 'Скрыть фильтры'}`;
    });
  }
  const header = document.querySelector('.tb-account-tools');
  const csrf = header?.dataset.csrf || '';
  const postJson = (url, body) => fetch(url, {method: 'POST', credentials: 'same-origin', body}).then(r => r.ok ? r.json() : null).catch(() => null);
  if (csrf) {
    const refreshCart = () => {
      const cartForm = new FormData();
      cartForm.append('csrf_guard_key', csrf);
      return postJson('/content/shop/order_process/ajax_get_cart_info.php', cartForm).then(data => {
      if (!data) return;
      const count = document.getElementById('tb-cart-count');
      const sum = document.getElementById('tb-cart-sum');
      if (count) count.textContent = data.cart_items_count ?? 0;
      if (sum) {
        const amount = String(data.cart_items_sum ?? '');
        // Docpart may return a formatted currency symbol inside a font tag.
        sum.textContent = amount === 'Пусто' ? '' : amount
          .replace(/<\/?font\b[^>]*>/gi, '')
          .replace(/&#(?:8381|x20bd);/gi, '₽')
          .replace(/&nbsp;/gi, '\u00a0');
      }
      });
    };
    // Docpart calls updateCartInfo() immediately after a successful add/remove.
    // Refresh the theme header at the same time instead of waiting for the timer.
    window.refreshTabrosCartInfo = refreshCart;
    if (typeof window.updateCartInfo === 'function') {
      const docpartUpdateCartInfo = window.updateCartInfo;
      window.updateCartInfo = function (...args) {
        const result = docpartUpdateCartInfo.apply(this, args);
        refreshCart();
        return result;
      };
    }
    const watchCount = (url, containerId, countId, isValid = data => !!data) => postJson(url, new FormData()).then(data => {
      if (!data) return;
      const count = document.getElementById(countId);
      const container = document.getElementById(containerId);
      if (count && container) { count.textContent = Number(data.count) > 0 ? data.count : ''; container.hidden = !isValid(data); }
    });
    const token = `csrf_guard_key=${encodeURIComponent(csrf)}`;
    const refreshNotices = () => {
      watchCount(`/content/shop/order_process/ajax_get_cnt_not_viewed_msg.php?${token}`, 'tb-order-notice', 'tb-order-count', d => d.status == 1 && Number(d.count) > 0);
      watchCount(`/content/shop/order_process/ajax_get_cnt_not_viewed_msg.php?returns=1&${token}`, 'tb-return-notice', 'tb-return-count', d => d.status == 1 && Number(d.count) > 0);
      watchCount(`/content/requests/ajax_get_vin_info.php?${token}`, 'tb-vin-notice', 'tb-vin-count', d => Number(d.count) > 0);
    };
    refreshCart();
    refreshNotices();
    window.setInterval(() => { refreshCart(); refreshNotices(); }, 400000);
  }
})();

(() => {
    const page = document.querySelector('.tb-page-main');
    if (!page || !window.UIkit) return;

    // Docpart inserts rows as warehouse replies arrive.
    function decorate(root) {
        const tables = root.querySelectorAll('table.table-condensed.table-striped, #all_table_products');
        for (const table of tables) {
            if (table.id !== 'all_table_products' && !table.querySelector('button[onclick^="onManufacturerSelected"]')) continue;
            table.classList.add('uk-table', 'uk-table-middle', 'uk-table-hover');
            if (table.id !== 'all_table_products') table.classList.add('pulse-manufacturers');
        }
        for (const button of root.querySelectorAll('button[onclick^="onManufacturerSelected"]')) {
            button.classList.add('uk-button', 'uk-button-primary');
        }
        for (const link of root.querySelectorAll('.td_info .info_box a')) {
            link.classList.add('uk-icon-button');
            if (link.title) link.setAttribute('aria-label', link.title);
        }
    }

    decorate(page);
    const observer = new MutationObserver(records => {
        for (const record of records) {
            for (const node of record.addedNodes) {
                if (node.nodeType !== Node.ELEMENT_NODE) continue;
                if (node.matches('tr, tbody, .td_info')) decorate(node);
                else if (node.matches('table')) decorate(node.parentElement || node);else if (node.querySelector('table.table-condensed, #all_table_products, .td_info')) decorate(node);
            }
        }
    });
    observer.observe(page, {childList: true, subtree: true});
})();
