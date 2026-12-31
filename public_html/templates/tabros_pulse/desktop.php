<?php
defined('_ASTEXE_') or die('No access');
header('Cache-Control: no-cache, no-store, must-revalidate');
require_once $_SERVER['DOCUMENT_ROOT'] . '/content/users/dp_user.php';
$user_session = DP_User::getUserSession();
require_once $_SERVER['DOCUMENT_ROOT'] . '/content/shop/docpart/search_strs_for_inputs.php';
$customer_office_info = [];
require_once $_SERVER['DOCUMENT_ROOT'] . '/content/shop/order_process/get_customer_offices.php';
if (!empty($customer_offices[0])) {
    $officeQuery = $db_link->prepare('SELECT * FROM `shop_offices` WHERE `id` = ?');
    $officeQuery->execute([$customer_offices[0]]);
    $customer_office_info = $officeQuery->fetch(PDO::FETCH_ASSOC) ?: [];
}
$tabrosPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$tabrosCanonical = rtrim((string) $DP_Config->domain_path, '/') . '/' . ltrim($tabrosPath, '/');
?><!doctype html><html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="/favicon.ico"><link href="/templates/assets/css/bootstrap-3.3.6.min.css" rel="stylesheet"><link href="/templates/assets/css/fontawesome-4.5.0.min.css" rel="stylesheet"><link href="/lib/jQuery_ui/jquery-ui.min.css" rel="stylesheet"><link href="/lib/Lightbox/css/lightbox.css" rel="stylesheet"><link href="/templates/assets/plugins/slidebars/slidebars.css" rel="stylesheet"><link href="/templates/assets/plugins/fancyapps/fancybox/fancybox.css" rel="stylesheet"><link href="/templates/assets/plugins/listree/listree.min.css" rel="stylesheet"><link href="/templates/assets/plugins/swiper/swiper-8.4.7.bundle.min.css" rel="stylesheet"><link href="/templates/assets/css/common.css" rel="stylesheet"><link href="/templates/assets/css/app.css" rel="stylesheet"><link href="/templates/assets/css/catalogue.css" rel="stylesheet"><link rel="stylesheet" href="/templates/tabros_pulse/assets/uikit.css?v=2"><link rel="stylesheet" href="/templates/tabros_pulse/assets/docpart.css?v=1"><link rel="stylesheet" href="/templates/tabros_pulse/assets/bridge.css?v=2">
<link rel="canonical" href="<?= htmlspecialchars($tabrosCanonical, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<script src="/templates/assets/js/jquery-2.1.4.min.js"></script><script src="/templates/assets/js/bootstrap-3.3.6.min.js"></script><script src="/lib/jQuery_ui/jquery-ui.min.js"></script><script src="/lib/Lightbox/js/lightbox.js"></script><script src="/templates/assets/plugins/swiper/swiper-8.4.7.bundle.min.js"></script><script src="/templates/assets/plugins/fancyapps/fancybox/fancybox.umd.js"></script><script src="/templates/assets/plugins/listree/listree.umd.min.js"></script><script src="/templates/assets/js/slidebars-0.10.3.min.js"></script>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_pulse/style.php'; ?><docpart type="head" name="head" /><?php require_once $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_pulse/schema.php'; ?>
<script src="/templates/tabros_pulse/assets/uikit.min.js"></script>
<script src="/templates/tabros_pulse/assets/uikit-icons.min.js"></script>
<link rel="stylesheet" href="/templates/tabros_pulse/assets/pulse.css?v=25">
<!-- Yandex.Metrika counter -->
<script type="text/javascript">
    (function(m,e,t,r,i,k,a){
        m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
        m[i].l=1*new Date();
        for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
        k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
    })(window, document,'script','https://mc.yandex.ru/metrika/tag.js?id=116020413', 'ym');

    ym(116020413, 'init', {ssr:true, webvisor:true, clickmap:true, ecommerce:"dataLayer", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
</script>
</head><body class="tb-pulse">
<noscript><div><img src="https://mc.yandex.ru/watch/116020413" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
<!-- /Yandex.Metrika counter -->
<?php require $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_pulse/header.php'; ?>
<main id="top" class="tb-body"><div class="tb-wrap">
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/content/general/actions_alert.php'; ?>
<?php if (!empty($DP_Template->data_value->message_header)): ?><section class="tb-announcement uk-alert-primary uk-animation-fade"><strong><span class="fa fa-bullhorn" aria-hidden="true"></span> Объявление</strong><div><?= $DP_Template->data_value->message_header ?></div></section><?php endif; ?>
<?php if (!empty($DP_Content->main_flag)) require $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_pulse/home.php'; ?>
<?php if ($DP_Content->url === 'kontakty'): ?>
<article class="pulse-contacts uk-card uk-card-default uk-card-body uk-animation-fade">
  <div class="uk-grid-medium uk-flex-middle" uk-grid>
    <div class="uk-width-2-5@m">
      <docpart type="main" name="main" />
      <a class="uk-button uk-button-primary" target="_blank" rel="noopener" href="https://yandex.ru/maps/?rtext=~45.016524%2C37.536535&amp;rtt=auto">
        <span uk-icon="location"></span> Построить маршрут
      </a>
    </div>
    <div class="uk-width-expand@m">
      <iframe title="Магазин TABROS на Яндекс Картах" loading="lazy"
        style="display:block;width:100%;height:clamp(320px,40vw,480px);border:0;border-radius:18px"
        src="https://yandex.ru/map-widget/v1/?ll=37.536535%2C45.016524&amp;z=17&amp;pt=37.536535%2C45.016524%2Cpm2blm"></iframe>
    </div>
  </div>
</article>
<?php elseif ($DP_Content->url === 'sto'): ?>
<article class="sto-page uk-animation-fade">
  <div class="sto-cover">
    <div>
      <h1>Станция технического обслуживания</h1>
      <p>Обслуживание, ремонт автомобиля и подбор запчастей</p>
      <?php if ($tabrosPhones): ?>
        <a class="uk-button uk-button-primary" href="tel:<?= $tabrosEscape(preg_replace('/[^+0-9]/', '', $tabrosPhones[0])) ?>"><i class="fa fa-phone" aria-hidden="true"></i> <?= $tabrosEscape($tabrosPhones[0]) ?></a>
      <?php endif; ?>
      <a class="sto-address" href="/kontakty"><i class="fa fa-map-marker" aria-hidden="true"></i> <?= $tabrosEscape(trim($tabrosCity.' '.$tabrosAddress) ?: 'Контакты') ?></a>
    </div>
  </div>
  <nav class="sto-links" aria-label="Разделы прайса" hidden></nav>
  <div class="sto-copy uk-card uk-card-default uk-card-body"><docpart type="main" name="main" /></div>
  <script>
    (() => {
      const nav = document.querySelector('.sto-links');
      document.querySelectorAll('.sto-copy h2').forEach((heading, index) => {
        if (!heading.nextElementSibling?.matches('table')) return;
        heading.id ||= 'sto-price-' + index;
        const link = document.createElement('a');
        link.className = 'uk-button uk-button-default';
        link.href = '#' + heading.id;
        link.textContent = heading.textContent;
        nav.append(link);
      });
      nav.hidden = !nav.children.length;
    })();
  </script>
</article>
<?php elseif (empty($DP_Content->main_flag) || !empty($DP_Template->data_value->show_home_content)): ?>
<?php $tabrosHasFilters = $DP_Content->content_type === 'category' || $DP_Content->url === 'shop/search' || in_array((int) $DP_Content->id, [324,326,328,330,332,334], true) || isset($DP_Content->service_data['sp']); ?>
<?php if (!empty($DP_Content->service_data['article']) || !empty($DP_Content->service_data['manufacturer'])): ?><div id="ApiStoragesLogsContainer" class="apiStorages__logs tb-storage-logs"><div class="apiStorages__mainContent"><div class="apiStorages__title">Статистика опроса складов <small>(только для администраторов)</small></div><div class="apiStorages__listContainer"><ul id="apiStorages__list" class="listree apiStorages__list"></ul></div></div><button type="button" class="apiStorages__buttonContainer" onclick="showApiStoragesLogs()"><span class="apiStorages__buttonContent">Опрос складов</span></button></div><?php endif; ?>
<div class="tb-content-layout <?= $tabrosHasFilters ? 'tb-has-filters' : '' ?>"><?php if ($tabrosHasFilters): ?><button class="tb-mobile-filter-toggle uk-button uk-button-default" type="button" aria-controls="left_col" aria-expanded="false"><span class="fa fa-filter" aria-hidden="true"></span> Показать фильтры</button><?php endif; ?><aside id="left_col" class="tb-filters"><docpart type="module" name="left_menu" /><script>if(!document.getElementById('side_properties_widgets_div')){document.write('<div id="side_properties_widgets_div" class="side_properties_widgets_div"></div>')}</script></aside><div id="right_col" class="tb-page-main uk-card uk-card-default uk-animation-fade"><docpart type="module" name="bread_crumbs" /><docpart type="main" name="main" /></div></div>
<?php endif; ?>
<docpart type="module" name="bottom_panel" />
</div></main><?php require $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_pulse/footer.php'; ?>
<?php if (!empty($DP_Config->show_cookie)): ?><div id="cookie-message"><div class="cookie-inner"><p>Мы используем cookie. Это помогает сайту работать и улучшать сервис. Продолжая пользоваться сайтом, вы соглашаетесь с использованием cookie.</p><button class="btn btn-sm cookie-btn" type="button">Принять</button></div></div><?php endif; ?>
<?php if ((int) $DP_Content->id === 349): ?><link href="/content/general_pages/vin_zapros/hystmodal.min.css?v=<?= (int) $DP_Config->cache_version ?>" rel="stylesheet"><script src="/content/general_pages/vin_zapros/hystmodal.min.js?v=<?= (int) $DP_Config->cache_version ?>"></script><div class="hystmodal" id="vinModal" aria-hidden="true"><div class="hystmodal__wrap"><div class="hystmodal__window" role="dialog" aria-modal="true"><button data-hystclose class="hystmodal__close">Закрыть</button><div class="body_modal"><div class="text"><h4>Где найти?</h4><p>Госномер указан в свидетельстве о регистрации автомобиля (СТС), VIN — в СТС, ПТС и полисе ОСАГО.</p></div><div class="img"><img src="/content/general_pages/vin_zapros/vin.png" alt="Где найти VIN и госномер"></div></div></div></div></div><?php endif; ?>
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/modules/shop/multibutton/multi_button.php'; ?>
<div id="back-top"><a href="#top" aria-label="Наверх"><i class="fa fa-chevron-up" aria-hidden="true"></i></a></div>
<script src="/templates/assets/js/app.js?v=<?= (int) $DP_Config->cache_version ?>"></script>
</body></html>



