<?php
ini_set('display_errors', '0');

$module_id = (int)"<module_id>"; //Получаем ID модуля из ядра

//Получаем специальные настройки модуля меню
$module_query = $db_link->prepare('SELECT * FROM `modules` WHERE `id` = ?;');
$module_query->execute(array($module_id));
$module_record = $module_query->fetch(PDO::FETCH_ASSOC);
$module_data = json_decode($module_record["data"], true); //Свои спецнастройки

$module_name = $module_record["name"];

/**
 * Переменные модуля
 * template (text)
 * search_type (text)
 * 
 * 
 */

//Для шаблона должна быть создана папка с таким же названием и внутри должен быть index.php файл
$template_default = "nero";
$template = (!empty($module_data['template']) && file_exists($_SERVER["DOCUMENT_ROOT"] . "/modules/templates/" . $module_name . "/" . $module_data['template'] . "/index.php")) ? $module_data['template'] : $template_default;

$search_type = (!empty($module_data['search_type'])) ? $module_data['search_type'] : 'search_type_with_dropdown';
if($search_type == "search_type_with_tabs") {
	$header_search_type_class = "header__searchBox--tabs";
} else {
	$header_search_type_class = "header__searchBox--dropdown";
}


//Стиль Header
$header_class = "";
$navbar_logo_class = ""; //Подкласс для логотипа блока меню. В зависимости от наличия Header.
$DP_Template->data_value->header_style = isset($DP_Template->data_value->header_style) ? $DP_Template->data_value->header_style : '';
switch ($DP_Template->data_value->header_style) {
	case "no_header":
		$header_class = "hidden-xs header-full hidden-sm hidden-md hidden-lg no_header";
		$navbar_logo_class = "";
		break;
	default:
		$header_class = "hidden-xs header-full";
		$navbar_logo_class = " hidden-lg hidden-md hidden-sm";
}

//Стиль Navbar
$navbar_class = "";
$DP_Template->data_value->navbar_style = isset($DP_Template->data_value->navbar_style) ? $DP_Template->data_value->navbar_style : '';
switch ($DP_Template->data_value->navbar_style) {
	case "light":
		$navbar_class = "";
		break;
	case "dark":
		$navbar_class = "navbar-dark";
		break;
	case "inverse":
		$navbar_class = "navbar-inverse";
		break;
	default:
		$navbar_class = "";
}
?>

<link href="/modules/templates/<?= $module_name ?>/assets/style.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />

<?php
	//Блок для тестовых версий (настройки)
	$link_module_slider_banner = "/" . $DP_Config->backend_dir . "/modules/module?module_id=";
	$module_slider_id = '78';

	$SQL_slider_module = "SELECT * FROM `modules` WHERE `name` = ?;";
	$query_slider_module = $db_link->prepare($SQL_slider_module);
	$query_slider_module->execute(array('header'));
	$slider_module = $query_slider_module->fetch();

	if (!empty($slider_module['id'])) {
		$module_slider_id = $slider_module['id'];
	}

	$link_module_slider_banner .= $module_slider_id;

?>

<?php if(isset($is_service_mode) && $is_service_mode ==  true) : ?>
	<div class="demo-module-settings">
		<div class="container">
			<div class="demo-module-settings__inner">
				<a class="demo-module-setting__handle" target="_blank" href="<?= $link_module_slider_banner ;?>">
					<span class="demo-module-setting__notify">(демо режим)</span>
					<span class="demo-module-setting__text">Настройки Шапки</span>
					<img src="/templates/assets/images/icons/module_settings.png" alt="" />
				</a>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php
/**
 * Строка подключения шаблона должна быть именно такого вида. Она будет заменена на внутренний код шаблона при выводе модуля.
 * Файл проверяется по регулярному выражению: '/<\?php\s+require_once\s*\(.+?\)\s*;\s*\?>/su'
 * Меняется первая найденная строка, выше не должно быть других подключений
 * 
 */
?>
<?php require_once($_SERVER["DOCUMENT_ROOT"] . "/modules/templates/" . $module_name . "/" . $template . "/index.php"); ?>


<?php if (in_array($template, array("nero", "header_1"))) : ?>
	<script>
		//Панель быстрого выбора бренда при вводе артикула в строку поиска
		jQuery(document).ready(function() {
			//Убираем автозаполнение
			jQuery('input[name="article"]').attr('autocomplete', 'off');
			//Убираем панель после потери фокуса
			jQuery(document).mouseup(function(e) {
				let container = jQuery(".search-simple-bar");
				if (!container.is(e.target) && container.has(e.target).length === 0) {
					jQuery('.search-simple-bar').remove();
				}
			});
			//Устанавливаем панель при клике и вводе
			jQuery('form').find('input').on("click input", function() {
				if (jQuery(this).attr('name') === 'article') {
					let request_object = new Object;
					request_object.value = jQuery(this).val();
					let input = jQuery(this);
					jQuery.ajax({
						type: "POST",
						async: true,
						url: "/content/shop/docpart/ajax_get_article_list.php",
						dataType: "json", //Тип возвращаемого значения
						data: "request_object=" + encodeURIComponent(JSON.stringify(request_object)) + "&csrf_guard_key=<?php echo $user_session["csrf_guard_key"]; ?>",
						success: function(answer) {
							//console.log(answer);
							answer = answer.list;
							if (answer.length > 0) {
								let html = '';
								for (let i = 0; i < answer.length; i++) {
									if (answer[i].manufacturer == null) {
										continue;
									}
									let manufacturer_alias = answer[i].manufacturer;
									if (manufacturer_alias == '') {
										manufacturer_alias = '<?php echo $DP_Config->chpu_search_config["level_2"]["mode_2"]["url"]; ?>';
									}
									manufacturer_alias = manufacturer_alias.split('/').join('<?php echo $DP_Config->chpu_search_config["slash_code"]; ?>');
									let url = '/<?php echo $DP_Config->chpu_search_config["level_1"]["url"]; ?>/' + manufacturer_alias + '/' + answer[i].article;
									if (answer[i].name != '') {
										answer[i].name = '<div style="font-size: 12px; color: #999;">' + answer[i].name + '</div>';
									}
									html += '<tr style="cursor:pointer;" onClick="location=\'' + url + '\'"><td style="vertical-align: top;">' + answer[i].article + '</td>' + '<td style="width:100%; vertical-align: top;">' + answer[i].manufacturer + answer[i].name + '</td>' + '</tr>';
								}
								html = '<div class="search-simple-bar-content"><div class="table-div"><table class="table">' + html + '</table></div></div>';
								html += '<div style="border-top: 1px solid #f5f5f5;" class="hidden-md hidden-lg search-simple-bar-footer"><a style="border: 1px solid #f5f5f5; padding: 5px 15px; display: inline-block; border-radius: 6px; line-height: 20px; margin: 5px; font-size: 14px; color: #555; opacity: 1;" class="close" onClick="$(\'.search-simple-bar\').remove();">Отмена</a></div>';
								$('.search-simple-bar').remove();
								input.after($('<div>', {
									class: 'search-simple-bar'
								}));
								$('.search-simple-bar').html(html);
							} else {
								$('.search-simple-bar').remove();
							}
						},
						error: function(e, ajaxOptions, thrownError) {
							console.log('Ошибка: ' + e.status + ' - ' + thrownError);
							return;
						}
					});
				}
			});
		});
	</script>
<?php endif; ?>