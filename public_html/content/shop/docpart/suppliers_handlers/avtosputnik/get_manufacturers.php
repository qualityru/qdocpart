<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках

require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartManufacturer.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class avtosputnik_enclosure
{
	public $status = 0;
	public $ProductsManufacturers = array();

	public function __construct($article, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$login = $storage_options["login"];
		$password = $storage_options["password"];

		$postdata = array(
			"login"    => $login,
			"password" => $password,
		);

		$headers = array(
			"accept: application/json",
			"Content-Type: application/json",
		);

		$url = "https://newapi.auto-sputnik.ru/users/login";

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		$result = curl_exec($ch);

		//ЛОГ [API-запрос] (вся информация о запросе)
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_api_request("Получение Токена " . $article, $url, $result, print_r(json_decode($result, true), true));
		}

		curl_close($ch);

		$response = json_decode($result, true);

		$token = isset($response["token"]) && !empty($response["token"]) ? $response["token"] : null; // токен для следующих запросов

		if(empty($token)) {
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при получении токена.<br>", true);
			}
			return;
		}

		//Далее запрашиваем бренды	
		$url_brands = "https://newapi.auto-sputnik.ru/products/getbrands?articul=" . urlencode($article) . "&displaycountproduct=false";

		$headers[] = "Authorization: Bearer " . $token;
		
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url_brands);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		
		$result = curl_exec($ch);
		
		$brands = json_decode($result, true);

		//ЛОГ [API-запрос] (вся информация о запросе)
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_api_request("Получение списка брендов по артикулу " . $article, $url_brands, $result, print_r(json_decode($result, true), true));
		}


		if (curl_errno($ch)) {
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при получении списка брендов.<br>" . print_r(curl_error($ch), true));
			}
			return;
		}

		curl_close($ch);

		if (isset($brands["data"]) && !empty($brands["data"])) {

			foreach ($brands["data"] as $manufacturer) {

				$brand = $manufacturer["brand"];

				$DocpartManufacturer = new DocpartManufacturer(
					$brand["name"],
					$brand["id"],
					$manufacturer["name"],
					$storage_options["office_id"],
					$storage_options["storage_id"],
					true,
					''
				);

				array_push($this->ProductsManufacturers, $DocpartManufacturer);
			}
		}

		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - БРЭНДЫ]
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список брендов", print_r($this->ProductsManufacturers, true));
		}


		$this->status = 1;
	}
}

//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));
//ЛОГ - СОЗДАНИЕ ФАЙЛА ЛОГА
$DocpartSuppliersAPI_Debug->start_log();

$ob = new avtosputnik_enclosure($_POST["article"], $storage_options);
exit(json_encode($ob));
