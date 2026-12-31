<?php
//Класс продукта
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartProduct.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class Magistral_enclosure
{

	public $result = 0;
	public $Products = array();

	public function __construct($article, $manufacturers, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$token = $storage_options["token"];

		$headers = array(
			"Authorization: Bearer " . $token
		);

		foreach ($manufacturers as $manufacturer) {

			$url = "https://api.magistral-nn.ru/api/v1/parts/find?article=" . $article . "&brand=" . $manufacturer["manufacturer"];

			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_HEADER, 0);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
			$curl_result = curl_exec($ch);

			//ЛОГ [API-запрос] (вся информация о запросе)
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_api_request("Получение остатков по артикулу " . $article . " и производителю " . $manufacturer["manufacturer"], $url, $curl_result, print_r(json_decode($curl_result, true), true));
			}

			if (curl_errno($ch)) {
				//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
				if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
					$DocpartSuppliersAPI_Debug->log_error("CURL-ошибка", print_r(curl_error($ch), true));
				}
			}

			curl_close($ch);

			if (!isset($curl_result["error"])) {
				$offers = json_decode($curl_result, true);
				foreach ($offers as $offer) {
					$price = (float)$offer["price"];

					//Наценка
					$markup = $storage_options["markups"][(int)$price];
					if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
					{
						$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
					}

					$DocpartProduct = new DocpartProduct(
						$offer["brand"],
						$offer["article"],
						$offer["name"],
						$offer["quantity"],
						$price + $price * $markup,
						$offer["deliveryTime"] + $storage_options["additional_time"],
						$offer["deliveryTimeMax"] + $storage_options["additional_time"],
						$offer["supplier"],
						$offer["lotQuantity"],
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
						null,
						array("rate" => $storage_options["rate"])
					);

					if ($DocpartProduct->valid) {
						array_push($this->Products, $DocpartProduct);
					}
				}

				//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - ОСТАТКИ]
				if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
					$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список остатков", print_r($this->Products, true));
				}

				$this->result = 1;
			}
		}
	}
};

//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));

$ob = new Magistral_enclosure($_POST["article"], json_decode($_POST["manufacturers"], true), $storage_options);
exit(json_encode($ob));
