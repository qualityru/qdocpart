<?php
ini_set('display_errors', 0);


function base64UrlDecode(string $input)
{
	$remainder = strlen($input) % 4;
	if ($remainder) {
	$input .= str_repeat('=', 4 - $remainder);
	}
	$input = strtr($input, '-_', '+/');
	return base64_decode($input);
}

function parseJwt(string $jwt)
{
	$parts = explode('.', $jwt);
	if (count($parts) !== 3) {
		return null;
	}

	[$headerB64, $payloadB64, $signatureB64] = $parts;

	$header = json_decode(base64UrlDecode($headerB64), true);
	$payload = json_decode(base64UrlDecode($payloadB64), true);

	return [
	'header' => $header,
	'payload' => $payload,
	'signature' => $signatureB64
	];
}





$data = file_get_contents('php://input');





$f = fopen('log_'.date("m_Y", time()).'.txt', 'a');
fwrite($f, date("d.m.Y H:i:s", time())."\n");
fwrite($f, 'REQUEST_METHOD: '.$_SERVER["REQUEST_METHOD"]."\n");
fwrite($f, '$_GET: '.json_encode($_GET)."\n");
fwrite($f, '$_POST: '.json_encode($_POST)."\n");
fwrite($f, '$data: '.json_encode($data)."\n");
fwrite($f, "\n\n\n--------------------------------------\n\n\n");


/*
echo '<pre>';

$data = "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJjdXN0b21lckNvZGUiOiAiMzAxOTQ0MzQ1IiwgIndlYmhvb2tUeXBlIjogImFjcXVpcmluZ0ludGVybmV0UGF5bWVudCIsICJhbW91bnQiOiAiMTAuMDAiLCAicGF5bWVudFR5cGUiOiAic2JwIiwgIm9wZXJhdGlvbklkIjogImMyZjgxOTFjLWU5YzgtNGE3NC05ZGI0LTU1MzhjNDg4MTIzYSIsICJ0cmFuc2FjdGlvbklkIjogIjEwZGMxNTcyLWYxOTctMGE0Ny04MDY1LTlhMDJiMDg3MWVmNSIsICJwdXJwb3NlIjogIlx1MDQxZlx1MDQzZVx1MDQzZlx1MDQzZVx1MDQzYlx1MDQzZFx1MDQzNVx1MDQzZFx1MDQzOFx1MDQzNSBcdTA0MzFcdTA0MzBcdTA0M2JcdTA0MzBcdTA0M2RcdTA0NDFcdTA0MzAgXHUwNDNhXHUwNDNiXHUwNDM4XHUwNDM1XHUwNDNkXHUwNDQyXHUwNDMwIElEIDEgKFx1MDQxZVx1MDQzZlx1MDQzNVx1MDQ0MFx1MDQzMFx1MDQ0Nlx1MDQzOFx1MDQ0ZjogMTY0KSIsICJxcmNJZCI6ICJCRDEwMDAyRkFHMDBLODBVOE45QU9PU1E1U1FWMTk5SyIsICJwYXllck5hbWUiOiAiXHUwNDEwXHUwNDNkXHUwNDMwXHUwNDQxXHUwNDQyXHUwNDMwXHUwNDQxXHUwNDM4XHUwNDRmIFx1MDQxMFx1MDQzYlx1MDQzNVx1MDQzYVx1MDQ0MVx1MDQzMFx1MDQzZFx1MDQzNFx1MDQ0MFx1MDQzZVx1MDQzMlx1MDQzZFx1MDQzMCBcdTA0MTMuIiwgIm1lcmNoYW50SWQiOiAiMjAwMDAwMDAwMDI1ODY4IiwgInN0YXR1cyI6ICJBUFBST1ZFRCJ9.SI38Q9zQsL5aqFDvxf32L4J0i2vbbNF33gOf3ZmeADyb6Tw3MeLV6kiVgZimcrjCDWWbMKSEKaOpUwa12HeWALDh0jl7WUY_B1BmXqWOHKHP-Y9ghv02YpTm2QOcoUEvON4No5aWe3MkS6dx5q0ilL-_ONgRLCCYTwytxpN2VZUuBvpNgep9-V02JJHrKeDEan2UGdpFvoC3ZApUJQMeRukucueQyjap-H5xLG76RIo4OEuD9RibQ-BWbAXTNb3A9o7ePs03tBkX1svaV7MHnwX7MxtH7Hyk--V9vBw9CLlnmD48E0HsaLPNCl5jejraeon8LPj8-FcO_tOIova2EkLasKuxrZnrbo_pGxMAC-6BKY2pEAWbfsG44KCmWmQsMZcgbonjGQkjVqVTZe5HFhQyon3JmW4LzStK3qu8pi0ozzpLevMyKteVALBXXw2UQbLbjgFIIk44DEaGlOvaoEOPm3Q_6Yw7_XY6-hEoPwKa6015PMPrW_hKaaer41if";

*/







$parsed = parseJwt($data);

//print_r($parsed);
//exit;

if(!empty($parsed['payload']) && !empty($parsed['payload']['operationId']))
{
	$bank_operation_id = $parsed['payload']['operationId'];
	
	// ----------------
	
		//Соединение с БД
		require_once($_SERVER["DOCUMENT_ROOT"]."/config.php");
		$DP_Config = new DP_Config;//Конфигурация CMS
		//Подключение к БД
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

	// ----------------
	
	
	//Проверим что операция не активирована
	$account_data_query = $db_link->prepare('SELECT * FROM `shop_users_accounting` WHERE `tech_value_text` = ? AND `active` = 0;');
	$account_data_query->execute( array($bank_operation_id) );
	$account_data_record = $account_data_query->fetch();
	if($account_data_record != false)
	{
		$operation_id = $account_data_record['id'];
		$amount = $account_data_record["amount"];
		$order_id = $account_data_record['pay_orders'];
		
		$update_query = $db_link->prepare('UPDATE `shop_users_accounting` SET `active` = 1, `tech_value_text` = ? WHERE `id` = ? AND `active` = 0;');
		if( $update_query->execute( array($bank_operation_id, $operation_id) ) === true)
		{
			//Уведомление менеджерам магазинов
			require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/finance/pay_notify.php");
			
			//Вызов протокола оплаты заказа, если в операцию был вписан номер заказа
			require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/finance/pay_for_order.php");
			
			//var_dump('OK');
		}
	}
	
}


http_response_code(200);
?>