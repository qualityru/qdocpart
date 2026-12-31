<?php
$tabrosBrands = require __DIR__ . '/brands.php';
$tabrosCards = [
 ['/katalog-laximo?task=catalogs','Оригинальные каталоги','/templates/tabros_pulse/assets/categories/to-blue.jpg'],
 ['/masla-i-avtohimiya','Масла и автохимия','/templates/tabros_pulse/assets/categories/oil-blue.jpg'],
 ['/shiny','Шины','/templates/tabros_pulse/assets/categories/tires-blue.jpg'],
 ['/diski','Диски','/templates/tabros_pulse/assets/categories/disks-blue.jpg'],
 ['/shop/katalogi-ucats/avtoaksessuary','Аксессуары','/templates/tabros_pulse/assets/categories/accessories-blue.jpg'],
 ['/shop/katalog-tovarov','Каталог товаров','/templates/tabros_pulse/assets/categories/bolts-blue.jpg'],
];
?>
<?php
$cover = $settings->cover_image ?? '';
if (!is_string($cover) || !str_starts_with($cover, '/') || str_starts_with($cover, '//')) {
    $cover = '/templates/tabros_pulse/assets/car.png';
}
$featured = array_map('trim', explode(',', ($settings->featured_brands ?? null) ?: 'Volkswagen, Toyota, Kia, Hyundai, BMW, Renault, Nissan, Ford'));
$featured = array_intersect_key($tabrosBrands, array_flip($featured));
?>
<section class="pulse-hero uk-card uk-card-secondary uk-overflow-hidden">
  <img class="pulse-cover" src="<?= $tabrosEscape($cover) ?>" alt=""<?php if ($cover === '/templates/tabros_pulse/assets/car.png'): ?>
    style="width:100%;object-position:right center;mask-image:none"
  <?php endif; ?>>
  <div class="pulse-copy uk-animation-slide-left-small">
    <h1><?= $tabrosEscape(($settings->banner_title ?? null) ?: 'Запчасти для вашего автомобиля') ?></h1>
    <p><?= $tabrosEscape(($settings->banner_subtitle ?? null) ?: 'Поиск по VIN, госномеру и артикулу') ?></p>
    <a class="uk-button uk-button-primary" href="<?= $tabrosEscape($navigation[0][2]) ?>"><?= $tabrosEscape(($settings->hero_action ?? null) ?: 'Выбрать автомобиль') ?> <span uk-icon="arrow-right"></span></a>
  </div>
</section>
<section class="pulse-brands uk-card uk-card-default uk-card-body">
  <div class="uk-flex uk-flex-wrap uk-flex-middle">
    <?php foreach ($featured as $brand => $catalog): ?>
      <a class="uk-button uk-button-default" href="/katalog-laximo?<?= $tabrosEscape(http_build_query(['task'=>'catalog','c'=>$catalog['code'],'ssd'=>'','spi2'=>$catalog['spi2']])) ?>"><?= $tabrosEscape($brand) ?></a>
    <?php endforeach; ?>
    <button class="uk-button uk-button-secondary" type="button" aria-controls="all-brands" uk-toggle="target: #all-brands; animation: uk-animation-slide-top-small; duration: 250">Все марки <span uk-icon="chevron-down"></span></button>
  </div>
  <div id="all-brands" hidden class="uk-margin-top uk-child-width-1-2 uk-child-width-1-3@s uk-child-width-1-4@m uk-child-width-1-6@l uk-grid-small uk-grid-match" uk-grid>
    <?php foreach ($tabrosBrands as $brand => $catalog): ?>
      <div>
        <a class="pulse-brand uk-card uk-card-default uk-card-hover uk-flex uk-flex-middle uk-flex-between" href="/katalog-laximo?<?= $tabrosEscape(http_build_query(['task'=>'catalog','c'=>$catalog['code'],'ssd'=>'','spi2'=>$catalog['spi2']])) ?>">
          <span><?= $tabrosEscape($brand) ?></span>
          <span uk-icon="icon: arrow-right; ratio: 0.85" aria-hidden="true"></span>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<section class="uk-margin-large-top">
  <h2 class="uk-heading-small"><?= $tabrosEscape(($settings->category_title ?? null) ?: 'Категории товаров') ?></h2>
  <div class="uk-child-width-1-2 uk-child-width-1-3@m uk-grid-small uk-grid-match" uk-grid uk-scrollspy="cls: uk-animation-slide-bottom-small; target: > div; delay: 55">
    <?php foreach ($tabrosCards as $i => [$url,$title,$image]): ?>
      <?php
      $target = $settings->{'tile_url_'.$i} ?? '';
      if (preg_match('~^/(?![/\\\\])[^\\s]*$~D', $target)) $url = $target;
      ?>
      <div><a class="pulse-tile uk-card uk-card-default uk-card-hover uk-transition-toggle uk-overflow-hidden" href="<?= $tabrosEscape($url) ?>">
        <?php $customImage = $settings->{'tile_image_'.$i} ?? ''; ?>
        <div class="pulse-tile-art<?= $customImage ? ' pulse-tile-custom' : '' ?>">
          <img class="uk-transition-scale-up uk-transition-opaque" src="<?= $tabrosEscape($customImage ?: $image) ?>" alt="" loading="lazy">
        </div>
        <strong class="uk-flex uk-flex-between uk-flex-middle"><?= $tabrosEscape(($settings->{'tile_title_'.$i} ?? null) ?: $title) ?><span uk-icon="arrow-right"></span></strong>
      </a></div>
    <?php endforeach; ?>
  </div>
</section>
<section class="tb-home-slider uk-margin-top" aria-label="Акции и предложения"><docpart type="module" name="slider_banner" /></section>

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
<?php if (!empty($settings->show_news)): ?>
<?php
$tabrosNews = [];
$tabrosNewsQuery = $db_link->prepare('SELECT `id`, `value`, `time_created`, `description_tag`, `url` FROM `content` WHERE `parent` = ? ORDER BY `id` DESC LIMIT 3');
$tabrosNewsQuery->execute([311]);
$tabrosNews = $tabrosNewsQuery->fetchAll(PDO::FETCH_ASSOC) ?: [];
if ($tabrosNews): ?>
<section class="uk-margin-large-top">
  <div class="uk-flex uk-flex-between uk-flex-middle uk-margin-bottom">
    <h2 class="uk-heading-small uk-margin-remove">Новости</h2>
    <a class="uk-button uk-button-text" href="/novosti">Все новости <span uk-icon="arrow-right"></span></a>
  </div>
  <div class="pulse-news uk-grid-small uk-grid-match uk-child-width-1-1 uk-child-width-expand@m" uk-grid uk-scrollspy="cls: uk-animation-slide-bottom-small; target: > div; delay: 65">
    <?php foreach ($tabrosNews as $news): ?>
      <div>
        <a class="uk-card uk-card-default uk-card-body uk-card-hover uk-flex uk-flex-column" href="/<?= $tabrosEscape($news['url'] ?? '') ?>">
          <?php if (!empty($news['time_created'])): ?>
            <time class="uk-flex uk-flex-middle" datetime="<?= date('Y-m-d', (int)$news['time_created']) ?>">
              <span uk-icon="icon: calendar; ratio: 0.8"></span><?= date('d.m.Y', (int)$news['time_created']) ?>
            </time>
          <?php endif; ?>
          <h3 class="uk-card-title"><?= $tabrosEscape($news['value'] ?? '') ?></h3>
          <p><?= $tabrosEscape($news['description_tag'] ?? '') ?></p>
          <span class="pulse-read uk-flex uk-flex-between uk-flex-middle">Читать новость <span uk-icon="arrow-right"></span></span>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>



<?php endif; ?>
<?php if (!empty($DP_Config->section_send_request) && is_file($_SERVER['DOCUMENT_ROOT'] . '/content/general_pages/vin_zapros/section_vin_request.php')): ?><div id="tb-vin-request"><?php require $_SERVER['DOCUMENT_ROOT'] . '/content/general_pages/vin_zapros/section_vin_request.php'; ?></div><?php endif; ?>



