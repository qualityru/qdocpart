<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

//Класс продукта
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartProduct.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class ruval_enclosure
{
	public $result;
	public $Products = array(); //Список товаров

	public function __construct($article, $manufacturers, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$this->result = 0;//По умолчанию

		/*****Учетные данные*****/
		$login = $storage_options["login"];
		$password = $storage_options["password"];
		$use_online_storages = $storage_options["use_online_storages"];
		/*****Учетные данные*****/

		$base64_str = base64_encode($login . ":" . $password);
		$headers = array(
			"Authorization: Basic {$base64_str}",
			"Content-Type: application/json"
		);

		foreach ($manufacturers as $manufacturer) {
			$postfields = array(
				"keys" => array(
					array(
						"vendorCode" => $article,
						"vendorName" => $manufacturer["manufacturer"]
					)
				)
			);

			if ($use_online_storages) {
				$postfields["onlineApisKey"] = array(
					"vendorCode" => $article,
					"vendorName" => $manufacturer["manufacturer"]
				);
			}

			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, "https://ruval.ru/core/api/v2.2/Offers/ProductKey");
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
			curl_setopt($ch, CURLOPT_HEADER, 0);
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postfields));
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			$curl_result = curl_exec($ch);

			//ЛОГ [API-запрос] (вся информация о запросе)
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_api_request("Получение списка предложений по артикулу " . $article . " и производителю " . $manufacturer["manufacturer"], "https://ruval.ru/core/api/v2.2/Offers/ProductKey" . "<br>Метод POST", $curl_result, print_r(json_decode($curl_result, true), true));
			}

			if (curl_errno($ch)) {
				//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
				if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
					$DocpartSuppliersAPI_Debug->log_error("CURL-ошибка", print_r(curl_error($ch), true));
				}
			}

			$curl_result = json_decode($curl_result, true);

			$product = $curl_result["include"]["products"][0];
			$offers = $curl_result['data'];

			$product_manufacturer = $product["vendorName"];
			$product_article = $product["vendorCode"];
			$product_name = $product["name"];

			foreach ($offers as $item) {
				$price = $item['price'];
				//Наценка
				$markup = $storage_options["markups"][(int)$price];
				if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
				{
					$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
				}

				$time_to_exe = isset($item['repositoryDeliveryTime']["sourceStockDeliveryTime"]["deliveryTime"]) ? $item['repositoryDeliveryTime']["sourceStockDeliveryTime"]["deliveryTime"] : 0;

				$DocpartProduct = new DocpartProduct(
					$product_manufacturer,
					$product_article,
					$product_name,
					$item['quantity'],
					$price + $price * $markup,
					$time_to_exe + $storage_options["additional_time"],
					$time_to_exe + $storage_options["additional_time"],
					$item['warehouse'],
					$item["quantityMultiplicity"],
					$storage_options["probability"],
					$storage_options["office_id"],
					$storage_options["storage_id"],
					$storage_options["office_caption"],
					$storage_options["color"],
					$storage_options["storage_caption"],
					$price,
					$markup,
					2,
					0,
					0,
					'',
					'',
					array("rate" => $storage_options["rate"])
				);

				if ($DocpartProduct->valid) {
					array_push($this->Products, $DocpartProduct);
				}
			}

			// Запрос аналогов
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, "https://ruval.ru/core/api/Search/Analogues?vendorCode=" . $article . "&vendorName=" . $manufacturer["manufacturer"] . "&includeSearched=false");
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
			curl_setopt($ch, CURLOPT_HEADER, 0);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			$curl_result = curl_exec($ch);

			//ЛОГ [API-запрос] (вся информация о запросе)
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_api_request("Получение списка аналогов по артикулу " . $article . " и бренду " . $manufacturer["manufacturer"], "https://ruval.ru/core/api/Search/Analogues?vendorCode=" . $article . "&vendorName=" . $manufacturer["manufacturer"] . "&includeSearched=false<br>Метод GET", $curl_result, print_r(json_decode($curl_result, true), true));
			}

			$analogs = json_decode($curl_result, true);

			foreach ($analogs as $analog) {
				$postfields = array(
					"keys" => array(
						array(
							"vendorCode" => $analog["vendorPurifiedCode"],
							"vendorName" => $analog["vendorName"]
						)
					)
				);

				if ($use_online_storages) {
					$postfields["onlineApisKey"] = array(
						"vendorCode" => $article,
						"vendorName" => $manufacturer["manufacturer"]
					);
				}

				$ch = curl_init();
				curl_setopt($ch, CURLOPT_URL, "https://ruval.ru/core/api/v2.2/Offers/ProductKey");
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
				curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
				curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
				curl_setopt($ch, CURLOPT_HEADER, 0);
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postfields));
				curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
				$curl_result = curl_exec($ch);

				//ЛОГ [API-запрос] (вся информация о запросе)
				if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
					$DocpartSuppliersAPI_Debug->log_api_request("Получение списка предложений по артикулу " . $analog["vendorPurifiedCode"] . " и производителю " . $analog["vendorName"], "https://ruval.ru/core/api/v2.2/Offers/ProductKey" . "<br>Метод POST", $curl_result, print_r(json_decode($curl_result, true), true));
				}

				if (curl_errno($ch)) {
					//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
					if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
						$DocpartSuppliersAPI_Debug->log_error("CURL-ошибка", print_r(curl_error($ch), true));
					}
				}

				$curl_result = json_decode($curl_result, true);

				$product = $curl_result["include"]["products"][0];
				$offers = $curl_result['data'];

				$product_manufacturer = $product["vendorName"];
				$product_article = $product["vendorCode"];
				$product_name = $product["name"];

				foreach ($offers as $item) {
					$price = $item['price'];
					//Наценка
					$markup = $storage_options["markups"][(int)$price];
					if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
					{
						$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
					}

					$time_to_exe = isset($item['repositoryDeliveryTime']["sourceStockDeliveryTime"]["deliveryTime"]) ? $item['repositoryDeliveryTime']["sourceStockDeliveryTime"]["deliveryTime"] : 0;

					$DocpartProduct = new DocpartProduct(
						$product_manufacturer,
						$product_article,
						$product_name,
						$item['quantity'],
						$price + $price * $markup,
						$time_to_exe + $storage_options["additional_time"],
						$time_to_exe + $storage_options["additional_time"],
						$item['warehouse'],
						$item["quantityMultiplicity"],
						$storage_options["probability"],
						$storage_options["office_id"],
						$storage_options["storage_id"],
						$storage_options["office_caption"],
						$storage_options["color"],
						$storage_options["storage_caption"],
						$price,
						$markup,
						2,
						0,
						0,
						'',
						'',
						array("rate" => $storage_options["rate"])
					);

					if ($DocpartProduct->valid) {
						array_push($this->Products, $DocpartProduct);
					}
				}
			}
		}

		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - ОСТАТКИ]
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список остатков", print_r($this->Products, true));
		}

		$this->result = 1;
	} //~function __construct($article)
}; //~class ruval_enclosure

//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));


$ob = new ruval_enclosure($_POST["article"], json_decode($_POST["manufacturers"], true), $storage_options);
exit(json_encode($ob));
