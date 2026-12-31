<?php
/**
 * Copyright © 2012-2026, Docpart
 * 
 * Единая точка входа
*/
//Symfony
use App\Kernel;


define('_ASTEXE_', 1);


//Конфигурация (legacy)
require_once($_SERVER["DOCUMENT_ROOT"]."/config.php");
$DP_Config = new DP_Config;//Конфигурация CMS


//Файлы legacy-ядра
require_once($_SERVER["DOCUMENT_ROOT"]."/core/dp_helper.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/core/dp_content.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/core/dp_module.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/core/dp_template.php");


$isFrontMode = 1;//Флаг - работа ядра в режиме ФРОНТЕНДА
if( explode('/', getPageRoute())[0] == $DP_Config->backend_dir )
{
    $isFrontMode = 0;//Флаг - работа ядра в режиме БЭКЕНДА
}

//Ядро CMS
require_once($_SERVER["DOCUMENT_ROOT"]."/core/dp_core.php");


//Передача управления к Symfony
if($is_symfony)
{
    require_once __DIR__.'/../app/vendor/autoload_runtime.php';

    return function (array $context) {
        return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
    };
}
?>