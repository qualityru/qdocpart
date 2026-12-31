<?php
ob_start();
$supplier_dir = $_SERVER['DOCUMENT_ROOT'] . '/content/shop/docpart/suppliers_handlers/moskvorechie';
$sao_result = array(); //Результат работы API

//Данные склада
$api_key = $connection_options["api_key"];
$agreement_id = $connection_options["agreement_id"];
$delivery_addresses_id = $connection_options["delivery_addresses_id"];

//Данные позиции
$sao_state_object = json_decode($order_item["sao_state_object"], true);
$moskvorechie_order_id = $sao_state_object["order_id"];

try {
	$url = "https://api.moskvorechie.ru/v1/orders/list?order_numbers=" . $moskvorechie_order_id;

	$headers = [
		"X-API-Key: " . $api_key,
		"X-Agreement-ID: " . $agreement_id,
		"X-Filial-ID: " . $delivery_addresses_id,
		"Content-Type: application/json",
		"Accept: application/json"
	];

	var_dump($headers);

	// инициализация сеанса
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
	curl_setopt($ch, CURLOPT_HTTPHEADER, 0);
	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

	$curl_result = curl_exec($ch);
	$curl_info = curl_getinfo($ch);

	var_dump($curl_result);

	if ($curl_info["http_code"] == 200) {

		$moskvorechie_order_histori = json_decode($curl_result, true);
		$moskvorechie_order_status_id = $moskvorechie_order_histori["orders"][0]["status_code"];
		$moskvorechie_order_status_name = $moskvorechie_order_histori["orders"][0]["status"];

		$sao_message = "ID заказа: " . $moskvorechie_order_id . "<br> Статус заказа: " . $moskvorechie_order_status_name . "<br> Код статуса: " . $moskvorechie_order_status_id . "<br> Обновлено состояние: " . date("d.m.Y H:i:s", time());

		$update_query = $db_link->prepare('UPDATE `shop_orders_items` SET `sao_message` = :sao_message WHERE `id` = :id;');
		$update_query->bindValue(':sao_message', $sao_message);
		$update_query->bindValue(':id', $order_item["id"]);

		if (!$update_query->execute()) {
			$sao_result["status"] = false;
			$sao_result["message"] = "Обновление состояния успешно, но возникла ошибка при смене статуса";
		}

		$sao_result["status"] = true;
	} // ~if($result->success)
	else {
		$sao_result["status"] = false;
		$sao_result["message"] = "Ошибка обновления состояния";
	}
} catch (Exception $e) {
	$sao_result["status"] = false;
	$sao_result["message"] = $e->getMessage();
}

file_put_contents($supplier_dir . "/dump_update_state.log", ob_get_clean());
