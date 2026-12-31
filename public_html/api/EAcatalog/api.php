<?php
/*
API EAcatalog

1. Закинуть папку в /api
2. Выполнить SQL для добавления настроки в профиль склада:

UPDATE `shop_storages_interfaces_types` SET `connection_options` = '[{\"name\":\"login\",\"type\":\"text\",\"caption\":\"Логин\"},{\"name\":\"password\",\"type\":\"text\",\"caption\":\"Пароль\"},{\"name\":\"token\",\"type\":\"text\",\"caption\":\"Token - Не заполнять, будет заполнено автоматически\"},{\"name\":\"expires\",\"type\":\"text\",\"caption\":\"Expires - Не заполнять, будет заполнено автоматически\"},{\"name\":\"view_sh\",\"type\":\"checkbox\",\"caption\":\"Показывать б/у в проценке\"},{\"name\":\"probability\",\"type\":\"text\",\"caption\":\"Вероятность поставки в %\"},{\"name\":\"color\",\"type\":\"color\",\"caption\":\"Цвет\"},{\"name\":\"EAcatalog_active\",\"type\":\"checkbox\",\"caption\":\"Отображать каталог Б.У. запчастей - на главной странице сайта\"}, {\"name\":\"EAcatalog_active_for_admin\",\"type\":\"checkbox\",\"caption\":\"Отображать каталог Б.У. запчастей - только администратору\"}, {\"name\":\"EAcatalog_active_for_user\",\"type\":\"checkbox\",\"caption\":\"Отображать каталог Б.У. запчастей - только зарегистрированным\"}, {\"name\":\"type_show_car\",\"type\":\"checkbox\",\"caption\":\"Отображать блок легковые\"}, {\"name\":\"type_show_truck\",\"type\":\"checkbox\",\"caption\":\"Отображать блок грузовые\"}, {\"name\":\"EAcatalog_show_images_icons\",\"type\":\"checkbox\",\"caption\":\"Отображать картинки в блоках марки, модели, категории и тд.\"}, {\"name\":\"EAcatalog_show_big_images_product\",\"type\":\"checkbox\",\"caption\":\"Отображать большие картинки товаров\"}]' WHERE `shop_storages_interfaces_types`.`handler_folder` = 'euroauto';

*/


/*
$f = fopen('log.txt', 'a');
fwrite($f, $_POST['request_object']."\n\n\n\n");
*/
//$_POST['request_object'] = '{"action":"get_marks","type":"truck"}';



$request_object = json_decode($_POST['request_object'], true);

// Проверка робота
if((int)$_COOKIE["EAcatalog"] !== 1){
	exit;
}
if(empty($request_object)){
	exit;
}

// Константа доступа
define("_EAcatalog_", "1");





// Запрос к API
function GET_curl($sub_url)
{
	global $token, $admin_id;
	
	$curl = curl_init();
	curl_setopt($curl, CURLOPT_URL, 'https://whls.euroauto.ru/api'.$sub_url);
	curl_setopt($curl, CURLOPT_HTTPHEADER, array("Authorization: Bearer ".$token, "Accept: application/json"));
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($curl, CURLOPT_POST, false);
	curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 15); 
	curl_setopt($curl, CURLOPT_TIMEOUT, 15);
	curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
	curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
	$curl_result = curl_exec($curl);
	curl_close($curl);
	
	$result = json_decode($curl_result, true);
	
	// Если смотрит администратор и есть какие то сообщения в результате от поставщика показываем
	if($admin_id > 0)
	{
		if(!empty($result['messages']))
		{
			echo '<b>Этот блок виден только Администратору, в нем отображаются предупреждения полученные от поставщика, при их наличии.</b>';
			echo '<pre style="max-height: 300px; overflow: auto;">';
			var_dump($result['messages']);
			echo '</pre>';
		}
	}
	
	return $curl_result;
}





// Конфигурация сайта
require_once($_SERVER["DOCUMENT_ROOT"]."/config.php");
$DP_Config = new DP_Config;

//Подключение к БД
try
{
	$db_link = new PDO('mysql:host='.$DP_Config->host.';dbname='.$DP_Config->db, $DP_Config->user, $DP_Config->password);
}
catch (PDOException $e) 
{
	exit("No DB connect");
}
$db_link->query("SET NAMES utf8;");

//Для работы с пользователем
require_once($_SERVER["DOCUMENT_ROOT"]."/content/users/dp_user.php");
$user_id = DP_User::getUserId();
$admin_id = DP_User::getAdminId();

$userProfile = DP_User::getUserProfile();//Профиль пользователя
$group_id = $userProfile["groups"][0];//Первая группа пользователя





// ...............................................................................................................

// Настройки

$EAcatalog_active = true;// Отображать каталог
$EAcatalog_active_for_admin = false;// Отображать каталог только администратору
$EAcatalog_active_for_user = false;// Отображать каталог только зарегистрированным

$EAcatalog_show_images_icons = true;// Отображать иконки в блоках марки, модели, категории и тд.
$EAcatalog_show_big_images_product = true;// Отображать большие картинки товаров

$type_show_car = true;// Отображать легковые
$type_show_truck = true;// Отображать грузовые
$type_show_moto = false;// Отображать мотоциклы

$big_popular_car = array('Audi','BMW','Chevrolet','Ford','Hyundai','Kia','Mercedes Benz','Mitsubishi','Renault','Skoda','Toyota','VW');// Большие иконки марок над основным списком
$big_popular_truck = array('FAW', 'Daewoo', 'Hyundai', 'Volvo', 'Mitsubishi');// Большие иконки марок над основным списком

$popular_car = array('Audi','BMW','Chery','Chevrolet','Citroen','Datsun','Ford','Hyundai','Kia','Lexus','Mazda','Mercedes Benz','Mitsubishi','Nissan','Opel','Peugeot','Renault','Skoda','Toyota','VW');// Популярные легковые
$popular_truck = array();// Популярные грузовые
$popular_moto = array();// Популярные мотоциклы

$filter_car = array();// Скрытые марки легковые
$filter_truck = array();// Скрытые марки грузовые
$filter_moto = array();// Скрытые марки мотоциклы

$host = '';
$login = '';
$password = '';
$token = '';
$expires = '';
$storage_id = '';



// Запрашиваем настройки подключения со склада
$query = $db_link->prepare("SELECT * FROM `shop_storages` WHERE `interface_type` IN(SELECT `id` FROM `shop_storages_interfaces_types` WHERE `handler_folder` = 'euroauto');");
$query->execute();
while($record = $query->fetch())
{
	if(!empty($record['connection_options']))
	{
		$connection_options = json_decode($record['connection_options'], true);
		
		if($connection_options['EAcatalog_active'] == 1)
		{
			$login = $connection_options['login'];
			$password = $connection_options['password'];
			$token = $connection_options['token'];
			$expires = $connection_options['expires'];
			
			$storage_id = $record['id'];
			
			$EAcatalog_active = (bool) $connection_options['EAcatalog_active'];
			$EAcatalog_active_for_admin = (bool) $connection_options['EAcatalog_active_for_admin'];
			$EAcatalog_active_for_user = (bool) $connection_options['EAcatalog_active_for_user'];
			$EAcatalog_show_images_icons = (bool) $connection_options['EAcatalog_show_images_icons'];
			$EAcatalog_show_big_images_product = (bool) $connection_options['EAcatalog_show_big_images_product'];
			$type_show_car = (bool) $connection_options['type_show_car'];
			$type_show_truck = (bool) $connection_options['type_show_truck'];
			break;
		}
	}
}





// Отображать каталог
if($EAcatalog_active == false){
	exit;
}
// Отображать каталог только администратору
if($EAcatalog_active_for_admin == true && $admin_id <= 0){
	exit;
}
// Отображать каталог только зарегистрированным
if($EAcatalog_active_for_user == true && $user_id <= 0){
	exit;
}



// Если токен устарел нужно запросить новый
if(empty($token) || $expires < (time()+120))
{
	//Получение токена для авторизации
	
	$postdata = http_build_query(
		array(
			'login' => $login,
			'password' => $password
		)
	);//Аргументы
	
	$curl = curl_init();
	curl_setopt($curl, CURLOPT_URL, "https://whls.euroauto.ru/api/auth");
	curl_setopt($curl, CURLOPT_HTTPHEADER, array("Accept: application/json"));
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($curl, CURLOPT_POST, true);
	curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 20); 
	curl_setopt($curl, CURLOPT_TIMEOUT, 20);
	curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
	curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
	curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
	$curl_result = curl_exec($curl);
	curl_close($curl);
	
	$data = json_decode($curl_result, true);
	$token = $data['data']['token'];
	$expires = $data['data']['expires'];
	
	if(!empty($token) && !empty($expires))
	{
		$storage_query = $db_link->prepare('SELECT `connection_options` FROM `shop_storages` WHERE `id` = ?;');
		$storage_query->execute( array($storage_id) );
		$storage_record = $storage_query->fetch();
		$connection_options = json_decode($storage_record['connection_options'], true);
		if(!empty($connection_options)){
			$connection_options['token'] = $token;
			$connection_options['expires'] = $expires;
			$connection_options = json_encode($connection_options);
			if(!empty($connection_options)){
				$storage_query = $db_link->prepare('UPDATE `shop_storages` SET `connection_options` = ? WHERE `id` = ?;');
				$storage_query->execute( array($connection_options, $storage_id) );
			}
		}
	}
}

// ...............................................................................................................





// Если тип ТС не передан в запросе то выбираем один из доступных для отображения согласно настройкам
if(empty($request_object['type'])){
	if($type_show_car){
		$request_object['type'] = 'car';
	}
}
if(empty($request_object['type'])){
	if($type_show_truck){
		$request_object['type'] = 'truck';
	}
}
if(empty($request_object['type'])){
	if($type_show_moto){
		$request_object['type'] = 'moto';
	}
}





if(!empty($token))
{
	require_once($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/".$request_object['action'].".php");
}


?>