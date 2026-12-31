<?php
//Класс продукта
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartProduct.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class tmparts_enclosure
{

	public $result = 0;
	public $Products = array();

	public function __construct($article, $manufacturers, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$api_key = $storage_options["api_key"];
		$enable_nalog = (int) $storage_options["enable_nalog"] == 1 ? true :
			false;
		$is_in_stock_in_home_warehouses_only = (int) $storage_options["is_in_stock_in_home_warehouses_only"] == 1 ? true :
			false;

		$contract_id = $storage_options["contract_id"];
		$outlet_id = $storage_options["outlet_id"];
		$warehouse_id = $storage_options["warehouse_id"];

		$url = "https://api.tiss.ru/external/v1/product-offers/by-brand-and-product-code";
		$headers = array(
			'X-External-Api-Key: ' . $api_key,
			'Content-Type: application/json',
			'Accept: application/json'
		);

		$postdata = array(
			"contractId" => $contract_id,
			"outletId" => $outlet_id,
			"priceFrom" => null,
			"priceTo" => null,
			"deliveryMinDays" => null,
			"deliveryMaxDays" => null,
			"offersMaxNum" => null,
			"orderByPrice" => true,
			"enableAnalog" => $enable_nalog,
			"warehouses" => array(
				// $warehouse_id
			),
			"isInStockInHomeWarehousesOnly" => $is_in_stock_in_home_warehouses_only
		);

		foreach ($manufacturers as $manufacturer) {

			$postdata["products"] = array(
				array(
					"productCode" => $article,
					"brandName" => $manufacturer["manufacturer"]
				)
			);


			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
			curl_setopt($ch, CURLOPT_HEADER, 0);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 20);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);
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

			$curl_result = json_decode($curl_result, true);

			if (!empty($curl_result)) {
				foreach ($curl_result as $info) {
					foreach ($info["items"] as $item) {
						foreach ($item["offers"] as $offer) {
							$price = (float)$offer["price"];

							//Наценка
							$markup = $storage_options["markups"][(int)$price];
							if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
							{
								$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
							}

							//Срок доставки
							$time_to_exe = $offer["deliveryInfo"]["workDays"];
							$time_to_exe_guaranteed = $time_to_exe;

							// $time_to_exe = 0;
							// $time_arrive = new DateTime( $offer["deliveryInfo"]["date"] );//Время поступления
							// $time_now = new DateTime();
							// $time_now->setTime( 0, 0 ); //Устанавливаем 00:00
							// $time_interval = $time_arrive->diff( $time_now ); //Разница между датой поступления и текущей датой.
							// $time_to_exe = $time_interval->days; //Получаем дни (int)

							// $time_to_exe_guaranteed = 0;
							// $time_arrive = new DateTime( $offer["deliveryInfo"]["guaranteedDate"] );//Время поступления
							// $time_now = new DateTime();
							// $time_now->setTime( 0, 0 ); //Устанавливаем 00:00
							// $time_interval = $time_arrive->diff( $time_now ); //Разница между датой поступления и текущей датой.
							// $time_to_exe_guaranteed = (int)$time_interval->days; //Получаем дни (int)

							$min_order = $offer["minPackSize"];
							if ($min_order == 0) $min_order = 1;

							$DocpartProduct = new DocpartProduct(
								$item["brandName"],
								$item["productCode"],
								$item["productName"],
								$offer["amount"],
								$price + $price * $markup,
								$time_to_exe + $storage_options["additional_time"],
								$time_to_exe_guaranteed + $storage_options["additional_time"],
								$offer["warehouseName"],
								$min_order,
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

$ob = new tmparts_enclosure($_POST["article"], json_decode($_POST["manufacturers"], true), $storage_options);
exit(json_encode($ob));
