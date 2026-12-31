<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);//Предотвратить вывод сообщений об ошибках

require_once( $_SERVER["DOCUMENT_ROOT"]."/content/shop/docpart/DocpartProduct.php" );

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class motexc_enclosure
{
	public $result = 0; 
	public $Products = array();
	
	public function __construct($article, $storage_options, $manufacturers)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
		
		$login = $storage_options["login"];
		$password = $storage_options["password"];
		$delivery_address_code = $storage_options["delivery_address_code"];
		$in_store_pickup = $storage_options["in_store_pickup"];

	
		$postdata = array(
			"login"=>$login,
			"password"=>$password,
		);

		//Заголовки
		$headers = array(
			"Accept: application/json",
			"Content-Type: application/json"
		);
		
		$url = "https://api.motexc.by/api/v1/Auth/login";
		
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

		if(curl_errno($ch))
		{
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
			{
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при запросе токена.<br>".print_r(curl_error($ch), true) );
			}
			return;
		}

		curl_close($ch);

		//ЛОГ [API-запрос] (вся информация о запросе)
		if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
		{
			$DocpartSuppliersAPI_Debug->log_api_request("Запрос токена", $url, $curl_result, print_r(json_decode($curl_result, true), true) );
		}

		$curl_result = json_decode($curl_result, true);

		$token = isset($curl_result["response"]["token"]) ? $curl_result["response"]["token"] : "";

		if($token == "")
		{
			return;
		}

		//Заголовки
		$headers[] = "Authorization: Bearer " . $token;
		
        foreach($manufacturers as $manufacturer)
        {
            $url = "https://api.motexc.by/api/v1/Articles/Search?code=" . $article . "&brand=" . $manufacturer["manufacturer"] . "&InStorePickup=" . $in_store_pickup ."&DeliveryAddressCode=" . $delivery_address_code . "&withanalogs=1";
		
            // Получаем токен
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_HTTPHEADER, 0);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            
            $curl_result = curl_exec($ch);

            if(curl_errno($ch))
            {
                //ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
                if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
                {
                    $DocpartSuppliersAPI_Debug->log_error("Есть ошибка", "Ошибка при запросе цен.<br>".print_r(curl_error($ch), true) );
                }
                return;
            }

            curl_close($ch);

            //ЛОГ [API-запрос] (вся информация о запросе)
            if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
            {
                $DocpartSuppliersAPI_Debug->log_api_request("Получение предложений по артикулу " . $article . " и производителю " . $manufacturer["manufacturer"], $url, $curl_result, print_r(json_decode($curl_result, true), true) );
            }

            $curl_result = json_decode($curl_result, true);

            foreach($curl_result["response"]["articles"] as $offer)
            {
                $price = $offer["price"];
                
                $markup = $storage_options["markups"][(int)$price];
                if($markup == NULL)//Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
                {
                    $markup = $storage_options["markups"][count($storage_options["markups"])-1];
                }
                
                $target = DateTime::createFromFormat('YmdHis', $offer["deliveryDate"]);
                $now = new DateTime();
                $secondsDiff = $target->getTimestamp() - $now->getTimestamp();
                $time_to_exe = (int) ceil($secondsDiff / 86400);
                $time_to_exe = max(0, $time_to_exe);
                
                $DocpartProduct = new DocpartProduct($offer["brand"],
                    $offer["code"],
                    $offer["description"],
                    (int)$offer["quantity"],
                    $price + $price*$markup,
                    $time_to_exe,
                    $time_to_exe,
                    $offer["storeInfo"],
                    $offer["multiple"],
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
		
		
		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - БРЭНДЫ]
		if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
		{
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список брендов", print_r($this->Products, true) );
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



$ob = new motexc_enclosure($_POST["article"], $storage_options, json_decode($_POST["manufacturers"], true));
exit( json_encode($ob) );
?>