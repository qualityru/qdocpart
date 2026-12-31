<?php

/*ini_set('error_reporting', E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);*/


// *************************************************************************/

//Подключение к БД
try {
	$db_link_pdo = new PDO('mysql:host=' . $DP_Config->host . ';dbname=' . $DP_Config->db, $DP_Config->user, $DP_Config->password);
} catch (PDOException $e) {
	exit("No DB connect");
}
$db_link_pdo->query("SET NAMES utf8;");

ob_start();

$pathError		= $_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/suppliers_handlers/adeo/UPD_STATE.log";

//Структура результата 
$sao_result = array();
$sao_result_message = '';

// *************************************************************************

$login = $connection_options["login"];
$password = $connection_options["password"];

// *************************************************************************

$state_object = json_decode($order_item["sao_state_object"], true);
$state_order_item = $state_object["detail"]["orderPositions"];


$xml = '<?xml version="1.0" encoding="UTF-8" ?>
         <message>
           <param>
           <action>getOrderHistory</action>
          <login>' . $login . '</login>
          <password>' . $password . '</password>
          <id>' . $state_order_item['id'] . '</id>
          </param>
        </message>';


echo "<pre>";
echo date('Y-m-d H:i:s');
echo "</pre>";
echo "</br>";
echo "Параметры";
echo "</br>";
echo "<pre>";
print_r($xml);
echo "</pre>";
echo "</br>";


$data = array('xml' => $xml);
$address = "http://adeo.pro/pricedetals2.php";
$ch = curl_init($address);
curl_setopt($ch, CURLOPT_HEADER, 0);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
$result = curl_exec($ch);

// *************************************************************************

$xml = simplexml_load_string($result);
$json = json_encode($xml);
$result = json_decode($json, true);


echo "Результат";
echo "</br>";
echo "<pre>";
print_r($result);
echo "</pre>";
echo "</br>";


if (isset($result['detail']['err']) && !empty($result['detail']['err'])) {

	$sao_result["status"] = false;
	$sao_result["message"] = "Ошибка запроса. " . $result['detail']['err'];

} else {

	$order_result = $result['detail']['history'];

	$date = date("d-m-Y H:i:s");

	$order_result_history = $order_result['items'];

	$sao_message = "ID позиции заказа: {$order_result['id']}<br /> Обновлено: {$date}<br /> {$order_result_history['action'][0]} от<br /> {$order_result_history['stamp'][0]}";

	$update_query = $db_link_pdo->prepare('UPDATE `shop_orders_items` SET `sao_message` = :sao_message WHERE `id` = :id;');
	$update_query->bindValue(':sao_message', $sao_message);
	$update_query->bindValue(':id', $order_item["id"]);

	if (!$update_query->execute()) {
		$sao_result_message .= "Не удалось обновить состояние для позиции ID{$order_item['id']}, обратитесь к инженеру Docpart. ";
	}

	$sao_result["status"] = true;
	$sao_result["message"] = $sao_result_message;
}

//Лог
$dump = ob_get_contents();
file_put_contents($pathError, $dump, FILE_APPEND);
ob_end_clean();
