<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках

//Класс бренда
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartManufacturer.php");

//ЛОГ - ПОДКЛЮЧЕНИЕ КЛАССА
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/DocpartSuppliersAPI_Debug.php");

class atez_enclosure
{
	public $status = 0;
	public $ProductsManufacturers = array();
	private $storage_options = array();


	public function __construct($article, $storage_options)
	{
		//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
		$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();

		$this->storage_options = $storage_options;

		$this->status = 0; //По умолчанию
		$items_order = $storage_options["items_order"];

		/*****Учетные данные*****/
		$login = $storage_options["login"];
		$password = $storage_options["password"];
		$service = 'info';
		$action = 'getBrandsByArticle';
		/*****Учетные данные*****/

		$ch = curl_init();
		$url_request = "https://api.atez.ru/api/info/get-brands-by-article";

		$postdata = json_encode(
			array(
				'user' => $login,
				'password' => $password,
				'service' => $service,
				'action' => $action,
				'param' => array('code' => $article, 'lang' => 'ru')
			)
		);

		$curl = curl_init();
		curl_setopt($curl, CURLOPT_URL, "https://api.atez.ru/api/info/get-brands-by-article");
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
			$xml = simplexml_load_string($curl_result);
			$DocpartSuppliersAPI_Debug->log_api_request("Получение остатков по артикулу " . $article, $url_request, htmlentities($curl_result), print_r($xml, true));
		}

		if (curl_errno($curl)) {
			//ЛОГ - [СООБЩЕНИЕ С ОШИБКОЙ]
			if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
				$DocpartSuppliersAPI_Debug->log_error("CURL-ошибка", print_r(curl_error($curl), true));
			}
		}

		curl_close($curl);

		if (!empty($products_all['result'])) {
			foreach ($products_all['result'] as $product) {
				if (!empty($product['name'])) {
					
					$name = $product['name'];
					$brand = $product['brand'];

					//Поставщик передает в $product['name'] бренд вместо имени
					$DocpartManufacturer = new DocpartManufacturer(
						$name,
						$brand_id = null,
						'',
						$storage_options["office_id"],
						$storage_options["storage_id"],
						$synonyms_single_query = true,
						$params = ''
					);
					array_push($this->ProductsManufacturers, $DocpartManufacturer);
				}
			}
		}



		//ЛОГ [РЕЗУЛЬТИРУЮЩИЙ ОБЪЕКТ - ОСТАТКИ]
		if ($DocpartSuppliersAPI_Debug->suppliers_api_debug) {
			$DocpartSuppliersAPI_Debug->log_supplier_handler_result("Список производителей", print_r($this->ProductsManufacturers, true));
		}

		$this->status = 1;
	} //~function __construct($article)

}; //~class atez_enclosure



//Настройки подключения к складу
$storage_options = json_decode($_POST["storage_options"], true);
//ЛОГ - СОЗДАНИЕ ОБЪЕКТА
$DocpartSuppliersAPI_Debug = DocpartSuppliersAPI_Debug::getInstance();
//ЛОГ - ИНИЦИАЛИЗАЦИЯ ПАРАМЕТРОВ ОБЪЕКТА
$DocpartSuppliersAPI_Debug->init_object(array("storage_id" => $storage_options["storage_id"], "api_script_name" => __FILE__, "api_type" => "CURL-HTTP-XML"));
//ЛОГ - СОЗДАНИЕ ФАЙЛА ЛОГА
$DocpartSuppliersAPI_Debug->start_log();


$ob = new atez_enclosure($_POST["article"], $storage_options);
exit(json_encode($ob));
