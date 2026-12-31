<?php
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartManufacturer.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class tmparts_enclosure
{
	public $status = 0;
	public $ProductsManufacturers = array();

	public function __construct($article, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$api_key = $storage_options["api_key"];

		$url = "https://api.tiss.ru/external/v1/brands?productCode=" . $article . "&withoutAlternativeNames=true";
		$headers = array(
			'X-External-Api-Key: ' . $api_key,
			'Content-Type: application/json',
			'Accept: application/json'
		);

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_HEADER, 0);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_TIMEOUT, 20);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		$curl_result = curl_exec($ch);

		//ЛОГ [API-запрос] (вся информация о запросе)
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_api_request("Получение списка брендов по артикулу " . $article, $url, $curl_result, print_r(json_decode($curl_result, true), true));
		}

		if (curl_errno($ch)) {
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_error("CURL-ошибка", print_r(curl_error($ch), true));
			}
		}
		curl_close($ch);

		$curl_result = json_decode($curl_result, true);

		if (isset($curl_result["item"])) {
			$brands = $curl_result["item"];

			foreach ($brands as $brand) {
				$DocpartManufacturer = new DocpartManufacturer(
					$brand["name"],
					$brand["id"],
					'',
					$storage_options['office_id'],
					$storage_options['storage_id'],
					true
				);

				if ($DocpartManufacturer->valid) {
					array_push($this->ProductsManufacturers, $DocpartManufacturer);
				}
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

$ob = new tmparts_enclosure($_POST["article"], $storage_options);
exit(json_encode($ob));
