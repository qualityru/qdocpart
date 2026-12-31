<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках

//Класс продукта
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartProduct.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");


class forward_motors_enclosure
{
	public $result;
	public $Products = array(); //Список товаров
	private $token;

	public function __construct($article, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$this->result = 0; //По умолчанию
		$this->token = null;

		/*****Учетные данные*****/
		$login = $storage_options["login"];
		$password = $storage_options["password"];
		$url_api = "https://openapi.forward-motors.com/api/auth/login";
		$url_api_parts = "https://openapi.forward-motors.com/api/2.0/parts?Phrase=";
		/*****Учетные данные*****/

		// if (!empty($login) && !empty($password)) {
		// 	$url = $url_api . "?username=" . $login . "&password=" . $password;
		// }

		if(!empty($login) && !empty($password)) {
			$auth_fields = array(
				'username' => $login,
				'password' => $password
			);
		}

		$auth_field_string = http_build_query($auth_fields);

		$ch = curl_init($url_api);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $auth_field_string);
		curl_setopt($ch, CURLOPT_HEADER, 0);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded'));

		$curl_result = curl_exec($ch);
		$result = json_decode($curl_result, true);

		if (!empty($result["token"])) {
			$this->token = $result["token"];
		} else {
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_error("Ошибка получения Token 1 шаг", print_r($curl_result, true));
			}
		}

		//ЛОГ [API-запрос] (вся информация о запросе)
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_api_request("CURL-запрос на авторизацию 1 шаг", $url_api . "<br>", $curl_result, "Полученный токен: " . $this->token);
		}

		if (curl_errno($ch)) {
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_error("CURL-ошибка 1 шаг", print_r(curl_error($ch), true));
			}
		}

		curl_close($ch);

		// Запрашиваем товары по артикулу.
		$url_api_parts = $url_api_parts . $article . "&inStockOnly=false";

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url_api_parts);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
		curl_setopt($ch, CURLOPT_HEADER, 0);
		curl_setopt($ch, CURLOPT_POST, 0);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array("Authorization: Bearer $this->token"));

		$result = curl_exec($ch);

		//ЛОГ [API-запрос] (вся информация о запросе)
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_api_request("Получение списка брендов по артикулу " . $article, $url_api_parts . "<br>Метод GET", $result, print_r(json_decode($result, true), true));
		}

		if (curl_errno($ch)) {
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_error("CURL-ошибка", print_r(curl_error($ch), true));
			}
		}
		curl_close($ch);
		$storages_answer = json_decode($result, true);
		//curl_close($ch);
		$time_to_exe = NULL;
		$time_to_exe_guaranteed = NULL;
		$storage = NULL;
		$storageId = NULL;
		$min_order = 1;
		$probability = 1;

		//Цикл по складам поставщика
		foreach ($storages_answer as $storage_answer) {
			if (!empty($storage_answer['warehouseName'])) {
				$storage = $storage_answer['warehouseName'];
				//$storageId = $storage_answer['warehouseId'];

			}
			if (!empty($storage_answer['offers'])) {
				foreach ($storage_answer['offers'] as $storage_offer) {
					$product_offer_id = $storage_offer['goodId'];
					$product_offer_brand = $storage_offer['brand'];
					$product_offer_article = $storage_offer['cat'];
					$product_offer_name = $storage_offer['name'];
					$product_offer_models = $storage_offer['models'];
					$product_offer_price = $storage_offer['price'];

					preg_match('/\d+/', $storage_offer['num'], $matches);
          $product_offer_num = (int)$matches[0];

					//Наценка
					$markup = $storage_options["markups"][(int)$product_offer_price];
					if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
					{
						$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
					}

					$price_purchase = $product_offer_price + $product_offer_price * $markup;

					$DocpartProduct = new DocpartProduct(
						$product_offer_brand,
						$product_offer_article,
						$product_offer_name,
						$product_offer_num,
						$price_purchase,
						$time_to_exe + $storage_options["additional_time"],
						$time_to_exe_guaranteed + $storage_options["additional_time"],
						$storage,
						$min_order,
						$probability,
						$storage_options["office_id"],
						$storage_options["storage_id"],
						$storage_options["office_caption"],
						$storage_options["color"],
						$storage_options["storage_caption"],
						$product_offer_price,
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

						$analogs = $storage_offer['analogs'];
						if (!empty($analogs)) {
							foreach ($analogs as $analog) {
								$product_offer_id = $analog['goodId'];
								$product_offer_brand = $analog['brand'];
								$product_offer_article = $analog['cat'];
								$product_offer_name = $analog['name'];
								$product_offer_models = $analog['models'];
								$product_offer_price = $analog['price'];

								preg_match('/\d+/', $storage_offer['num'], $matches);
								$product_offer_num = (int)$matches[0];

								//Наценка
								$markup = $storage_options["markups"][(int)$product_offer_price];
								if ($markup == NULL) //Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
								{
									$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
								}

								$price_purchase = $product_offer_price + $product_offer_price * $markup;

								$DocpartProduct = new DocpartProduct(
									$product_offer_brand,
									$product_offer_article,
									$product_offer_name,
									$product_offer_num,
									$price_purchase,
									$time_to_exe + $storage_options["additional_time"],
									$time_to_exe_guaranteed + $storage_options["additional_time"],
									$storage,
									$min_order,
									$probability,
									$storage_options["office_id"],
									$storage_options["storage_id"],
									$storage_options["office_caption"],
									$storage_options["color"],
									$storage_options["storage_caption"],
									$product_offer_price,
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
						}
					}
				}
			}
		}

		$this->result = 1;

		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - ОСТАТКИ]
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список список остатков", print_r($this->Products, true));
		}
	} //~function __construct($article)
}; //~class forward_motors_enclosure

//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);

//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-JSON"));
//ЛОГ - СОЗДАНИЕ ФАЙЛА ЛОГА
$DocpartSuppliersAPI_Debug->start_log();

$ob = new forward_motors_enclosure($_POST["article"], $storage_options);
exit(json_encode($ob));
