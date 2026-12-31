<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);//Предотвратить вывод сообщений об ошибках
//Класс продукта
require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/docpart/DocpartManufacturer.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/docpart/DocpartSuppliersAPI_Debug.php");


class x_orion
{
	public $status;
	
	public $ProductsManufacturers = array();//Список товаров
	
	public function __construct($article, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
		
		$this->status = 0;//По умолчанию

		
		/*****Учетные данные*****/
		$token = $storage_options["token"];
		/*****Учетные данные*****/



        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://www.x-orion.ru/api/v1/external/brands:search?code=' . $article,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
				'accept: application/json',
				'Authorization: Bearer ' . $token
            ),
        ));

        $curl_result = curl_exec($curl);
			
		// -------------------------------------------------------------------------------------------------

		//ЛОГ [API-запрос] (вся информация о запросе)
		if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
		{
			$DocpartSuppliersAPI_Debug->log_api_request("Получение списка брендов по артикулу ".$article, "https://www.x-orion.ru/api/v1/external/brands:search", $curl_result, print_r(json_decode($curl_result, true), true) );
		}
		
		if(curl_errno($curl))
		{
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
			{
				$DocpartSuppliersAPI_Debug->log_error("Есть ошибка", curl_error($curl) );
			}
		}

		curl_close($curl);

		$result = json_decode($curl_result, true);

		
		$manufacturers = $result["brands"];
		
		
		//--------------По данным ответа---------------//
		foreach ($manufacturers as $manufacturer) 
		{
			$DocpartManufacturer = new DocpartManufacturer(
				$manufacturer,
				0,
				"",
				$storage_options["office_id"],
				$storage_options["storage_id"],
				true,
				array()
			);
			
			array_push($this->ProductsManufacturers, $DocpartManufacturer);
		}
		
		
			
		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - БРЭНДЫ]
		if($DocpartSuppliersAPI_Debug->suppliers_api_debug)
		{
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список брендов", print_r($this->ProductsManufacturers, true) );
		}
		
		$this->status = 1;
	}
};//~class x_orion





//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object( array("storage_id"=>$storage_options["storage_id"], "api_script_name"=>__FILE__, "api_type"=>"CURL-HTTP-JSON") );
//ЛОГ - СОЗДАНИЕ ФАЙЛА ЛОГА
$DocpartSuppliersAPI_Debug->start_log();



$ob = new x_orion($_POST["article"], $storage_options);
exit(json_encode($ob));
?>