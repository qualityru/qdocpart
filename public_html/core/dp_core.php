<?php

/**
 * Copyright © 2012-2026, Docpart
 * 
 * Ядро CMS - сценарий вывода страницы
 */
defined('_ASTEXE_') or die('No access');



//Объщие глобальные переменные
$db_link; //Соединение с БД
$DP_Config; //Конфигурация CMS

$DP_Template; //Объект "Шаблон"
$DP_Content; //Объект "Материал"
$DP_Module_array = array(); //Список объектов "Модуль"


$DP_Config = new DP_Config; //Конфигурация CMS


//Подключение к БД
try {
	$db_link = new PDO('mysql:host=' . $DP_Config->host . ';dbname=' . $DP_Config->db, $DP_Config->user, $DP_Config->password);
} catch (PDOException $e) {
	exit("No DB connect");
}
$db_link->query("SET NAMES utf8;");



/*
Функции ядра (легаси):
START 1 ИНИЦИАЛИЗАЦИЯ ОБЪЕКТА ШАБЛОНА
START 2 ИНИЦИАЛИЗАЦИЯ ОБЪЕКТА МАТЕРИАЛА
START 3 ИНИЦИАЛИЗАЦИЯ СПИКА ОБЪЕКТОВ МОДУЛЬ
START 4 ВЫПОЛНЕНИЕ ПЛАГИНОВ
START 5 ЗАМЕНА ПОЗИЦИЙ В ШАБЛОНЕ СООТВЕТСТВУЮЩИМ СОДЕРЖИМЫМ
START 6 ВЫВОД СТРАНИЦЫ
START 7 ЗАКРЫТИЕ СОЕДИНЕНИЯ С БД
*/



// ----------------------------------------------------------------------------------------------------------------



/**
 * START 1 ИНИЦИАЛИЗАЦИЯ ОБЪЕКТА ШАБЛОНА
 */
//Из БД получаем текущий шаблон
$current_template_query = $db_link->prepare('SELECT * FROM `templates` WHERE `current` = ? AND `is_frontend` = ?;');
$current_template_query->execute(array(1, $isFrontMode));
$current_template_record = $current_template_query->fetch();



//Создаем и инициализируем объект класса Шаблон
$DP_Template = new DP_Template;
$DP_Template->id = (int)$current_template_record["id"];
$DP_Template->name = $current_template_record["name"]; //Текущий выбранный шаблон сайта
$DP_Template->positions = json_decode($current_template_record["positions"], true); //Список позиций шаблона
$DP_Template->html = "";
$DP_Template->phone_support = $current_template_record["phone_support"]; //Флаг - поддержка смартфонов
$DP_Template->tablet_support = $current_template_record["tablet_support"]; //Флаг - поддержка планшетов
$DP_Template->data_value = json_decode($current_template_record["data_value"]); //Флаг - поддержка планшетов


//HTML-КОД ШАБЛОНА
//Путь с файлам шаблона
$tpl_file_path = $_SERVER['DOCUMENT_ROOT']."/templates/".$DP_Template->name."/desktop.php";
if( $isFrontMode == 0 )
{
	$tpl_file_path = $_SERVER['DOCUMENT_ROOT'].'/'.$DP_Config->backend_dir."/templates/".$DP_Template->name."/desktop.php";
}

$tpl_file = fopen($tpl_file_path, "r");
$tpl_file_string = fread($tpl_file, filesize($tpl_file_path)); //Строка с html/php кодом страницы шаблона
fclose($tpl_file);

$DP_Template->html = $tpl_file_string;//Присваиваем содержимое шаблона в HTML-коду страницы
/**
 * END 1 ИНИЦИАЛИЗАЦИЯ ОБЪЕКТА ШАБЛОНА
 */



// ----------------------------------------------------------------------------------------------------------------




/**
 * START 2 ИНИЦИАЛИЗАЦИЯ ОБЪЕКТА МАТЕРИАЛА
 */
$url_route = urldecode(getPageRoute()); //Маршрут страницы

if ($isFrontMode == 0) {
	//Убираем путь бэкэнда
	$url_route = str_replace($DP_Config->backend_dir, "", $url_route); //-ФРОНТЭНД-БЭКЭНД-
	if (!empty($url_route)) {
		if ($url_route[0] == "/") //Если опять в начале оказался знак "/" - убираем
		{
			$url_route = substr_replace($url_route, "", 0, 1);
		}
	}
}
if ($url_route == "") //Если маршрут пустой - главная страница
{
	$page_record_query = $db_link->prepare('SELECT * FROM `content` WHERE `main_flag` = ? AND `published_flag` = ? AND `is_frontend` = ?;');
	$page_record_query->execute(array(1, 1, $isFrontMode));
} else //Есть маршрут
{
	$page_record_query = $db_link->prepare('SELECT * FROM `content` WHERE `url` = ? AND `published_flag` = ? AND `is_frontend` = ?;');
	$page_record_query->execute(array($url_route, 1, $isFrontMode));
}
$page_record_array = $page_record_query->fetch();

if ($page_record_array == false) //Страница не найдена
{
	$DP_Content = new DP_Content;

	/** Start Данный код не является универсальным для ядра и используется только для интернет-магазина - для вывода страниц каталога */
	$category_id = 0;
	$product_id = 0;
	get_alternative_page(); //Ядро пробует получить альтернативный материал
	if ($DP_Content->alternative_flag != true) {
		//Альтернативный вариант тоже не получен - значит ТОЧНО будет 404. Задаем значения для 404 по умолчанию (далее в плагина эти настройки можно поменять):
		$DP_Content->content_type = "text";
		$DP_Content->title_tag = "404 Страница не найдена";
		$DP_Content->value = "404 Страница не найдена";
		$DP_Content->description_tag = "Страница не найдена";
		$DP_Content->keywords_tag = "Страница не найдена";
		$DP_Content->author_tag = "Страница не найдена";
		$DP_Content->content = "Страница не найдена";
		$DP_Content->service_data["error_page"] = 404;
	}
	/** End Данный код не является универсальным для ядра и используется только для интернет-магазина - для вывода страниц каталога */
} else {
	//Инициализируем поля объекта DP_Content
	$DP_Content = new DP_Content;
	$DP_Content->id = $page_record_array["id"];
	$DP_Content->value = $page_record_array["value"];
	$DP_Content->url = $page_record_array["url"];
	$DP_Content->content_type = $page_record_array["content_type"];
	$DP_Content->description = $page_record_array["description"];
	$DP_Content->title_tag = $page_record_array["title_tag"];
	if ($DP_Content->title_tag == "") $DP_Content->title_tag = $DP_Content->value;
	$DP_Content->description_tag = $page_record_array["description_tag"];
	$DP_Content->keywords_tag = $page_record_array["keywords_tag"];
	$DP_Content->author_tag = $page_record_array["author_tag"];
	$DP_Content->robots_tag = $page_record_array["robots_tag"];
	$DP_Content->main_flag = (bool)$page_record_array["main_flag"];
	$DP_Content->is_symfony = (bool)$page_record_array["is_symfony"];

	//В зависимости от типа содержимого определяем способ его получения
	if ($DP_Content->content_type == "php") //Тест из файла *.php
	{
		$php_path = str_replace(array("<backend_dir>"), $DP_Config->backend_dir, $_SERVER["DOCUMENT_ROOT"] . $page_record_array["content"]); //Полный путь к скрипту php

		if (file_exists($php_path)) {
			$php_file = fopen($php_path, "r");
			$DP_Content->content = fread($php_file, filesize($php_path));
			fclose($php_file);
		} else {
			$DP_Content->content = "<div class=\"error_message\">Скрипт страницы отсутствует</div>";
		}
	} else if ($DP_Content->content_type == "text") //Текст в чистом виде из таблицы
	{
		$DP_Content->content = $page_record_array["content"];
	}


	//Получаем также список подключенных модулей
	if ($page_record_array["modules_array"] != "") $DP_Content->modules_array = json_decode($page_record_array["modules_array"], true);

	//Получаем css и js для данной страницы:
	$DP_Content->css_js = str_replace('<template_dir>', $DP_Template->name, $page_record_array["css_js"]);
}
/**
 * END 2 ИНИЦИАЛИЗАЦИЯ ОБЪЕКТА МАТЕРИАЛА
 */


// ----------------------------------------------------------------------------------------------------------------
//ПЕРЕДАЧА УПРАВЛЕНИЯ SYMFONY
$is_symfony = false;
if( $DP_Content->service_data["error_page"] == 404 || ( isset($DP_Content->is_symfony) && $DP_Content->is_symfony ) )
{
	$is_symfony = true;

	//ДАЛЕЕ ЯДРО DOCPART НЕ ВЫПОЛНЯЕТСЯ

}
else
{
	//ПРОДОЛЖЕНИЕ ЯДРА DOCPART


// ----------------------------------------------------------------------------------------------------------------




/**
 * START 3 ИНИЦИАЛИЗАЦИЯ СПИКА ОБЪЕКТОВ МОДУЛЬ
 */
/*
Модуль является хоть и второстепенным, но, все же отдельным содержимым. Поэтому, вне зависимости от того, найдена ли страница и есть ли у пользователя к ней доступ - модули всё-равно обрабатываем независимо от основного содержимого.
*/
//if($DP_Content->id > 0 || $DP_Content->alternative_flag == true)
if (true) {
	//Дополняем список модулей, теми, которые включены для всех страниц
	$for_all_modules_query = $db_link->prepare('SELECT `id` FROM `modules` WHERE `for_all` = ? AND `activated`=? AND `is_frontend` = ?;');
	$for_all_modules_query->execute(array(1, 1, $isFrontMode));

	//Добавляем модуль с проверкой на уникальность
	while ($for_all_module = $for_all_modules_query->fetch()) {
		if (array_search($for_all_module["id"], $DP_Content->modules_array) === false) {
			array_push($DP_Content->modules_array, $for_all_module["id"]);
		}
	}


	//Цикл по массиву $DP_Content->modules_array - по активированным модулям
	for ($i = 0; $i < count($DP_Content->modules_array); $i++) {
		//В цикле получаем HTML-код модуля и добавляем его в соответствующий элемент массива $positions_html_array (ключ элемента = имени позиции, к которой привязан модуль)
		$module_query = $db_link->prepare('SELECT * FROM `modules` WHERE `id`=? AND `activated`=? AND `is_frontend` = ?;');
		$module_query->execute(array($DP_Content->modules_array[$i], 1, $isFrontMode));

		$module_record = $module_query->fetch();

		//Возможно модуль был отключен
		if ($module_record == false) {
			continue;
		}

		//Создаем объект модуля и инициализируем его поля
		$DP_Module = new DP_Module;
		$DP_Module->id = $module_record["id"];
		$DP_Module->caption = $module_record["caption"];
		$DP_Module->content_type = $module_record["content_type"];
		$DP_Module->position = $module_record["position"];
		$DP_Module->show_caption = $module_record["show_caption"];
		$DP_Module->css_js = $module_record["css_js"];
		$DP_Module->order = $module_record["order"];
		$DP_Module->has_nested_modules = $module_record["has_nested_modules"];


		//В зависимости от типа содержимого модуля определяем способ его получения
		if ($DP_Module->content_type == "php") //Тест из файла *.php
		{
			$php_path = str_replace(array("<backend_dir>"), $DP_Config->backend_dir, $_SERVER["DOCUMENT_ROOT"] . $module_record["content"]); //Полный путь к скрипту php

			if (file_exists($php_path)) {
				$php_file = fopen($php_path, "r");
				$DP_Module->content = fread($php_file, filesize($php_path));
				fclose($php_file);
			} else {
				$DP_Module->content = "<div class=\"error_message\">Скрипт модуля отсутствует</div>";
			}
		} else if ($DP_Module->content_type == "text") //Текст в чистом виде из таблицы
		{
			$DP_Module->content = $module_record["content"];
		}

		//Показ названия модуля:
		if ((bool)$DP_Module->show_caption == true) {
			$DP_Module->content = "<h3 class=\"module_caption\">" . $DP_Module->caption . "</h3>" . $DP_Module->content;
		}


		//В содержимом модуля может потребоваться информация об ID данного модуля:
		$DP_Module->content = str_replace("<module_id>", $DP_Module->id, $DP_Module->content);

		array_push($DP_Module_array, $DP_Module); //Добавляем объект в общий список модулей
	}
	//Упорядочить список модулей по очереди запуска
	usort($DP_Module_array, "sort_by_order");
}

/**
 * END 3 ИНИЦИАЛИЗАЦИЯ СПИКА ОБЪЕКТОВ МОДУЛЬ
 */


// ----------------------------------------------------------------------------------------------------------------




/**
 * START 4 ВЫПОЛНЕНИЕ ПЛАГИНОВ
 */
$plugins_query = $db_link->prepare('SELECT * FROM `plugins` WHERE `activated`=? AND `is_frontend`=? ORDER BY `order`;');
$plugins_query->execute(array(1, $isFrontMode));
while ($plugin_record = $plugins_query->fetch()) {
	$plugin_content = ""; //Содержимое плагина

	$php_path = str_replace(array("<backend_dir>"), $DP_Config->backend_dir, $_SERVER["DOCUMENT_ROOT"] . $plugin_record["source"]); //Полный путь к скрипту php

	if (file_exists($php_path)) {
		$php_file = fopen($php_path, "r");
		$plugin_content = fread($php_file, filesize($php_path));
		fclose($php_file);
	}
	eval(" ?>" . $plugin_content . "<?php "); //Сразу же выполняем
}
/**
 * END 4 ВЫПОЛНЕНИЕ ПЛАГИНОВ
 */

// ----------------------------------------------------------------------------------------------------------------

/**
 * START 5 ЗАМЕНА ПОЗИЦИЙ В ШАБЛОНЕ СООТВЕТСТВУЮЩИМ СОДЕРЖИМЫМ
 */

//Для страниц ошибок 403 и 404 - если в качестве содержимого указаны скрипты, то, нужно считать их сдержимое (Эти настройки могли быть указаны в плагине настройки страниц 403 и 404):
if (isset($DP_Content->service_data["error_page"])) {
	if ($DP_Content->content_type == "php") {
		$php_path = str_replace(array("<backend_dir>"), $DP_Config->backend_dir, $_SERVER["DOCUMENT_ROOT"] . $DP_Content->content); //Полный путь к скрипту php

		if (file_exists($php_path)) {
			$php_file = fopen($php_path, "r");
			$DP_Content->content = fread($php_file, filesize($php_path));
			fclose($php_file);
		} else {
			$DP_Content->content = "<div class=\"error_message\">Скрипт страницы отсутствует</div>";
		}
	}
}


//CSS и JS
//Css и js могут быть от основного содержимого и от модулей. Еще css и js могут быть в шаблоне, но они подключаются непосредственно в шаблоне
$css_js_tags = ""; //Строка с общим перечнем тегов css и js

//ОСНОВНОЕ СОДЕРЖИМОЕ
//В коде шаблона меняем указатель разметки на содержимое страницы и записываем результат в ту же переменную
$DP_Template->html = str_replace("<docpart type=\"main\" name=\"main\" />", $DP_Content->content, $DP_Template->html);
$css_js_tags .= $DP_Content->css_js; //Добавляем теги css и js от основного содержимого

//МЕТАТЕГИ:
//title
$title = ""; //Содержимое тега-title
//Если нужно показать и название сайта и заголовок
if (filter_var($DP_Config->show_page_title, FILTER_VALIDATE_BOOLEAN) && filter_var($DP_Config->show_site_name, FILTER_VALIDATE_BOOLEAN)) {
	if (filter_var($DP_Config->page_title_first, FILTER_VALIDATE_BOOLEAN)) //Заголовок страницы первым
	{
		$title = $DP_Content->title_tag . " - " . $DP_Config->site_name;
	} else {
		$title = $DP_Config->site_name . " - " . $DP_Content->title_tag;
	}
} else if (filter_var($DP_Config->show_page_title, FILTER_VALIDATE_BOOLEAN)) //Показать только заголовок страницы
{
	$title = $DP_Content->title_tag;
} else if (filter_var($DP_Config->show_site_name, FILTER_VALIDATE_BOOLEAN)) //Показать только название сайта
{
	$title = $DP_Config->site_name;
}
if ($title != "") {
	$title = "<title>" . $title . "</title>\n";
}
//keywords
$keywords = "";
if ($DP_Content->keywords_tag != "") //Если есть keywords материала - выводим от материала
{
	$keywords = "<meta name=\"keywords\" content=\"" . $DP_Content->keywords_tag . "\">\n";
} else if ($DP_Config->keywords_tag != "") //Если от материала нет keywords - выводим общий keywords от сайта
{
	$keywords = "<meta name=\"keywords\" content=\"" . $DP_Config->keywords_tag . "\">\n";
} //Если нет и от сайта - keywords вообще не выводим
//description
$description = "";
if ($DP_Content->description_tag != "") //Если есть description материала - выводим от материала
{
	$description = "<meta name=\"description\" content=\"" . $DP_Content->description_tag . "\">\n";
} else if ($DP_Config->description_tag != "") //Если от материала нет description - выводим общий description от сайта
{
	$description = "<meta name=\"description\" content=\"" . $DP_Config->description_tag . "\">\n";
} //Если нет и от сайта - description вообще не выводим
//author
$author = "";
if ($DP_Content->author_tag != "") {
	$author = "<meta name=\"author\" content=\"" . $DP_Content->author_tag . "\">";
}
//robots
$robots = "";
if ($DP_Content->robots_tag != "") {
	$robots = "<meta name=\"robots\" content=\"" . $DP_Content->robots_tag . "\">";
}
//ВСТАВКА МЕТА-ТЕГОВ--------------------->
$css_js_tags = $title . $keywords . $description . $author . $robots . "\n" . $css_js_tags; //Добавляем поверх стилей и js



//МОДУЛИ
$positions_html_array = array(); //Ассоциативный массив: <имя позиции шаблона> => <html-код для вывода>

/* ---------------------------------------------------------------------------------------------------------------- */
/* Дополнительный код для модулей, которые сами подключают вложенные модули. */
/* ---------------------------------------------------------------------------------------------------------------- */
for ($i = 0; $i < count($DP_Module_array); $i++) {
	if (empty($DP_Module_array[$i]->has_nested_modules) || $DP_Module_array[$i]->content_type != "php") {
		continue;
	}

	$module_query_parent = $db_link->prepare('SELECT `name`, `data` FROM `modules` WHERE `id` = ? LIMIT 1;');
	$module_query_parent->execute(array($DP_Module_array[$i]->id));
	$module_record_parent = $module_query_parent->fetch(PDO::FETCH_ASSOC);

	$module_data_parent = json_decode($module_record_parent["data"], true);
	if (empty($module_data_parent['template'])) {
		continue;
	}

	$nested_index_path = $_SERVER["DOCUMENT_ROOT"] . "/modules/templates/" . $module_record_parent["name"] . "/" . $module_data_parent['template'] . "/index.php";
	if (!file_exists($nested_index_path)) {
		continue;
	}

	$nested_index_content = file_get_contents($nested_index_path);
	if ($nested_index_content === false || $nested_index_content === '') {
		continue;
	}

	$DP_Module_array[$i]->content = preg_replace(
		'/<\?php\s+require_once\s*\(.+?\)\s*;\s*\?>/su',
		$nested_index_content,
		$DP_Module_array[$i]->content,
		1
	);
}
unset($module_query_parent, $module_record_parent, $module_data_parent, $nested_index_path, $nested_index_content);
/* ---------------------------------------------------------------------------------------------------------------- */
/* Конец дополнительного кода для модулей, которые сами подключают вложенные модули. */
/* ---------------------------------------------------------------------------------------------------------------- */


for ($i = 0; $i < count($DP_Module_array); $i++) {
	if (! isset($positions_html_array[$DP_Module_array[$i]->position])) {
		$positions_html_array[$DP_Module_array[$i]->position] = "";
	}

	$positions_html_array[$DP_Module_array[$i]->position] .= $DP_Module_array[$i]->content;

	//Добавляем css и js модуля
	$css_js_array = explode("\n", $DP_Module_array[$i]->css_js); //Разделяем запись css_js модуля на отдельные строки для проверки каждой их них на повторение
	for ($cj = 0; $cj < count($css_js_array); $cj++) {
		//Подставляем путь шаблона (Если требуется)
		$css_js_array[$cj] = str_replace('<template_dir>', $DP_Template->name, $css_js_array[$cj]);

		if ($css_js_array[$cj] == "") {
			continue;
		}
		if (stristr($css_js_tags, $css_js_array[$cj]) == false) //Если такой css(js) еще не был подключен ранее (из другого модуля или из материала)
		{
			$css_js_tags .= $css_js_array[$cj] . "\n"; //Добавляем теги css и js этого модуля
		}
	}
}

//Добавление HTML-кодов модулей в HTML-код страницы
foreach ($positions_html_array as $position => $modules_html) {
	//В коде шаблона меняем указатель разметки (позиция модулей) на содержимое (HTML-код модулей) и записываем результат в ту же переменную
	$DP_Template->html = str_replace("<docpart type=\"module\" name=\"$position\" />", $modules_html, $DP_Template->html);
}

//Второй раз, чтобы зацепить вложенные модули
foreach ($positions_html_array as $position => $modules_html) {
	//В коде шаблона меняем указатель разметки (позиция модулей) на содержимое (HTML-код модулей) и записываем результат в ту же переменную
	$DP_Template->html = str_replace("<docpart type=\"module\" name=\"$position\" />", $modules_html, $DP_Template->html);
}

//CSS и JS
$DP_Template->html = str_replace("<docpart type=\"head\" name=\"head\" />", $css_js_tags, $DP_Template->html);


//Очищаем html - код шаблона от неиспользованых позиций:
for ($i = 0; $i < count($DP_Template->positions); $i++) {
	$DP_Template->html = str_replace("<docpart type=\"" . $DP_Template->positions[$i]["type"] . "\" name=\"" . $DP_Template->positions[$i]["name"] . "\" />", "", $DP_Template->html);
}


//Заменяем условные обозначения директории бэкэнда
$DP_Template->html = str_replace(array("<backend_dir>"), $DP_Config->backend_dir, $DP_Template->html);


/**
 * END 5 ЗАМЕНА ПОЗИЦИЙ В ШАБЛОНЕ СООТВЕТСТВУЮЩИМ СОДЕРЖИМЫМ
 */







/**
 * START 6 ВЫВОД СТРАНИЦЫ
 */
if ($DP_Content->id == 0 && $DP_Content->alternative_flag != true) {
	header("HTTP/1.0 404 Not Found");
}
eval(" ?>" . $DP_Template->html . "<?php ");
/**
 * END 6 ВЫВОД СТРАНИЦЫ
 */





/**
 * START 7 ЗАКРЫВАЕМ СОЕДИНЕНИЕ С БД
 */
$db_link = NULL;
/**
 * END 7 ЗАКРЫВАЕМ СОЕДИНЕНИЕ С БД
*/
}

?>