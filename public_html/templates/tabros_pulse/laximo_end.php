<link rel="stylesheet" href="/templates/tabros_pulse/assets/laximo.css?v=4"><script>
(() => {
    const previews = document.querySelectorAll('.float-unitlist table img');
    if (previews.length) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(({target: img, isIntersecting}) => {
                if (!isIntersecting) return;
                observer.unobserve(img);
                const full = img.closest('.guayaquil_floatunitlist_box').querySelector('[full]')?.getAttribute('full');
                if (!full) return;
                const fallback = () => {
                    if (img.naturalWidth !== 150 || img.naturalHeight !== 150) return;
                    const original = new Image();
                    original.onload = () => {
                        if (original.naturalWidth > 150 || original.naturalHeight > 150) img.src = full;
                    };
                    original.src = full;
                };
                if (img.complete) fallback();
                else img.addEventListener('load', fallback, {once: true});
            });
        }, {rootMargin: '250px'});
        previews.forEach(img => observer.observe(img));
    }
    const input = document.getElementById('qgsearchinput');
    if (input) {
        const search = input.nextElementSibling;
        const reset = search.nextElementSibling;
        const toolbar = document.createElement('div');
        toolbar.className = 'pulse-group-search';
        input.before(toolbar);
        toolbar.append(input, reset, search);
        reset.title = 'Очистить поиск';
        reset.setAttribute('aria-label', reset.title);
        reset.value = '×';
        const update = () => { reset.hidden = !input.value; };
        input.addEventListener('input', update);
        reset.addEventListener('click', () => {
            input.value = '';
            update();
            input.focus();
        });
        update();
    }
    document.querySelectorAll('#viewtable tr.g_highlight').forEach(row => {
        const article = row.querySelector('td[name="c_oem"] a[href]');
        const name = row.querySelector('td[name="c_name"]');
        if (!article || !name || name.querySelector('a') || !name.textContent.trim()) return;
        const link = document.createElement('a');
        link.href = article.href;
        link.target = article.target;
        link.textContent = name.textContent.trim();
        link.title = 'Найти по артикулу ' + article.textContent.trim();
        name.replaceChildren(link);
    });
})();
</script></div></div></main<docpart type="module" name="bottom_panel" /><?php require __DIR__ . '/footer.php'; ?><?php if (!empty($DP_Config->show_cookie)): ?><div id="cookie-message"><div class="cookie-inner"><p>Мы используем cookie. Это помогает сайту работать и улучшать сервис. Продолжая пользоваться сайтом, вы соглашаетесь с использованием cookie.</p><button class="btn btn-sm cookie-btn" type="button">Принять</button></div></div><?php endif; ?><?php require_once $_SERVER['DOCUMENT_ROOT'] . '/modules/shop/multibutton/multi_button.php'; ?><div id="back-top"><a href="#top" aria-label="Наверх"><i class="fa fa-chevron-up" aria-hidden="true"></i></a></div><script src="/templates/assets/js/app.js?v=<?= (int)$DP_Config->cache_version ?>"></script></body></html>

