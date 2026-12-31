<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках


//Класс продукта
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartProduct.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class avtokama_enclosure
{
	public $result;

	public $Products = array(); //Список товаров


	public function __construct($article, $manufacturers, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$this->result = 0;//По умолчанию

		/*****Учетные данные*****/
		$token = $storage_options["token"];
		/*****Учетные данные*****/


		for ($m = 0; $m < count($manufacturers); $m++) {
			$ch = curl_init();
			// установка URL и других необходимых параметров
			curl_setopt($ch, CURLOPT_URL, "https://avtokama-centr.ru/api/offers");
			curl_setopt($ch, CURLOPT_HEADER, 0);
			curl_setopt($ch, CURLOPT_HTTPHEADER, array("Authorization: Bearer " . $token, "Content-Type: application/json"));
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('id' => $manufacturers[$m]["manufacturer_id"])));
			// загрузка страницы и выдача её браузеру
			$curl_result = curl_exec($ch);

			//ЛОГ [API-запрос] (вся информация о запросе)
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_api_request("Получение остатков по артикулу " . $article . " и производителю " . $manufacturers[$m]["manufacturer"] . " (ID " . $manufacturers[$m]["manufacturer_id"] . ")", "https://avtokama-centr.ru/api/offers", $curl_result, print_r(json_decode($curl_result, true), true));
			}

			if (curl_errno($ch)) {
				//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
				if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
					$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", curl_error($ch));
				}
			}

			// завершение сеанса и освобождение ресурсов
			curl_close($ch);


			$curl_result = json_decode($curl_result, true);
			$offers = array();

			if (isset($curl_result["article"]) && $curl_result["article"] != "") {
				$offers[] = $curl_result;
			}

			foreach ($offers as $offer) {
				$price = (float)$offer["price"];

				//Наценка
				$markup = $storage_options["markups"][(int)$price];
				if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
				{
					$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
				}

				//Создаем объек товара и добавляем его в список:
				$DocpartProduct = new DocpartProduct(
					$offer["brand"],
					$offer["article"],
					$offer["name"],
					$offer["balance"],
					$price + $price * $markup,
					$offer["delivery"] + $storage_options["additional_time"],
					$offer["delivery"] + $storage_options["additional_time"],
					$offer["store"],
					1,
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

				if ($DocpartProduct->valid == true) {
					array_push($this->Products, $DocpartProduct);
				}
			}
		}

		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - ОСТАТКИ]
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список остатков", print_r($this->Products, true));
		}

		$this->result = 1;
	} //~function __construct($article)
}; //~class avtokama_enclosure

//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));

$ob = new avtokama_enclosure(
	$_POST["article"],
	json_decode($_POST["manufacturers"], true),
	$storage_options
);
exit(json_encode($ob));
