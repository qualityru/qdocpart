<?php

/**
 * Скрипт для вывода сообщений о результатах действий
 */
defined('_ASTEXE_') or die('No access');
?>

<?php
//Вывод сообщений
if (!empty($_GET["success_message"])) {
?>
	<div class="alert alert-success alert-dismissable" id="success_div">
		<button type="button" class="close" onclick="clearAlert('success_div');">&times;</button>
		<strong><i class="fa fa-check"></i> Успех!</strong>
		<?php echo htmlentities($_GET["success_message"]); ?>
	</div>
<?php
}
if (!empty($_GET["error_message"])) {
?>
	<div class="alert alert-danger alert-dismissable" id="error_div">
		<button type="button" class="close" onclick="clearAlert('error_div');">&times;</button>
		<strong><i class="fa fa-times"></i> Ошибка!</strong>
		<?php echo htmlentities($_GET["error_message"]); ?>
	</div>
<?php
}
if (!empty($_GET["warning_message"])) {
?>
	<div class="alert alert-warning alert-dismissable" id="warning_div">
		<button type="button" class="close" onclick="clearAlert('warning_div');">&times;</button>
		<strong><i class="fa fa-warning"></i> Предупреждение!</strong>
		<?php echo htmlentities($_GET["warning_message"]); ?>
	</div>
<?php
}
if (!empty($_GET["info_message"])) {
?>
	<div class="alert alert-info alert-dismissable" id="info_div">
		<button type="button" class="close" onclick="clearAlert('info_div');">&times;</button>
		<strong><i class="fa fa-info"></i> Информация!</strong>
		<?php echo htmlentities($_GET["info_message"]); ?>
	</div>
<?php
}
if (!empty($_GET["parsing_detected"])) {
	$parsing_alert_text = 'Обнаружена подозрительная активность (возможный автоматический обход страниц). Создание сессии временно ограничено.';
	if (!empty($_GET["parsing_requests"])) {
		$parsing_alert_text .= ' Запросов за окно: ' . (int)$_GET["parsing_requests"] . '.';
	}
?>
	<div class="alert alert-warning alert-dismissable" id="parsing_div">
		<button type="button" class="close" onclick="clearAlert('parsing_div');">&times;</button>
		<strong><i class="fa fa-warning"></i> Защита от парсинга</strong>
		<?php echo htmlentities($parsing_alert_text); ?>
	</div>
<?php
}
?>

<script>
	//Удаляем сообщение
	function clearAlert(alert_div_id) {
		var alert_div = document.getElementById(alert_div_id);
		alert_div.parentNode.removeChild(alert_div);
	}
</script>