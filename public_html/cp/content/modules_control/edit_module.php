<?php

/**
 * Скрипт для редактирования одного модуля
 */
defined('_ASTEXE_') or die('No access');

require_once($_SERVER["DOCUMENT_ROOT"] . "/" . $DP_Config->backend_dir . "/content/modules_control/ModulesManagerModel.php");
require_once($_SERVER["DOCUMENT_ROOT"] . "/" . $DP_Config->backend_dir . "/content/modules_control/ModulesManagerController.php");

//Режим редактирования Фронтэнд/Бэкэнд
$edit_mode = DP_BackendFunctions::getEditMode();
$is_frontend = DP_BackendFunctions::getEditModeFlag();

ModulesManagerController::handleEditPost($is_frontend);

//Для получения списка существующих материалов
require_once($_SERVER['DOCUMENT_ROOT'].'/'.$DP_Config->backend_dir.'/'."content/content/dp_content_record.php");
require_once($_SERVER['DOCUMENT_ROOT'].'/'.$DP_Config->backend_dir.'/'."content/content/get_content_records.php");

//Для дерева групп
require_once($_SERVER['DOCUMENT_ROOT'].'/'.$DP_Config->backend_dir.'/'."content/users/dp_group_record.php"); //Определение класса записи группы
require_once($_SERVER['DOCUMENT_ROOT'].'/'.$DP_Config->backend_dir.'/'."content/users/get_group_records.php"); //Получение объекта иерархии существующих групп для вывода в дерево-webix

//Исходные отображаемые данные
$id = 0; //ID модуля
$prototype_id = 0; //ID прототипа
$prototype_name = ""; //Название прототипа
$content_type = ""; //Тип содержимого модуля
$content = ""; //Содержимое
$caption = ""; //Заголовок
$position = ""; //Позиция
$activated = ""; //Включен (либо " checked")
$show_caption = " checked"; //Показывать заголовок
$order = 0; //Порядок вывода
$data_structure = ""; //Структура специальных настроек - берется из записи прототипа
$data_value = "[]"; //Значения специальных настроек - берется из записи модуля
$groups_allowed = array(); //Допущенные группы
$for_all = ""; //Флаг "Для всех"
$templates = array();
$templates_positions_map = array();

$prototype_id_get = !empty($_GET["prototype_id"]) ? (int)$_GET["prototype_id"] : 0;
$module_id_get = !empty($_GET["module_id"]) ? (int)$_GET["module_id"] : 0;

$page_mode = ""; //Режим страницы
if ($prototype_id_get > 0) {
	//Выводим страницу создания модуля по прототипу
	$page_mode = "create";

	//Получаем текущие данные прототипа модуля
	$prototype_record = ModulesManagerModel::getModuleById($prototype_id_get);

	$prototype_name = $prototype_record["prototype_name"]; //Название прототипа
	$prototype_id = $prototype_id_get; //ID прототипа
	$content_type = $prototype_record["content_type"]; //Тип содержимого модуля
	$content = $prototype_record["content"]; //Содержимое
	$data_structure = $prototype_record["data"]; //Структура специальных настроек - берется из записи прототипа

} else if ($module_id_get > 0) {

	//Выводим страницу редактирования существующего модуля
	$page_mode = "edit";

	//Получаем текущие данные модуля
	$current_values_record = ModulesManagerModel::getModuleById($module_id_get);

	$id = $current_values_record["id"]; //ID модуля
	$prototype_id = $current_values_record["prototype_id"]; //ID прототипа
	$prototype_name = $current_values_record["prototype_name"]; //Название прототипа
	$module_name = $current_values_record["name"]; //Название модуля
	$content_type = $current_values_record["content_type"]; //Тип содержимого модуля
	$content = $current_values_record["content"]; //Содержимое
	$caption = $current_values_record["caption"]; //Заголовок
	$manual_path = $current_values_record["manual"];
	$position = $current_values_record["position"]; //Позиция
	$activated = (bool)$current_values_record["activated"] ? " checked=\"checked\" " : ""; //Включен
	$show_caption = (bool)$current_values_record["show_caption"] ? " checked=\"checked\" " : ""; //Показывать заголовок
	$order = (int)$current_values_record["order"]; //Порядок вывода
	$data_value = $current_values_record["data"]; //Значения специальных настроек - берется из записи модуля

	$for_all = (bool)$current_values_record["for_all"] ? " checked=\"checked\" " : ""; //Флаг "Для всех"

	$data_structure = $current_values_record["data_structure"]; //Структура специальных настроек - берется из записи модуля

	if (empty($data_structure)) {
		//Получаем структуру специальных настроек из записи прототипа:
		$prototype_record = ModulesManagerModel::getModuleById((int)$prototype_id);
		$data_structure = $prototype_record["data"]; //Структура специальных настроек - берется из записи прототипа
		$manual_path = $prototype_record["manual"]; //Инструкция по модулю если она есть
	}

	//Получаем настройки прав доступа к модулю
	$groups_allowed = ModulesManagerModel::getModuleAccessGroupIdsByModuleId($module_id_get);
}

$templates = ModulesManagerModel::getTemplatesByFrontend($is_frontend);
for ($t = 0; $t < count($templates); $t++) {
	$template_positions = json_decode($templates[$t]["positions"], true);
	$templates_positions_map[(int)$templates[$t]["id"]] = array();
	if (is_array($template_positions)) {
		for ($p = 0; $p < count($template_positions); $p++) {
			if (!empty($template_positions[$p]["type"]) && $template_positions[$p]["type"] == "module") {
				$templates_positions_map[(int)$templates[$t]["id"]][] = array(
					"name" => $template_positions[$p]["name"],
					"caption" => $template_positions[$p]["caption"]
				);
			}
		}
	}
}

require_once($_SERVER['DOCUMENT_ROOT'].'/'.$DP_Config->backend_dir.'/'."content/control/actions_alert.php"); //Вывод сообщений о результатах действий

?>

<script defer src="/<?= $DP_Config->backend_dir; ?>/content/modules_control/module.js?v=<?= $DP_Config->cache_version; ?>"></script>

<div class="col-lg-12">
	<div class="hpanel">
		<div class="panel-heading hbuilt">
			Действия
		</div>
		<div class="panel-body">
			<a class="panel_a" id="save_module_action" href="javascript:void(0);">
				<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/save.png') 0 0 no-repeat;"></div>
				<div class="panel_a_caption">Сохранить</div>
			</a>

			<a class="panel_a" href="/<?php echo $DP_Config->backend_dir; ?>/modules/modules_manager">
				<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/modules.png') 0 0 no-repeat;"></div>
				<div class="panel_a_caption">Менеджер модулей</div>
			</a>

			<a class="panel_a" href="/<?php echo $DP_Config->backend_dir ?>">
				<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/power_off.png') 0 0 no-repeat;"></div>
				<div class="panel_a_caption">Выход</div>
			</a>
		</div>
	</div>
</div>

<div class="col-lg-12">
	<nav class="cp-tabs">
		<div class="cp-tabs__filterContainer">
			<div class="cp-tabs__filterWrapper">
				<ul class="cp-tabs__filterTabs tabs-2">
					<li>
						<button class="cp-tabs__filterBtn filter-active" data-tab="1" data-translate-value="0">
							Основные настройки
						</button>
					</li>
					<li title="<?= empty($data_structure) ? 'Расширенных настроек нет' : ''; ?>">
						<button class="cp-tabs__filterBtn <?= empty($data_structure) ? 'filter-disabled' : ''; ?>" data-tab="2" data-translate-value="100%">
							Расширенные настройки
						</button>
					</li>
				</ul>
				<div class="cp-tabs__filterSlider" aria-hidden="true">
					<div class="slider-rect">&nbsp;</div>
				</div>
			</div>
		</div>
		<div class="cp-tabs__mainContainer">
			<div class="cp-tabs__mainWapper">
				<ul class="cp-tabs__mainTabs">
					<li class="cp-tabs__mainTab tab-active" data-tab="1">
						<div>
							<div class="row">
								<div class="col-lg-6">

									<div class="hpanel">
										<div class="panel-heading hbuilt">
											Информация
										</div>
										<div class="panel-body" style="min-height:340px;">

											<?php if ($page_mode == "edit") : ?>
												<div class="form-group">
													<label for="" class="col-lg-6 control-label">
														ID модуля
													</label>
													<div class="col-lg-6">
														<?php echo $id; ?>
													</div>
												</div>
												<div class="hr-line-dashed col-lg-12"></div>
											<?php endif; ?>

											<div class="form-group">
												<label for="" class="col-lg-6 control-label">
													Прототип
												</label>
												<div class="col-lg-6">
													<?php echo $prototype_name; ?>
												</div>
											</div>

											<div class="hr-line-dashed col-lg-12"></div>

											<div class="form-group">
												<label for="" class="col-lg-6 control-label">
													Тип содержимого
												</label>
												<div class="col-lg-6">
													<?php echo $content_type; ?>
												</div>
											</div>
										</div>
									</div>

									<div class="hpanel">
										<div class="panel-heading hbuilt">
											Основные настройки
										</div>
										<div class="panel-body" style="min-height: 414px;">
											<div class="form-group">
												<label for="" class="col-lg-3 control-label">
													Заголовок
												</label>
												<div class="col-lg-9">
													<input type="text" name="caption_input" id="caption_input" value="<?php echo $caption; ?>" class="form-control" />
												</div>
											</div>
											<div class="hr-line-dashed col-lg-12"></div>
											<div class="form-group">
												<label for="" class="col-lg-3 control-label">
													Показывать заголовок
												</label>
												<div class="col-lg-9">
													<input type="checkbox" name="show_caption_checkbox" id="show_caption_checkbox" <?php echo $show_caption; ?> />
												</div>
											</div>
											<div class="hr-line-dashed col-lg-12"></div>
											<div class="form-group">
												<label for="" class="col-lg-3 control-label">
													Включен
												</label>
												<div class="col-lg-9">
													<input type="checkbox" name="activated_checkbox" id="activated_checkbox" <?php echo $activated; ?> />
												</div>
											</div>
											<div class="hr-line-dashed col-lg-12"></div>
											<div class="form-group">
												<label for="" class="col-lg-3 control-label">
													Позиция
												</label>
												<div class="col-lg-9">
													<div class="col-lg-6">
														<input class="form-control" type="text" name="position_input" id="position_input" value="<?php echo $position; ?>" />
													</div>
													<div class="col-lg-6">
														<button id="open_position_window" class="btn btn-success " type="button"><i class="fa fa-upload"></i> <span class="bold">Выбрать</span></button>
													</div>
												</div>
											</div>
											<div class="hr-line-dashed col-lg-12"></div>
											<div class="form-group">
												<label for="" class="col-lg-3 control-label">
													Порядок
												</label>
												<div class="col-lg-9">
													<input type="text" name="order_input" id="order_input" value="<?php echo $order; ?>" class="form-control" />
												</div>
											</div>
										</div>
									</div>

								</div>

								<div class="col-lg-6">

									<div class="hpanel">
										<div class="panel-heading hbuilt">
											Настройки прав доступа к модулю
										</div>
										<div class="panel-body">
											<div id="container_G" style="height:298.4px;"></div>
										</div>

									</div>

									<div class="hpanel">
										<div class="panel-heading hbuilt">
											Привязка к страницам
										</div>
										<div class="panel-body">
											<div id="content_div" style="height:318px;">
											</div>
										</div>
										<div class="panel-footer">
											<div class="row">
												<div class="col-lg-4">
													<div class="form-group">
														<label for="" class="col-lg-7 control-label">
															Для всех
														</label>
														<div class="col-lg-5">
															<input type="checkbox" name="for_all_checkbox" id="for_all_checkbox" <?php echo $for_all; ?> />
														</div>
													</div>
												</div>
												<div class="col-lg-4">
													<button id="content_tree_check_all" class="btn btn-success " type="button"><i class="fa fa-check-square"></i> <span class="bold">Отметить все</span></button>
												</div>
												<div class="col-lg-4">
													<button id="content_tree_uncheck_all" class="btn btn-success " type="button"><i class="fa fa-square-o"></i> <span class="bold">Снять все</span></button>
												</div>
											</div>
										</div>

									</div>
								</div>
							</div>

							<?php if ($content_type == "text") : ?>
								<div class="row">
									<div class="col-lg-12">
										<div class="hpanel">
											<div class="panel-heading hbuilt">
												Содержимое модуля
											</div>
											<div class="panel-body">
												<div style="padding-right:10px; padding-bottom:5px;">
													<textarea class="tinymce_editor" id="tinymce_editor">
														</textarea>
												</div>
											</div>
										</div>
									</div>
								</div>
							<?php endif; ?>

						</div>
					</li>
					<li class="cp-tabs__mainTab" data-tab="2">
						<div>

							<!-- ********************************************************************** -->
							<!-- START - БЛОК СПЕЦИАЛЬНЫХ НАСТРОЕК -->
							<?php
							$special_settings_rows = array();
							$has_special_settings = ($data_structure != "");
							if ($has_special_settings) {
								require_once($_SERVER['DOCUMENT_ROOT'].'/'.$DP_Config->backend_dir.'/'."content/control/get_widget.php"); //Скрипт для получения html-кода виджетов различных типов
								$data_structure = json_decode($data_structure, true);
								$data_value = json_decode($data_value, true); //Текущие спецнастройки - если идет редактирование существующего модуля

								foreach ($data_structure as $i => $data_structure_item) {
									$options = array(); //Переменная для списка возможных опций
									//Проверяем существование поля "Способ получения возможных значений"
									if (!empty($data_structure_item["options_way"])) {
										//Получаем список опций указанным способом
										switch ($data_structure_item["options_way"]) {
											case "direct":
												$options = json_decode($data_structure_item["options"], true);
												break;
											case "sql":
												$SQL_SELECT_OPTIONS = $data_structure_item["options"];
												$SQL_SELECT_OPTIONS = str_replace(array("<is_frontend>"), $is_frontend, $SQL_SELECT_OPTIONS); //Подставляем режим работы
												$options_query = $db_link->prepare($SQL_SELECT_OPTIONS);
												$options_query->execute();
												while ($options_record = $options_query->fetch()) {
													array_push($options, array("caption" => $options_record["caption"], "value" => $options_record["value"]));
												}
												break;
										}
									} //if() - если предполагается получение возможных опций настройки

									$value = ""; //Текущее значение спецнастройки
									if ($page_mode == "edit") {
										$value = isset($data_value[$data_structure_item["name"]]) ? $data_value[$data_structure_item["name"]] : ""; //Текущее значение спецнастройки
									}
									$widget = get_widget($data_structure_item["type"], $data_structure_item["name"], $value, $options, $data_structure_item);

									$grid_value_class = "col-lg-6";
									$show_label = 1;
									if (isset($data_structure_item["hide_label"]) && $data_structure_item["hide_label"] == 1) {
										$grid_value_class = "col-lg-12";
										$show_label = 0;
									}

									$special_settings_rows[] = array(
										"show_separator" => ($i > 0),
										"show_label" => $show_label,
										"grid_value_class" => $grid_value_class,
										"caption" => $data_structure_item["caption"],
										"widget" => $widget
									);
								}
							?>
								<div class="row">
									<div class="col-lg-12">
										<div class="hpanel">
											<div class="panel-body">
												<div class="row">
													<?php
													foreach ($special_settings_rows as $special_settings_row) {

														if ($special_settings_row["show_separator"]) : ?>
															<div class="hr-line-dashed col-lg-12"></div>
														<?php endif; ?>

														<div class="form-group col-lg-12">
															<?php if ($special_settings_row["show_label"] == 1) : ?>
																<label for="" class="col-lg-6 control-label">
																	<?php echo $special_settings_row["caption"]; ?>
																</label>
															<?php endif; ?>
															<div class="<?= $special_settings_row["grid_value_class"]; ?>">
																<?php echo $special_settings_row["widget"]; ?>
															</div>
														</div>
													<?php
													}
													?>
												</div>
											</div>
										</div>
									</div>
								</div>
							<?php
							}
							?>
							<!-- END - БЛОК СПЕЦИАЛЬНЫХ НАСТРОЕК -->
							<!-- ********************************************************************** -->

						</div>
					</li>
				</ul>
			</div>
		</div>
	</nav>
</div>

<?php
//Подключаем инструкцию
if (!empty($manual_path) && file_exists($_SERVER["DOCUMENT_ROOT"] . $manual_path)) {
	require_once($_SERVER["DOCUMENT_ROOT"] . $manual_path);
}
?>

<!--Start Модальное окно: Выбор позиции модуля -->
<div class="text-center m-b-md">
	<div class="modal fade" id="modalWindow_positions" tabindex="-1" role="dialog" aria-hidden="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="color-line"></div>
				<div class="modal-header">
					<h4 class="modal-title">Выбор позиции модуля</h4>
				</div>
				<div class="modal-body">
					<div class="row">
						<div class="form-group col-lg-12">
							<label for="" class="col-lg-2 control-label">
								Шаблон
							</label>
							<div class="col-lg-10">
								<select id="templates_selector" class="form-control">
									<?php foreach ($templates as $template) : ?>
										<option value="<?php echo $template["id"]; ?>"><?php echo $template["caption"]; ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div id="template_positions_list" class="col-lg-12">
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-default" data-dismiss="modal">Закрыть</button>
				</div>
			</div>
		</div>
	</div>
</div>
<!--Start Модальное окно: Выбор позиции модуля -->

<!-- ********************************************************************** -->
<!-- START - БЛОК ФОРМЫ СОХРАНЕНИЯ -->
<script>
	window.editModuleData = {
		contentType: <?php echo json_encode($content_type); ?>,
		contentInitialValue: <?php echo json_encode(str_replace(array("\n", "\r"), '', $content)); ?>,
		dataStructure: <?php echo json_encode($data_structure); ?>,
		isFrontend: <?php echo json_encode((bool)$is_frontend); ?>,
		moduleId: <?php echo (int)$id; ?>,
		groupTreeDump: <?php echo $group_tree_dump_JSON; ?>,
		groupsAllowed: <?php echo json_encode($groups_allowed); ?>,
		contentTreeDump: <?php echo $content_tree_dump_JSON; ?>,
		templatesPositions: <?php echo json_encode($templates_positions_map); ?>,
		icons: {
			check: <?php echo json_encode('/' . $DP_Config->backend_dir . '/templates/' . $DP_Template->name . '/images/check.png'); ?>,
			guest: <?php echo json_encode('/' . $DP_Config->backend_dir . '/templates/' . $DP_Template->name . '/images/guest.png'); ?>,
			shield: <?php echo json_encode('/' . $DP_Config->backend_dir . '/templates/' . $DP_Template->name . '/images/shield.png'); ?>,
			lock: <?php echo json_encode('/' . $DP_Config->backend_dir . '/templates/' . $DP_Template->name . '/images/lock.png'); ?>,
			gear: <?php echo json_encode('/' . $DP_Config->backend_dir . '/templates/' . $DP_Template->name . '/images/gear.png'); ?>,
			star: <?php echo json_encode('/' . $DP_Config->backend_dir . '/templates/' . $DP_Template->name . '/images/star.png'); ?>
		}
	};
</script>
<form name="save_module_form" style="display:none" method="POST">
	<input type="hidden" name="module_save_action" value="<?php echo $page_mode; ?>" />

	<input type="hidden" name="id" id="id" value="<?php echo $id; ?>" /> <!-- ID модуля -->
	<input type="hidden" name="prototype_id" id="prototype_id" value="<?php echo $prototype_id; ?>" /> <!-- ID прототипа -->
	<input type="hidden" name="prototype_name" id="prototype_name" value="<?php echo $prototype_name; ?>" /> <!-- Название прототипа -->
	<input type="hidden" name="content_type" id="content_type" value="<?php echo $content_type; ?>" /> <!-- Тип содержимого модуля -->
	<input type="hidden" name="content" id="content" value='<?php echo $content; ?>' /> <!-- Содержимое -->
	<input type="hidden" name="caption" id="caption" value="" /> <!-- Заголовок -->
	<input type="hidden" name="position" id="position" value="" /> <!-- Позиция -->
	<input type="hidden" name="activated" id="activated" value="" /> <!-- Включен (либо " checked") -->
	<input type="hidden" name="show_caption" id="show_caption" value="" /> <!-- Показывать заголовок -->
	<input type="hidden" name="order" id="order" value="" /> <!-- Порядок вывода -->
	<input type="hidden" name="data_value" id="data_value" value="" /> <!-- Значения специальных настроек -->
	<input type="hidden" name="content_array" id="content_array" value="" /> <!-- Список материалов, к которым привязан этот модуль -->
	<input type="hidden" name="groups_allowed" id="groups_allowed" value="" /> <!-- Список групп ползователей, которые имеют достп к этотому модулю -->
	<input type="hidden" name="for_all" id="for_all" value="" /> <!-- Включен (либо " checked") -->
	<input type="hidden" name="is_frontend" value="<?php echo $is_frontend; ?>" style="display:none" />
	<input type="hidden" name="csrf_guard_key" value="<?php echo $user_session["csrf_guard_key"]; ?>" />
</form>
<!-- END - БЛОК ФОРМЫ СОХРАНЕНИЯ -->
<!-- ********************************************************************** -->