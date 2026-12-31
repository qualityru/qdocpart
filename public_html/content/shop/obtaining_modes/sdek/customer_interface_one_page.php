<?php
//defined('_ASTEXE_') or die('No access');
// Скрипт графического интерфеса покупателя. Используется на странице "Выбора способа получения товара" - frontend
// Получаем настройки системы
$parameters_values_query = $db_link->prepare('SELECT `parameters_values` FROM `shop_obtaining_modes` WHERE `handler` = ?;');
$parameters_values_query->execute(array('sdek'));
$parameters_values = $parameters_values_query->fetch();
$parameters_values = json_decode($parameters_values["parameters_values"], true);
?>
<script type="text/javascript" src="/content/shop/obtaining_modes/sdek/widget/widjet.js?v=<?= $DP_Config->cache_version; ?>" id="ISDEKscript"></script>
<script>
	var HowGet = new Object;
	var widjet = new ISDEKWidjet({
		showWarns: true,
		showErrors: true,
		showLogs: true,
		hideMessages: false,
		path: '/content/shop/obtaining_modes/sdek/widget/scripts/',
		// servicepath: '/content/shop/obtaining_modes/sdek/widget/scripts/service.php', //ссылка на файл service.php на вашем сайте
		// templatepath: '/content/shop/obtaining_modes/sdek/widget/scripts/template.php',
		choose: true,
		popup: true,
		country: 'Россия',
		defaultCity: '<?= $parameters_values['defaultCity'] ?>',
		cityFrom: '<?= $parameters_values['cityFrom'] ?>', //Город, откуда будет совершаться доставка (Добавить этот пункт в настройки виджета)
		link: 'sdek_widget',
		hidedress: true,
		hidecash: true,
		hidedelt: true,
		onReady: onReady,
		onChoose: onChoose
	});
	function onReady() {
		$("#sdek_widget").css({
			width: "100%"
		});
	}
	function onChoose(wat) {
		how_get.mode = current_obtaining_mode;
		how_get.point_id = encodeURIComponent(wat.id);
		how_get.point_name = encodeURIComponent(wat.PVZ.Name);
		how_get.city = encodeURIComponent(wat.cityName);
		how_get.address = encodeURIComponent(wat.PVZ.Address);
		how_get.work_time = encodeURIComponent(wat.PVZ.WorkTime);
		how_get.phone = encodeURIComponent(wat.PVZ.Phone);
		console.log(how_get);
		console.log(wat);
		alert('Выбран адрес ' + wat.PVZ.Address);
	}
	function nextStep_sdek() {
		if (how_get.address == undefined)
		{
			alert('Укажите точку выдачи.');
			return false;
		}
		return true;
	}
</script>
<style>
	.CDEK-widget__choose {
		background: rgba(80, 166, 49, 0.6);
	}
</style>
<p class="lead">Выберете точку получения товара:</p>
<div id="sdek_widget" style="height: 600px;"></div>