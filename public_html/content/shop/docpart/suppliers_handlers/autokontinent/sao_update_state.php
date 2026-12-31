<?php

/*ini_set('error_reporting', E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);*/

/**
 */
ob_start();

$pathError		= $_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/suppliers_handlers/autokontinent/update_state.log";

// --------------------------------------------------------------------------------------
//0. Структура результата
$sao_result = array();

/*********************************************************
 * Выполнение действия 

 **********************************************************/

$sao_state_object = json_decode($order_item["sao_state_object"], true);
$basket_id = $sao_state_object['basket_id'];


$login = $connection_options["login"];
$password = $connection_options["password"];

$headers = array(
	'Content-Type: application/x-www-form-urlencoded',
	"Authorization: Basic " . base64_encode($login . ":" . $password)
);

echo "Headers:";
echo "\n";
echo "<pre>";
print_r($headers);
echo "</pre>";
echo "\n";

$statuses = array(
	1 => "Принят",
	2 => "Проверка кредитного лимита",
	3 => "Заблокирован, требует оплаты",
	4 => "В работе на складе",
	5 => "Отгружен",
	6 => "Отправлен заказ поставщику",
	7 => "Отказ поставщика",
	8 => "Поступил на склад",
	9 => "Отказ",
	10 => "Подтвержден поставщиком",
	11 => "Отправлен на аутпост",
	12 => "Прибыл на аутпост",
	13 => "Просроченный платёж",
	14 => "Выдан"
);

try {
	//1. Очищаем корзину перед добавлением позиции
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, "http://api.autokontinent.ru/v1/order/get.json");
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
	curl_setopt($ch, CURLOPT_HEADER, 0);
	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

	$response_get_orders = curl_exec($ch);
	$response_get_orders = json_decode($response_get_orders, true);
	curl_close($ch);

	echo "Get_orders:";
	echo "\n";
	echo "<pre>";
	print_r($response_get_orders);
	echo "</pre>";
	echo "\n";

	if (!empty($response_get_orders)) {
		foreach ($response_get_orders as $order) {
			if ($order["basket_id"] == $basket_id) {
				$status_id = $order["state"];
				$status_name = $statuses[$status_id];
				$current_date = date("d-m-Y H:i:s");
				$sao_message = "Номер заказа: <br />" . $order["order_id"] . "<br />Статус: " . $status_name . "<br />Обновлено: " . $current_date;
				$update_query = $db_link->prepare('UPDATE `shop_orders_items` SET `sao_message` = :sao_message WHERE `id` = :id;');
				$update_query->bindValue(':sao_message', $sao_message);
				$update_query->bindValue(':id', $order_item["id"]);


				if (!$update_query->execute()) {
					$sao_result["status"] = false;
					$sao_result["message"] = "Не удалось обновить состояние, обратитесь к инженеру Docpart";
				} else {
					$sao_result["status"] = true;
				}
			} // ~if($result->success)
		}
	} else {
		$sao_result["status"] = false;
		$sao_result["message"] = "Ошибка получения списка заказов!";
	}
} catch (Exception $e) {
	$sao_result["status"] = false;
	$sao_result["message"] = $e->getMessage();
}



$dump = ob_get_contents();
file_put_contents($pathError, $dump);
ob_end_clean();
