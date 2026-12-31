<?php
/**
 * Copyright © 2012-2026, Docpart
 * 
 * Класс для описания основного содежимого страницы
 * Имена полей совпадают с именами колонок таблицы материалов
*/
defined('_ASTEXE_') or die('No access');

class DP_Content
{
    public $id;//ID содержимого
    public $content_type;//Тип содержимого
    public $content;//Содержимое материала
    public $value;//Заголовок материала
    public $url;//Маршрут страницы
    public $modules_array = array();//Массив подключенных модулей
    public $css_js;//Css и Js для данного материала
	public $description;//Пояснения для страницы
    public $title_tag;//Метатег title
    public $description_tag;//Метатег description
    public $keywords_tag;//Метатег keywords
    public $author_tag;//Метатег author
    public $robots_tag;//Метатег robots
    public $main_flag;//Флаг - главная страница
    public $is_symfony;//Флаг - страница работает под Symfony
    public $alternative_flag;//Флаг - контент альтернативный, например - это товар или категори товаров
    
	public $service_data = array();//Массив для записи любых необходимых данных
	
    public function __construct()
    {
        //Инициализируем по умолчанию:
        $this->id = 0;
        $this->content_type = "";
        $this->content = "";
        $this->value = "";
        $this->url = "";
        $this->css_js = "";
		$this->description = "";
        $this->title_tag = "";
        $this->description_tag = "";
        $this->keywords_tag = "";
        $this->author_tag = "";
        $this->robots_tag = "";
        $this->main_flag = 0;
        $this->alternative_flag = 0;
		$this->service_data = array();
        $this->is_symfony = 0;
    }
}
?>