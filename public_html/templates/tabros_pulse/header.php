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
$settings = (object) ($DP_Template->data_value ?? []);
$navigation = [
    ['catalog','Каталог по авто','/katalog-laximo?task=catalogs'],
    ['shop','Товары','/shop/katalog-tovarov'],
    ['garage','Гараж','/garazh'],
    ['orders','Заказы','/shop/orders'],
    ['contacts','Контакты','/kontakty'],
];
foreach ($navigation as &$item) {
    [$key,$label,$url] = $item;
    $item[1] = trim($settings->{$key.'_label'} ?? '') ?: $label;
    $path = $settings->{$key.'_url'} ?? '';
    if (preg_match('~^/(?![/\\\\])[^\\s]*$~D', $path)) $item[2] = $path;
}
unset($item);
$pulseSto = isset($db_link) && $db_link->query(
    "SELECT 1 FROM content c JOIN content_access a ON a.content_id = c.id
     WHERE c.url = 'sto' AND c.is_frontend = 1 AND c.published_flag = 1 AND a.group_id = 1 LIMIT 1"
)->fetchColumn();
?>
<link rel="stylesheet" href="/templates/tabros_pulse/assets/sto.css?v=7">
<header class="pulse-header uk-section uk-section-xsmall">
  <div class="tb-wrap uk-animation-fade">
    <div class="pulse-bar uk-flex uk-flex-middle">
      <a class="pulse-logo" href="/"><img src="<?= $tabrosEscape($tabrosLogo) ?>" alt="<?= $tabrosEscape($tabrosSiteName) ?>"></a>
      <?php if ($pulseSto): ?>
        <a class="pulse-sto uk-button uk-button-primary" href="/sto"><i class="fa fa-wrench" aria-hidden="true"></i> СТО</a>
      <?php endif; ?>
      <div class="pulse-menu"><docpart type="module" name="top_menu" /></div>
      <nav class="pulse-nav uk-flex uk-flex-middle" aria-label="Главное меню">
        <?php foreach ($navigation as [$key,$label,$url]): ?>
          <a class="uk-link-reset" href="<?= $tabrosEscape($url) ?>"><?= $tabrosEscape($label) ?></a>
        <?php endforeach; ?>
      </nav>
      <script>
        (() => {
          const bar = document.currentScript.parentElement;
          const menu = bar.querySelector('.pulse-menu:has(a)') || bar.querySelector('.pulse-nav');
          const path = location.pathname.replace(/\/+$/, '') || '/';
          let current = null;
          let longest = 0;
          for (const link of [bar.querySelector('.pulse-sto'), ...menu.querySelectorAll('a[href]')]) {
            if (!link || link.origin !== location.origin) continue;
            const route = link.pathname.replace(/\/+$/, '') || '/';
            const match = route === path || (route !== '/' && path.startsWith(route + '/'));
            if (match && route.length > longest) {
              current = link;
              longest = route.length;
            }
          }
          if (current) current.setAttribute('aria-current', 'page');
        })();
      </script>
      <div class="tb-account-tools" data-csrf="<?= $tabrosEscape($tabrosCsrf) ?>">
      <a class="tb-notice" id="tb-order-notice" href="/shop/orders?read=0" aria-label="Непрочитанные сообщения" hidden><span class="fa fa-envelope" aria-hidden="true"></span><b id="tb-order-count"></b></a>
      <a class="tb-notice" id="tb-vin-notice" href="/requests" aria-label="Новые VIN-запросы" hidden><span class="fa fa-paper-plane" aria-hidden="true"></span><b id="tb-vin-count"></b></a>
      <a class="tb-notice" id="tb-return-notice" href="/shop/returns/returns_list?read=0" aria-label="Сообщения по возвратам" hidden><span class="fa fa-reply" aria-hidden="true"></span><b id="tb-return-count"></b></a>
      </div>
      <div class="pulse-account uk-flex uk-flex-middle">
        <?php if (!$tabrosUserId): ?>
          <a class="uk-button uk-button-default pulse-register" href="/users/registration">Регистрация</a>
        <?php endif; ?>
        <a class="uk-button uk-button-default pulse-user" href="<?= $tabrosUserId ? '/users/profile' : '/users' ?>">
          <span class="fa fa-user-o" aria-hidden="true"></span>
          <?= $tabrosEscape($tabrosUserId ? ($tabrosUserName ?: 'Кабинет') : 'Войти') ?>
        </a>
        <?php if ($tabrosUserId > 0): ?>
          <form class="pulse-logout uk-margin-remove" method="post" action="/">
            <input type="hidden" name="csrf_guard_key" value="<?= $tabrosEscape($tabrosCsrf) ?>">
            <button type="submit" class="uk-button uk-button-default" name="logout" value="true">Выйти</button>
          </form>
        <?php endif; ?>
      </div>
      <a class="uk-button uk-button-primary pulse-cart" href="/shop/cart">
        <span class="fa fa-shopping-cart" aria-hidden="true"></span>
        <span>Корзина <b id="tb-cart-count" class="uk-badge">0</b><small id="tb-cart-sum"></small></span>
      </a>
    </div>
    <div class="pulse-catalog-menu"><docpart type="module" name="top_menu_catalog" /></div>
    <div class="pulse-tools uk-flex uk-flex-middle">
      <form class="uk-search uk-search-default pulse-search" id="tb-search" action="/shop/part_search" method="get" role="search">
        <input class="uk-search-input" id="tb-query" name="article" autocomplete="off" aria-label="Поиск запчастей" placeholder="<?= $tabrosEscape(($settings->search_hint ?? null) ?: 'VIN, госномер, артикул или название') ?>" required>
        <button class="uk-button uk-button-primary" type="submit" aria-label="Найти"><span class="fa fa-search" aria-hidden="true"></span> <span class="uk-visible@s">Найти</span></button>
      </form>
      <a class="uk-button uk-button-secondary pulse-request" href="/zapros-prodavczu"><?= $tabrosEscape(($settings->request_label ?? null) ?: 'Запрос по VIN') ?></a>
      <div class="pulse-store uk-text-small">
        <?php if ($tabrosPhones): ?><a href="tel:<?= $tabrosEscape(preg_replace('/[^+0-9]/', '', $tabrosPhones[0])) ?>"><?= $tabrosEscape($tabrosPhones[0]) ?></a><?php endif; ?>
        <a href="/kontakty"><?= $tabrosEscape(trim($tabrosCity.' '.$tabrosAddress)) ?></a>
      </div>
    </div>
    <div class="pulse-extra"><docpart type="module" name="header" /></div>
  </div>
</header>

