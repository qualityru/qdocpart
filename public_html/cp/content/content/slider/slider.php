<?php

/*
	Бекенд - страница для подключения картинок к слайдеру
*/
defined('_ASTEXE_') or die('No access');

//////////////////////////////////////////////////////////////////////////////////////////////////////

//Получаем ссылку на модуль Слайдер на главной

$link_module_slider_banner = "/" . $DP_Config->backend_dir . "/modules/module?module_id=";
$module_slider_id = '75';

$SQL_slider_module = "SELECT * FROM `modules` WHERE `name` = ?;";
$query_slider_module = $db_link->prepare($SQL_slider_module);
$query_slider_module->execute(array('slider_banner'));
$slider_module = $query_slider_module->fetch();

if (!empty($slider_module['id'])) {
	$module_slider_id = $slider_module['id'];
}

$link_module_slider_banner .= $module_slider_id;

?>

<div class="col-lg-12">
	<div class="hpanel">
		<div class="panel-heading hbuilt">
			Настройка слайдера
		</div>
		<div class="panel-body">
			<p>Раздел переехал</p>
			<p>Перейдите по ссылке - <a style="text-decoration:underline;" href="<?= $link_module_slider_banner; ?>" target="_blank">Модули > Модуль > Слайдер на главной</a></p>
		</div>
	</div>
</div>