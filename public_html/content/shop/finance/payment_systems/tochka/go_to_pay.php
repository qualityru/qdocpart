<?php
/**
	
	Документация:
	https://developers.tochka.com/docs/tochka-api/api/create-payment-operation-acquiring-api-version-payments-post
	
	Инструкции:
	1. Перед работой с API нужно оставить заявку на подключение интернет-эквайринга внутри интернет-банка. Сделать это может руководитель или распорядитель с правом подписи в разделе «Сервисы» → «Интернет-эквайринг» на сайте Точка Банк.
	2. Перейдите в раздел «Интеграции и API» — «Подключить». Нажмите на кнопку «Сгенерировать JWT-ключ» и выберите все разрешения для приложения. Сделайте токен бессрочным.
	3. Пришлите нам сгенерированный JWT-ключ и client_id из кабинета банка. Эти данные будут использоваться для авторизации сайта в API банка для совершения запросов.
	
	SQL:
	INSERT INTO `shop_payment_systems` (`id`, `name`, `parameters`, `parameters_values`, `anable`, `description`, `active`, `handler`) VALUES (NULL, 'Точка Банк', '[{ \"name\": \"token\", \"type\": \"text\", \"caption\": \"JWT-ключ\" }, { \"name\": \"client_id\", \"type\": \"text\", \"caption\": \"client_id - Идентификатор приложения\" }]', '', '1', '1. Перед работой с API нужно оставить заявку на подключение интернет-эквайринга внутри интернет-банка. Сделать это может руководитель или распорядитель с правом подписи в разделе «Сервисы» → «Интернет-эквайринг» на сайте Точка Банк.<br>2. Перейдите в раздел «Интеграции и API» — «Подключить». Нажмите на кнопку «Сгенерировать JWT-ключ» и выберите все разрешения для приложения. Сделайте токен бессрочным.<br>3. Запишите сгенерированный JWT-ключ и client_id в настройки подключения банка на вашем сайте. Эти данные будут использоваться для авторизации сайта в API банка для совершения запросов.', '0', 'tochka');
	
	
	https://vip40.spaceweb.ru/phpMyAdmin/index.php?route=/sql&db=goaa09mail_s2024&table=shop_users_accounting&pos=0
*/

require_once($_SERVER["DOCUMENT_ROOT"] ."/config.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/content/users/dp_user.php");


$DP_Config = new DP_Config();

try
{
	$db_link = new PDO('mysql:host='.$DP_Config->host.';dbname='.$DP_Config->db, $DP_Config->user, $DP_Config->password);
}
catch (PDOException $e) 
{
    $answer = array();
	$answer["result"] = false;
	exit(json_encode($answer));
}
$db_link->query("SET NAMES utf8;");


$user_id = (int)DP_User::getUserId();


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


$operation_description = "Пополнение баланса клиента ID $user_id (Операция: $operation_id)";
$SuccessURL = $DP_Config->domain_path . 'shop/balans?success_message=%D0%A3%D1%81%D0%BF%D0%B5%D1%88%D0%BD%D0%BE';
$FailURL = $DP_Config->domain_path . 'shop/balans?error_message=%D0%9E%D1%88%D0%B8%D0%B1%D0%BA%D0%B0';
if($operation["pay_orders"] != "" && $operation["pay_orders"] != NULL)
{
	$order_id = (int)$operation["pay_orders"];
	$operation_description = "Оплата заказа id ".$order_id." в интернет-магазине автозапчастей ".str_replace(array("https://","http://","/"), '', $DP_Config->domain_path)." (Операция: ".$operation_id.")";
	$SuccessURL = $DP_Config->domain_path . 'shop/orders/order?order_id='.$order_id.'&success_message=%D0%A3%D1%81%D0%BF%D0%B5%D1%88%D0%BD%D0%BE';
	$FailURL = $DP_Config->domain_path . 'shop/orders/order?order_id='.$order_id.'&error_message=%D0%9E%D1%88%D0%B8%D0%B1%D0%BA%D0%B0';
}


//Общий скрипт получения настроек платежной системы.
require_once( $_SERVER['DOCUMENT_ROOT'].'/content/shop/finance/get_pay_system_parameters.php' );



$client_id = trim($paysystem_parameters["client_id"]);
$token = trim($paysystem_parameters["token"]);
$customerCode = '';




/*
echo '<pre>';

$token = 'eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJmMmUxMzEwZTk2ODBiNjc2ZjkxODAzOTEzNzBlMjljMCIsInN1YiI6ImFlNjU3N2EwLTVkY2QtNDQ5Zi05OGU0LTQxOWU0MDhjOTBiZiIsImN1c3RvbWVyX2NvZGUiOiIzMDE5NDQzNDcifQ.Dxes5EPpOYghgl4PK7L3r-udyE7Jcx7tshdLJrZthhGJNBV3T-FB61JkqHqHb5agiLJr6LYQi28T3JAJZfATuijRTxcX-fFGrzAMQ7n81dhip2k1At04o5uwbH4nmw1LRyBbWe2mw-_ba53ayHTdyj8bS1Kjf1epJtV36Fm2EuxgM7dCGRGE5r1mT8DuR30AB_c_GjnZed8sHWH-j-xjEvkKYDqEwHNuDKTldk14gwpwPPdlP1ENMiym39myd805KFkJi19psteZwzYd7dEWACn1fqJVkxZ3pfOhKdDMIGn4aqKzdqHeT-M_YAXwTWCiSCjPBCLdaJ4dGOtiMvxZ9xMYNcJGqbuxDWHe2ywXFJv_J0Q38ITeUXGofSftYY7bxxNR7WMgQHOKG764u5Py7rFS52Dqoi233MWh9EMr47pXAgUur-PgLSNZ4fUw0qv3iIXl7u3T70eDpOIJiFFB6qOVuGwpKxm-OHk9edBAmp8-RZDVMEpQZxB00WB6wPe-';

$client_id = 'f2e1310e9680b676f9180391370e29c0';

*/








// 1. Проверим создан ли Вебхук

$curl = curl_init();

curl_setopt_array($curl, array(
  CURLOPT_URL => 'https://enter.tochka.com/uapi/webhook/v2.0/'.$client_id,
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_ENCODING => '',
  CURLOPT_MAXREDIRS => 10,
  CURLOPT_TIMEOUT => 0,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_CUSTOMREQUEST => 'GET',
  CURLOPT_HTTPHEADER => array(
    'Accept: application/json',
    'Authorization: Bearer '.$token
  ),
));

$response = curl_exec($curl);
$response = json_decode($response, true);
curl_close($curl);

//var_dump($response);

if($response['code'] == '404')
{
	$curl = curl_init();
	curl_setopt_array($curl, array(
	  CURLOPT_URL => 'https://enter.tochka.com/uapi/webhook/v1.0/'.$client_id,
	  CURLOPT_RETURNTRANSFER => true,
	  CURLOPT_ENCODING => '',
	  CURLOPT_MAXREDIRS => 10,
	  CURLOPT_TIMEOUT => 0,
	  CURLOPT_FOLLOWLOCATION => true,
	  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
	  CURLOPT_CUSTOMREQUEST => 'PUT',
	  CURLOPT_POSTFIELDS =>'{
			"webhooksList": ["incomingPayment", "outgoingPayment", "incomingSbpPayment", "acquiringInternetPayment", "incomingSbpB2BPayment"],
			"url": "'.$DP_Config->domain_path.'content/shop/finance/payment_systems/tochka/notification.php"
	}',
	  CURLOPT_HTTPHEADER => array(
		'Authorization: Bearer '.$token.'',
		'Content-Type: application/json'
	  ),
	));

	$response = curl_exec($curl);

	curl_close($curl);
	
	//var_dump($response);
}











// Получим необходимый параметр $customerCode

$curl = curl_init();

curl_setopt_array($curl, array(
  CURLOPT_URL => 'https://enter.tochka.com/uapi/open-banking/v1.0/customers',
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_ENCODING => '',
  CURLOPT_MAXREDIRS => 10,
  CURLOPT_TIMEOUT => 0,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_CUSTOMREQUEST => 'GET',
  CURLOPT_HTTPHEADER => array(
    'Accept: application/json',
    'Authorization: Bearer '.$token
  ),
));

$response = curl_exec($curl);

curl_close($curl);
$response = json_decode($response, true);

if(!empty($response['Data'])){
	$Customer = $response['Data']['Customer'];
	if(is_array($Customer)){
		foreach($Customer as $item){
			if($item['customerType'] == 'Business'){
				$customerCode = $item['customerCode'];
			}
		}
	}
}

//var_dump($customerCode);
//var_dump($response);









// 3. Запросим ссылку на оплату

if(!empty($customerCode) && !empty($token))
{
	$amount = $operation["amount"];
	
	$curl = curl_init();

	curl_setopt_array($curl, array(
	  CURLOPT_URL => 'https://enter.tochka.com/uapi/acquiring/v1.0/payments',
	  CURLOPT_RETURNTRANSFER => true,
	  CURLOPT_ENCODING => '',
	  CURLOPT_MAXREDIRS => 10,
	  CURLOPT_TIMEOUT => 0,
	  CURLOPT_FOLLOWLOCATION => true,
	  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
	  CURLOPT_CUSTOMREQUEST => 'POST',
	  CURLOPT_POSTFIELDS =>'{
	  "Data": {
		"customerCode": "'.$customerCode.'",
		"amount": "'.$amount.'",
		"purpose": "'.$operation_description.'",
		"redirectUrl": "'.$SuccessURL.'",
		"failRedirectUrl": "'.$FailURL.'",
		"paymentMode": [
		  "sbp",
		  "card",
		  "tinkoff"
		],
		"saveCard": true,
		"preAuthorization": false,
		"ttl": 10080
	  }
	}',
	  CURLOPT_HTTPHEADER => array(
		'Content-Type: application/json',
		'Accept: application/json',
		'Authorization: Bearer '.$token
	  ),
	));

	$response = curl_exec($curl);
	$response = json_decode($response, true);
	$response = $response['Data'];
	curl_close($curl);
	
	//var_dump($response);
	
	if(!empty($response['operationId']) && !empty($response['paymentLink']))
	{
		$operationId = $response['operationId'];
		$paymentLink = $response['paymentLink'];
		
		// Добавляем в базу $operationId
		$update_query = $db_link->prepare('UPDATE `shop_users_accounting` SET `tech_value_text` = ? WHERE `id` = ?;');
		if(! $update_query->execute( array($operationId, $operation_id ) ) )
		{
			header("Location: ".$DP_Config->domain_path."shop/balans?error_message=Ошибка+записи+ID+операции");
			exit;
		}
		
		// Перенаправляем клиента на страницу оплаты:
		header("Location: ".$paymentLink);
	}
}
?>