<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/public_html/config.php';
$c = new DP_Config;
$db = new PDO("mysql:host=$c->host;dbname=$c->db;charset=utf8", $c->user, $c->password, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$source = $db->query("SELECT * FROM templates WHERE name='tabros_modern2' AND is_frontend=1")->fetch(PDO::FETCH_ASSOC);
if (!$source) exit(1);
$fields = [
    ['page_color','Фон страницы','color'],
    ['text_color','Цвет текста','color'],
    ['header_color','Фон шапки','color'],
    ['footer_color','Фон подвала','color'],
    ['card_color','Фон карточек','color'],
    ['link_color','Цвет ссылок','color'],
    ['cover_image','Изображение баннера','image'],
    ['hero_action','Кнопка баннера','text'],
    ['search_hint','Подсказка в строке поиска','text'],
    ['request_label','Кнопка запроса по VIN','text'],
    ['featured_brands','Марки через запятую','text'],
    ['category_title','Заголовок категорий','text'],
    ['show_news','Показывать новости','checkbox'],
    ['footer_title','Заголовок подвала','text'],
    ['vk_url','ВКонтакте','text'],
    ['ok_url','Одноклассники','text'],
    ['telegram_url','Telegram','text'],
    ['logo_file','Логотип','image'],
    ['nav_color','Основной цвет и навигация','color'],
    ['accent_color','Дополнительный цвет и акценты','color'],
    ['button_color','Основные кнопки, поиск и корзина','color'],
    ['secondary_button_color','Дополнительные кнопки','color'],
    ['banner_title','Заголовок на главной','text'],
    ['banner_subtitle','Подзаголовок на главной','text'],
    ['message_header','Объявление','textarea'],
    ['show_home_content','Показывать содержимое главной страницы','checkbox'],
];
foreach (['catalog'=>'Каталог по авто','shop'=>'Товары','garage'=>'Гараж','orders'=>'Заказы','contacts'=>'Контакты'] as $name=>$title) {
    $fields[] = [$name.'_label', 'Меню · '.$title, 'text'];
    $fields[] = [$name.'_url', 'Путь · '.$title, 'text'];
}
foreach (['Оригинальные каталоги','Масла и автохимия','Шины','Диски','Аксессуары','Каталог товаров'] as $index=>$title) {
    $fields[] = ['tile_title_'.$index, 'Название · '.$title, 'text'];
    $fields[] = ['tile_image_'.$index, 'Фото · '.$title, 'image'];
    $fields[] = ['tile_url_'.$index, 'Путь · '.$title, 'text'];
}
$structure = [];
foreach ($fields as [$name,$caption,$type]) $structure[] = compact('name','caption','type');
$modex = $db->query("SELECT data_structure,data_value FROM templates WHERE name='modex' AND is_frontend=1")->fetch(PDO::FETCH_ASSOC);
$defaults = json_decode($source['data_value'],true) ?: [];
$modexValues = json_decode($modex['data_value'],true) ?: [];
foreach (json_decode($modex['data_structure'],true) as $field) {
    if (str_starts_with($field['name'],'pay_')) {
        $structure[] = $field;
        $defaults[$field['name']] = $modexValues[$field['name']] ?? 0;
    }
}
$defaults = array_replace($defaults, [
    'nav_color'=>'#101c33','accent_color'=>'#c4f64f','button_color'=>'#c4f64f','secondary_button_color'=>'#e6ecfa',
    'page_color'=>'#f4f6fa','text_color'=>'#142039','header_color'=>'#ffffff','footer_color'=>'#101c33',
    'card_color'=>'#ffffff','link_color'=>'#1743ab','show_news'=>1,
    'banner_title'=>'Запчасти для вашего автомобиля','banner_subtitle'=>'Поиск по VIN, госномеру и артикулу',
    'featured_brands'=>'Volkswagen, Toyota, Kia, Hyundai, BMW, Renault, Nissan, Ford',
    'hero_action'=>'Выбрать автомобиль','search_hint'=>'VIN, госномер, артикул или название',
    'request_label'=>'Запрос по VIN','category_title'=>'Категории товаров','footer_title'=>'Поможем подобрать запчасти'
]);
foreach ($structure as $field) $defaults[$field['name']] ??= '';
$db->beginTransaction();
$id = $db->query("SELECT id FROM templates WHERE name='tabros_pulse' AND is_frontend=1 FOR UPDATE")->fetchColumn();
if (!$id) {
    $db->prepare("INSERT INTO templates (is_frontend,name,caption,positions,phone_support,tablet_support,`current`,data_structure,data_value) VALUES (1,'tabros_pulse','Tabros Pulse · UIkit',?,1,1,0,?,?)")->execute([$source['positions'],json_encode($structure,JSON_UNESCAPED_UNICODE),json_encode($defaults,JSON_UNESCAPED_UNICODE)]);
    $id=$db->lastInsertId();
}
$positions = json_decode($source['positions'], true);
foreach (['slider_banner'=>'Баннеры на главной','header'=>'Дополнительная шапка','footer'=>'Дополнительный подвал'] as $name=>$caption) {
    if (!in_array($name, array_column($positions,'name'), true)) $positions[] = ['type'=>'module','name'=>$name,'caption'=>$caption];
}
$db->prepare("UPDATE templates SET positions=? WHERE id=?")->execute([json_encode($positions,JSON_UNESCAPED_UNICODE), $id]);
$db->commit();
echo "Theme ID: $id\n";



