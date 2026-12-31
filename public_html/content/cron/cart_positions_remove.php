<?php
/**
 * Серверный скрипт для удаления записи из корзины
 */
header('Content-Type: application/json;charset=utf-8;');
//Соединение с БД
require_once($_SERVER["DOCUMENT_ROOT"] . "/config.php");
$DP_Config = new DP_Config; //Конфигурация CMS
//Подключение к БД
try {
	$db_link = new PDO('mysql:host=' . $DP_Config->host . ';dbname=' . $DP_Config->db, $DP_Config->user, $DP_Config->password);
} catch (PDOException $e) {
	exit("No DB connect");
}
$db_link->query("SET NAMES utf8;");

// Настройка хранит количество минут
$minutes = 0;
if (isset($DP_Config->cart_position_remove_time) && (int)$DP_Config->cart_position_remove_time > 0) {
	$minutes = (int)$DP_Config->cart_position_remove_time;
}

// Если настройка не задана — по умолчанию 30 дней
if ($minutes <= 0) {
	$minutes = 30 * 24 * 60;
}

$now = time();
$limitTime = $now - ($minutes * 60);

// Берём всех user_id, у которых есть хотя бы одна позиция старше порога
$users_cart_query = $db_link->prepare(
	'SELECT DISTINCT `user_id` FROM `shop_carts` WHERE `time` < ?;'
);
$users_cart_query->execute(array($limitTime));
$users = $users_cart_query->fetchAll(PDO::FETCH_COLUMN);

if (empty($users) || count($users) === 0) {
	exit("Брошенных корзин нет.\n");
}

// Подготовленные запросы, чтобы не компилировать их каждый раз
$all_count_query = $db_link->prepare(
	'SELECT COUNT(*) FROM `shop_carts` WHERE `user_id` = ?;'
);
$old_count_query = $db_link->prepare(
	'SELECT COUNT(*) FROM `shop_carts` WHERE `user_id` = ? AND `time` < ?;'
);
$all_ids_query = $db_link->prepare(
	'SELECT `id` FROM `shop_carts` WHERE `user_id` = ?;'
);

$all_records_to_delete = array(); // сюда соберём ID всех позиций, которые нужно удалить

foreach ($users as $user_id) {
	// Общее количество позиций корзины у пользователя
	$all_count_query->execute(array($user_id));
	$total = (int)$all_count_query->fetchColumn();

	if ($total === 0) {
		continue;
	}

	// Количество старых позиций у пользователя
	$old_count_query->execute(array($user_id, $limitTime));
	$old_count = (int)$old_count_query->fetchColumn();

	// Если все позиции старые — корзина считается брошенной
	if ($old_count > 0 && $old_count === $total) {
		$all_ids_query->execute(array($user_id));
		while ($row = $all_ids_query->fetch(PDO::FETCH_ASSOC)) {
			$all_records_to_delete[] = (int)$row['id'];
		}
	}
}

// Если нечего удалять — выходим
if (count($all_records_to_delete) === 0) {
	exit("Список позиций для удаления пустой.\n");
}


$ajax_url = $DP_Config->domain_path . 'content/shop/order_process/ajax_delete_cart_record.php';

// Формируем объект запроса
$request_object = array(
	'records_to_del' => $all_records_to_delete,
	'tech_key'       => isset($DP_Config->tech_key) ? $DP_Config->tech_key : ''
);

// Если нет tech_key — лучше не выполнять удаление, чтобы не упасть на проверке
if (empty($request_object['tech_key'])) {
	exit("Ошибка проверки ключа. Выходим.\n");
}

$post_fields = http_build_query(
	array(
		'request_object' => json_encode($request_object, JSON_UNESCAPED_UNICODE)
	)
);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $ajax_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$curl_err = curl_error($ch);
curl_close($ch);

if ($response === false) {
	echo "Request error: " . $curl_err . "\n";
	exit;
}

// Пытаемся разобрать ответ
$answer = json_decode($response, true);

if (is_array($answer) && isset($answer['status']) && $answer['status'] === true) {
	echo "Брошенные корзины очищены: удалено " . count($all_records_to_delete) . " записей.\n";
} else {
	echo "Обработка брошенных корзин вернула ошибку: " . $response . "\n";
}

