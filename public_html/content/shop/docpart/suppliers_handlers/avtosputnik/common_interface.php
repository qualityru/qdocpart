<?php

use function PHPSTORM_META\map;

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);//Предотвратить вывод сообщений об ошибках

require_once( $_SERVER["DOCUMENT_ROOT"]."/content/shop/docpart/DocpartProduct.php" );

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class avtosputnik_enclosure
{
	public $result = 0; 
	public $Products = array();
	
	public function __construct($article, $manufacturer, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
		
		$login = $storage_options["login"];
		$password = $storage_options["password"];
	
		$postdata = array(
			"login"=>$login,
			"password"=>$password,
		);

		//Заголовки
		$headers = array(
			"accept: application/json",
			"Content-Type: application/json"
		);
		
		$url = "https://newapi.auto-sputnik.ru/users/login";
		
		// Получаем токен
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_HTTPHEADER, 0);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_POST,1);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		
		$curl_result = curl_exec($ch);

		curl_close($ch);

		//ЛОГ [API-запрос] (вся информация о запросе)
		if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
		{
			$DocpartSuppliersAPI_Debug->log_api_request("Запрос токена", $url, $curl_result, print_r(json_decode($curl_result, true), true) );
		}

		$curl_result = json_decode($curl_result, true);

		if(curl_errno($ch))
		{
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
			{
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при получении остатков.<br>".print_r(curl_error($ch), true) );
			}
			return;
		}

		if(!empty($curl_result["error"]))
		{
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
			{
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при получении остатков.<br>".print_r($curl_result, true) );
			}
			return;

		}

		$token = $curl_result["token"];

		$url_brands = "https://newapi.auto-sputnik.ru/products/getbrands?articul=" . $article;

		//Заголовки
		$headers[] = "Authorization: Bearer " . $token;

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_HTTPHEADER, 0);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_URL, $url_brands);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

		$curl_result = curl_exec($ch);
		
		curl_close($ch);

		//ЛОГ [API-запрос] (вся информация о запросе)
		if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
		{
			$DocpartSuppliersAPI_Debug->log_api_request("Получение остатков по артикулу ".$article, $url_brands, $curl_result, print_r(json_decode($curl_result, true), true) );
		}

		$curl_result = json_decode($curl_result, true);

		if(curl_errno($ch))
		{
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
			{
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при получении остатков.<br>".print_r(curl_error($ch), true) );
			}
			return;
		}

		if(!empty($curl_result["error"]))
		{
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
			{
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при получении остатков.<br>".print_r($curl_result, true) );
			}
			return;

		}

		if(count($curl_result["data"]) > 30)
		{
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
			{
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Количество брендов по артикулу более 30.<br>".print_r($curl_result, true) );
			}
			return;
		}

		foreach($curl_result["data"] as $brand)
		{
			$url_products = "https://newapi.auto-sputnik.ru/products/getproducts";

			$postdata = array(
				"articul" => $article,
				"brand" => $brand["brand"]["name"],
				"analogi" => true,
				"tranzit" => true,
			);

			$ch = curl_init();
			curl_setopt($ch, CURLOPT_HTTPHEADER, 0);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_URL, $url_products);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

			$curl_result = curl_exec($ch);
			
			curl_close($ch);

			//ЛОГ [API-запрос] (вся информация о запросе)
			if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
			{
				$DocpartSuppliersAPI_Debug->log_api_request("Получение остатков по артикулу ".$article . " и производителю " . $brand["brand"]["name"], $url_products, $curl_result, print_r(json_decode($curl_result, true), true) );
			}

			$curl_result = json_decode($curl_result, true);

			if(curl_errno($ch))
			{
				//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
				if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
				{
					$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при получении остатков.<br>".print_r(curl_error($ch), true) );
				}
				return;
			}

			if(!empty($curl_result["error"]))
			{
				//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
				if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
				{
					$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при получении остатков.<br>".print_r($curl_result, true) );
				}
			}

			if(isset($curl_result["data"]) && !empty($curl_result["data"]))
			{
				foreach($curl_result["data"] as $product)
				{
					$price = $product["price"];
					
					$markup = $storage_options["markups"][(int)$price];
					if($markup == NULL)//Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
					{
						$markup = $storage_options["markups"][count($storage_options["markups"])-1];
					}
					
					$price_for_custumer = $price + $price*$markup;
					
					//Срок доставки
					$time_to_exe = 0;
					$time_arrive = new DateTime( $product["delivery_date"] );//Время поступления
					$time_now = new DateTime();
					$time_now->setTime( 0, 0 ); //Устанавливаем 00:00
					$time_interval = $time_arrive->diff( $time_now ); //Разница между датой поступления и текущей датой.
					$time_to_exe = $time_interval->days; //Получаем дни (int)
					
					$time_to_exe_guaranteed = $time_to_exe;
				
					$DocpartProduct = new DocpartProduct($product["brand"]["name"],
						$product["articul"],
						$product["name"],
						$product["quantity"],
						$price_for_custumer,
						$time_to_exe + $storage_options["additional_time"],
						$time_to_exe_guaranteed + $storage_options["additional_time"],
						0,
						$product["min"],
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
						NULL,
						array("rate"=>$storage_options["rate"])
					);
			
					if($DocpartProduct->valid)
					{
						array_push($this->Products, $DocpartProduct);
					}				
				
				}
			}
		}
		
		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - ОСТАТКИ]
		if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
		{
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список остатков", print_r($this->Products, true) );
		}
		
		$this->result = 1;
	}
}


//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object( array("storage_id"=>$storage_options["storage_id"], "api_script_name"=>__FILE__, "api_type"=>"CURL-HTTP-JSON") );
//ЛОГ - СОЗДАНИЕ ФАЙЛА ЛОГА
$DocpartSuppliersAPI_Debug->start_log();




$ob =  new avtosputnik_enclosure($_POST["article"], json_decode($_POST["manufacturers"], true), $storage_options);
exit( json_encode($ob) );
?>