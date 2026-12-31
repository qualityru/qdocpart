<?php
ini_set('display_errors', 0);

$data = file_get_contents('php://input');



$f = fopen('.ht_log_'.date("Y_m", time()).'.txt', 'a');
fwrite($f, date("d.m.Y H:i:s", time())."\n");
fwrite($f, 'REQUEST_METHOD: '.$_SERVER["REQUEST_METHOD"]."\n");
fwrite($f, '$_GET: '.json_encode($_GET)."\n");
fwrite($f, '$_POST: '.json_encode($_POST)."\n");
fwrite($f, '$data: '.json_encode($data)."\n");
fwrite($f, "\n\n\n--------------------------------------\n\n\n");



//$data = '{"payment":{"pay_amount":500,"order_id":359813478,"access_key":"1fd23ca5f5e3482195c833736e30ba25","id":16621536,"currency":"RUR"},"signature":"21C354F569E23FE8277C7231FF5872C3FAF6C4122F1D830BD4B33CE2E1ECBAFC"}';



if(empty($_POST) && !empty($data)){
	$_POST = json_decode($data, true);
}



// Подключение к БД
require_once($_SERVER["DOCUMENT_ROOT"] . "/config.php");
$DP_Config = new DP_Config; // Конфигурация CMS

// Создание соединения с БД
try {
    $db_link = new PDO('mysql:host=' . $DP_Config->host . ';dbname=' . $DP_Config->db, $DP_Config->user, $DP_Config->password);
} catch (PDOException $e) {
    $answer = array();
    $answer["result"] = false;
    exit(json_encode($answer));
}
$db_link->query("SET NAMES utf8;");



// Получение POST данных
$id = (int)$_POST['payment']['order_id'];
$sum = $_POST['payment']['pay_amount'];



// Функция для проверки платежа
function validatePayment($id, $sum)
{
	global $DP_Config, $db_link;

    // Проверяем, что операция не активирована
    $account_data_query = $db_link->prepare('SELECT * FROM `shop_users_accounting` WHERE `tech_value_text` = ? AND `active` = 0;');
    $account_data_query->execute([$id]);
    $account_data_record = $account_data_query->fetch();

    if ($account_data_record === false) {
        return false;
    }
	
	$operation_id = (int) $account_data_record['id'];
	$amount = $account_data_record["amount"] * 100;
	
    // Сравниваем сумму из запроса и сумму из базы данных
    if ($operation_id <= 0 || $amount != $sum) {
        return false;
    }
	
	//Активируем операцию
	$update_query = $db_link->prepare('UPDATE `shop_users_accounting` SET `active` = 1 WHERE `id` = ? AND `active` = 0;');
	$update_query->execute( array($operation_id) );

	//Количество затронутых строк
	$elements_count_rows = $update_query->rowCount();

	if($elements_count_rows == 0)
	{
		return false;
	}
	
    // Вызываем уведомление менеджеров магазинов
	$operation_id = (int) $account_data_record['id'];
	$amount = (float) $account_data_record["amount"];
    require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/finance/pay_notify.php");

    // Вызываем протокол оплаты заказа, если номер заказа указан
	$operation_id = (int) $account_data_record['id'];
	$amount = (float) $account_data_record["amount"];
    require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/finance/pay_for_order.php");

    return true;
}



// Обработка платежа
if (validatePayment($id, $sum)) {
    echo "GOOD";
} else {
    // Ошибка при обработке платежа
    echo "BAD";
}
?>