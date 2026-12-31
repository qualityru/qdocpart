<?php

// ini_set('error_reporting', E_ALL);
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);

header('Content-Type: text/html; charset=utf-8');

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);//Предотвратить вывод сообщений об ошибках


require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/docpart/DocpartProduct.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/docpart/DocpartSuppliersAPI_Debug.php");


class x_orion
{
    public $result = 0;
    public $Products = array();

    public function __construct($article, $manufacturers, $storage_options)
    {
        //ЛОГ - СОЗДАНИЕ ОБЪЕКТА
        $DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

        $this->result = 0;//По умолчанию

        $time_now = time();//Время сейчас

        /*****Учетные данные*****/
        $token = $storage_options["token"];
        /*****Учетные данные*****/



        foreach ($manufacturers as $manufacturer) {


            $brand = urlencode($manufacturer["manufacturer"]);
            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => 'https://www.x-orion.ru/api/v1/external/offers:search?code='.$article.'&brand='.$brand.'&with_crosses='.$storage_options["with_crosses"].'&with_offers='.$storage_options["with_offers"].'&with_non_returnable='.$storage_options["with_non_returnable"],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_HTTPHEADER => array(
					'accept: application/json',
					'Authorization: Bearer ' . $token
                ),
            ));

            $curl_result = curl_exec($curl);


            curl_close($curl);

            // -------------------------------------------------------------------------------------------------

            //ЛОГ [API-запрос] (вся информация о запросе)
            if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
                $DocpartSuppliersAPI_Debug->log_api_request("Получение остатков по артикулу " . $article . " и бренду " . $brand, "https://www.x-orion.ru/api/v1/external/offers:search", $curl_result, print_r(json_decode($curl_result, true), true));
            }

            if (curl_errno($curl)) {
                //ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
                if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
                    $DocpartSuppliersAPI_Debug->log_error("Есть ошибка", curl_error($curl));
                }
            }

            curl_close($curl);

            $result = json_decode($curl_result, true);
            
            $products = $result["offers"];
			
			//--------------По данным ответа---------------//
			foreach ($products as $product) {
				$price = (int)$product["price"];

				//Наценка
				$markup = $storage_options["markups"][(int)$price];
				if ($markup == NULL)//Если цена выше, чем максимальная точка диапазона - наценка определяется последним элементов в массиве
				{
					$markup = $storage_options["markups"][count($storage_options["markups"]) - 1];
				}

				$min_order = $product["multiplicity"];
				if (empty($min_order)) {
					$min_order = 1;
				}

				$time_to_exe = (strtotime($product["delivery_date_time_start"]) - time()) / 60 / 60 / 24;
				$time_to_exe_guaranted = (strtotime($product["delivery_date_time_end"]) - time()) / 60 / 60 / 24;
				
				
				// //Создаем объек товара и добавляем его в список:
				$DocpartProduct = new DocpartProduct($product["brand"],
					$product["code"],
					$product["name"],
					$product["count"],
					$price + $price * $markup,
					$time_to_exe + $storage_options["additional_time"],
					$time_to_exe_guaranted + $storage_options["additional_time"],
					NULL,
					$min_order,
					$storage_options["probability"],
					$storage_options["office_id"],
					$storage_options["storage_id"],
					$storage_options["office_caption"],
					$storage_options["color"],
					$storage_options["storage_caption"],
					$price,
					$markup,
					2, 0, 0, '', json_encode([])
				);
				if ($DocpartProduct->valid == true) {
					array_push($this->Products, $DocpartProduct);
				}
			}
		
            


            // -------------------------------------------------------------------------------------------------

            //ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - ОСТАТКИ]
            if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
                $DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список остатков", print_r($this->Products, true));
            }

            $this->result = 1;
        }
    }
};
//~class x_orion


//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object( array("storage_id"=>$storage_options["storage_id"], "api_script_name"=>__FILE__, "api_type"=>"CURL-HTTP-JSON") );


$ob = new x_orion($_POST["article"], json_decode($_POST["manufacturers"], true), $storage_options);
exit(json_encode($ob));
?>