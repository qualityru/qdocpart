<?php
/**
 * Серверный скрипт для создания файла sitemap.xml
*/
ini_set('display_errors', 0);
ini_set('max_execution_time', 1000);

require_once($_SERVER["DOCUMENT_ROOT"]."/config.php");
$DP_Config = new DP_Config;

//Подключение к БД
try
{
	$db_link = new PDO('mysql:host='.$DP_Config->host.';dbname='.$DP_Config->db, $DP_Config->user, $DP_Config->password);
}
catch (PDOException $e) 
{
    $answer = array();
	$answer["status"] = false;
	$answer["message"] = "No DB connect";
	exit( json_encode($answer) );
}
$db_link->query("SET NAMES utf8;");



//Для работы с пользователями
require_once($_SERVER["DOCUMENT_ROOT"]."/content/users/dp_user.php");

//Проверяем доступ в панель управления
if( ! DP_User::isAdmin())
{
	$answer = array();
	$answer["status"] = false;
	$answer["message"] = 'Forbidden';
	exit(json_encode($answer));
}



// -------------------------------------------------------------------------------
//Защита от CSRF-атак
require_once($_SERVER["DOCUMENT_ROOT"]."/content/users/stop_csrf.php");
// -------------------------------------------------------------------------------



// Список выбранных материалов
$url_list = false;
if(isset($_POST["url_list"]))
{
	$url_list = json_decode($_POST["url_list"], true);
}



// Максимальное число url в одном файле
$max_url = 30000;

// Максимальный вес файла в байтах (5 MB)
$max_size = 5242880;

// Количество созданных файлов sitemap
$cnt__sitemap = 0;

// Создаем директорию для хранения формируемых файлов
if( ! file_exists($_SERVER["DOCUMENT_ROOT"]."/sitemap_files/") )
{
	mkdir($_SERVER["DOCUMENT_ROOT"]."/sitemap_files/", 0755, true);
}

// Удаляем старые файлы
$i = 1;
while(file_exists($_SERVER["DOCUMENT_ROOT"]."/sitemap_files/sitemap".$i.".xml")){
	unlink($_SERVER["DOCUMENT_ROOT"]."/sitemap_files/sitemap".$i.".xml");
	$i++;
}


// Формируем файлы sitemap
$i = 1;
if(!empty($url_list)){
	foreach($url_list as $url){
		
		$url = $url['url'];
		
		if($cnt__sitemap === 0){
			$cnt__sitemap++;
			// Создаем файл
			$file_path = $_SERVER["DOCUMENT_ROOT"]."/sitemap_files/sitemap".$cnt__sitemap.".xml";
			$sitemap = fopen($file_path, "w");
			$i = 1;
			fwrite($sitemap, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n");
			fwrite($sitemap, "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n");
		}
		
		
		fwrite($sitemap, "<url>\n");
			fwrite($sitemap, "<loc>".$DP_Config->domain_path.$url."</loc>\n");
			fwrite($sitemap, "<changefreq>monthly</changefreq>\n");
			fwrite($sitemap, "<priority>1</priority>\n");
		fwrite($sitemap, "</url>\n");
		
		
		$i++;
		
		
		if( (filesize($_SERVER["DOCUMENT_ROOT"]."/sitemap_files/sitemap".$cnt__sitemap.".xml") > $max_size) || $i > $max_url){
			fwrite($sitemap, "</urlset>");
			fclose($sitemap);
			$cnt__sitemap++;
			
			// Создаем файл
			$file_path = $_SERVER["DOCUMENT_ROOT"]."/sitemap_files/sitemap".$cnt__sitemap.".xml";
			$sitemap = fopen($file_path, "w");
			$i = 1;
			fwrite($sitemap, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n");
			fwrite($sitemap, "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n");
		}
	}
}





/////////////////////////////////////////////////////////////////////////////////////////////////





// Формируем массив url товаров каталога
$url_array = array();
$no_published_flag_categories = array();
$url_categories = array();

$all_categories_query = $db_link->prepare("SELECT `id`, `url`, `parent`, `published_flag` FROM `shop_catalogue_categories` ORDER BY `level`, `order`");
$all_categories_query->execute();

while($category_record = $all_categories_query->fetch())
{
	
	if($category_record["published_flag"] == 0){
		$no_published_flag_categories[$category_record["id"]] = true;
		continue;
	}
	
	if(isset($no_published_flag_categories[$category_record["parent"]]) && $no_published_flag_categories[$category_record["parent"]] == true){
		$no_published_flag_categories[$category_record["id"]] = true;
		continue;
	}
	
	$category_url = $category_record["url"];
	$category_id  = (int) $category_record["id"];
	$url_categories[$category_id] = $category_url;
	
	// Категория 
	$url_array[] = $category_url;

}

unset($no_published_flag_categories);

// Продукты
$query_id_tmp = 0;
do
{
	
	$products_query = $db_link->prepare("SELECT `id`, `category_id`, `alias`, `published_flag` FROM `shop_catalogue_products` WHERE `id` > $query_id_tmp ORDER BY `id` ASC LIMIT 50000;");
	$products_query->execute();
	
	while($product = $products_query->fetch())
	{
		$query_id_tmp = $product["id"];
		
		if($product["published_flag"] == 0){
			continue;
		}
		
		//URL товара
		if($DP_Config->product_url == "id")
		{
			$product_url = $url_categories[$product["category_id"]]."/".$product["id"];
		}
		else
		{
			$product_url = $url_categories[$product["category_id"]]."/".$product["alias"];
		}
		
		$url_array[] = $product_url;
	}
	
	
	// Формируем файлы sitemap
	foreach($url_array as $url){
		
		if($cnt__sitemap === 0){
			$cnt__sitemap++;
			//Создаем файл
			$file_path = $_SERVER["DOCUMENT_ROOT"]."/sitemap_files/sitemap".$cnt__sitemap.".xml";
			$sitemap = fopen($file_path, "w");
			$i = 1;
			fwrite($sitemap, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n");
			fwrite($sitemap, "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n");
		}
		
		
		fwrite($sitemap, "<url>\n");
			fwrite($sitemap, "<loc>".$DP_Config->domain_path.$url."</loc>\n");
			fwrite($sitemap, "<changefreq>monthly</changefreq>\n");
			fwrite($sitemap, "<priority>1</priority>\n");
		fwrite($sitemap, "</url>\n");
		
		
		$i++;
		
		
		if( (filesize($_SERVER["DOCUMENT_ROOT"]."/sitemap_files/sitemap".$cnt__sitemap.".xml") > $max_size) || $i > $max_url)
		{
			fwrite($sitemap, "</urlset>");
			fclose($sitemap);
			$cnt__sitemap++;
			
			// Создаем файл
			$file_path = $_SERVER["DOCUMENT_ROOT"]."/sitemap_files/sitemap".$cnt__sitemap.".xml";
			$sitemap = fopen($file_path, "w");
			$i = 1;
			fwrite($sitemap, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n");
			fwrite($sitemap, "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n");
		}
	}
	
	
	$url_array = array();
	
}while($products_query->rowCount() > 0);


// Закрываем последний файл
fwrite($sitemap, "</urlset>");
fclose($sitemap);


// Формируем индексный файл
$file_path = $_SERVER["DOCUMENT_ROOT"]."/sitemap.xml";
$sitemap = fopen($file_path, "w");
fwrite($sitemap, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n");
fwrite($sitemap, "<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n");
for($i=$cnt__sitemap; $i > 0; $i--)
{
	fwrite($sitemap, "<sitemap>\n");
        fwrite($sitemap, "<loc>".$DP_Config->domain_path."sitemap_files/sitemap".$i.".xml"."</loc>\n");
    fwrite($sitemap, "</sitemap>\n");
}
fwrite($sitemap, "</sitemapindex>");
fclose($sitemap);


echo "Ok";
?>