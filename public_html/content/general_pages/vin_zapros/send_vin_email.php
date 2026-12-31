<?php

ini_set('error_reporting', ~E_ALL);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

//Конфигурация CMS
require_once($_SERVER["DOCUMENT_ROOT"] . "/config.php");
$DP_Config = new DP_Config;

//Подключение к БД
try {
	$db_link = new PDO('mysql:host=' . $DP_Config->host . ';dbname=' . $DP_Config->db, $DP_Config->user, $DP_Config->password);
} catch (PDOException $e) {
	$answer = array();
	$answer["status"] = false;
	$answer["message"] = "Error";
	exit(json_encode($answer));
}
$db_link->query("SET NAMES utf8;");

// -------------------------------------------------------------------------------
// Защита от CSRF-атак
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/users/stop_csrf.php");
// -------------------------------------------------------------------------------

//Для отправки уведомлений
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/notifications/notify_helper.php");

$result = array(
	'status' => true,
	'message' => '',
	'inputs' => array()
);

const ALLOWED_IMAGE_TYPES = array(
	'image/png'  => 'png',
	'image/jpeg' => 'jpg',
	'image/bmp'  => 'bmp',
);

const MAX_FILE_SIZE  = 5242880;   // 5 МБ на файл
const MAX_TOTAL_SIZE = 15728640;  // 15 МБ суммарно

function dp_detect_real_mime($tmpPath) {
	if (!is_uploaded_file($tmpPath)) {
		return false;
	}
	$finfo = new finfo(FILEINFO_MIME_TYPE);
	$mime = $finfo->file($tmpPath);
	return $mime;
}


try {
	// Проверка регулярных выражений
	// Получаем данные полей из формы 
	$dataForm = $_POST;

	//1. CAPTCHA
	//Проверям правильность ввода captcha, чтобы исключить вероятность обращения напрямую
	//Получаем значение от пользователя и сразу переводим его в md5:
	if (empty($_POST['capcha_input']) || !is_string($_POST['capcha_input']) || empty($_COOKIE['captcha'])) {
		throw new Exception('Неправильная капча');
	}
	$user_captcha = md5($_POST['capcha_input']);
	//Правильная captcha из Куки, которая уже в md5:
	$cookie_captcha = $_COOKIE["captcha"];

	if ($user_captcha != $cookie_captcha) {
		throw new Exception('Неправильная капча');
	}

	//2. Пользовательское соглашение и согласия
	if( ( $_COOKIE["users_agreement"] ?? '') != "yes"
	|| ($_COOKIE["users_agreement_2"] ?? '') != "yes"
	|| ($_COOKIE["users_agreement_3"] ?? '') != "yes" )
	{
		throw new Exception("Ошибка отправки. Для отправки запроса необходимо принять Пользовательское соглашение и дать согласия");
	}

	// Получаем картинки
	$data_img = array();
	if (isset($_FILES['client_img']) && isset($_FILES['client_img']['name']) && is_array($_FILES['client_img']['name'])) {
		$client_img = $_FILES['client_img'];
		foreach ($client_img['name'] as $client_img_key => $client_img_name) {
			if (!empty($client_img_name) && $client_img['error'][$client_img_key] === UPLOAD_ERR_OK) {
				$data_img[$client_img_key]['name'] = $client_img_name;
				$data_img[$client_img_key]['tmp']  = $client_img['tmp_name'][$client_img_key];
				$data_img[$client_img_key]['size'] = $client_img['size'][$client_img_key];
			}
		}
	}

	// Получаем данные о "regexp" из БД по "name"
	$regexp_query = $db_link->prepare("SELECT `regexp`, `caption`, `required`, `name` FROM `vin_fields` WHERE `name` = ?;");

	// Создание массива для хранения всех ошибок
	$error_form_message = '';

	// Сравниваем данные из БД с данными из POST
	foreach ($dataForm as $key => $value) {

		if (!is_string($value)) {
			// Защита от передачи массивов вместо скалярных значений в неожиданные поля
			continue;
		}

		$regexp_query->execute(array($key));
		$fetchQuery = $regexp_query->fetch();

		if (!$fetchQuery) {
			// Поле не описано в базе — пропускаем, не пытаемся валидировать несуществующее правило
			continue;
		}

		$regexp = $fetchQuery['regexp'];
		$inputName = $fetchQuery['caption'];
		$input = $fetchQuery['name'];
		$requiredInput = $fetchQuery['required'];

		if (($requiredInput == 1) || ($requiredInput == 0 && $value != '')) {

			if (!preg_match("/" . $regexp . "/", $value, $matches)) {
				// Имеются ошибки, запрещаем отправку mail 
				$error_form_message = 'В поле "' . $inputName . '" введены недопустимые символы. ';
				$result['inputs'] = $input;
			}
		}
	}

	// Проверяем картинки: реальный тип по содержимому, реальный размер, суммарный размер
	$total_size = 0;
	$safe_extensions = array(); // ключ загрузки => безопасное расширение, определённое по содержимому

	if (!empty($data_img)) {
		foreach ($data_img as $img_key => $types) {

			if ($types['size'] > MAX_FILE_SIZE) {
				throw new Exception('Превышен допустимый размер одного файла (5мб).');
			}

			$real_mime = dp_detect_real_mime($types['tmp']);
			if ($real_mime === false || !isset(ALLOWED_IMAGE_TYPES[$real_mime])) {
				throw new Exception('Формат файла не соответствует допустимому (png, jpeg, jpg, bmp).');
			}
			$safe_extensions[$img_key] = ALLOWED_IMAGE_TYPES[$real_mime];

			$total_size += $types['size'];
			if ($total_size > MAX_TOTAL_SIZE) {
				throw new Exception('Превышен допустимый размер загружаемых файлов (15мб)');
			}
		}
	}

	if (!empty($result['inputs'])) {
		throw new Exception($error_form_message);
	}

	// Формируем eMail и отправляем на почту
	$send_result = true; //Накопительный результат отправки

	//Получаем список менеджеров (кому отправлять)
	$managers_list = array(); //Список для контроля уникальности получателей
	$persons = array();
	$managers_query = $db_link->prepare('SELECT `users` FROM `shop_offices`;');
	$managers_query->execute();
	while ($managers = $managers_query->fetch()) {
		$managers = json_decode($managers["users"], true);
		for ($i = 0; $i < count($managers); $i++) {
			if (array_search((int)$managers[$i], $managers_list) === false) {
				array_push($managers_list, (int)$managers[$i]);

				$persons[] = array('type' => 'user_id', 'user_id' => (int)$managers[$i]);
			}
		}
	}

	// Получаем поля из базы данных только те которые видны и доступны для ввода (`show` = '1')
	$getFields =  $db_link->prepare("SELECT `name`, `caption`, `required` FROM `vin_fields` WHERE `show` = '1'");
	$getFields->execute();

	//Формируем текст письма:
	$textMail = '';
	$textMail .= '<table class="table" style="width:100%;border-spacing: 0px;">';
	$textMail .= '<thead style="text-align:left;"><tr><th>Поле</th><th>Запись</th></tr></thead>';
	$textMail .= "<tbody>";

	while ($field = $getFields->fetch()) {
		$field_name = $field['name'];
		$value = isset($dataForm[$field_name]) && is_string($dataForm[$field_name]) ? $dataForm[$field_name] : '';
		$textMail .= "<tr><td>" . htmlentities($field['caption'], ENT_QUOTES, 'UTF-8') . "</td><td>" . htmlentities($value, ENT_QUOTES, 'UTF-8') . "</td></tr>";
	}

	$client_parts = isset($_POST["client_parts"]) && is_string($_POST["client_parts"]) ? $_POST["client_parts"] : '';
	$textMail .= "<tr><td>Необходимые запчасти</td><td>" . htmlentities($client_parts, ENT_QUOTES, 'UTF-8') . "</td></tr>";
	$textMail .= "</tbody>";
	$textMail .= '</table>';

	//Значение переменных для уведомления
	$notify_vars = array();
	$notify_vars['vin_zapros_text'] = $textMail;
	$notify_vars['files'] = $data_img;

	//Формируем массив файлов для отправки
	$files = array();
	if (!empty($data_img)) {
		foreach ($data_img as $img) {
			$files[] = array('url' => $img['tmp'], 'name' => basename($img['name']));
		}
	}

	//Отправляем уведомление (БЕЗ обработки результата)
	$notify_result = send_notify('vin_zapros', $notify_vars, $persons, false, $files);
	if ($notify_result['status'] != true) {
		$send_result = false;
	} else {
		//Будем считать, что отправка успешна, если хотя бы один продавец получил письмо на E-mail
		$minimum_one_success = false;
		for ($i = 0; $i < count($notify_result["persons"]); $i++) {
			if ($notify_result["persons"][$i]['contacts']['email']['status'] == true) {
				$minimum_one_success = true;
			}
		}
		if (!$minimum_one_success) {
			$send_result = false;
		}
	}

	//////////////////////////////////////////////////////////////////////////////

	//Записываем запрос в базу
	$SQL = "INSERT INTO `users_vin` (
		`id`, 
		`text`, 
		`user_id`,
		`time`,
		`viewed`,
		`viewed_customer`
		) VALUES ( ?, ?, ?, ?, ?, ? )";

	if ($db_link->prepare($SQL)->execute(array(
		NULL,
		'',
		DP_User::getUserId(),
		time(),
		0,
		1
	)) == true) {
		//Получаем ID созданной записи
		$vin_id = $db_link->lastInsertId();

		// Сохраняем файлы под НОВЫМ безопасным именем:
		// случайный идентификатор + расширение, определённое по реальному содержимому файла.
		// Оригинальное имя от клиента нигде не используется для построения пути/расширения.
		if (!empty($data_img)) {
			$textMail .= '<div class="vin-file-box">';
			$uploaddir = $_SERVER["DOCUMENT_ROOT"] . "/content/files/vin/";

			foreach ($data_img as $img_key => $img) {
				$ext = $safe_extensions[$img_key];
				$new_name = bin2hex(random_bytes(16)) . '.' . $ext;
				$uploadfile = $uploaddir . $new_name;

				if (!is_uploaded_file($img['tmp']) || !move_uploaded_file($img['tmp'], $uploadfile)) {
					continue; // не роняем всю заявку из-за одного файла
				}
				// Права без исполнения
				@chmod($uploadfile, 0644);

				$textMail .= '
						<a class="vin-file-list-img" href="/content/files/vin/' . rawurlencode($new_name) . '" rel="lightbox-vin-img">
							<div style="background-image: url(\'/content/files/vin/' . rawurlencode($new_name) . '\');"></div>
						</a>
						';
			}
			$textMail .= '</div>';
		}

		//Сохраняем html
		$query = $db_link->prepare('UPDATE `users_vin` SET `text` = ? WHERE `id` = ?;');
		$query->execute(array($textMail, $vin_id));

		//Сохраняем сообщение клиента
		if (DP_User::getUserId() > 0) {
			$query = $db_link->prepare('INSERT INTO `users_vin_messages`(`id`, `vin_id`, `is_customer`, `text`, `time`) VALUES (NULL, ?, ?, ?, ?);');
			$query->execute(array($vin_id, 1, trim(htmlentities($client_parts, ENT_QUOTES, 'UTF-8')), time()));
		}
	} else {
		throw new Exception('Произошла ошибка отправки формы. Попробуйте позже.');
	}

	//////////////////////////////////////////////////////////////////////////////

} catch (Exception $e) {

	$result['status'] = false;
	$result['message'] = $e->getMessage();
}

exit(json_encode($result));
