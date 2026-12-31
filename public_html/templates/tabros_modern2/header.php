<?php
/** Общая шапка темы TABROS. */
$tabrosEscape = static function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
if (!class_exists('DP_User')) require_once $_SERVER['DOCUMENT_ROOT'] . '/content/users/dp_user.php';
$tabrosUserId = DP_User::getUserId();
$tabrosUserName = '';
if ($tabrosUserId > 0) {
    $tabrosProfile = DP_User::getUserProfile();
    foreach (['fio', 'full_name', 'name', 'first_name'] as $tabrosNameKey) {
        if (!empty($tabrosProfile[$tabrosNameKey])) {
            $tabrosUserName = trim((string) $tabrosProfile[$tabrosNameKey]);
            break;
        }
    }
}
$tabrosSiteName = trim((string) ($DP_Config->site_name ?? '')) ?: 'TABROS';
$tabrosLogo = '/content/files/images/logo.png';
if (isset($DP_Template->data_value->logo_file) && is_string($DP_Template->data_value->logo_file) && str_starts_with($DP_Template->data_value->logo_file, '/')) {
    $tabrosLogo = $DP_Template->data_value->logo_file ?? '';
}
$tabrosOffice = isset($customer_office_info) && is_array($customer_office_info) ? $customer_office_info : [];
$tabrosCity = trim((string) ($tabrosOffice['city'] ?? ''));
$tabrosAddress = trim((string) ($tabrosOffice['address'] ?? ''));
$tabrosPhone = trim((string) ($tabrosOffice['phone'] ?? ''));
$tabrosPhones = array_values(array_filter(array_map('trim', explode(',', $tabrosPhone)), static function ($phone) { return preg_match('/[0-9]/', $phone); }));
$tabrosCsrf = is_array($user_session ?? null) ? (string) ($user_session['csrf_guard_key'] ?? '') : '';
?>
<header class="tb-header">
  <div class="tb-top"><div class="tb-wrap tb-top-inner">
    <div class="tb-contact">
      <?php if ($tabrosCity || $tabrosAddress): ?><div class="tb-contact-item tb-location"><span class="fa fa-map-marker tb-contact-icon" aria-hidden="true"></span><?php if ($tabrosCity): ?><span class="tb-location-city"><?= $tabrosEscape($tabrosCity) ?></span><?php endif; ?><?php if ($tabrosAddress): ?><span class="tb-location-address"><?= $tabrosEscape($tabrosAddress) ?></span><?php endif; ?></div><?php endif; ?>
      <?php if ($tabrosPhones): ?><div class="tb-phone-picker"><a class="tb-contact-item tb-phone" href="tel:<?= $tabrosEscape(preg_replace('/[^+0-9]/', '', $tabrosPhones[0])) ?>"><span class="fa fa-phone tb-contact-icon" aria-hidden="true"></span><span><?= $tabrosEscape($tabrosPhones[0]) ?></span></a><?php if (count($tabrosPhones) > 1): ?><button class="tb-phone-toggle" type="button" aria-label="Другие телефоны магазина" aria-expanded="false" aria-controls="tb-phone-menu"><span class="fa fa-chevron-down" aria-hidden="true"></span></button><div class="tb-phone-menu" id="tb-phone-menu" hidden><?php foreach ($tabrosPhones as $tabrosPhoneOption): ?><a href="tel:<?= $tabrosEscape(preg_replace('/[^+0-9]/', '', $tabrosPhoneOption)) ?>"><?= $tabrosEscape($tabrosPhoneOption) ?></a><?php endforeach; ?></div><script>(function(){var picker=document.querySelector('.tb-phone-picker');if(!picker)return;var button=picker.querySelector('.tb-phone-toggle');var menu=picker.querySelector('.tb-phone-menu');button.addEventListener('click',function(event){event.preventDefault();event.stopPropagation();var open=button.getAttribute('aria-expanded')==='true';button.setAttribute('aria-expanded',String(!open));menu.hidden=open;});document.addEventListener('click',function(event){if(!picker.contains(event.target)){menu.hidden=true;button.setAttribute('aria-expanded','false');}});document.addEventListener('keydown',function(event){if(event.key==='Escape'){menu.hidden=true;button.setAttribute('aria-expanded','false');}});})();</script><?php endif; ?></div><?php endif; ?>
    </div>
    <div class="tb-account-tools" data-csrf="<?= $tabrosEscape($tabrosCsrf) ?>">
      <a class="tb-notice" id="tb-order-notice" href="/shop/orders?read=0" aria-label="Непрочитанные сообщения" hidden><span class="fa fa-envelope" aria-hidden="true"></span><b id="tb-order-count"></b></a>
      <a class="tb-notice" id="tb-vin-notice" href="/requests" aria-label="Новые VIN-запросы" hidden><span class="fa fa-paper-plane" aria-hidden="true"></span><b id="tb-vin-count"></b></a>
      <a class="tb-notice" id="tb-return-notice" href="/shop/returns/returns_list?read=0" aria-label="Сообщения по возвратам" hidden><span class="fa fa-reply" aria-hidden="true"></span><b id="tb-return-count"></b></a>
    </div>
    <div class="tb-account"><?php if ($tabrosUserId > 0): ?><a class="tb-signin tb-account-user" href="/users/profile"><span class="tb-user-icon" aria-hidden="true">●</span><?= $tabrosEscape($tabrosUserName ?: 'Личный кабинет') ?></a><?php else: ?><a href="/users/registration">Регистрация</a><a class="tb-signin" href="/users">Войти</a><?php endif; ?></div>
  </div></div>
  <div class="tb-wrap tb-main-header">
    <a class="tb-logo" href="/" aria-label="<?= $tabrosEscape($tabrosSiteName) ?>"><img src="<?= $tabrosEscape($tabrosLogo) ?>" alt="<?= $tabrosEscape($tabrosSiteName) ?>" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>TABROS</span></a>
    <form class="tb-search" id="tb-search" action="/shop/part_search" method="get" role="search"><label class="tb-sr-only" for="tb-query">VIN, госномер, артикул или название</label><input id="tb-query" name="article" autocomplete="off" placeholder="VIN, госномер, артикул или наименование" required><button type="submit" aria-label="Найти"><span><svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
    <circle fill="none" stroke="currentColor" stroke-width="1.1" cx="9" cy="9" r="7" />
    <path fill="none" stroke="currentColor" stroke-width="1.1" d="M14,14 L18,18 L14,14 Z" />
</svg></span></button></form>
    <a class="tb-header-action tb-pick" aria-label="Подобрать запчасти" href="/zapros-prodavczu"><span aria-hidden="true"><svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
    <ellipse fill="none" stroke="currentColor" cx="6.11" cy="3.55" rx="2.11" ry="2.15" />
    <ellipse fill="none" stroke="currentColor" cx="6.11" cy="15.55" rx="2.11" ry="2.15" />
    <circle fill="none" stroke="currentColor" cx="13.15" cy="9.55" r="2.15" />
    <rect x="1" y="3" width="3" height="1" />
    <rect x="10" y="3" width="8" height="1" />
    <rect x="1" y="9" width="8" height="1" />
    <rect x="15" y="9" width="3" height="1" />
    <rect x="1" y="15" width="3" height="1" />
    <rect x="10" y="15" width="8" height="1" />
</svg></span><b>ПОДОБРАТЬ<br>ЗАПЧАСТИ</b></a>
    <a class="tb-header-action tb-cart-link" href="/shop/cart"><span class="tb-cart-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
    <circle cx="7.3" cy="17.3" r="1.4" />
    <circle cx="13.3" cy="17.3" r="1.4" />
    <polyline fill="none" stroke="currentColor" points="0 2 3.2 4 5.3 12.5 16 12.5 18 6.5 8 6.5" />
</svg></span><span class="tb-cart-copy"><b class="tb-cart-title">КОРЗИНА <strong id="tb-cart-count">0</strong></b><small class="tb-cart-sum" id="tb-cart-sum"></small></span></a>
  </div>
  <nav class="tb-nav" aria-label="Основное меню"><div class="tb-wrap tb-nav-inner"><a href="/katalog-laximo?task=catalogs"><span class="tb-hamburger"><svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
    <rect x="2" y="4" width="16" height="1" />
    <rect x="2" y="9" width="16" height="1" />
    <rect x="2" y="14" width="16" height="1" />
</svg></span> КАТАЛОГИ</a><a href="/zapros-prodavczu">ЗАПРОС ПО VIN</a><a href="/shop/katalog-tovarov">КАТАЛОГ ТОВАРОВ</a><a href="/kontakty">КОНТАКТЫ</a><a class="tb-garage" href="/garazh">МОЙ ГАРАЖ <span>⌄</span></a></div></nav>
</header>
