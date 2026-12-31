<?php
/**
 * Copyright © 2012-2026, Docpart
 * 
 * Класс для описания модуля
 * Имена полей совпадают с именами колонок в таблице модулей
*/
defined('_ASTEXE_') or die('No access');

class DP_Module
{
    public $id;//ID
    public $caption;//Название
    public $content_type;//Тип содержимого (php/text) модуля
    public $content;//Содержимое модуля
    public $position;//Позиция
    public $show_caption;//Флаг - показывать название
    public $css_js;//Строка с тегами css и js
    public $order;//Порядок вывода
		public $has_nested_modules;//Флаг вложенные модули
    
    public function __construct()
    {
        //Инициализируем по умолчанию:
        $this->id = 0;
        $this->caption = "";
        $this->content_type = "";
        $this->position = "";
        $this->show_caption = 1;
        $this->css_js = "";
        $this->order = 0;
				$this->has_nested_modules = 0;
    }
}
?>