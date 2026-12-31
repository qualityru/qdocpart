<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках

//Класс бренда
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartManufacturer.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class moskvorechie_enclosure
{
	public $status;
	public $ProductsManufacturers = array(); //Список товаров

	public function __construct($article, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$this->status = 0;//По умолчанию

		/*****Учетные данные*****/
		$api_key = $storage_options["api_key"];
		$search_ref = $storage_options["search_ref"];
		$search_trade = $storage_options["search_trade"];
		$avail = $storage_options["avail"];
		$agreement_id = $storage_options["agreement_id"];
		$delivery_addresses_id = $storage_options["delivery_addresses_id"];
		/*****Учетные данные*****/

		$url = "https://api.moskvorechie.ru/v1/search/brands?number=" . $article . "&search_ref=" . $search_ref . "&search_trade=" . $search_trade . "&avail=" . $avail;

		$headers = [
			"X-API-Key: " . $api_key,
			"X-Agreement-ID: " . $agreement_id,
			"X-Filial-ID: " . $delivery_addresses_id
		];

		// инициализация сеанса
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
		curl_setopt($ch, CURLOPT_HTTPHEADER, 0);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

		$curl_result = curl_exec($ch);

		//ЛОГ API-запроса
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_api_request("Получение списка брендов по артикулу " . $article, $url, $curl_result, print_r(json_decode($curl_result, true), true));
		}

		$curl_result = json_decode($curl_result, true);
		$brands = $curl_result["data"][0]["positions"];

		//Формируем массив брэндов:
		foreach ($brands as $brand) {
			$DocpartManufacturer = new DocpartManufacturer(
				$brand["brand"],
				0,
				$brand['description'],
				$storage_options["office_id"],
				$storage_options["storage_id"],
				true
			);

			array_push($this->ProductsManufacturers, $DocpartManufacturer);
		}

		//ЛОГ результата запроса
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список брендов", print_r($this->ProductsManufacturers, true));
		}

		$this->status = 1;
	} //~function __construct($article)
}; //~class moskvorechie_enclosure


//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));
//ЛОГ - СОЗДАНИЕ ФАЙЛА ЛОГА
$DocpartSuppliersAPI_Debug->start_log();

$ob = new moskvorechie_enclosure($_POST["article"], $storage_options);
exit(json_encode($ob));
