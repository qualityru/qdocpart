<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках
//Класс продукта
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartProduct.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class abom_enclosure
{

	public $result;
	public $Products = array(); //Список товаров

	public function __construct($article, $manufacturers, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		//Получаем данные
		$api_key = $storage_options["api_key"];

		$headers = array(
			'Authorization: ' . $api_key,
			'Content-Type: application/json'
		);

		foreach ($manufacturers as $manufacturer) {

			//Запрос по артикулу:
			$ch = curl_init();
			// установка URL и других необходимых параметров
			curl_setopt($ch, CURLOPT_URL, "http://api.1bom.ru/v2/get-offers?article=" . $article . "&brand=" . $manufacturer["manufacturer"] . "&standard_id=" . $manufacturer["manufacturer_id"]);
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
				$DocpartSuppliersAPI_Debug->log_api_request("Получение остатков по артикулу " . $article . " и производителю " . $manufacturer['manufacturer'], "http://api.1bom.ru/v2/get-offers?article=" . $article . "&brand=" . $manufacturer["manufacturer"] . "&standard_id=" . $manufacturer["manufacturer_id"], $result, print_r(json_decode($result, true), true));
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
				$products = $result['data'];

				foreach ($products as $product) {

					//Наценка
					$markup = $storage_options["markups"][(float)$product['price']];
					if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
					{
						$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
					}

					//Создаем объек товара и добавляем его в список:
					$DocpartProduct = new DocpartProduct(
						$product['brand'],
						$product['article'],
						$product['name'],
						$product['reserve_quantity'],
						$product['price'] + $product['price'] * $markup,
						$product['term'] + $storage_options["additional_time"],
						$product['term'] + $storage_options["additional_time"],
						$product['warehouse'],
						$product['multiplicity'],
						$storage_options["probability"],
						$storage_options["office_id"],
						$storage_options["storage_id"],
						$storage_options["office_caption"],
						$storage_options["color"],
						$storage_options["storage_caption"],
						$product['price'],
						$markup,
						2,
						0,
						0,
						'',
						NULL,
						array("rate" => $storage_options["rate"])
					);

					array_push($this->Products, $DocpartProduct);
				}
			} else {
				//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
				if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
					$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", print_r($result, true));
				}
			}

			$ch = curl_init();
			// установка URL и других необходимых параметров
			curl_setopt($ch, CURLOPT_URL, "http://api.1bom.ru/v2/get-offers-with-analogs?article=" . $article . "&brand=" . $manufacturer["manufacturer"] . "&standard_id=" . $manufacturer["manufacturer_id"]);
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
				$DocpartSuppliersAPI_Debug->log_api_request("Получение остатков аналогов по артикулу " . $article . " и производителю " . $manufacturer['manufacturer'], "http://api.1bom.ru/v2/get-offers-with-analogs?article=" . $article . "&brand=" . $manufacturer["manufacturer"] . "&standard_id=" . $manufacturer["manufacturer_id"], $result, print_r(json_decode($result, true), true));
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
				$products = $result['data'];

				foreach ($products as $product) {

					//Наценка
					$markup = $storage_options["markups"][(float)$product['price']];
					if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
					{
						$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
					}

					//Создаем объек товара и добавляем его в список:
					$DocpartProduct = new DocpartProduct(
						$product['brand'],
						$product['article'],
						$product['name'],
						$product['reserve_quantity'],
						$product['price'] + $product['price'] * $markup,
						$product['term'] + $storage_options["additional_time"],
						$product['term'] + $storage_options["additional_time"],
						$product['warehouse'],
						$product['multiplicity'],
						$storage_options["probability"],
						$storage_options["office_id"],
						$storage_options["storage_id"],
						$storage_options["office_caption"],
						$storage_options["color"],
						$storage_options["storage_caption"],
						$product['price'],
						$markup,
						2,
						0,
						0,
						'',
						NULL,
						array("rate" => $storage_options["rate"])
					);

					array_push($this->Products, $DocpartProduct);
				}
			} else {
				//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
				if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
					$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", print_r($result, true));
				}
			}
		}

		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - ОСТАТКИ]
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список остатков", print_r($this->Products, true));
		}

		$this->result = 1;
	}
}


//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));

$ob = new abom_enclosure($_POST["article"], json_decode($_POST["manufacturers"], true), $storage_options);
exit(json_encode($ob));
