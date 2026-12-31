<?php
/**
 * Клиент admin-AJAX Symfony для записи ENV-параметров из легаси config_edit.php.
 *
 * POST /{backend_dir}/ajax/config/env → WriteEnvConfigEndpointHandler (admin session).
 */
defined('_ASTEXE_') or die('No access');


class DP_ConfigEnvApiClient
{
	/**
	 * Записывает пакет ENV-параметров через admin AJAX endpoint.
	 *
	 * @param array<string, string> $values env_name => value
	 *
	 * @return array{ok: bool, message: string}
	 */
	static public function writeValues(array $values)
	{
		if ($values === array())
		{
			return array('ok' => true, 'message' => '');
		}

		global $DP_Config;

		$url = rtrim($DP_Config->domain_path, '/').'/'.$DP_Config->backend_dir.'/ajax/config/env';
		$payload = json_encode(array('values' => $values), JSON_UNESCAPED_UNICODE);
		if ($payload === false)
		{
			return array('ok' => false, 'message' => 'Ошибка подготовки запроса к API');
		}

		if (!function_exists('curl_init'))
		{
			return array('ok' => false, 'message' => 'Расширение curl не доступно на сервере');
		}

		$headers = array(
			'Content-Type: application/json',
			'Accept: application/json',
			'Accept-Language: ru',
		);

		if (!empty($_SERVER['HTTP_COOKIE']))
		{
			$headers[] = 'Cookie: '.$_SERVER['HTTP_COOKIE'];
		}

		$curl = curl_init($url);
		curl_setopt_array($curl, array(
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $payload,
			CURLOPT_HTTPHEADER => $headers,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT => 30,
		));

		$responseBody = curl_exec($curl);
		$httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
		$curlError = curl_error($curl);
		curl_close($curl);

		if ($responseBody === false)
		{
			return array(
				'ok' => false,
				'message' => 'Ошибка вызова API: '.$curlError,
			);
		}

		$response = json_decode($responseBody, true);
		if (!is_array($response))
		{
			return array(
				'ok' => false,
				'message' => 'Некорректный ответ API (HTTP '.$httpCode.')',
			);
		}

		if (!empty($response['ok']))
		{
			return array(
				'ok' => true,
				'message' => (string) ($response['message'] ?? ''),
			);
		}

		$message = (string) ($response['message'] ?? 'Ошибка записи ENV-параметров');
		if ($message === '' && $httpCode > 0)
		{
			$message = 'Ошибка записи ENV-параметров (HTTP '.$httpCode.')';
		}

		return array('ok' => false, 'message' => $message);
	}
}
