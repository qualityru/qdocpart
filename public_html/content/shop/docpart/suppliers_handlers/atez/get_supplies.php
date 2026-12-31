<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках

//Класс продукта
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartProduct.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class atez_enclosure
{

	public $result;
	public $Products = array(); //Список товаров
	private $storage_options = array();

	public function __construct($article, $manufacturers, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$this->storage_options  = $storage_options;
		$this->result = 0; //По умолчанию

		/*****Учетные данные*****/
		$login = $storage_options["login"];
		$password = $storage_options["password"];
		$service = 'provider';
		$action = 'getPriceList';
		$url_request = 'https://api.atez.ru/api/provider/get-price-list';
		/*****Учетные данные*****/
		foreach ($manufacturers as $manufacturer) {
			$postdata = json_encode(
				array(
					'user' => $login,
					'password' => $password,
					'service' => $service,
					'action' => $action,
					'container' => array(array('code' => $article, 'producer' => $manufacturer['manufacturer'], 'options' => array("useAnalogs" => "Y")))
				)
			);

			$curl = curl_init();
			curl_setopt($curl, CURLOPT_URL, "https://api.atez.ru/api/provider/get-price-list");
			curl_setopt($curl, CURLOPT_HTTPHEADER, array("Content-Type: application/json"));

			curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($curl, CURLOPT_POST, true);
			curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 20);
			curl_setopt($curl, CURLOPT_TIMEOUT, 20);
			curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);

			$curl_result = curl_exec($curl);

			$products_all = json_decode($curl_result, true);


			//ЛОГ [API-запрос] (вся информация о запросе)
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_api_request("Получение остатков по артикулу " . $article, $url_request, htmlentities($curl_result), print_r($curl_result, true));
			}

			if (curl_errno($curl)) {
				//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
				if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
					$DocpartSuppliersAPI_Debug->log_error("CURL-ошибка", print_r(curl_error($curl), true));
				}
			}

			curl_close($curl);

			if (!empty($products_all['container'][0]['data'])) {
				foreach ($products_all['container'][0]['data'] as $product) {
					if (!empty($product['code'])) {
						$article = $product['code'];
						$manufacturer = $product['producer'];
						$price = $product['price'];
						$name = $product['caption'];
						$exist = $product['rest'];
						$time_to_exe = $product['deliverydays_min'] + $storage_options["additional_time"];
						$time_to_exe_guaranteed = $product['deliverydays_max'] + $time_to_exe + $storage_options["additional_time"];
						$min_order = $product['minquantity'];
						$probability = $product['provider_rating'];
						$itemtype = $product['itemtype'];
						$storage = $product['direction'];


						$markup = $storage_options["markups"][(int)$price];
						if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
						{
							$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
						}
						$price_for_custumer = $price + $price * $markup;
						$price_for_custumer = $price + $price * $markup;
						$json = '';

						//Создаем объек товара и добавляем его в список:
						$DocpartProduct = new DocpartProduct(
							$manufacturer,
							$article,
							$name,
							$exist,
							$price_for_custumer,
							$time_to_exe,
							$time_to_exe_guaranteed,
							$storage,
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
							$json,
							array("rate" => $storage_options["rate"])
						);

						if ($DocpartProduct->valid == true) {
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
	} //~function __construct($article)

}; //~class atez_enclosure


//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-XML"));


$ob = new atez_enclosure($_POST["article"], json_decode($_POST["manufacturers"], true), $storage_options);
exit(json_encode($ob));
