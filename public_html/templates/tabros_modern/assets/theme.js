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
      if (sum) sum.textContent = data.cart_items_sum === 'Пусто' ? '' : (data.cart_items_sum ?? '');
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
