<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках


//Класс бренда
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartManufacturer.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class abom_enclosure
{
	public $status;
	public $ProductsManufacturers = array(); //Список товаров

	public function __construct($article, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();


		$this->status = 0; //По умолчанию

		/*****Учетные данные*****/
		$api_key = $storage_options["api_key"];
		/*****Учетные данные*****/

		$headers = array(
			'Authorization: ' . $api_key,
			'Content-Type: application/json'
		);


		//Запрос по артикулу:
		$ch = curl_init();
		// установка URL и других необходимых параметров
		curl_setopt($ch, CURLOPT_URL, "http://api.1bom.ru/v2/clarify-brand?article=" . $article);
		curl_setopt($ch, CURLOPT_HEADER, 0);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		// загрузка страницы и выдача её браузеру
		$result = curl_exec($ch);
		// завершение сеанса и освобождение ресурсов

		//ЛОГ [API-запрос] (вся информация о запросе)
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_api_request("Получение производителей по артикулу " . $article, "http://api.1bom.ru/v2/clarify-brand?article=" . $article . "<br>Авторизация через HTTPHEADER Authorization: " . $api_key, $result, print_r(json_decode($result, true), true));
		}

		if (curl_errno($ch)) {
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", curl_error($ch));
			}
		}

		curl_close($ch);


		$result = json_decode($result, true);

		if (!empty($result["data"]) && $result["success"] == 1) {
			foreach ($result["data"] as $manufacturer) {
				$DocpartManufacturer = new DocpartManufacturer(
					$manufacturer["brand"],
					$manufacturer["standard_id"],
					$manufacturer["name"],
					$storage_options["office_id"],
					$storage_options["storage_id"],
					true
				);

				array_push($this->ProductsManufacturers, $DocpartManufacturer);
			}
		}

		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - БРЭНДЫ]
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список брендов", print_r($this->ProductsManufacturers, true));
		}

		$this->status = 1;
	} //~function __construct($article)
}; //~class berg_enclosure


//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));
//ЛОГ - СОЗДАНИЕ ФАЙЛА ЛОГА
$DocpartSuppliersAPI_Debug->start_log();


$ob = new abom_enclosure($_POST["article"], $storage_options);
exit(json_encode($ob));
