<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках

require_once($_SERVER["DOCUMENT_ROOT"] . "/config.php");

//Класс бренда
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartManufacturer.php");


//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");


class ruval_enclosure
{
	public $status;
	public $ProductsManufacturers = array(); //Список товаров

	public function __construct($article, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$this->status = 0;//По умолчанию

		/*****Учетные данные*****/
		$login = $storage_options["login"];
		$password = $storage_options["password"];
		/*****Учетные данные*****/

		$base64_str = base64_encode($login . ":" . $password);
		$headers = array(
			"Authorization: Basic {$base64_str}"
		);

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, "https://ruval.ru/core/api/Search/Products/VendorCode?vendorCode=" . $article);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
		curl_setopt($ch, CURLOPT_HEADER, 0);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		$curl_result = curl_exec($ch);

		//ЛОГ [API-запрос] (вся информация о запросе)
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_api_request("Получение списка брендов по артикулу " . $article, "https://ruval.ru/core/api/Search/Products/VendorCode?vendorCode=" . $article . "<br>Метод GET", $curl_result, print_r(json_decode($curl_result, true), true));
		}

		if (curl_errno($ch)) {
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_error("CURL-ошибка", print_r(curl_error($ch), true));
			}
		}

		$manufacturers = json_decode($curl_result, true);

		foreach ($manufacturers as $manufacturer) {
			$DocpartManufacturer = new DocpartManufacturer(
				$manufacturer["vendorName"],
				0,
				$manufacturer["name"],
				$storage_options["office_id"],
				$storage_options["storage_id"],
				true
			);

			array_push($this->ProductsManufacturers, $DocpartManufacturer);
		}

		$this->status = 1;

		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - БРЭНДЫ]
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список брендов", print_r($this->ProductsManufacturers, true));
		}
	} //~function __construct($article)
}; //~class ruval_enclosure

//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));
//ЛОГ - СОЗДАНИЕ ФАЙЛА ЛОГА
$DocpartSuppliersAPI_Debug->start_log();

$ob = new ruval_enclosure($_POST["article"], $storage_options);
exit(json_encode($ob));
