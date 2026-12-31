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
<link rel="icon" href="/favicon.ico"><link href="/templates/assets/css/bootstrap-3.3.6.min.css" rel="stylesheet"><link href="/templates/assets/css/fontawesome-4.5.0.min.css" rel="stylesheet"><link href="/lib/jQuery_ui/jquery-ui.min.css" rel="stylesheet"><link href="/lib/Lightbox/css/lightbox.css" rel="stylesheet"><link href="/templates/assets/plugins/slidebars/slidebars.css" rel="stylesheet"><link href="/templates/assets/plugins/fancyapps/fancybox/fancybox.css" rel="stylesheet"><link href="/templates/assets/plugins/listree/listree.min.css" rel="stylesheet"><link href="/templates/assets/plugins/swiper/swiper-8.4.7.bundle.min.css" rel="stylesheet"><link href="/templates/assets/css/common.css" rel="stylesheet"><link href="/templates/assets/css/app.css" rel="stylesheet"><link href="/templates/assets/css/catalogue.css" rel="stylesheet"><link rel="stylesheet" href="/templates/tabros_modern2/assets/uikit.css"><link rel="stylesheet" href="/templates/tabros_modern2/assets/theme.css?v=1"><link rel="stylesheet" href="/templates/tabros_modern2/assets/modern.css?v=7">
<link rel="canonical" href="<?= htmlspecialchars($tabrosCanonical, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<script src="/templates/assets/js/jquery-2.1.4.min.js"></script><script src="/templates/assets/js/bootstrap-3.3.6.min.js"></script><script src="/lib/jQuery_ui/jquery-ui.min.js"></script><script src="/lib/Lightbox/js/lightbox.js"></script><script src="/templates/assets/plugins/swiper/swiper-8.4.7.bundle.min.js"></script><script src="/templates/assets/plugins/fancyapps/fancybox/fancybox.umd.js"></script><script src="/templates/assets/plugins/listree/listree.umd.min.js"></script><script src="/templates/assets/js/slidebars-0.10.3.min.js"></script>
<?php require $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_modern2/style.php'; ?><docpart type="head" name="head" /><?php require_once $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_modern2/schema.php'; ?>
<script src="/templates/tabros_modern2/assets/uikit.min.js"></script>
<script src="/templates/tabros_modern2/assets/uikit-icons.min.js"></script>
<link rel="stylesheet" href="/templates/tabros_modern2/assets/footer.css?v=1"></head><body class="tb-modern2"><?php require $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_modern2/header.php'; ?>
<main class="tb-body"><div class="tb-wrap">
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/content/general/actions_alert.php'; ?>
<?php if (!empty($DP_Template->data_value->message_header)): ?><section class="tb-announcement"><strong><span class="fa fa-bullhorn" aria-hidden="true"></span> Объявление</strong><div><?= $DP_Template->data_value->message_header ?></div></section><?php endif; ?>
<?php if (!empty($DP_Content->main_flag)) require $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_modern2/home.php'; ?>
<?php if (empty($DP_Content->main_flag) || !empty($DP_Template->data_value->show_home_content)): ?>
<?php $tabrosHasFilters = $DP_Content->content_type === 'category' || $DP_Content->url === 'shop/search' || in_array((int) $DP_Content->id, [324,326,328,330,332,334], true) || isset($DP_Content->service_data['sp']); ?>
<?php if (!empty($DP_Content->service_data['article']) || !empty($DP_Content->service_data['manufacturer'])): ?><div id="ApiStoragesLogsContainer" class="apiStorages__logs tb-storage-logs"><div class="apiStorages__mainContent"><div class="apiStorages__title">Статистика опроса складов <small>(только для администраторов)</small></div><div class="apiStorages__listContainer"><ul id="apiStorages__list" class="listree apiStorages__list"></ul></div></div><button type="button" class="apiStorages__buttonContainer" onclick="showApiStoragesLogs()"><span class="apiStorages__buttonContent">Опрос складов</span></button></div><?php endif; ?>
<div class="tb-content-layout <?= $tabrosHasFilters ? 'tb-has-filters' : '' ?>"><?php if ($tabrosHasFilters): ?><button class="tb-mobile-filter-toggle" type="button" aria-controls="left_col" aria-expanded="false"><span class="fa fa-filter" aria-hidden="true"></span> Показать фильтры</button><?php endif; ?><aside id="left_col" class="tb-filters"><docpart type="module" name="left_menu" /><script>if(!document.getElementById('side_properties_widgets_div')){document.write('<div id="side_properties_widgets_div" class="side_properties_widgets_div"></div>')}</script></aside><div id="right_col" class="tb-page-main"><docpart type="module" name="bread_crumbs" /><docpart type="main" name="main" /></div></div>
<?php endif; ?>
<docpart type="module" name="bottom_panel" />
</div></main><?php require $_SERVER['DOCUMENT_ROOT'] . '/templates/tabros_modern2/footer.php'; ?>
<?php if (!empty($DP_Config->show_cookie)): ?><div id="cookie-message"><div class="cookie-inner"><p>Мы используем cookie. Это помогает сайту работать и улучшать сервис. Продолжая пользоваться сайтом, вы соглашаетесь с использованием cookie.</p><button class="btn btn-sm cookie-btn" type="button">Принять</button></div></div><?php endif; ?>
<?php if ((int) $DP_Content->id === 349): ?><link href="/content/general_pages/vin_zapros/hystmodal.min.css?v=<?= (int) $DP_Config->cache_version ?>" rel="stylesheet"><script src="/content/general_pages/vin_zapros/hystmodal.min.js?v=<?= (int) $DP_Config->cache_version ?>"></script><div class="hystmodal" id="vinModal" aria-hidden="true"><div class="hystmodal__wrap"><div class="hystmodal__window" role="dialog" aria-modal="true"><button data-hystclose class="hystmodal__close">Закрыть</button><div class="body_modal"><div class="text"><h4>Где найти?</h4><p>Госномер указан в свидетельстве о регистрации автомобиля (СТС), VIN — в СТС, ПТС и полисе ОСАГО.</p></div><div class="img"><img src="/content/general_pages/vin_zapros/vin.png" alt="Где найти VIN и госномер"></div></div></div></div></div><?php endif; ?>
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/modules/shop/multibutton/multi_button.php'; ?>
<div id="back-top"><a href="#top" aria-label="Наверх"><i class="fa fa-chevron-up" aria-hidden="true"></i></a></div>
<script src="/templates/assets/js/app.js?v=<?= (int) $DP_Config->cache_version ?>"></script>
</body></html>
