<?php
/** Начало общей страницы каталога Laximo для темы TABROS. */
require_once $_SERVER['DOCUMENT_ROOT'] . '/content/users/dp_user.php';
$user_session = DP_User::getUserSession();
require_once $_SERVER['DOCUMENT_ROOT'] . '/content/shop/docpart/search_strs_for_inputs.php';
$customer_office_info = [];
try {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/content/shop/order_process/get_customer_offices.php';
    if (!empty($customer_offices[0])) {
        $officeQuery = $db_link->prepare('SELECT * FROM `shop_offices` WHERE `id` = ?');
        $officeQuery->execute([$customer_offices[0]]);
        $customer_office_info = $officeQuery->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable $e) { $customer_office_info = []; }
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Каталог автозапчастей</title><link rel="icon" href="/favicon.ico"><link rel="stylesheet" href="/templates/assets/css/bootstrap-3.3.6.min.css"><link rel="stylesheet" href="/templates/assets/css/fontawesome-4.5.0.min.css"><link rel="stylesheet" href="/templates/assets/css/common.css"><link rel="stylesheet" href="/templates/assets/css/app.css"><link rel="stylesheet" href="/templates/assets/css/catalogue.css"><link rel="stylesheet" href="/templates/tabros_modern2/assets/uikit.css"><link rel="stylesheet" href="/templates/tabros_modern2/assets/theme.css?v=1"><link rel="stylesheet" href="/templates/tabros_modern2/assets/modern.css?v=6"><script src="/templates/assets/js/jquery-2.1.4.min.js"></script><script src="/templates/assets/js/bootstrap-3.3.6.min.js"></script><?php require __DIR__ . '/style.php'; ?><docpart type="head" name="head" /><?php require_once __DIR__ . '/schema.php'; ?><link rel="stylesheet" href="/templates/tabros_modern2/assets/footer.css?v=1"></head><body class="tb-modern2"><?php require __DIR__ . '/header.php'; ?><main class="tb-body"><div class="tb-wrap"><div class="tb-laximo">
