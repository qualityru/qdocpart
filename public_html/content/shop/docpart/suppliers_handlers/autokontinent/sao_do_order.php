<?php

/*ini_set('error_reporting', E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);*/


/**
SAO
Действие: Заказать

Данный скрипт выполняется в контексте:
- либо ajax_exec_action.php (выполнение действия по нажатию кнопки)
- либо в контексте скрипта робота

ВЫВОД ДАМПА БУФФЕРИЗИРУЕТСЯ И ПИШЕТСЯ В ФАЙЛ $pathError
 */
ob_start();

$pathError		= $_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/suppliers_handlers/autokontinent/DO_ORDER.log";

// --------------------------------------------------------------------------------------
//0. Структура результата
$sao_result = array();

/*********************************************************
 * Выполнение действия 

 **********************************************************/

$t2_json_params = json_decode($order_item["t2_json_params"], true);

$part_id = $t2_json_params["part_id"];
$warehouse_id = $t2_json_params["warehouse_id"];
$quantity = $order_item["count_need"];
$comment = "ID:" . $order_item["id"];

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
echo "URL:";
echo "\n";
echo "<pre>";
echo "http://api.autokontinent.ru/v1/basket/add.json?part_id=" . $part_id . "&warehouse_id=" . $warehouse_id . "&quantity=" . $quantity . "&comment=" . $comment;
echo "</pre>";
echo "\n";

try {
	//1. Очищаем корзину перед добавлением позиции
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, "http://api.autokontinent.ru/v1/basket/clear.json");
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
	curl_setopt($ch, CURLOPT_HEADER, 0);
	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

	$response_delete_cart = curl_exec($ch);
	$response_delete_cart = json_decode($response_delete_cart, true);
	curl_close($ch);

	//Удачный запрос на удаление
	if ($response_delete_cart["status"] == "OK") {
		//2. Добавляем позицию в корзину
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, "http://api.autokontinent.ru/v1/basket/add.json?part_id=" . $part_id . "&warehouse_id=" . $warehouse_id . "&quantity=" . $quantity . "&comment=" . $comment);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
		curl_setopt($ch, CURLOPT_HEADER, 0);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

		$response_add_to_cart = curl_exec($ch);
		$response_add_to_cart = json_decode($response_add_to_cart, true);
		curl_close($ch);

		echo "Add_to_cart: ";
		echo "\n";
		echo "<pre>";
		print_r($response_add_to_cart);
		echo "</pre>";
		echo "\n";

		//Удачное добавление в корзину
		if ($response_add_to_cart["status"] == "OK") {
			$basket_id = $response_add_to_cart["basket_id"];

			//3. Создание заказа из корзины
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, "http://api.autokontinent.ru/v1/basket/order.json");
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
			curl_setopt($ch, CURLOPT_HEADER, 0);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

			$response_do_order = curl_exec($ch);
			$response_do_order = json_decode($response_do_order, true);
			curl_close($ch);

			echo "Do_order: ";
			echo "\n";
			echo "<pre>";
			print_r($response_do_order);
			echo "</pre>";
			echo "\n";

			if ($response_do_order["status"] == "OK") {
				$sao_obj["basket_id"] = $basket_id;
				$sao_obj = json_encode($sao_obj);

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

				$sao_message = "Заказ создан " . date("d-m-Y H:i:s") . "<br/>";
				//Обновляем SAO-статус
				$update_query = $db_link->prepare('UPDATE `shop_orders_items` SET `sao_state` = :sao_state, `sao_message` = :sao_message, `sao_state_object` = :sao_state_object, `sao_robot` = :sao_robot WHERE `id` = :id;');
				$update_query->bindValue(':sao_state', $new_sao_state);
				$update_query->bindValue(':sao_message', $sao_message);
				$update_query->bindValue(':sao_robot', 2);
				$update_query->bindValue(':sao_state_object', $sao_obj);
				$update_query->bindValue(':id', $order_item["id"]);


				if (! $update_query->execute()) {
					
					echo date("d-m-Y H:i:s") . "\n";
					echo "Ошибка обновления SAO-статуса\n";
					echo mysqli_error($db_link) . "\n";
					echo $UPDATE_SAO_STATUS . "\n";
					echo "=======================================================\n";

					$sao_result["status"] = false;
					$sao_result["message"] = "Заказ создан, но при обновлении SAO-состояния возникли ошибки, обратитесь к инженеру поддрежки";
				} else {
					$sao_result["status"] = true;
				}
			} // ~$response_do_order["status"] == "OK"
			else {
				$sao_result["status"] = false;
				$sao_result["message"] = "Ошибка при запросе на создание заказа";
			}
		} // ~$response_add_to_cart["status"] == "OK"
		else {
			$sao_result["status"] = false;
			$sao_result["message"] = "Ошибка при запросе на добавление позиции в корзину";
		}
	} // ~$response_delete_cart["status"] == "OK"
	else {
		$sao_result["status"] = false;
		$sao_result["message"] = "Ошибка при запросе очищения корзины";
	}
} catch (Exception $e) {
	$sao_result["status"] = false;
	$sao_result["message"] = $e->getMessage();
}

$dump = ob_get_contents();
file_put_contents($pathError, $dump);
ob_end_clean();
