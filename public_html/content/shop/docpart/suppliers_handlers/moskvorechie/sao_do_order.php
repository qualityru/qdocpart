<?php
ob_start();
$supplier_dir = $_SERVER['DOCUMENT_ROOT'] . '/content/shop/docpart/suppliers_handlers/moskvorechie';
$sao_result = array(); //Результат работы API

//Данные склада
$api_key = $connection_options["api_key"];
$agreement_id = $connection_options["agreement_id"];
$delivery_addresses_id = $connection_options["delivery_addresses_id"];
$delivery_term_id = $connection_options["delivery_term_id"];

//Данные позиции
$sao_state_object = json_decode($order_item["sao_state_object"], true);
$cart_position_id = $sao_state_object["cart_position_id"];

try {
	$url = "https://api.moskvorechie.ru/v1/orders";

	$headers = [
		"X-API-Key: " . $api_key,
		"X-Agreement-ID: " . $agreement_id,
		"X-Filial-ID: " . $delivery_addresses_id,
		"Content-Type: application/json",
		"Accept: application/json"
	];

	var_dump($headers);

	$postdata = json_encode(array(
		"delivery_term" => $delivery_term_id,
		"comment" => "Order ID: " . $order_item["order_id"] . " Item ID: " . $order_item["id"],
		"positions" => [$cart_position_id]
	));

	var_dump($postdata);

	// инициализация сеанса
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
	curl_setopt($ch, CURLOPT_HTTPHEADER, 0);
	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

	$curl_result = curl_exec($ch);

	$moskvorechie_order = json_decode($curl_result, true);

	if ((int)$moskvorechie_order["status"] == 1) {
		$moskvorechie_order_id = $moskvorechie_order["order"]["order_number"];
		$moskvorechie_order_status = $moskvorechie_order["order"]["status"];

		$sao_state_object = json_encode(array(
			"order_id" => $moskvorechie_order_id
		));
		$sao_message = "ID заказа: " . $moskvorechie_order_id . "<br> Статус заказа: " . $moskvorechie_order_status . "<br> Заказ создан " . date("d-m-Y H:i:s");

		//Меняем SAO-Состояние
		$new_sao_state = 2; //Состояние "Заказано"

		//Определяем, новый статус позиции, который должен быть автоматически назначен для нового состояния
		$new_status_query = $db_link->prepare('SELECT `status_id` FROM `shop_sao_states` WHERE `id` = :id;');
		$new_status_query->bindValue(':id', $new_sao_state);
		$new_status_query->execute();
		$new_status_record = $new_status_query->fetch();
		$new_status = $new_status_record["status_id"];
		if ((int)$new_status > 0) {
			//Отправляем запрос на изменение статуса позиции
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $DP_Config->domain_path . "content/shop/protocol/set_order_item_status.php?initiator=2&orders_items=[" . $order_item["id"] . "]&status=" . $new_status . "&key=" . urlencode($DP_Config->tech_key));
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_HEADER, 0);
			$curl_result = curl_exec($ch);
			curl_close($ch);
		}

		//Обновляем SAO-статус
		$update_query = $db_link->prepare('UPDATE `shop_orders_items` SET `sao_state` = :sao_state, `sao_message` = :sao_message, `sao_state_object` = :sao_state_object, `sao_robot` = :sao_robot WHERE `id` = :id;');
		$update_query->bindValue(':sao_state', $new_sao_state);
		$update_query->bindValue(':sao_message', $sao_message);
		$update_query->bindValue(':sao_robot', 2);
		$update_query->bindValue(':sao_state_object', $sao_state_object);
		$update_query->bindValue(':id', $order_item["id"]);

		if (! $update_query->execute()) {
			$sao_result["status"] = false;
			$sao_result["message"] = "Заказ создан, но при обновлении SAO-состояния возникли ошибки, обратитесь к инженеру поддрежки";
		}

		$sao_result["status"] = true;
	} // ~if($result->success)
	else {
		$sao_result["status"] = false;
		$sao_result["message"] = "Ошибка оформления заказа";
	}
} catch (Exception $e) {
	$sao_result["status"] = false;
	$sao_result["message"] = $e->getMessage();
}

file_put_contents($supplier_dir . "/dump_do_order.log", ob_get_clean());
