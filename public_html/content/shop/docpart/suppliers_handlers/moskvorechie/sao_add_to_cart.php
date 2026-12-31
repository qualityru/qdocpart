<?php
ob_start();
$supplier_dir = $_SERVER['DOCUMENT_ROOT'] . '/content/shop/docpart/suppliers_handlers/moskvorechie';
$sao_result = array();

//Данные склада
$api_key = $connection_options["api_key"];
$agreement_id = $connection_options["agreement_id"];
$delivery_addresses_id = $connection_options["delivery_addresses_id"];

//Данные позиции
$t2_json_params = json_decode($order_item["t2_json_params"], true);
$gid = $t2_json_params["gid"]; //ID из прайса поставщика
$count_need = $order_item["count_need"]; //Кол-во

try {
	$url = "https://api.moskvorechie.ru/v1/cart/add";

	$headers = [
		"X-API-Key: " . $api_key,
		"X-Agreement-ID: " . $agreement_id,
		"X-Filial-ID: " . $delivery_addresses_id,
		"Content-Type: application/json",
		"Accept: application/json"
	];

	var_dump($headers);

	$postdata = json_encode(array(
		array(
			"gid" => "" . $gid . "",
			"quantity" => (int)$count_need,
			"comment" => "Order ID: " . $order_item["order_id"] . " Item ID: " . $order_item["id"]
		)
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

	var_dump($curl_result);

	$moskvorechie_cart = json_decode($curl_result, true);

	if ((int)$moskvorechie_cart["status"] == 1) {
		$moskvorechie_cart_item = array();

		foreach ($moskvorechie_cart["cart"] as $item) {
			if ($item["gid"] == $gid) {
				$moskvorechie_cart_item = $item;
				break;
			}
		}

		$moskvorechie_cart_item_id = $moskvorechie_cart_item["cart_position_id"];

		$sao_message = "ID позиции в корзине: " . $moskvorechie_cart_item_id . "<br> Добавлено в корзину: " . date("d.m.Y H:i:s", time());

		$sao_state_object = json_encode(array(
			"cart_position_id" => $moskvorechie_cart_item_id
		));

		//После данного действия SAO-состояние данной позиции должно получить id=6 (В корзине)
		$new_sao_state = 6;

		//Определяем, новый статус позиции, который должен быть автоматически назначен для нового состояния
		$new_status_query = $db_link->prepare("SELECT `status_id` FROM `shop_sao_states` WHERE `id` = ?;");
		$new_status_query->execute(array($new_sao_state));
		$new_status_record = $new_status_query->fetch();
		$new_status = $new_status_record["status_id"];
		if ($new_status > 0) {
			//Отправляем запрос на изменение статуса позиции
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $DP_Config->domain_path . "content/shop/protocol/set_order_item_status.php?initiator=2&orders_items=[" . $order_item_id . "]&status=" . $new_status . "&key=" . $DP_Config->tech_key);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_HEADER, 0);
			$curl_result = curl_exec($ch);
			curl_close($ch);
		}

		//Обновляем SAO-статус
		$update_query = $db_link->prepare('UPDATE `shop_orders_items` SET `sao_state` = :sao_state, `sao_message` = :sao_message, `sao_state_object` = :sao_state_object, `sao_robot` = :sao_robot WHERE `id` = :id;');
		$update_query->bindValue(':sao_state', $new_sao_state);
		$update_query->bindValue(':sao_message', $sao_message);
		$update_query->bindValue(':sao_robot', 3);
		$update_query->bindValue(':sao_state_object', $sao_state_object);
		$update_query->bindValue(':id', $order_item["id"]);

		if (! $update_query->execute()) {
			$error = "Позиция добавлена в корзину, но произошёл сбой при обновлении sao-статуса!";
			throw new Exception($error);
		}

		$sao_result["status"] = true;
	} else {
		$sao_result["status"] = false;
		$sao_result["message"] = "Ошибка добавления в корзину";
	}
} catch (Exception $e) {
	$sao_result["status"] = false;
	$sao_result["message"] = $e->getMessage();
}

file_put_contents($supplier_dir . "/dump_add_to_cart.log", ob_get_clean());
