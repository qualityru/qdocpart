<?php
/**
 * Copyright © 2012-2026, Docpart
 * 
 * Вспомогательные функции
*/
defined('_ASTEXE_') or die('No access');

//Получение строки URL страницы
function getPageUrl()
{
    $pageURL = 'http';
	if( isset($_SERVER["HTTPS"]) )
	{
		if ($_SERVER["HTTPS"] == "on") 
		{
			$pageURL .= "s";
		}
	}
    $pageURL .= "://";
    if ($_SERVER["SERVER_PORT"] != "80") 
    {
        $pageURL .= $_SERVER["SERVER_NAME"].":".$_SERVER["SERVER_PORT"].$_SERVER["REQUEST_URI"];
    } 
    else 
    {
        $pageURL .= $_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    }
    return $pageURL;
}//~function getPageUrl()


// ********************************************************************************************

//Определие маршрута страницы
function getPageRoute()
{
    //Получаем строку маршрута:
    $page_path = parse_url(getPageUrl(), PHP_URL_PATH);
    
    //Убираем index.php/, если есть
    $page_path = str_replace("index.php/", "", $page_path);
    
    //Если первый знак - "/", убираем:
    if($page_path[0] == "/")
    {
        $page_path = substr_replace($page_path, "", 0, 1);
    }
    //Если последний знак - "/", убираем:
	if( strlen($page_path) > 0 )
	{
		if($page_path[strlen($page_path)-1] == "/")
		{
			$page_path = substr_replace($page_path, "", strlen($page_path)-1, 1);
		}
	}
    
    
    return $page_path;
}//~function getPageRoute()


// ********************************************************************************************


//Функция сортировки объектов по порядку включения
function sort_by_order($f1,$f2)
{
	if($f1->order < $f2->order) return -1;
    elseif($f1->order > $f2->order) return 1;
    else return 0;
}



// ********************************************************************************************


//Функция получения альтернативного варианта страницы (по псевдониму)
function get_alternative_page()
{
    global $DP_Content;
    global $DP_Config;
    global $db_link;
    global $url_route;
    global $category_id;
    global $product_id;
    
    //Проверяем, выводится ли категория
	$category_query = $db_link->prepare('SELECT * FROM `shop_catalogue_categories` WHERE `url` = ?;');
	$category_query->execute( array($url_route) );
	
	$category = $category_query->fetch();
	
    if($category != false)
    {
        //Переинициализируем поля объекта DP_Content
        $DP_Content->value = $category["value"];
        $DP_Content->url = $category["url"];
        $DP_Content->content_type = "category";
        $DP_Content->title_tag = $category["title_tag"];
        if($DP_Content->title_tag == "")$DP_Content->title_tag = $DP_Content->value;
        $DP_Content->description_tag = $category["description_tag"];
        $DP_Content->keywords_tag = $category["keywords_tag"];
        if( isset($category["author_tag"]) )
		{
			$DP_Content->author_tag = $category["author_tag"];
		}
		else
		{
			$DP_Content->author_tag = "";
		}
        $DP_Content->robots_tag = $category["robots_tag"];
        $DP_Content->modules_array = array(31, 34);
        $DP_Content->alternative_flag = true;

        $category_id = $category["id"];//ID категории - используется в скриптах вывода каталога
        
        //Задаем содержимое страницы - скрипт вывода каталога
        $php_file = fopen("content/shop/catalogue/catalogue_for_customer.php", "r");
        $DP_Content->content = fread($php_file, filesize("content/shop/catalogue/catalogue_for_customer.php"));
        fclose($php_file);
		
		return;
    }
	
	
	//Если не категория, пробуем определить, является ли товаром
	//В этом случае, берем от $url_route последний алиас и проверяем
	/**
	 * Алиас может быть как уникальным алиасом товара, либо id товара - определяется настройкой
	*/
	$url_route_components = explode("/", $url_route);
	$category_url = "";
	for($i=0; $i < count($url_route_components)-1; $i++)
	{
		if($i > 0) $category_url .= "/";
		$category_url .= $url_route_components[$i];
	}
	$product_url = $url_route_components[count($url_route_components)-1];
	
	//Проверяем наличие такой категории
	$category_query = $db_link->prepare('SELECT * FROM `shop_catalogue_categories` WHERE `url` = ?;');
	$category_query->execute( array($category_url) );
	
	$category = $category_query->fetch();
	
	if($category != false)
	{
		$category_id = $category["id"];
		
		//Проверяем наличие такого товара в категории
		if($DP_Config->product_url == "id")
		{
			$product_query = $db_link->prepare('SELECT * FROM `shop_catalogue_products` WHERE `category_id` = ? AND `id`=?;');
			$product_query->execute( array($category_id, $product_url) );
		}
		else
		{
			$product_query = $db_link->prepare('SELECT * FROM `shop_catalogue_products` WHERE `category_id` = ? AND `alias`=?;');
			$product_query->execute( array($category_id, $product_url) );
		}
		$product = $product_query->fetch();
		

		if($product != false)
		{
			//Переинициализируем поля объекта DP_Content
			$DP_Content->value = $product["caption"];
			$DP_Content->url = $product_url;
			$DP_Content->content_type = "product";
			$DP_Content->title_tag = $product["title_tag"];
			if($DP_Content->title_tag == "")$DP_Content->title_tag = $DP_Content->value;
			$DP_Content->description_tag = $product["description_tag"];
			$DP_Content->keywords_tag = $product["keywords_tag"];
			$DP_Content->author_tag = "";
			$DP_Content->robots_tag = $product["robots_tag"];
			$DP_Content->modules_array = array(31, 34);
			$DP_Content->alternative_flag = true;
			
			$product_id = $product["id"];//ID продукты - используется в скриптах вывода продукта
			//Задаем содержимое страницы - скрипт вывода каталога
			$php_file = fopen("content/shop/catalogue/product_page_for_customer.php", "r");
			$DP_Content->content = fread($php_file, filesize("content/shop/catalogue/product_page_for_customer.php"));
			fclose($php_file);
			
			return;
		}
	}
	
	
	
	//Если не товар - далее определяем, возможно это проценка с ЧПУ. Конфигурация и исчерпывающее описание есть в config.php
	if( $DP_Config->chpu_search_config["chpu_search_on"] == true )
	{
		//Используем массив $url_route_components, полученный выше
		if( count($url_route_components) > 0 )
		{
			//Первый элемент - подходит по ЧПУ-проценку
			if( $url_route_components[0] == $DP_Config->chpu_search_config["level_1"]["url"] )
			{
				//УРОВЕНЬ 1 (у него единственный простейший режим)
				if( count($url_route_components) == 1 )
				{
					//Переинициализируем поля объекта DP_Content
					$DP_Content->value = $DP_Config->chpu_search_config["level_1"]["h1"];
					$DP_Content->url = $url_route;
					$DP_Content->content_type = $DP_Config->chpu_search_config["level_1"]["content_type"];
					$DP_Content->title_tag = $DP_Config->chpu_search_config["level_1"]["title_tag"];
					$DP_Content->description_tag = $DP_Config->chpu_search_config["level_1"]["description_tag"];
					$DP_Content->keywords_tag = $DP_Config->chpu_search_config["level_1"]["keywords_tag"];
					$DP_Content->author_tag = "";
					$DP_Content->robots_tag = "";
					$DP_Content->modules_array = array(31, 34);
					$DP_Content->alternative_flag = true;
					
					$DP_Content->service_data = array("article_search_chpu"=>true);
					
					//Хлебные крошки для материала
					$DP_Content->service_data["bread_crumbs"] = array();
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"], "caption"=>$DP_Config->chpu_search_config["level_1"]["h1"]);
					
					$DP_Content->content = $DP_Config->chpu_search_config["level_1"]["content"];
					if( $DP_Content->content_type == "php" )
					{
						$php_file = fopen($_SERVER["DOCUMENT_ROOT"].$DP_Content->content, "r");
						$DP_Content->content = fread($php_file, filesize($_SERVER["DOCUMENT_ROOT"].$DP_Content->content));
						fclose($php_file);
					}
					return;
				}
				

				//УРОВЕНЬ 2 (может быть один из трех режимов)
				if( count($url_route_components) == 2 )
				{
					//УРОВЕНЬ 2, РЕЖИМ 1
					if( $url_route_components[1] == $DP_Config->chpu_search_config["level_2"]["mode_1"]["url"] )
					{
						//Переинициализируем поля объекта DP_Content
						$DP_Content->value = $DP_Config->chpu_search_config["level_2"]["mode_1"]["h1"];
						$DP_Content->url = $url_route;
						$DP_Content->content_type = $DP_Config->chpu_search_config["level_2"]["mode_1"]["content_type"];
						$DP_Content->title_tag = $DP_Config->chpu_search_config["level_2"]["mode_1"]["title_tag"];
						$DP_Content->description_tag = $DP_Config->chpu_search_config["level_2"]["mode_1"]["description_tag"];
						$DP_Content->keywords_tag = $DP_Config->chpu_search_config["level_2"]["mode_1"]["keywords_tag"];
						$DP_Content->author_tag = "";
						$DP_Content->robots_tag = "";
						
						$DP_Content->content = $DP_Config->chpu_search_config["level_2"]["mode_1"]["content"];
						if( $DP_Content->content_type == "php" )
						{
							$php_file = fopen($_SERVER["DOCUMENT_ROOT"].$DP_Content->content, "r");
							$DP_Content->content = fread($php_file, filesize($_SERVER["DOCUMENT_ROOT"].$DP_Content->content));
							fclose($php_file);
						}
						
						
						$DP_Content->modules_array = array(31, 34);
						$DP_Content->alternative_flag = true;
						
						$DP_Content->service_data = array("article_search_chpu"=>true);
						
						//Хлебные крошки для материала
						$DP_Content->service_data["bread_crumbs"] = array();
						$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"], "caption"=>$DP_Config->chpu_search_config["level_1"]["h1"]);
						$DP_Content->service_data["bread_crumbs"][] = array("url"=>$url_route, "caption"=>$DP_Content->value);
						return;
					}
					
					//УРОВЕНЬ 2, РЕЖИМ 2
					else if( $url_route_components[1] == $DP_Config->chpu_search_config["level_2"]["mode_2"]["url"] )
					{
						//Переинициализируем поля объекта DP_Content
						$DP_Content->value = $DP_Config->chpu_search_config["level_2"]["mode_2"]["h1"];
						$DP_Content->url = $url_route;
						$DP_Content->content_type = $DP_Config->chpu_search_config["level_2"]["mode_2"]["content_type"];
						$DP_Content->title_tag = $DP_Config->chpu_search_config["level_2"]["mode_2"]["title_tag"];
						$DP_Content->description_tag = $DP_Config->chpu_search_config["level_2"]["mode_2"]["description_tag"];
						$DP_Content->keywords_tag = $DP_Config->chpu_search_config["level_2"]["mode_2"]["keywords_tag"];
						$DP_Content->author_tag = "";
						$DP_Content->robots_tag = "";
						
						$DP_Content->content = $DP_Config->chpu_search_config["level_2"]["mode_2"]["content"];
						if( $DP_Content->content_type == "php" )
						{
							$php_file = fopen($_SERVER["DOCUMENT_ROOT"].$DP_Content->content, "r");
							$DP_Content->content = fread($php_file, filesize($_SERVER["DOCUMENT_ROOT"].$DP_Content->content));
							fclose($php_file);
						}
						
						$DP_Content->modules_array = array(31, 34);
						$DP_Content->alternative_flag = true;
						
						$DP_Content->service_data = array("article_search_chpu"=>true);
						
						//Хлебные крошки для материала
						$DP_Content->service_data["bread_crumbs"] = array();
						$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"], "caption"=>$DP_Config->chpu_search_config["level_1"]["h1"]);
						$DP_Content->service_data["bread_crumbs"][] = array("url"=>$url_route, "caption"=>$DP_Content->value);
						return;
					}
					//УРОВЕНЬ 2, РЕЖИМ 3 (остается только конкретный укзанный производитель)
					else
					{
						//Строка с производителем. Сразу заменяем в ней код слеша на знак косой черты
						$manufacturer = mb_strtoupper(htmlentities(str_replace($DP_Config->chpu_search_config["slash_code"],'/',$url_route_components[1]), ENT_QUOTES, "UTF-8"), "UTF-8");
						
						
						$DP_Content->value = str_replace('<manufacturer>', $manufacturer, $DP_Config->chpu_search_config["level_2"]["mode_3"]["h1"]);
						$DP_Content->url = $url_route;
						$DP_Content->content_type = $DP_Config->chpu_search_config["level_2"]["mode_3"]["content_type"];
						$DP_Content->title_tag = str_replace('<manufacturer>', $manufacturer, $DP_Config->chpu_search_config["level_2"]["mode_3"]["title_tag"]);
						$DP_Content->description_tag = str_replace('<manufacturer>', $manufacturer, $DP_Config->chpu_search_config["level_2"]["mode_3"]["description_tag"]);
						$DP_Content->keywords_tag = str_replace('<manufacturer>', $manufacturer, $DP_Config->chpu_search_config["level_2"]["mode_3"]["keywords_tag"]);
						$DP_Content->author_tag = "";
						$DP_Content->robots_tag = "";
						
						$DP_Content->content = $DP_Config->chpu_search_config["level_2"]["mode_3"]["content"];
						if( $DP_Content->content_type == "php" )
						{
							$php_file = fopen($_SERVER["DOCUMENT_ROOT"].$DP_Content->content, "r");
							$DP_Content->content = fread($php_file, filesize($_SERVER["DOCUMENT_ROOT"].$DP_Content->content));
							fclose($php_file);
						}
						$DP_Content->content = str_replace('<manufacturer>', $manufacturer, $DP_Content->content);
						
						
						$DP_Content->modules_array = array(31, 34);
						$DP_Content->alternative_flag = true;
						
						$DP_Content->service_data = array("article_search_chpu"=>true);
						
						//Хлебные крошки для материала
						$DP_Content->service_data["bread_crumbs"] = array();
						$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"], "caption"=>$DP_Config->chpu_search_config["level_1"]["h1"]);
						$DP_Content->service_data["bread_crumbs"][] = array("url"=>$url_route, "caption"=>$DP_Content->value);
						return;
					}
				}
				
				
				
				//Дошли досюда, значит составляющих URL больше 2, а, это значит, что мы имеем дело со страницей третьего уровня ЧПУ-проценки
				/*
				Первый вариант - ТОЛЬКО ЕСЛИ:
				- количество составляющих = 3 (формат: /autoparts/all_brands/<article>)
				- второй элемент = all_brands
				
				Во всех остальных случаях - интерпретируем, как второй вариант:
				- элемент после последнего слеша - артикул
				- между первым и последним элементом - название производителя
				*/
				
				//УРОВЕНЬ 3, РЕЖИМ 1
				if( count($url_route_components) == 3 && $url_route_components[1] == $DP_Config->chpu_search_config["level_2"]["mode_1"]["url"] )
				{
					$article = mb_strtoupper(htmlentities($url_route_components[2], ENT_QUOTES, "UTF-8"), "UTF-8");
					
					//Переинициализируем поля объекта DP_Content
					$DP_Content->value = str_replace('<article>', $article, $DP_Config->chpu_search_config["level_3"]["mode_1"]["h1"]);
					$DP_Content->url = $url_route;
					$DP_Content->content_type = "php";
					$DP_Content->title_tag = str_replace('<article>', $article, $DP_Config->chpu_search_config["level_3"]["mode_1"]["title_tag"]);
					$DP_Content->description_tag = str_replace('<article>', $article, $DP_Config->chpu_search_config["level_3"]["mode_1"]["description_tag"]);
					$DP_Content->keywords_tag = str_replace('<article>', $article, $DP_Config->chpu_search_config["level_3"]["mode_1"]["keywords_tag"]);
					$DP_Content->author_tag = "";
					$DP_Content->robots_tag = "";
					$DP_Content->modules_array = array(31, 34);
					$DP_Content->alternative_flag = true;
					
					$DP_Content->service_data = array("article_search_chpu"=>true, "search_type"=>"all_brands_by_article", "article"=>$article);
					
					
					//Хлебные крошки для материала
					$DP_Content->service_data["bread_crumbs"] = array();
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"], "caption"=>$DP_Config->chpu_search_config["level_1"]["h1"]);
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"]."/".$DP_Config->chpu_search_config["level_2"]["mode_1"]["url"], "caption"=>$DP_Config->chpu_search_config["level_2"]["mode_1"]["h1"]);
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$url_route, "caption"=>$DP_Content->value);
					
					//Задаем содержимое страницы - скрипт вывода каталога
					$php_file = fopen("content/shop/docpart/part_search_page.php", "r");
					$DP_Content->content = fread($php_file, filesize("content/shop/docpart/part_search_page.php"));
					fclose($php_file);
					
					return;
				}
				
				
				
				//УРОВЕНЬ 3, РЕЖИМ 2
				if( count($url_route_components) == 3 && $url_route_components[1] == $DP_Config->chpu_search_config["level_2"]["mode_2"]["url"] )
				{
					$article = mb_strtoupper(htmlentities($url_route_components[2], ENT_QUOTES, "UTF-8"), "UTF-8");
					
					//Переинициализируем поля объекта DP_Content
					$DP_Content->value = str_replace('<article>', $article, $DP_Config->chpu_search_config["level_3"]["mode_2"]["h1"]);
					$DP_Content->url = $url_route;
					$DP_Content->content_type = "php";
					$DP_Content->title_tag = str_replace('<article>', $article, $DP_Config->chpu_search_config["level_3"]["mode_2"]["title_tag"]);
					$DP_Content->description_tag = str_replace('<article>', $article, $DP_Config->chpu_search_config["level_3"]["mode_2"]["description_tag"]);
					$DP_Content->keywords_tag = str_replace('<article>', $article, $DP_Config->chpu_search_config["level_3"]["mode_2"]["keywords_tag"]);
					$DP_Content->author_tag = "";
					$DP_Content->robots_tag = "";
					$DP_Content->modules_array = array(31, 34);
					$DP_Content->alternative_flag = true;
					
					//Нужно обратить внимание, что search_type указывается, как "Поиск цен по артикул и производителю", НО, производитель указывается, как null, т.к. он не был найден по тем поставщикам, у которых есть уточнение по производителю. Проценка будет вестись по тем поставщикам, у которых нет уточнения по производителю
					$DP_Content->service_data = array("article_search_chpu"=>true, "search_type"=>"prices_by_article_and_manufacturer", "article"=>$article, "manufacturer"=>null);
					
					
					//Хлебные крошки для материала
					$DP_Content->service_data["bread_crumbs"] = array();
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"], "caption"=>$DP_Config->chpu_search_config["level_1"]["h1"]);
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"]."/".$DP_Config->chpu_search_config["level_2"]["mode_2"]["url"], "caption"=>$DP_Config->chpu_search_config["level_2"]["mode_2"]["h1"]);
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$url_route, "caption"=>$DP_Content->value);
					
					//Задаем содержимое страницы - скрипт вывода каталога
					$php_file = fopen("content/shop/docpart/part_search_page.php", "r");
					$DP_Content->content = fread($php_file, filesize("content/shop/docpart/part_search_page.php"));
					fclose($php_file);
					
					return;
				}
				
				
				
				//Дошли до сюда - остается только режим 3 уровня 3
				
				//УРОВЕНЬ 3, РЕЖИМ 3
				if(1)
				{
					$article = mb_strtoupper(htmlentities($url_route_components[count($url_route_components) - 1], ENT_QUOTES, "UTF-8"), "UTF-8");
					
					//Производитель (теоретически, название производителя может содержать слеши), поэтому, название производителя формируется из частей URL между первым и третьим уровнем. Т.е. второй уровень(производитель) может состоять из нескольких частей URL. Учитываем этот момент:
					$manufacturer = "";
					for($i=1; $i < count($url_route_components)-1; $i++)
					{
						if( $manufacturer != "" )
						{
							$manufacturer = $manufacturer . "/";
						}
						$manufacturer = $manufacturer.$url_route_components[$i];
					}
					
					
					//Если допустим, покупатель, находясь на втором уровне, третьем режиме, дописал в адресной строку браузера артикул и перешел. Тогда, меняем код слеша на косую черту (если этот код там был) 
					$manufacturer = str_replace($DP_Config->chpu_search_config["slash_code"], '/', $manufacturer);
					
					//Защита от XSS
					$manufacturer = htmlentities(mb_strtoupper($manufacturer, "UTF-8"), ENT_QUOTES, "UTF-8");
					
					
					//Переинициализируем поля объекта DP_Content
					$DP_Content->value = str_replace('<manufacturer>', $manufacturer, $DP_Config->chpu_search_config["level_3"]["mode_3"]["h1"]);
					$DP_Content->value = str_replace('<article>', $article, $DP_Content->value);
					
					$DP_Content->url = $url_route;
					$DP_Content->content_type = "php";
					
					$DP_Content->title_tag = str_replace('<manufacturer>', $manufacturer, $DP_Config->chpu_search_config["level_3"]["mode_3"]["title_tag"]);
					$DP_Content->title_tag = str_replace('<article>', $article, $DP_Content->title_tag);
					
					
					$DP_Content->description_tag = str_replace('<manufacturer>', $manufacturer, $DP_Config->chpu_search_config["level_3"]["mode_3"]["description_tag"]);
					$DP_Content->description_tag = str_replace('<article>', $article, $DP_Content->description_tag);
					
					
					$DP_Content->keywords_tag = str_replace('<manufacturer>', $manufacturer, $DP_Config->chpu_search_config["level_3"]["mode_3"]["keywords_tag"]);
					$DP_Content->keywords_tag = str_replace('<article>', $article, $DP_Content->keywords_tag);
					
					
					$DP_Content->author_tag = "";
					$DP_Content->robots_tag = "";
					$DP_Content->modules_array = array(31, 34);
					$DP_Content->alternative_flag = true;
					
					$DP_Content->service_data = array("article_search_chpu"=>true, "search_type"=>"prices_by_article_and_manufacturer", "article"=>$article, "manufacturer"=>$manufacturer);
					
					
					//В наименовании производителя может быть знак "косая черта". В этом случае, если пользователь в адресной строке убререт артикул и перейдет на получившийся URL, то, часть производителя после последнего слеша будет восприниматься, как артикул. Это не правильно, поэтому, заменяем в таком URL слеш на наш код из config.php
					$manufacturer_url = str_replace('/', $DP_Config->chpu_search_config["slash_code"], $manufacturer);
					
					//Хлебные крошки для материала
					$DP_Content->service_data["bread_crumbs"] = array();
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"], "caption"=>$DP_Config->chpu_search_config["level_1"]["h1"]);
					
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$DP_Config->chpu_search_config["level_1"]["url"]."/".$manufacturer_url, "caption"=>str_replace('<manufacturer>', $manufacturer, $DP_Config->chpu_search_config["level_2"]["mode_3"]["h1"]));
					
					$DP_Content->service_data["bread_crumbs"][] = array("url"=>$url_route, "caption"=>$DP_Content->value);
					
					//Задаем содержимое страницы - скрипт вывода каталога
					$php_file = fopen("content/shop/docpart/part_search_page.php", "r");
					$DP_Content->content = fread($php_file, filesize("content/shop/docpart/part_search_page.php"));
					fclose($php_file);
					
					return;
				}

			}//~if( $url_route_components[0] == "autoparts" )
		}//~if( count($url_route_components) > 0 )
	}


	
	//Следующий возможный вариант - специальные поиски с ЧПУ
	//Проверяем первый URL-компонент. Если это специальный поиск, то первый компонент - это алиас специального поиска (корневой раздел специального поиска)
	$sp_check_query = $db_link->prepare("SELECT * FROM `shop_special_searches` WHERE `active` = ? AND `alias` = ?;");
	$sp_check_query->execute( array(1, $url_route_components[0]) );
	$sp_check_record = $sp_check_query->fetch();
	if( $sp_check_record != false )
	{
		//Точка входа в спецпоиск
		
		//Если компонентов URL - 1, то, это корневой раздел спецписка. Нужно отобразить
		if( count( $url_route_components ) == 1 )
		{			
			//Флаг - это спецпоиск
			$DP_Content->service_data["sp"] = true;
			$DP_Content->service_data["sp_alias"] = $url_route_components[0];
			
			//Хлебные крошки для материала
			$DP_Content->service_data["bread_crumbs"] = array();
			$DP_Content->service_data["bread_crumbs"][] = array("url"=>$url_route, "caption"=>$sp_check_record["caption"]);
			
			
			//Переинициализируем поля объекта DP_Content
			$DP_Content->value = $sp_check_record["caption"];
			$DP_Content->url = $url_route;
			$DP_Content->content_type = "special_search";
			$DP_Content->title_tag = $sp_check_record["title"];
			if($DP_Content->title_tag == "")$DP_Content->title_tag = $DP_Content->value;
			$DP_Content->description_tag = $sp_check_record["description"];
			$DP_Content->keywords_tag = $sp_check_record["keywords"];
			$DP_Content->author_tag = "";
			$DP_Content->robots_tag = $sp_check_record["robots"];
			$DP_Content->modules_array = array(31, 34);
			$DP_Content->alternative_flag = true;
			
			
			//Нужно определить, что отображать на первом шаге спецпоиска. Это могут быть либо элементы древовидного списка, либо категории товаров - в зависимости от того, какой у спепоиска тип первого шага
			//Получаем шаги спецпоиска
			$steps = array();
			$steps_query = $db_link->prepare("SELECT * FROM `shop_special_searches_steps` WHERE `search_id` = ? ORDER BY `order` ASC;");
			$steps_query->execute( array($sp_check_record["id"]) );
			$step = $steps_query->fetch();//Берем первый шаг, т.к. это корневой раздел спецпоиска
			if( $step == false )
			{
				return;
			}
			$step["objects"] = json_decode($step["objects"], true);
			if( $step["type"] == 2 )
			{
				//Тип шага - древовидный список
				
				$DP_Content->service_data["sp_step_type"] = 2;//Говорит скрипту, что нужно отобразить элементы древовидного списка
				$DP_Content->service_data["sp_step_tree_list_id"] = $step["objects"][0];//ID древовидного списка на данном шаге
				$DP_Content->service_data["sp_step_tree_list_parent"] = 0;//Parent ID, элементы которого нужно отобразить
			}
			else
			{
				//Тип шага - это набор категорий товаров
				
				$DP_Content->service_data["sp_step_type"] = 1;//Говорит скрипту, что нужно отобразить категории товаров
				$DP_Content->service_data["sp_step_categories"] = $step["objects"];//Перечень категорий, которые нужно отобразить
			}
			
			
			
			//Задаем содержимое страницы - скрипт вывода каталога
			$php_file = fopen("content/shop/catalogue/special_searches_handler.php", "r");
			$DP_Content->content = fread($php_file, filesize("content/shop/catalogue/special_searches_handler.php"));
			fclose($php_file);
			
			return;
		}
		else
		{
			//Компонентов URL несколько (2 или более). Далее нужно определить, соберется ли такой URL по шагам спепоиска
			
			//Получаем шаги спецпоиска
			$steps = array();
			$steps_query = $db_link->prepare("SELECT * FROM `shop_special_searches_steps` WHERE `search_id` = ? ORDER BY `order` ASC;");
			$steps_query->execute( array($sp_check_record["id"]) );
			while( $step = $steps_query->fetch() )
			{
				$step["objects"] = json_decode($step["objects"], true);
				$steps[] = $step;
			}
			
			$bread_crumbs = array();//Массив для хлебных крошек, если URL соберется
			$bread_crumbs[] = array("url"=>$url_route_components[0], "caption"=>$sp_check_record["caption"]);
			
			//Цикл по компонентам URL
			$current_url = "";//Текущий проверяемый URL
			$current_step = 0;//Текущий проверяем шаг спецпоиска
			$current_step_level = 1;//Уровень вложенности на текущем шаге
			$prevs = array();//Массив для хранения названий элементов древовидных списков и категорий в данной ветке
			$current_step_one_found = false;//Флаг - на текущем шаге найден хотя бы один URL. Если нет, то, переходить к следующим шагам нельзя - страница не найдена
			//Цикл - начиная с 1, т.к. 0 элемент - это алиас самого спецпоиска
			for( $i=1 ; $i < count($url_route_components) ; $i++ )
			{
				if( $current_url != "" )
				{
					$current_url = $current_url."/";
					$current_step_level++;
				}
				else
				{
					$current_step_level = 1;
					$current_step_one_found = false;
				}
				$current_url = $current_url.$url_route_components[$i];
				
				
				if( $steps[$current_step]["type"] == 2 )
				{
					//Тип шага - это девовидный список
					$tree_list_id = $steps[$current_step]["objects"][0];//ID древовидного списка шага
					
					//Ищем подобный URL в данном древовидном списке
					$check_url_query = $db_link->prepare("SELECT * FROM `shop_tree_lists_items` WHERE `url` = ? AND `tree_list_id` = ?;");
					$check_url_query->execute( array($current_url, $tree_list_id) );
					$check_url = $check_url_query->fetch();
					if( $check_url == false )
					{
						//Такого URL нет конкретно в этом списке. Но, если далее еще есть шаги, то, возможно, URL будет в них
						if( count($steps) - ($current_step+1) > 0 && $current_step_one_found )
						{
							//Переходим к проверке следующего шага
							$current_step++;
							$current_url = "";//Сбрасываем проверяемый URL
							$i--;//Чтобы начать проверку с этого же компонента
						}
						else
						{
							//Шагов нет
							//Страница не найдена
							sp_404($bread_crumbs);
							return;
						}
					}
					else
					{
						//Такой URL есть
						$current_step_one_found = true;
						
						$bread_crumbs[] = array("url"=> $bread_crumbs[ count($bread_crumbs)-1 ]["url"]."/".$url_route_components[$i] , "caption"=>$check_url["value"]);
						
						$prevs[] = $check_url["value"];
						
						
						//Переменная для подбора товаров в скрипте каталога. В спецпоиске может быть несколько шагов с разными древовидными списками. Здесь указываются конечные значения по каждому древовидному списку, т.е. ID элементов этих древовидных списков на конечных уровнях вложенности
						$DP_Content->service_data["sp_tl_".$tree_list_id] = $check_url["id"];
						
						//Если дошли до последнего компонента, значит страница точно есть
						if( $i == count($url_route_components)-1 )
						{
							//Для заполнения хлебных крошек, используем тот же механизм, что и для ЧПУ-проценки. В модуле хлебных крошек используется флаг:
							
							//Флаг - это спецпоиск
							$DP_Content->service_data["sp"] = true;
							$DP_Content->service_data["sp_alias"] = $url_route_components[0];
							
							//Хлебные крошки для материала
							$DP_Content->service_data["bread_crumbs"] = $bread_crumbs;
							
							//Метаданные страницы							
							$page_metadata = get_sp_metadata($sp_check_record["id"], $steps[$current_step]["id"], $current_step_level, $check_url["value"], $sp_check_record["caption"], $prevs);
							//Текущую хлебную крошку приводим 1в1 с метаданными. Т.е. текущая хлебная крошка имеет такое же наименование, как текущий тег H1. При этом предыдущие хлебные крошки оставляем как есть - это правильно не смотря на то, что они отличаются от h1, если на них зайти.
							$DP_Content->service_data["bread_crumbs"][ count($DP_Content->service_data["bread_crumbs"])-1 ]["caption"] = $page_metadata["h1"];
							
							//Переинициализируем поля объекта DP_Content
							$DP_Content->value = $page_metadata["h1"];
							$DP_Content->url = $url_route;
							$DP_Content->content_type = "special_search";
							$DP_Content->title_tag = $page_metadata["title"];
							$DP_Content->description_tag = $page_metadata["description"];
							$DP_Content->keywords_tag = $page_metadata["keywords"];
							$DP_Content->author_tag = "";
							$DP_Content->robots_tag = $page_metadata["robots"];
							$DP_Content->modules_array = array(31, 34);
							$DP_Content->alternative_flag = true;
							
							
							//Нужно определить, что отображать
							if( $check_url["count"] == 0 )
							{
								//Нет вложенных
								
								//Тут могут быть либо элементы древовидного списка следующего шага спецпоиска, либо, категории товаров, если следующий шаг последний
								if( count($steps) - ($current_step+1) == 1 )
								{
									//Нужно будет вывести категории товаров из последнего шага спецпоиска
									
									$DP_Content->service_data["sp_step_type"] = 1;//Говорит скрипту, что нужно отобразить категории товаров
									$DP_Content->service_data["sp_step_categories"] = $steps[$current_step+1]["objects"];//Перечень категорий, которые нужно отобразить
								}
								else
								{
									//Нужно будет вывести элементы верхнего уровня древовидного списка следующего шага
									
									$DP_Content->service_data["sp_step_type"] = 2;//Говорит скрипту, что нужно отобразить элементы древовидного списка
									$DP_Content->service_data["sp_step_tree_list_id"] = $steps[$current_step+1]["objects"][0];//ID древовидного списка
									$DP_Content->service_data["sp_step_tree_list_parent"] = 0;//Parent ID, элементы которого нужно отобразить
								}
							}
							else
							{
								//Если вложенные
								
								$DP_Content->service_data["sp_step_type"] = 2;//Говорит скрипту, что нужно отобразить элементы древовидного списка
								$DP_Content->service_data["sp_step_tree_list_id"] = $check_url["tree_list_id"];//ID древовидного списка
								$DP_Content->service_data["sp_step_tree_list_parent"] = $check_url["id"];//Parent ID, элементы которого нужно отобразить
							}
							
							
							
							
							
							//Задаем содержимое страницы - скрипт вывода каталога
							$php_file = fopen("content/shop/catalogue/special_searches_handler.php", "r");
							$DP_Content->content = fread($php_file, filesize("content/shop/catalogue/special_searches_handler.php"));
							fclose($php_file);
							
							return;
							
							
						}
						else
						{
							//Проверяем далее
							continue;
						}
					}
				}
				else
				{
					//Тип шага - это набор категорий товаров
					
					//Ищем URL в таблице категорий
					$check_url_query = $db_link->prepare("SELECT * FROM `shop_catalogue_categories` WHERE `url` = ?;");
					$check_url_query->execute( array($current_url) );
					$check_url = $check_url_query->fetch();
					
					if( $check_url == false )
					{
						//Страница не найдена
						sp_404($bread_crumbs);
						return;
					}
					else
					{	
						$current_step_one_found = true;
						
						$bread_crumbs[] = array("url"=> $bread_crumbs[ count($bread_crumbs)-1 ]["url"]."/".$url_route_components[$i] , "caption"=>$check_url["value"]);
						
						$prevs[] = $check_url["value"];
						
						//Если дошли до последнего компонента, значит страница точно есть
						if( $i == count($url_route_components)-1 )
						{			
							//Если категория конечная, то
							if( $check_url["count"] == 0 )
							{
								$DP_Content->service_data["sp_step_type"] = 3;//Говорит скрипту, что дошли до страницы конечной категории товаров
								$DP_Content->service_data["sp_step_category_id"] = $check_url["id"];
							}
							else
							{
								//Категория не конечная, нужно будет вывести подкатегории
								
								$sub_categories_query = $db_link->prepare("SELECT * FROM `shop_catalogue_categories` WHERE `parent` = ? ORDER BY `order` ASC;");
								$sub_categories_query->execute( array($check_url["id"]) );
								$DP_Content->service_data["sp_step_categories"] = array();
								while( $category = $sub_categories_query->fetch() )
								{
									$DP_Content->service_data["sp_step_categories"][] = $category["id"];
								}
								
								$DP_Content->service_data["sp_step_type"] = 1;//Говорит скрипту, что нужно отобразить категории товаров
							}
							

							//Для заполнения хлебных крошек, используем тот же механизм, что и для ЧПУ-проценки. В модуле хлебных крошек используется флаг:
							
							//Флаг - это спецпоиск
							$DP_Content->service_data["sp"] = true;
							$DP_Content->service_data["sp_alias"] = $url_route_components[0];
							
							//Хлебные крошки для материала
							$DP_Content->service_data["bread_crumbs"] = $bread_crumbs;
							
							//Метаданные страницы							
							$page_metadata = get_sp_metadata($sp_check_record["id"], $steps[$current_step]["id"], $current_step_level, $check_url["value"], $sp_check_record["caption"], $prevs);
							//Текущую хлебную крошку приводим 1в1 с метаданными. Т.е. текущая хлебная крошка имеет такое же наименование, как текущий тег H1. При этом предыдущие хлебные крошки оставляем как есть - это правильно не смотря на то, что они отличаются от h1, если на них зайти.
							$DP_Content->service_data["bread_crumbs"][ count($DP_Content->service_data["bread_crumbs"])-1 ]["caption"] = $page_metadata["h1"];
							
							//Переинициализируем поля объекта DP_Content
							$DP_Content->value = $page_metadata["h1"];
							$DP_Content->url = $url_route;
							$DP_Content->content_type = "category";
							$DP_Content->title_tag = $page_metadata["title"];
							$DP_Content->description_tag = $page_metadata["description"];
							$DP_Content->keywords_tag = $page_metadata["keywords"];
							$DP_Content->author_tag = "";
							$DP_Content->robots_tag = $page_metadata["robots"];
							$DP_Content->modules_array = array(31, 34);
							$DP_Content->alternative_flag = true;
							
							
							//Задаем содержимое страницы - скрипт вывода каталога
							$php_file = fopen("content/shop/catalogue/special_searches_handler.php", "r");
							$DP_Content->content = fread($php_file, filesize("content/shop/catalogue/special_searches_handler.php"));
							fclose($php_file);
							
							return;
						}
						else
						{
							//Проверяем далее
							continue;
						}
					}
				}
			}
		}
	}
}//~function get_alternative_page()


// ********************************************************************************************


//Спецпоиски с ЧПУ - Функция получения метаданных для уровня вложенности на шаге специального поиска
function get_sp_metadata($sp_id, $step_id, $current_step_level, $for_empty, $sp_caption, $prevs)
{
    global $db_link;
	
	//Метаданные страницы
	$page_metadata_query = $db_link->prepare("SELECT * FROM `shop_special_searches_metadata` WHERE `search_id` = ? AND `step_id` = ? AND `step_level` = ?;");
	$page_metadata_query->execute( array($sp_id, $step_id, $current_step_level) );
	$page_metadata = $page_metadata_query->fetch();
	if( $page_metadata == false )
	{
		$page_metadata = array();
		$page_metadata["h1"] = $for_empty;
		$page_metadata["title"] = $for_empty;
		$page_metadata["description"] = $for_empty;
		$page_metadata["keywords"] = $for_empty;
		$page_metadata["robots"] = "";
	}
	else
	{
		$metadata_fields = array("h1","title","description","keywords");
		foreach( $metadata_fields AS $key=>$field )
		{
			if( $page_metadata[$field] == "" )
			{
				$page_metadata[$field] = $for_empty;
			}
		}
	}
	
	
	//Подстановка переменных по ключам
	$metadata_fields = array("h1", "title", "description", "keywords", "robots");
	foreach( $metadata_fields AS $key=>$field )
	{
		//Наименование самого элемента
		$page_metadata[$field] = str_replace("%item_name%", $for_empty, $page_metadata[$field]);
		
		//Наименование спецпоиска
		$page_metadata[$field] = str_replace("%search_name%", $sp_caption, $page_metadata[$field]);
		
		//Предыдущие элементы
		$prev_n = 1;
		for($i = count($prevs)-2 ; $i >= 0 ; $i--)
		{
			$page_metadata[$field] = str_replace("%prev".$prev_n."%", $prevs[$i], $page_metadata[$field]);
			$prev_n++;
		}
	}
	
	return $page_metadata;
}

// ********************************************************************************************

//Спецпоиски с ЧПУ - Функция показа правильной страницы 404 для спецпоисков с ЧПУ (когда несколько разделов есть, а отсутствуют только последние)
function sp_404($bread_crumbs)
{
	global $DP_Content;
	global $url_route;
	
	//Для показа текущего узла в хлебных крошках
	$url_route_components = explode("/", $url_route);//Все подразделы из URL
	$need_404_aliases = count($url_route_components) - count($bread_crumbs);//Сколько нужно добавить 404 подразделов в хлебные крошки
	$start_from = count($url_route_components) - (count($url_route_components) - count($bread_crumbs));
	for($i = $start_from; $i < count($url_route_components); $i++)
	{
		$bread_crumbs[] = array("url"=>$bread_crumbs[ count($bread_crumbs)-1 ]["url"]."/".$url_route_components[$i], "caption"=>"404 Страница не найдена");
	}
	
	
	$DP_Content->alternative_flag = true;
	$DP_Content->content_type = "text";
	$DP_Content->title_tag = "404 Страница не найдена";
	$DP_Content->value = "404 Страница не найдена";
	$DP_Content->description_tag = "Страница не найдена";
	$DP_Content->keywords_tag = "Страница не найдена";
	$DP_Content->author_tag = "Страница не найдена";
	$DP_Content->content = "Страница не найдена";
	$DP_Content->service_data["error_page"] = 404;
	$DP_Content->service_data["sp"] = true;
	$DP_Content->service_data["bread_crumbs"] = $bread_crumbs;
}

// ********************************************************************************************
?>