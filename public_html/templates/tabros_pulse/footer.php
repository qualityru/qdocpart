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
<footer class="pulse-footer uk-section uk-section-secondary">
  <div class="tb-wrap">
    <div class="uk-grid-medium uk-child-width-1-2@m" uk-grid>
      <section>
        <h2><?= $tabrosEscape(($settings->footer_title ?? '') ?: 'Поможем подобрать запчасти') ?></h2>
        <a class="uk-button uk-button-primary" href="/zapros-prodavczu"><?= $tabrosEscape(($settings->request_label ?? '') ?: 'Запрос по VIN') ?></a>
        <div class="uk-margin-top">
      <?php $address = trim(implode(', ', array_filter([trim((string)($tabrosFooterOffice['city'] ?? '')), trim((string)($tabrosFooterOffice['address'] ?? ''))]))); if ($address): ?><p><span class="fa fa-map-marker" aria-hidden="true"></span> <?= $tabrosEscape($address) ?></p><?php endif; ?>
      <?php $phone = trim((string)($tabrosFooterOffice['phone'] ?? '')); if ($phone && preg_match('/[0-9]/', $phone)): ?><p><span class="fa fa-phone" aria-hidden="true"></span> <a href="tel:<?= $tabrosEscape(preg_replace('/[^+0-9]/', '', $phone)) ?>"><?= $tabrosEscape($phone) ?></a></p><?php endif; ?>
      <?php $email = trim((string)($tabrosFooterOffice['email'] ?? '')); if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)): ?><p><span class="fa fa-envelope-o" aria-hidden="true"></span> <a href="mailto:<?= $tabrosEscape($email) ?>"><?= $tabrosEscape($email) ?></a></p><?php endif; ?>
      <?php $timetable = trim(html_entity_decode((string)($tabrosFooterOffice['timetable'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')); if ($timetable): ?><div class="tb-footer-hours"><strong>Режим работы</strong><div><?= nl2br($tabrosEscape(strip_tags($timetable))) ?></div></div><?php endif; ?>
        </div>
      </section>
      <div>
        <nav class="pulse-links uk-grid-small uk-child-width-1-2 uk-child-width-1-2@s" uk-grid aria-label="Полезные ссылки">
        <div><strong>Покупателям</strong><a href="/kak-zakazat">Как заказать</a><a href="/ob-oplate">Оплата</a><a href="/o-dostavke">Доставка</a><a href="/o-vozvrate">Возврат</a></div>
        <div><strong>Каталоги</strong><a href="/katalog-laximo?task=catalogs">Каталог по автомобилю</a><a href="/shop/katalog-tovarov">Каталог товаров</a><a href="/zapros-prodavczu">Запрос по VIN</a></div>
        <div><strong>Информация</strong><a href="/o-kompanii">О компании</a><a href="/kontakty">Контакты</a><a href="/polzovatelskoe-soglashenie">Соглашение</a></div>
        <div><strong>Личный кабинет</strong><a href="/shop/orders">Заказы</a><a href="/shop/cart">Корзина</a><a href="/shop/balans">Баланс</a></div>
        </nav>
        <div class="pulse-modules uk-grid-small uk-child-width-1-3@s" uk-grid>
    <div class="tb-footer-menu"><docpart type="module" name="footer-menu-1" /></div>
    <div class="tb-footer-menu"><docpart type="module" name="footer-menu-2" /></div>
    <div class="tb-footer-menu"><docpart type="module" name="footer-menu-3" /></div>
        </div>
        <?php if ($tabrosPayMethods): ?><div class="uk-flex uk-flex-wrap uk-margin-top pulse-payment">
          <?php foreach ($tabrosPayMethods as $method): ?>
            <img src="/content/files/images/icons/pay/<?= $tabrosEscape($method) ?>.jpg" alt="<?= $tabrosEscape($method) ?>">
          <?php endforeach; ?>
        </div><?php endif; ?>
      </div>
    </div>
    <div class="pulse-extra"><docpart type="module" name="footer" /></div>
    <div class="pulse-legal uk-flex uk-flex-wrap uk-flex-between uk-flex-middle uk-text-small uk-margin-medium-top">
      <span>© <?= date('Y') ?> <?= $tabrosEscape($tabrosSiteName) ?></span>
      <?php foreach (['vk'=>'ВКонтакте','telegram'=>'Telegram','ok'=>'Одноклассники'] as $network=>$label):
        $link = $settings->{$network.'_url'} ?? '';
        if (filter_var($link,FILTER_VALIDATE_URL) && str_starts_with($link,'https://')): ?>
          <a href="<?= $tabrosEscape($link) ?>"><?= $label ?></a>
      <?php endif; endforeach; ?>
      <a href="/polzovatelskoe-soglashenie">Пользовательское соглашение</a>
      <a href="#top" class="uk-button uk-button-text">Наверх ↑</a>
    </div>
  </div>
</footer>
<script src="/templates/tabros_pulse/assets/theme.js?v=3" defer></script>
<?php if (str_starts_with($tabrosPath, '/parts/')): ?>
<link rel="stylesheet" href="/templates/tabros_pulse/assets/photos.css?v=2">
<div id="pulse-photos" uk-modal aria-labelledby="pulse-photo-title">
  <div class="uk-modal-dialog uk-margin-auto-vertical">
    <button class="uk-modal-close-default" type="button" aria-label="Закрыть" uk-close></button>
    <h2 id="pulse-photo-title" class="uk-modal-title"></h2>
    <div class="pulse-photo-status uk-flex uk-flex-center uk-flex-middle" role="status"></div>
    <div class="pulse-photo-gallery"></div>
  </div>
</div>
<script src="/templates/tabros_pulse/assets/photos.js?v=1"></script>
<?php endif; ?>


