<?php
require_once("include.php"); //Необходимые библиотеки

// Документация:
// https://www.tbank.ru/kassa/dev/payments/#tag/Standartnyj-platezh/operation/Init



$user_id = DP_User::getUserId();

// -------------------------------------------------------------------------------
//Защита от CSRF-атак
require_once($_SERVER["DOCUMENT_ROOT"]."/content/users/stop_csrf.php");
// -------------------------------------------------------------------------------



//Получаем данные операции
$operation_id = (int)$_GET["operation"];
$operation_query = $db_link->prepare('SELECT * FROM `shop_users_accounting` WHERE `id` = ? AND `active` = 0 AND `user_id` = ?;');
$operation_query->execute( array($operation_id, $user_id) );
$operation = $operation_query->fetch();
if($operation == false)
{
    $answer = array();
	$answer["result"] = false;
	$answer["code"] = 2;
	exit(json_encode($answer));
}



$NotificationURL = $DP_Config->domain_path . 'content/shop/finance/payment_systems/tinkoff/notification.php';
$SuccessURL = $DP_Config->domain_path . 'shop/balans?success_message=%D0%A3%D1%81%D0%BF%D0%B5%D1%88%D0%BD%D0%BE';
$FailURL = $DP_Config->domain_path . 'shop/balans?error_message=%D0%9E%D1%88%D0%B8%D0%B1%D0%BA%D0%B0';

$operation_description = "Пополнение баланса клиента ID $user_id (Операция: $operation_id)";
if($operation["pay_orders"] != "" && $operation["pay_orders"] != NULL)
{
	$operation_description = "Оплата заказа (Операция: $operation_id)";
	$SuccessURL = $DP_Config->domain_path . 'shop/orders/order?order_id='.$operation["pay_orders"].'&success_message=%D0%A3%D1%81%D0%BF%D0%B5%D1%88%D0%BD%D0%BE';
	$FailURL = $DP_Config->domain_path . 'shop/orders/order?order_id='.$operation["pay_orders"].'&error_message=%D0%9E%D1%88%D0%B8%D0%B1%D0%BA%D0%B0';
}

//Общий скрипт получения настроек платежной системы.
require_once( $_SERVER['DOCUMENT_ROOT'].'/content/shop/finance/get_pay_system_parameters.php' );


$terminal_id = trim($paysystem_parameters["terminal_id"]);
$password = trim($paysystem_parameters["password"]);


$amount = $operation["amount"];


// -------------------------------------------------------------------------------------------------

// Формирование данных по клиенту
$fio = '';
$email = '';
$phone = '';
if($operation["user_id"] > 0)
{
	// Клиент зарегистрирован
	$main_field_query = $db_link->prepare("SELECT * FROM `users` WHERE `user_id` = ".$operation["user_id"]);
	$main_field_query->execute();
	$main_field_record = $main_field_query->fetch();
	$email = trim($main_field_record["email"]);
	$phone = trim($main_field_record["phone"]);
	if(!empty($phone)){
		$phone = str_replace(array(' ', '+7', '(', ')', '-', '_'), '', $phone);
		if(strlen($phone) == 11){
			$phone = substr($phone, 1);
		}
		$phone = '+7'.$phone;
	}
	
	$userProfile = DP_User::getUserProfile();
	$fio = $userProfile['surname'];
	if(!empty($userProfile['name'])){
		$fio .= ' '. $userProfile['name'];
	}
	if(!empty($userProfile['patronymic'])){
		$fio .= ' '. $userProfile['patronymic'];
	}
}
else
{
	// Клиент без регистрации, возьмем данные для уведомления из заказа
	if(!empty($operation["pay_orders"])){
		$order_id_tmp = (int) trim($operation["pay_orders"]);
		$order_data_query = $db_link->prepare("SELECT * FROM `shop_orders` WHERE `id` = $order_id_tmp;");
		$order_data_query->execute();
		$order_data_record = $order_data_query->fetch();
		$email = trim($order_data_record["email_not_auth"]);
		$phone = trim($order_data_record["phone_not_auth"]);
		if(!empty($phone)){
			$phone = str_replace(array(' ', '+7', '(', ')', '-', '_'), '', $phone);
			if(strlen($phone) == 11){
				$phone = substr($phone, 1);
			}
			$phone = '+7'.$phone;
		}
	}
}

// -------------------------------------------------------------------------------------------------

// Формирование корзины

//////////////////////////////////////////////////////////////////////////////////////////

if( (int) $paysystem_parameters["Receipt"] )
{

	//Общая информация по заказам
	require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/order_process/orders_background.php");

	// Отмененные статусы
	$WHERE_COUNT_STATUS = "";
	for($i=0; $i < count($orders_items_statuses_not_count); $i++)
	{
		$WHERE_COUNT_STATUS .= " AND `status` != ".(int)$orders_items_statuses_not_count[$i];
	}

	if($operation["pay_orders"] != "" && $operation["pay_orders"] != NULL)
	{
		$order_id = (int)$operation["pay_orders"];
		$operation_description = "Оплата заказа id $order_id в интернет-магазине автозапчастей ".str_replace(array("https://","http://","/"), '', $DP_Config->domain_path)." (Операция: $operation_id)";
		
		// Позиции заказа
		$order_items_query = $db_link->prepare("SELECT * FROM `shop_orders_items` WHERE `order_id` = $order_id $WHERE_COUNT_STATUS;");
		$order_items_query->execute();
		while($order_items_record = $order_items_query->fetch())
		{
			// Получаем наименование товара
			$name = '';
			if($order_items_record['product_type'] == 1){
				$product_id = (int)$order_items_record['product_id'];
				$product_query = $db_link->prepare("SELECT `caption` FROM `shop_catalogue_products` WHERE `id` = ?;");
				$product_query->execute( array($product_id) );
				$caption = $product_query->fetch();
				$caption = $caption['caption'];
				$name = mb_substr($caption, 0, 49, 'UTF-8');
			}else{
				$name = $order_items_record['t2_manufacturer'] .' - '. $order_items_record['t2_article'];
			}
			
			if($name == ''){
				$name = 'Автозапчасть';
			}
			
			$cart[] = array('id' 		=> $order_items_record["id"], 
							'name' 		=> $name, 
							'price' 	=> ($order_items_record["price"] * 100), 
							'quantity' 	=> $order_items_record['count_need'], 
							'sum' 		=> (($order_items_record["price"] * $order_items_record['count_need']) * 100),
							'PaymentMethod' => $paysystem_parameters["PaymentMethod"],
							'PaymentObject' => $paysystem_parameters["PaymentObject"],
							'Tax' => $paysystem_parameters["Tax"]
							);
		}
	}else{
		$cart[] = array('id' 		=> $operation_id, 
						'name' 		=> "Авансовый платеж", 
						'price' 	=> ($amount * 100), 
						'quantity' 	=> 1, 
						'sum' 		=> ($amount * 100),
						'PaymentMethod' => 'advance',
						'PaymentObject' => 'payment',
						'Tax' => $paysystem_parameters["Tax"]
						);
	}

	$items = array();
	$receipt = '';
	if(!empty($cart)){
		foreach($cart as $item_cart){
			$items[] = array(
							'Name' => $item_cart['name'],
							'Price' => $item_cart['price'],
							'Quantity' => $item_cart['quantity'],
							'Amount' => $item_cart['sum'],
							'PaymentMethod' => $item_cart['PaymentMethod'],
							'PaymentObject' => $item_cart['PaymentObject'],
							'Tax' => $item_cart['Tax'],
							'MeasurementUnit' => 'шт'
			);
		}
		
		$receipt = array('Email'=>$email, 'Phone'=>$phone, 'Items'=>$items, 'FfdVersion'=>$paysystem_parameters["FfdVersion"], 'Taxation'=>$paysystem_parameters["Taxation"]);
	}
}

//////////////////////////////////////////////////////////////////////////////////////////



$arr_token = array();
$arr_token['TerminalKey'] = $terminal_id;
$arr_token['Amount'] = ($amount * 100);
$arr_token['OrderId'] = $operation["id"];
$arr_token['Description'] = $operation_description;
$arr_token['NotificationURL'] = $NotificationURL;// URL на веб-сайте мерчанта, куда будет отправлен POST-запрос о статусе выполнения вызываемых методов
$arr_token['SuccessURL'] = $SuccessURL;// URL на веб-сайте мерчанта, куда будет переведен клиент в случае успешной оплаты
$arr_token['FailURL'] = $FailURL;// URL на веб-сайте мерчанта, куда будет переведен клиент в случае неуспешной оплаты
$arr_token['PayType'] = "O";// Определяет тип проведения платежа — двухстадийная или одностадийная оплата
$arr_token["Password"] = $password;

//хеш
$Token = genHash($arr_token);
unset($arr_token["Password"]);// Убираем из массива пароль так как его передавать нельзя

$postdata = $arr_token;
$postdata['Token'] = $Token;

if($order_id > 0){
	$postdata['DATA'] = array('order_id' => $order_id);
}

if(!empty($receipt)){
	$postdata['Receipt'] = $receipt;
}


/*
echo '<pre>';
var_dump(json_encode($postdata, JSON_UNESCAPED_UNICODE));
//exit;
*/


$curl = curl_init();

//Определяем URL запроса
$protocol_url = "https://securepay.tinkoff.ru/v2/Init";
if(strpos($terminal_id, 'DEMO') !== false)
{
	//$protocol_url = "https://rest-api-test.tinkoff.ru/v2/Init";
}

curl_setopt($curl, CURLOPT_URL, $protocol_url);
curl_setopt($curl, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_POST, true);
curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 10); 
curl_setopt($curl, CURLOPT_TIMEOUT, 10);
curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($postdata, JSON_UNESCAPED_UNICODE));
curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
$curl_result = curl_exec($curl);
curl_close($curl);

$result = json_decode($curl_result, true);

/*
echo '<pre>';
var_dump($curl_result);
echo '<h3>'.$protocol_url.'</h3>';
var_dump($result);
exit;
*/

if($result['Success'] == true && isset($result['PaymentURL']))
{
	header('Location: '.$result['PaymentURL']);
	exit;
}
else
{
	if(DP_User::isAdmin())
	{
		echo 'Error:';
		echo '<br>';
		echo '<pre>';
		echo '<h3>'.$protocol_url.'</h3>';
		echo '<br>';
		var_dump($postdata);
		echo '<hr>';
		var_dump($curl_result);
		echo '<br>';
		var_dump($result);
		exit;
	}
	else
	{
		echo 'Произошла ошибка создания платежа. Обратитесь к администратору сайта.';
		exit;
	}
}
?>