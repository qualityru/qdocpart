<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках

//Класс продукта
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartProduct.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class moskvorechie_enclosure
{
	public $result;
	public $Products = array(); //Список товаров

	public function __construct($article, $manufacturers, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$this->result = 0;//По умолчанию

		/*****Учетные данные*****/
		$api_key = $storage_options["api_key"];
		$search_ref = $storage_options["search_ref"];
		$search_trade = $storage_options["search_trade"];
		$avail = $storage_options["avail"];
		$hide_extstor = $storage_options["hide_extstor"];
		$agreement_id = $storage_options["agreement_id"];
		$delivery_addresses_id = $storage_options["delivery_addresses_id"];
		/*****Учетные данные*****/

		$headers = [
			"X-API-Key: " . $api_key,
			"X-Agreement-ID: " . $agreement_id,
			"X-Filial-ID: " . $delivery_addresses_id
		];

		//ТЕПЕРЬ ПОЛУЧАЕМ СПИСОК ТОВАРОВ ПО ВСЕМ БРЭНДАМ:
		foreach ($manufacturers as $manufacturer) //Цикл по массиву брэндов
		{
			$url = "https://api.moskvorechie.ru/v1/search/articles?number=" . $article . "&brand=" . $manufacturer["manufacturer"] . "&search_ref=" . $search_ref . "&search_trade=" . $search_trade . "&avail=" . $avail . "&hide_extstor=" . $hide_extstor;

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
				$DocpartSuppliersAPI_Debug->log_api_request("Получение списка товаров по артикулу " . $article . " и брэнду " . urlencode($manufacturer["manufacturer"]), $url, $curl_result, print_r(json_decode($curl_result, true), true));
			}

			$curl_result = json_decode($curl_result, true);
			$offers_type = $curl_result["data"];

			foreach ($offers_type as $offer_type) {
				foreach ($offer_type as $offer) {
					$price = (float)$offer["price"];

					//Наценка
					$markup = $storage_options["markups"][(int)$price];
					if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
					{
						$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
					}

					$time_to_exe = (int)$offer["delivery_period"] / 24;

					//Данные для sao
					$sao_data = array(
						"gid" => $offer["gid"]
					);
					$sao_json = json_encode($sao_data);

					//Создаем объек товара и добавляем его в список:
					$DocpartProduct = new DocpartProduct(
						$offer["brand"],
						$offer["number"],
						$offer["description"],
						$offer["availability"],
						$price + $price * $markup,
						$time_to_exe + $storage_options["additional_time"],
						$time_to_exe + $storage_options["additional_time"],
						$offer["stock_name"],
						$offer["packing"],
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
						$sao_json,
						array("rate" => $storage_options["rate"])
					);

					if ($DocpartProduct->valid == true) {
						array_push($this->Products, $DocpartProduct);
					}
				} //~foreach   
			} //~foreach
		}

		$this->result = 1;

		//ЛОГ результата запроса
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список товаров", print_r($this->Products, true));
		}
	} //~function __construct($article)
}; //~class moskvorechie_enclosure

//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));

$ob = new moskvorechie_enclosure($_POST["article"], json_decode($_POST["manufacturers"], true), $storage_options);
exit(json_encode($ob));
