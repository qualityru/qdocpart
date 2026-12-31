<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/public_html/config.php';
$c = new DP_Config;
$db = new PDO("mysql:host=$c->host;dbname=$c->db;charset=utf8", $c->user, $c->password, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$source = $db->query("SELECT * FROM templates WHERE name='tabros_modern' AND is_frontend=1")->fetch(PDO::FETCH_ASSOC);
if (!$source) exit(1);
$fields = [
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
$defaults = array_replace($defaults, ['nav_color'=>'#153b52','accent_color'=>'#087f79','button_color'=>'#087f79','secondary_button_color'=>'#e3f0f0']);
$db->beginTransaction();
$id = $db->query("SELECT id FROM templates WHERE name='tabros_modern2' AND is_frontend=1 FOR UPDATE")->fetchColumn();
if (!$id) {
    $db->prepare("INSERT INTO templates (is_frontend,name,caption,positions,phone_support,tablet_support,`current`,data_structure,data_value) VALUES (1,'tabros_modern2','Tabros Modern 2 · UIkit',?,1,1,0,?,?)")->execute([$source['positions'],json_encode($structure,JSON_UNESCAPED_UNICODE),json_encode($defaults,JSON_UNESCAPED_UNICODE)]);
    $id=$db->lastInsertId();
}
$db->commit();
echo "Theme ID: $id\n";
