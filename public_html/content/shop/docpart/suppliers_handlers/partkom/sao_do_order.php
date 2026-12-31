<?php
/**
SAO
Действие: Заказать

Данный скрипт выполняется в контексте:
- либо ajax_exec_action.php (выполнение действия по нажатию кнопки)
- либо в контексте скрипта робота
*/
class MysqlException extends Exception{}
// --------------------------------------------------------------------------------------
//0. Структура результата
$sao_result = array(); // - Если массив останется пустой, то позиция заказана, Иначе вернётся позиция с сообщением об ошибке.
ob_start();

// Настройки подключения
$login			= $connection_options["login"];
$password		= $connection_options["password"];
$flagTest		= $connection_options["flagTest"];
$under_domain	= $connection_options["under_domain"];
//Уникальные для ПАРТКОМ
$sao_options 	= json_decode($order_item["t2_json_params"], true);
// --------------------------------------------------------------------------------------

// Формирование запроса к API
$url 		= "https://ws.part-kom.ru/v4/basket/order"; // URL запроса

//Уникальное значение, по нему будет отслеживать заказ
$reference = md5(
	$order_item["t2_article"] . 
	$sao_options["providerId"] . 
	$order_item["id"] . 
	time()
); 

// Формируем данные для multipart/form-data в виде массива
$postData = array();

// Данные заказа в формате orderItems[0][fieldName]
$postData['orderItems[0][detailNum]'] = $order_item["t2_article"];	// Артикул
$postData['orderItems[0][makerId]'] = $sao_options["makerId"];		// ID производителя в сис-ме 'Партком' 
$postData['orderItems[0][description]'] = $order_item["t2_name"];		// Описание детали
$postData['orderItems[0][price]'] = $order_item["t2_price_purchase"];		// Цена в руб. без копеечной части
$postData['orderItems[0][providerId]'] = $sao_options["providerId"];	// ID постовщика в сис-ме 'Партком'
$postData['orderItems[0][quantity]'] = $order_item["count_need"];	// Количество
$postData['orderItems[0][comment]'] = ""; 							// Коммент к заказу
$postData['orderItems[0][reference]'] = $reference;					// Уникальная ссылка

// Основные параметры запроса
$postData['flagTest'] = ($flagTest == 1) ? 1 : 0;
$postData['returnOnSuccess'] = 1;

//Запрос к API
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HEADER, 0);
// Отправляем данные как multipart/form-data
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Authorization: Basic '.base64_encode("{$login}:{$password}"),
    'Accept: application/json'
));
curl_setopt($ch, CURLOPT_POST, 1);
// Передаем данные как multipart/form-data в виде массива
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

$execResult = curl_exec($ch);

curl_close($ch);

$errorItems = json_decode($execResult, true);

var_dump($errorItems);

/****************************************************
	* Если ответ содержит пустую коллекцию
		 -заказ ушёл в обработку. 
	* Если ответ содержит  коллекцию объектов
		-ошибка заказа, 
*****************************************************/
try
{
	if($errorItems["success"] == true)
	{
		//Статус заказано();
		$new_sao_state = 2;
		
		//Определяем, новый статус позиции, который должен быть автоматически назначен для нового состояния
		$new_status_query = $db_link->prepare('SELECT `status_id` FROM `shop_sao_states` WHERE `id` = :id;');
		$new_status_query->bindValue(':id', $new_sao_state);
		$new_status_query->execute();
		$new_status_record = $new_status_query->fetch();
		$new_status = $new_status_record["status_id"];
		if($new_status > 0)
		{
			//Отправляем запрос на изменение статуса позиции
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $DP_Config->domain_path."content/shop/protocol/set_order_item_status.php?initiator=2&orders_items=[".$order_item["id"]."]&status=".$new_status."&key=".urlencode($DP_Config->tech_key) );
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_HEADER, 0);
			$curl_result = curl_exec($ch);
			curl_close($ch);
		}
		
		$sao_message = "Заказ в обработке. ".date("d-m-Y H:i:s");
		
		$sao_state_object = json_encode(
			array(
				"reference" => $reference
			)
		);
		
		
		$update_query = $db_link->prepare('UPDATE `shop_orders_items` SET `sao_state` = :sao_state, `sao_message` = :sao_message, `sao_state_object` = :sao_state_object WHERE `id` = :id;');
		$update_query->bindValue(':sao_state', $new_sao_state);
		$update_query->bindValue(':sao_message', $sao_message);
		$update_query->bindValue(':sao_state_object', $sao_state_object);
		$update_query->bindValue(':id', $order_item["id"]);
		if( ! $update_query->execute())
		{
			echo mysqli_error($db_link)."\n";
			throw new MysqlException("Заказ создан, но произошла ошибка смены SAO-Состояния");
		}
		
		//результат
		$sao_result["status"] = true;
		$sao_result["message"] = "Заказ создан";
	}
	else
	{
		$sao_message = "Ошибка создания заказа.<br/> Код ошибки: ".$errorItems["status"] . " " . $errorItems["detail"];
		//результат
		$sao_result["status"] = false;
		$sao_result["message"] = $sao_message;
	}
}
catch(MysqlException $e)
{
	$sao_result["status"] = false;
	$sao_result["message"] = $e->getMessage();
}



file_put_contents($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/suppliers_handlers/partkom/order.log", ob_get_clean());
?>