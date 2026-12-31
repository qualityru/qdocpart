<?php

/**
 * Плагин аутентификации
 * Этот плагин также указывает время последнего визита пользователя
 */
defined('_ASTEXE_') or die('No access');

$AUTH_PARSING_DETECTED = false;
$AUTH_PARSING_REQUESTS_IN_WINDOW = 0;

require_once($_SERVER["DOCUMENT_ROOT"] . "/content/users/dp_user.php");
require_once($_SERVER["DOCUMENT_ROOT"] . "/plugins/authentication/AuthPluginService.php");

if (!isset($_SERVER['HTTP_USER_AGENT'])) {
	$_SERVER['HTTP_USER_AGENT'] = '';
}



//Функция проверки робота (является ли посетитель роботом)
function isBot()
{

	// Локальный массив ботов на случай отсутствия или ошибки JSON-файла
	$localBots = array(
		'rambler',
		'googlebot',
		'aport',
		'yahoo',
		'msnbot',
		'turtle',
		'mail.ru',
		'omsktele',
		'yetibot',
		'picsearch',
		'sape.bot',
		'sape_context',
		'gigabot',
		'snapbot',
		'alexa.com',
		'megadownload.net',
		'askpeter.info',
		'igde.ru',
		'ask.com',
		'qwartabot',
		'yanga.co.uk',
		'scoutjet',
		'similarpages',
		'oozbot',
		'shrinktheweb.com',
		'aboutusbot',
		'followsite.com',
		'dataparksearch',
		'google-sitemaps',
		'appEngine-google',
		'feedfetcher-google',
		'liveinternet.ru',
		'xml-sitemaps.com',
		'agama',
		'metadatalabs.com',
		'h1.hrn.ru',
		'googlealert.com',
		'seo-rus.com',
		'yaDirectBot',
		'yandeG',
		'yandex',
		'yandexSomething',
		'Copyscape.com',
		'AdsBot-Google',
		'domaintools.com',
		'Nigma.ru',
		'bing.com',
		'dotnetdotcom',
		'SiteAnalyzerbot',
		'bot',
		'facebookexternalhit/1.1'
	);

	// Путь к JSON-файлу
	$jsonFilePath = $_SERVER["DOCUMENT_ROOT"] . '/plugins/authentication/bots.json';
	$serverUrl = 'https://intask.pro/bots.json'; // URL для загрузки нового JSON-файла

	// Проверка существования и времени последнего изменения JSON-файла
	if (!file_exists($jsonFilePath) || (time() - filemtime($jsonFilePath)) > 604800) {
		// Если файл отсутствует или старше 7 дней, скачиваем новый
		$jsonContent = file_get_contents($serverUrl);
		if (!empty($jsonContent)) {
			file_put_contents($jsonFilePath, $jsonContent);
		}
	}

	// Попытка загрузить и декодировать JSON-файл
	$botList = null;
	if (file_exists($jsonFilePath)) {
		$jsonData = file_get_contents($jsonFilePath);
		$botList = json_decode($jsonData, true);
	}

	// Используем либо загруженный JSON, либо локальный массив
	$bots = isset($botList['bots']) && is_array($botList['bots']) ? $botList['bots'] : $localBots;

	foreach ($bots as $bot) {
		if (stripos(strtolower($_SERVER['HTTP_USER_AGENT']), strtolower($bot)) !== false) {
			return true;
		}
	}
	return false;
}





/*
Оптимизируем нагрузку на БД - исключаем обработку сессий для роботов.
*/
if (! AuthPluginService::isBot()) {
	//Сессия для неавторизованных. Проверяем, если у пользователя нет сессии (т.е. он неавторизован - добавляем ему сессию неавторизованного пользователя)
	$last_activiti_time_to_del = time() - 2592000; //До этого времени - удалять (30 суток)
	$current_user_id = 0;
	$to_create_session = false;

	// Детекция парсинга только для гостей (авторизованных не трогаем)
	if (!isset($_COOKIE["u_id"]) || (int)$_COOKIE["u_id"] === 0) {
		$parsing_state = AuthPluginService::detectParsingActivity();
		$AUTH_PARSING_DETECTED = $parsing_state['is_parsing'];
		$AUTH_PARSING_REQUESTS_IN_WINDOW = $parsing_state['requests'];
		AuthPluginService::redirectOnParsingDetected($AUTH_PARSING_DETECTED, $AUTH_PARSING_REQUESTS_IN_WINDOW);
	}

	//Сессия для неавторизованных
	if (! isset($_COOKIE["session"]) || ! isset($_COOKIE["u_id"])) {
		// При парсинге без cookies — не делаем INSERT в sessions
		$to_create_session = !$AUTH_PARSING_DETECTED;
	} else //Обе куки выставлены - проверяем актуальность
	{
		$cookie_user_id = (int)$_COOKIE["u_id"];

		if ($cookie_user_id > 0) {
			$current_user_id = (int)DP_User::getUserId();
			if ($current_user_id === 0) {
				// В куки — авторизованный пользователь, но записи сессии в БД нет (устаревшие куки)
				$to_create_session = true;
			}
		} else {
			$guest_session_row = DP_User::getUserSession();
			if ($guest_session_row === false) {
				$to_create_session = true;
			} else if (AuthPluginService::flagChangeSessionActivity()) {
				$db_link->prepare("UPDATE `sessions` SET `last_activiti_time` = ? WHERE `id` = ? AND `user_id` = 0;")->execute(array(time(), $guest_session_row["id"]));
				AuthPluginService::flagSessionActivityChanged();
			}
			$current_user_id = 0;
		}
	}

	if ($to_create_session) {
		//Здесь создаем сессию для неавторизованного пользователя
		$cookietime = time() + 9999999; //Куки на долго
		$session_succession = md5(time() . rand(1000, 1000000000) . $DP_Config->secret_succession . $_SERVER["REMOTE_ADDR"]); //Сессия


		//Ключ защиты от CSRF-атак:
		$csrf_guard_key_1 = sha1($DP_Config->secret_succession . $session_succession . $_SERVER["REMOTE_ADDR"] . $_SERVER["HTTP_USER_AGENT"]);


		if ($db_link->prepare("INSERT INTO `sessions` (`session`, `user_id`, `time`, `data`, `last_activiti_time`, `csrf_guard_key`) VALUES (?, ?, ?, ?, ?, ?);")->execute(array($session_succession, 0, time(), '', time(), $csrf_guard_key_1))) {
			setcookie("session", $session_succession, $cookietime, "/", '', false, true); //Сессия
			setcookie("u_id", "0", $cookietime, "/", '', false, true); //ID пользователя (0)


			$_COOKIE["session"] = $session_succession;
			$_COOKIE["u_id"] = "0";
			AuthPluginService::flagSessionActivityChanged();
			//header("Location: ".getPageUrl());
		} else {
			exit();
		}
	}

	AuthPluginService::cleanupOldGuestSessions($db_link, $last_activiti_time_to_del);

	//Авторизованный пользователь — время визита (с троттлингом UPDATE)
	if ($current_user_id === 0 && isset($_COOKIE["u_id"]) && (int)$_COOKIE["u_id"] > 0) {
		$current_user_id = (int)DP_User::getUserId();
	}

	if ($current_user_id > 0) {
		if (AuthPluginService::flagChangeSessionActivity()) {
			$db_link->prepare('UPDATE `users` SET `time_last_visit`= ? WHERE `user_id`=?;')->execute(array(time(), $current_user_id));
			$db_link->prepare("UPDATE `sessions` SET `last_activiti_time` = ? WHERE `session` = ? AND `user_id` = ?;")->execute(array(time(), $_COOKIE["session"], $current_user_id));
			AuthPluginService::flagSessionActivityChanged();
		}
	}

	if (!empty($_POST["authentication"])) {
		// -------------------------------------------------------------------------------
		//Защита от CSRF-атак
		require($_SERVER["DOCUMENT_ROOT"] . "/content/users/stop_csrf.php");
		// -------------------------------------------------------------------------------

		if (!empty($_POST["auth_contact"]) && !empty($_POST["auth_contact_type"])) {
			$auth_contact = $_POST["auth_contact"];
			$password = $_POST["password"];
			$auth_contact_type = $_POST["auth_contact_type"];
			//$auth_contact_type подставляется в SQL-запрос, поэтому провряем его значение
			if ($auth_contact_type != 'email' && $auth_contact_type != 'phone') {
				$DP_Template->html = $DP_Template->html . "\n<script>location.href = '/?error_message=Заполните форму авторизации';</script>";
				goto skip_auth;
			}

			$auth_record = false;

			//В зависимости от типа авторизации (по паролю, по коду)
			if (isset($_POST["code"])) {
				require_once($_SERVER['DOCUMENT_ROOT'] . "/content/users/dp_user.php");
				$user_session = DP_User::getUserSession();
				$session_data = json_decode($user_session["data"], true);
				$faCode = $user_session["2fa_code"];
				$faAttempts = (int) $user_session["2fa_attempts"];
				if ($faAttempts < 1) {
					$error_message = "Количество попыток исчерпано";
				} else if ($faCode === $_POST["code"]) {
					if ($session_data["expireFaCode"] < time()) {
						$error_message = "Истекло время жизни кода. Отправьте код заново.";
					} else {
						//OK
						//Код подтвержден
						$auth_query = $db_link->prepare('SELECT * FROM `users` WHERE `' . $auth_contact_type . '`=? AND `' . $auth_contact_type . '_confirmed` = ? AND `unlocked` =?;');
						$auth_query->execute(array($auth_contact, 1, 1));
						$auth_record = $auth_query->fetch();
					}
				} else {
					$faAttempts = $faAttempts - 1;
					$sqlUpdateAttempt = $db_link->prepare("UPDATE `sessions` SET `2fa_attempts` = ? WHERE `session` = ?;");
					$sqlUpdateAttempt->execute([$faAttempts, $user_session["session"]]);

					$error_message = "Не правильный код.";
				}
			} else {
				/*
				Ищем по указанному типу контакта (email/phone) пользователя, у которого:
				- найден указанный контакт
				- указанный контакт подтвержден
				- пользователь не заблокирован админом
				- пароль от учетной записи указан верно
				*/
				$auth_query = $db_link->prepare('SELECT * FROM `users` WHERE `' . $auth_contact_type . '`=? AND `' . $auth_contact_type . '_confirmed` = ? AND `unlocked` =? AND `password`=?;');
				$auth_query->execute(array($auth_contact, 1, 1,  md5($password . $DP_Config->secret_succession)));
				$auth_record = $auth_query->fetch();
			}

			if ($auth_record == false) {
				//Аутентификация не проходит
				//Добавляем к HTML-коду скрипт для сообщения
				if (!empty($_POST["wrong_authentication_tag"])) //Есть имя тега, куда выводить сообщение об ошибке аутентификации
				{
					$DP_Template->html = $DP_Template->html . "\n<script>document.getElementById(\"" . $_POST["wrong_authentication_tag"] . "\").innerHTML = \"Ошибка аутентификации\";</script>";
				} else //Конкретный тег не передан - выводим сообщение в стандартный
				{
					$DP_Template->html = $DP_Template->html . "\n<script>location.href = '/?error_message=Ошибка аутентификации';</script>";
				}
			} else //Успешная аутентификация
			{
				//Определяем id пользователя:
				$user_id = $auth_record["user_id"];
				$time = time();


				//Сначала очищаем устаревшие сессии данного пользователя
				//Пользовательские настройки
				$db_link->prepare("DELETE FROM `users_options` WHERE `session_id` IN (SELECT `id` FROM `sessions` WHERE `user_id` = ? AND `last_activiti_time` < ?);")->execute(array($user_id, $last_activiti_time_to_del));
				//Сами сессии
				$db_link->prepare("DELETE FROM `sessions` WHERE `user_id` = ? AND `last_activiti_time` < ?;")->execute(array($user_id, $last_activiti_time_to_del));


				$session_succession = md5($login . $time . $DP_Config->secret_succession); //Код сессии - собираем его из логина, текущего дампа времени и секретной последовательности

				//Ключ защиты от CSRF-атак:
				$csrf_guard_key_1 = sha1($DP_Config->secret_succession . $session_succession . $_SERVER["REMOTE_ADDR"] . $_SERVER["HTTP_USER_AGENT"]);

				//Записываем сеcсию в БД
				$db_link->prepare('INSERT INTO `sessions` (`session`, `user_id`, `time`, `data`, `csrf_guard_key`) VALUES (?, ?, ?, ?, ?);')->execute(array($session_succession, $user_id, $time, '', $csrf_guard_key_1));


				//Записываем сессию в куки:
				if (!empty($_POST["rememberme"])) {
					$cookietime = time() + 9999999; //Запоминаем пользователя на долго
				} else {
					$cookietime = 0; // На время работы браузера
				}
				setcookie("session", $session_succession, $cookietime, "/", '', false, true);
				setcookie("u_id", $user_id, $cookietime, "/", '', false, true);

				//В куки есть сессия неавторизованного пользователя, переместим товары в корзину авторизованного пользователя
				if (isset($_COOKIE["session"])) {
					//Проверим есть ли товары в корзине этого пользователя
					$user_cart_query = $db_link->prepare("SELECT `id` FROM `shop_carts` WHERE `user_id` = 0 AND `session_id` = (SELECT `id` FROM `sessions` WHERE `session` = ?);");
					$user_cart_query->execute(array(str_replace(' ', '', $_COOKIE["session"])));

					while ($shop_carts_id = $user_cart_query->fetch()) {
						if ((int) $shop_carts_id['id'] > 0) {
							$db_link->prepare('UPDATE `shop_carts` SET `user_id` = ?, `session_id` = 0 WHERE `id` = ?;')->execute(array($user_id, $shop_carts_id['id']));
						}
					}
				}

				if (isset($_POST["target"])) {
					header("Location: " . $DP_Config->domain_path . $_POST["target"]); //Переадресация на определенную страницу
				} else {
					header("Location: " . getPageUrl()); //Переадресация на туже страницу
				}
			}
		} else {
			skip_auth:
			$DP_Template->html = $DP_Template->html . "\n<script>location.href = '/?error_message=Заполните форму авторизации';</script>";
		}
	} else if (isset($_POST["logout"])) {
		// -------------------------------------------------------------------------------
		//Защита от CSRF-атак
		require($_SERVER["DOCUMENT_ROOT"] . "/content/users/stop_csrf.php");
		// -------------------------------------------------------------------------------

		if ($_POST["logout"] == "true") {
			if (DP_User::getUserId() > 0) {
				$db_link->prepare('DELETE FROM `sessions` WHERE `session`=? AND `user_id` = ?;')->execute(array($_COOKIE["session"], DP_User::getUserId()));

				//При этом его пользовательские настройки (из таблицы users_options) не затронутся (при очередной авторизации - они будут действовать)

				setcookie("session", '', time() - 10000, "/", '', false, true);
				setcookie("u_id", '', time() - 10000, "/", '', false, true);
				setcookie('dp_sess_touch', '', time() - 10000, "/", '', false, true);
				header("Location: " . getPageUrl());
			} else {
				exit;
			}
		} else {
			exit;
		}
	}
}
?>