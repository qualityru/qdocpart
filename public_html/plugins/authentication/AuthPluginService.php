<?php
defined('_ASTEXE_') or die('No access');

class AuthPluginService
{
	const SESSION_TOUCH_INTERVAL = 300; // 5 минут
	const SESSION_CLEANUP_INTERVAL = 86400; // 24 часа
	const PARSING_TIME_LIMIT = 30; // окно подсчёта запросов, секунд
	const PARSING_REQUESTS_LIMIT = 15; // порог запросов в окне
	const PARSING_LOG_INTERVAL = 300; // не чаще одной строки в parsing.log на fingerprint, секунд
	const PARSING_REDIRECT_ENABLED = false; // проверка парсинга (для проверки / демо)

	private static $parsing_cache = null;
	private static $is_bot_result = null;

	/*Ограничение на количество запросов к БД на Update last_activiti_time*/
	public static function flagChangeSessionActivity()
	{
		$now = time();
		if( !isset($_COOKIE['dp_sess_touch']) )
		{
			return true;
		}
		$last_touch = (int)$_COOKIE['dp_sess_touch'];
		return ($now - $last_touch) >= self::SESSION_TOUCH_INTERVAL;
	}

	/*Ограничение на количество запросов к БД на Update last_activiti_time*/
	public static function flagSessionActivityChanged()
	{
		$cookietime = time() + 86400;
		setcookie('dp_sess_touch', (string)time(), $cookietime, '/', '', false, true);
		$_COOKIE['dp_sess_touch'] = (string)time();
	}

	/*Определение IP клиента (с учетом прокси/CDN при наличии заголовков)*/
	public static function getClientIp()
	{
		if( !empty($_SERVER['HTTP_CF_CONNECTING_IP']) )
		{
			return $_SERVER['HTTP_CF_CONNECTING_IP'];
		}
		if( !empty($_SERVER['HTTP_X_REAL_IP']) )
		{
			return $_SERVER['HTTP_X_REAL_IP'];
		}
		if( !empty($_SERVER['HTTP_X_FORWARDED_FOR']) )
		{
			$parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
			return trim($parts[0]);
		}
		return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
	}

	/*Отпечаток гостя: IP + User-Agent + секрет сайта (без записи в БД)*/
	public static function getClientFingerprint()
	{
		global $DP_Config;
		return sha1(self::getClientIp() . '|' . $_SERVER['HTTP_USER_AGENT'] . '|' . $DP_Config->secret_succession);
	}

	/*Учёт запроса в файле и проверка порога. Возвращает is_parsing, requests, fingerprint.*/
	public static function detectParsingActivity()
	{
		if( self::$parsing_cache !== null )
		{
			return self::$parsing_cache;
		}

		$now = time();
		$fingerprint = self::getClientFingerprint();
		$requests_dir = $_SERVER["DOCUMENT_ROOT"] . '/plugins/authentication/parsing_requests';
		if( !is_dir($requests_dir) )
		{
			@mkdir($requests_dir, 0755, true);
		}

		$requests_file = $requests_dir . '/' . $fingerprint . '.json';
		$stored = array('requests' => array(), 'last_log' => 0);
		if( file_exists($requests_file) )
		{
			$decoded = json_decode(@file_get_contents($requests_file), true);
			if( is_array($decoded) )
			{
				$stored = array_merge($stored, $decoded);
			}
		}
		if( !is_array($stored['requests']) )
		{
			$stored['requests'] = array();
		}

		$window_start = $now - self::PARSING_TIME_LIMIT;
		$requests = array();
		foreach( $stored['requests'] as $ts )
		{
			$ts = (int)$ts;
			if( $ts >= $window_start )
			{
				$requests[] = $ts;
			}
		}
		$requests[] = $now;

		$is_parsing = (count($requests) >= self::PARSING_REQUESTS_LIMIT);
		$stored['requests'] = $requests;

		if( $is_parsing && ($now - (int)$stored['last_log']) >= self::PARSING_LOG_INTERVAL )
		{
			$log_line = date('Y-m-d H:i:s') . " parsing_detected fingerprint={$fingerprint} requests=" . count($requests) . " ip=" . self::getClientIp() . " uri=" . (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '') . "\n";
			@file_put_contents($_SERVER["DOCUMENT_ROOT"] . '/plugins/authentication/parsing.log', $log_line, FILE_APPEND | LOCK_EX);
			$stored['last_log'] = $now;
		}

		@file_put_contents($requests_file, json_encode($stored), LOCK_EX);

		self::$parsing_cache = array(
			'is_parsing' => $is_parsing,
			'requests' => count($requests),
			'fingerprint' => $fingerprint
		);
		return self::$parsing_cache;
	}

	/*Опционально: редирект на главную с GET parsing_detected=1*/
	public static function redirectOnParsingDetected($parsing_detected, $requests_in_window)
	{
		global $DP_Config;

		if( !self::PARSING_REDIRECT_ENABLED || !$parsing_detected )
		{
			return;
		}

		//Если уже сделали переадресацию, не делаем её снова
		if(isset($_GET['parsing_detected'])) {
			return;
		}

		$redirect_url = rtrim($DP_Config->domain_path, '/') . '/?parsing_detected=1';
		if( $requests_in_window > 0 )
		{
			$redirect_url .= '&parsing_requests=' . (int)$requests_in_window;
		}
		header('Location: ' . $redirect_url);
		exit;
	}

	/*Очистка старых гостевых сессий — не чаще раза в сутки (раньше — на каждый запрос).*/
	public static function cleanupOldGuestSessions($db_link, $last_activiti_time_to_del)
	{
		$lock_dir = $_SERVER["DOCUMENT_ROOT"] . '/plugins/authentication';
		$lock_file = $lock_dir . '/.guest_sessions_cleanup.lock';
		if( file_exists($lock_file) && (time() - filemtime($lock_file)) < self::SESSION_CLEANUP_INTERVAL )
		{
			return;
		}
		@touch($lock_file);

		$db_link->prepare("DELETE FROM `users_options` WHERE `session_id` IN (SELECT `id` FROM `sessions` WHERE `user_id` = ? AND `last_activiti_time` < ?);")->execute( array(0, $last_activiti_time_to_del) );
		$db_link->prepare("DELETE FROM `sessions` WHERE `user_id` = ? AND `last_activiti_time` < ?;")->execute( array(0, $last_activiti_time_to_del) );
	}

	//Проверка робота (является ли посетитель роботом)
	public static function isBot()
	{
		if( self::$is_bot_result !== null )
		{
			return self::$is_bot_result;
		}

		// Локальный массив ботов на случай отсутствия или ошибки JSON-файла
		$localBots = array(
			'rambler', 'googlebot', 'aport', 'yahoo', 'msnbot', 'turtle', 'mail.ru', 'omsktele',
			'yetibot', 'picsearch', 'sape.bot', 'sape_context', 'gigabot', 'snapbot', 'alexa.com',
			'megadownload.net', 'askpeter.info', 'igde.ru', 'ask.com', 'qwartabot', 'yanga.co.uk',
			'scoutjet', 'similarpages', 'oozbot', 'shrinktheweb.com', 'aboutusbot', 'followsite.com',
			'dataparksearch', 'google-sitemaps', 'appEngine-google', 'feedfetcher-google',
			'liveinternet.ru', 'xml-sitemaps.com', 'agama', 'metadatalabs.com', 'h1.hrn.ru',
			'googlealert.com', 'seo-rus.com', 'yaDirectBot', 'yandeG', 'yandex',
			'yandexSomething', 'Copyscape.com', 'AdsBot-Google', 'domaintools.com',
			'Nigma.ru', 'bing.com', 'dotnetdotcom', 'SiteAnalyzerbot', 'bot', 'facebookexternalhit/1.1'
		);

		// Путь к JSON-файлу
		$jsonFilePath = $_SERVER["DOCUMENT_ROOT"] . '/plugins/authentication/bots.json';
		$serverUrl = 'https://intask.pro/bots.json'; // URL для загрузки нового JSON-файла

		// Проверка существования и времени последнего изменения JSON-файла
		if(!file_exists($jsonFilePath) || (time() - filemtime($jsonFilePath)) > 604800) {
			// Если файл отсутствует или старше 7 дней, скачиваем новый
			$jsonContent = @file_get_contents($serverUrl);
			if(!empty($jsonContent)) {
				@file_put_contents($jsonFilePath, $jsonContent);
			}
		}

		// Попытка загрузить и декодировать JSON-файл
		$botList = null;
		if(file_exists($jsonFilePath)) {
			$jsonData = @file_get_contents($jsonFilePath);
			$botList = json_decode($jsonData, true);
		}

		// Используем либо загруженный JSON, либо локальный массив
		$bots = isset($botList['bots']) && is_array($botList['bots']) ? $botList['bots'] : $localBots;

		$user_agent_lower = strtolower($_SERVER['HTTP_USER_AGENT']);
		foreach($bots as $bot)
		{
			if( stripos( $user_agent_lower, strtolower($bot) ) !== false )
			{
				self::$is_bot_result = true;
				return true;
			}
		}
		self::$is_bot_result = false;
		return false;
	}
}
