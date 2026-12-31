<?php
$tabrosFooterOffice = is_array($customer_office_info ?? null) ? $customer_office_info : [];
$tabrosPayMethods = [];
foreach ((array) ($DP_Template->data_value ?? []) as $key => $value) {
    if (strpos((string) $key, 'pay_') === 0 && in_array($value, [1, '1', true], true)) {
        $method = substr((string) $key, 4);
        if (preg_match('/^[a-zA-Z0-9_-]+$/', $method)) $tabrosPayMethods[] = $method;
    }
}
?>
<footer class="tb-footer">
  <div class="tb-wrap tb-footer-main">
    <div class="tb-footer-menu"><docpart type="module" name="footer-menu-1" /></div>
    <div class="tb-footer-menu"><docpart type="module" name="footer-menu-2" /></div>
    <div class="tb-footer-menu"><docpart type="module" name="footer-menu-3" /></div>
    <section class="tb-footer-contact" aria-label="Контакты">
      <a class="tb-footer-logo" href="/" aria-label="<?= $tabrosEscape($tabrosSiteName) ?>">
        <img src="<?= $tabrosEscape($tabrosLogo) ?>" alt="<?= $tabrosEscape($tabrosSiteName) ?>">
      </a>
      <?php $address = trim(implode(', ', array_filter([trim((string)($tabrosFooterOffice['city'] ?? '')), trim((string)($tabrosFooterOffice['address'] ?? ''))]))); if ($address): ?><p><span class="fa fa-map-marker" aria-hidden="true"></span> <?= $tabrosEscape($address) ?></p><?php endif; ?>
      <?php $phone = trim((string)($tabrosFooterOffice['phone'] ?? '')); if ($phone && preg_match('/[0-9]/', $phone)): ?><p><span class="fa fa-phone" aria-hidden="true"></span> <a href="tel:<?= $tabrosEscape(preg_replace('/[^+0-9]/', '', $phone)) ?>"><?= $tabrosEscape($phone) ?></a></p><?php endif; ?>
      <?php $email = trim((string)($tabrosFooterOffice['email'] ?? '')); if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)): ?><p><span class="fa fa-envelope-o" aria-hidden="true"></span> <a href="mailto:<?= $tabrosEscape($email) ?>"><?= $tabrosEscape($email) ?></a></p><?php endif; ?>
      <?php $timetable = trim(html_entity_decode((string)($tabrosFooterOffice['timetable'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')); if ($timetable): ?><div class="tb-footer-hours"><strong>Режим работы</strong><div><?= nl2br($tabrosEscape(strip_tags($timetable))) ?></div></div><?php endif; ?>
      <a class="tb-footer-request" href="/zapros-prodavczu">Подобрать запчасть <span class="fa fa-angle-right" aria-hidden="true"></span></a>
    </section>
    <div class="tb-footer-links">
      <nav class="tb-footer-shortcuts" aria-label="Полезные ссылки">
        <div><strong>Покупателям</strong><a href="/kak-zakazat">Как заказать</a><a href="/ob-oplate">Оплата</a><a href="/o-dostavke">Доставка</a><a href="/o-vozvrate">Возврат</a></div>
        <div><strong>Каталоги</strong><a href="/katalog-laximo?task=catalogs">Каталог по автомобилю</a><a href="/shop/katalog-tovarov">Каталог товаров</a><a href="/zapros-prodavczu">Запрос по VIN</a></div>
        <div><strong>Информация</strong><a href="/o-kompanii">О компании</a><a href="/kontakty">Контакты</a><a href="/polzovatelskoe-soglashenie">Соглашение</a></div>
        <div><strong>Личный кабинет</strong><a href="/shop/orders">Заказы</a><a href="/shop/cart">Корзина</a><a href="/shop/balans">Баланс</a></div>
      </nav>
      <?php if ($tabrosPayMethods): ?><div class="tb-payment"><strong>Принимаем к оплате</strong><div><?php foreach ($tabrosPayMethods as $method): ?><span class="footer_pay_box"><span class="footer_pay_logo" style="background-image:url('/content/files/images/icons/pay/<?= $tabrosEscape($method) ?>.jpg')"></span></span><?php endforeach; ?></div></div><?php endif; ?>
    </div>
  </div>
  <div class="tb-footer-bottom"><div class="tb-wrap tb-footer-bottom-inner">
    <div class="tb-copyright">© <?= date('Y') ?> <?= $tabrosEscape($tabrosSiteName) ?></div>
    <div class="tb-footer-social"><script src="https://yastatic.net/es5-shims/0.0.2/es5-shims.min.js" defer></script><script src="https://yastatic.net/share2/share.js" defer></script><div class="ya-share2" data-services="vkontakte,odnoklassniki" data-limit="2"></div></div>
    <div class="tb-footer-legal"><a href="/polzovatelskoe-soglashenie">Пользовательское соглашение</a></div>
  </div></div>
</footer>
<script src="/templates/tabros_modern2/assets/theme.js?v=1" defer></script>
