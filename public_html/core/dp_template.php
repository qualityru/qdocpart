<?php
/**
 * Copyright © 2012-2026, Docpart
 * 
 * Класс для описания шаблона страницы
*/
defined('_ASTEXE_') or die('No access');

class DP_Template
{
    public $id;//ID шаблона
    public $name;//Тех.имя шаблона
    public $html;//HTML код
    public $phone_support;//Флаг - поддержка смартфонов
    public $tablet_support;//Флаг - поддержка планшетов
    
    public $positions = array();//Позиции шаблона
    public $data_value = array();//Специальные настройки шаблона
    
    public function __construct()
    {
        //Инициализируем по умолчанию:
        $this->id = 0;
        $this->name = "";
        $this->html = "";
        $this->phone_support = false;
        $this->tablet_support = false;
    }
}
?>