<?php
$tabrosBrands = [
 'Audi'=>'AU1587','BMW'=>'BMW202601','Cadillac'=>'GM_K201809','Chevrolet'=>'GM_C201809','Citroen'=>'CITROEN00','Dacia'=>'DACIA201910','Daewoo'=>'GM_D201809','Dodge'=>'DODGE202402','Fiat'=>'FFIAT84','Ford'=>'FORD202201',
 'GMC'=>'GM_G201809','Honda'=>'HONDA2017','Hyundai'=>'HYUNDAI202404','Infiniti'=>'INFINITI00','Isuzu'=>'ISUZU201702','Jaguar'=>'JAGUAR201701','Jeep'=>'JEEP202402','Kia'=>'KIA202404','Lancia'=>'LFIAT84','Land Rover'=>'LRE201412',
 'Lexus'=>'LEXUS00','Mazda'=>'MAZDA2020','Mercedes-Benz'=>'MB201810','Mini'=>'MINI202601','Mitsubishi'=>'MMC202601','Nissan'=>'NISSAN00','Opel'=>'GM_OP201809','Peugeot'=>'PEUGEOT00','Porsche'=>'PO799','Renault'=>'RENAULT201910',
 'Seat'=>'SE1113','Skoda'=>'SK1119','Smart'=>'MBS201810','SsangYong'=>'SY201502','Subaru'=>'SUBARU201802','Suzuki'=>'SUZUKI201905','Toyota'=>'TOYOTA00','Volkswagen'=>'VW1587','Volvo'=>'VOLVO201410','ZAZ'=>'ZAZ',
];
$tabrosCards = [
 ['/katalog-laximo?task=catalogs','Оригинальные каталоги','/templates/nero/assets/images/ucats/to.jpg'],
 ['/masla-i-avtohimiya','Масла и автохимия','/templates/nero/assets/images/ucats/oil.jpg'],
 ['/shiny','Шины','/templates/nero/assets/images/ucats/tires.jpg'],
 ['/diski','Диски','/templates/nero/assets/images/ucats/disks.jpg'],
 ['/shop/katalogi-ucats/avtoaksessuary','Аксессуары','/templates/nero/assets/images/ucats/accessories.jpg'],
 ['/shop/katalog-tovarov','Каталог товаров','/templates/nero/assets/images/ucats/bolts.jpg'],
];
?>
<section class="tb-home-slider" aria-label="Акции и предложения"><docpart type="module" name="slider_banner" /></section>
<?php
if (is_file($_SERVER['DOCUMENT_ROOT'] . '/api/EAcatalog/EAcatalog_index.php')) require $_SERVER['DOCUMENT_ROOT'] . '/api/EAcatalog/EAcatalog_index.php';
if (is_file($_SERVER['DOCUMENT_ROOT'] . '/api/UCatalog/ucatalog_index.php')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/api/UCatalog/ucatalog_index.php';
    ?>
    <script>
    (() => {
        const catalog = document.getElementById('UCatalog_container');
        if (!catalog) return;
        const update = () => {
            catalog.hidden = catalog.textContent.includes('UCatalog, ошибка:');
        };
        new MutationObserver(update).observe(catalog, {childList: true, subtree: true});
        update();
    })();
    </script>
    <?php
}
?>
<div class="tb-home-layout"><div><section class="tb-brand-box" aria-label="Марки автомобилей"><h2>Марки автомобилей</h2><div class="tb-brand-list">
<?php foreach ($tabrosBrands as $brand => $code): ?><a href="/katalog-laximo?<?= $tabrosEscape(http_build_query(['task'=>'catalog','c'=>$code,'ssd'=>'','spi2'=>'t'])) ?>"><?= $tabrosEscape($brand) ?></a><?php endforeach; ?>
<a class="tb-brand-all" href="/katalog-laximo?task=catalogs">Все марки →</a></div></section>
<div class="tb-banner uk-animation-fade"><div><strong><?= $tabrosEscape($tabrosThemeData->banner_title ?? 'Запчасти для вашего автомобиля') ?></strong><br><?= $tabrosEscape($tabrosThemeData->banner_subtitle ?? 'Поиск по VIN, госномеру и артикулу') ?></div><a href="/katalog-laximo?task=catalogs">Открыть каталог →</a></div>
<h2 class="tb-categories-title">Категории товаров</h2><div class="tb-cards" uk-scrollspy="cls: uk-animation-slide-bottom-small; target: > a; delay: 55"><?php foreach ($tabrosCards as [$url,$title,$image]): ?><a class="tb-card uk-card uk-card-default uk-card-hover" href="<?= $tabrosEscape($url) ?>"><img src="<?= $tabrosEscape($image) ?>" alt="" loading="lazy"><strong><?= $tabrosEscape($title) ?><span uk-icon="arrow-right"></span></strong></a><?php endforeach; ?></div></div>
<aside class="tb-info uk-card uk-card-default"><strong>Покупателям</strong><a href="/ob-oplate">Оплата заказа</a><a href="/o-dostavke">Доставка</a><a href="/o-vozvrate">Возврат товара</a></aside></div>
<?php
$tabrosNews = [];
$tabrosNewsQuery = $db_link->prepare('SELECT `id`, `value`, `time_created`, `description_tag`, `url` FROM `content` WHERE `parent` = ? ORDER BY `id` DESC LIMIT 4');
$tabrosNewsQuery->execute([311]);
$tabrosNews = $tabrosNewsQuery->fetchAll(PDO::FETCH_ASSOC) ?: [];
if ($tabrosNews): ?>
<section class="tb-news"><h2>Новости</h2><div class="tb-news-grid" uk-scrollspy="cls: uk-animation-fade; target: > a; delay: 60">
<?php foreach ($tabrosNews as $news): ?><a class="tb-news-card uk-card uk-card-default" href="/<?= $tabrosEscape($news['url'] ?? '') ?>"><strong><?= $tabrosEscape($news['value'] ?? '') ?></strong><span><?= $tabrosEscape($news['description_tag'] ?? '') ?></span><small><span class="fa fa-clock-o" aria-hidden="true"></span> <?= !empty($news['time_created']) ? date('d.m.Y', (int)$news['time_created']) : '' ?></small></a><?php endforeach; ?>
</div><a class="tb-news-more" href="/novosti">Все новости →</a></section>
<?php endif; ?>
<?php if (!empty($DP_Config->section_send_request) && is_file($_SERVER['DOCUMENT_ROOT'] . '/content/general_pages/vin_zapros/section_vin_request.php')): ?><div id="tb-vin-request"><?php require $_SERVER['DOCUMENT_ROOT'] . '/content/general_pages/vin_zapros/section_vin_request.php'; ?></div><?php endif; ?>
