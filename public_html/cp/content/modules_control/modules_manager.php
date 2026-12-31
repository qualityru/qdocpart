<?php

/**
 * Страница управления модулями в бэкэнде
 */
defined('_ASTEXE_') or die('No access');


require_once($_SERVER['DOCUMENT_ROOT'] . "/content/users/dp_user.php");
require_once($_SERVER["DOCUMENT_ROOT"] . "/" . $DP_Config->backend_dir . "/content/modules_control/ModulesManagerModel.php");
require_once($_SERVER["DOCUMENT_ROOT"] . "/" . $DP_Config->backend_dir . "/content/modules_control/ModulesManagerController.php");

//Режим редактирования Фронтэнд/Бэкэнд
$edit_mode = DP_BackendFunctions::getEditMode();
$is_frontend = DP_BackendFunctions::getEditModeFlag();
$user_session = DP_User::getAdminSession();
?>

<?php
//Если есть действия (POST), они полностью обрабатываются контроллером
ModulesManagerController::handlePost($is_frontend);

//Действий нет - выводим страницу менеджера
require_once($_SERVER['DOCUMENT_ROOT'].'/'.$DP_Config->backend_dir.'/'."content/control/actions_alert.php"); //Вывод сообщений о результатах действий
?>

<div class="col-lg-12">
	<div class="hpanel">
		<div class="panel-heading hbuilt">
			Действия
		</div>
		<div class="panel-body">
			<a class="panel_a" id="open_prototype" href="javascript:void(0);">
				<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/add.png') 0 0 no-repeat;"></div>
				<div class="panel_a_caption">Создать</div>
			</a>

			<a class="panel_a" id="delete_selected" href="javascript:void(0);">
				<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/delete.png') 0 0 no-repeat;"></div>
				<div class="panel_a_caption">Удалить</div>
			</a>

			<a class="panel_a" id="activate_selected" href="javascript:void(0);">
				<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/on.png') 0 0 no-repeat;"></div>
				<div class="panel_a_caption">Включить</div>
			</a>

			<a class="panel_a" id="deactivate_selected" href="javascript:void(0);">
				<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/off.png') 0 0 no-repeat;"></div>
				<div class="panel_a_caption">Отключить</div>
			</a>

			<?php
			if ($is_frontend) {
			?>
				<a class="panel_a" data-set-edit-mode="backend" href="javascript:void(0);">
					<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/backend_edit.png') 0 0 no-repeat;"></div>
					<div class="panel_a_caption">Редактировать бэкэнд</div>
				</a>
			<?php
			} else {
			?>
				<a class="panel_a" data-set-edit-mode="frontend" href="javascript:void(0);">
					<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/frontend_edit.png') 0 0 no-repeat;"></div>
					<div class="panel_a_caption">Редактировать фронтэнд</div>
				</a>
			<?php
			}
			?>

			<a class="panel_a" href="/<?php echo $DP_Config->backend_dir; ?>">
				<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/power_off.png') 0 0 no-repeat;"></div>
				<div class="panel_a_caption">Выход</div>
			</a>
		</div>
	</div>
</div>

<div class="col-lg-12">
	<div class="hpanel">
		<div class="panel-heading hbuilt">
			Таблица модулей
		</div>
		<div class="panel-body">
			<div class="table-responsive">
				<table cellpadding="1" cellspacing="1" class="table table-condensed table-striped">
					<thead>
						<tr>
							<th><input type="checkbox" id="check_uncheck_all" name="check_uncheck_all" /></th>
							<th>ID</th>
							<th>Название</th>
							<th>Прототип</th>
							<th>Тип содержимого</th>
							<th>Позиция</th>
							<th class="text-center">Активен</th>
						</tr>
					</thead>
					<tbody>
						<?php

						//Массивы для JS с id элементов и с чекбоксами элементов
						$elements_array = array();
						$elements_id_array = array();

							$elements_count_rows = ModulesManagerModel::getModulesCountForManager($is_frontend);
						$p = (int)$DP_Config->list_page_limit;
						$s_page = !empty($_GET['s_page']) ? (int)$_GET['s_page'] : 0;

						$paginator = new DP_Paginator($elements_count_rows, $p, $s_page);
						$s_page = $paginator->getCurrentPage();

						$elements = ModulesManagerModel::getModulesForManagerPage($is_frontend, $paginator->getOffset(), $paginator->getPerPage());

						foreach ($elements as $element_record) {

							//Для Javascript
							$elements_array[] = "checked_" . $element_record["id"];
							$elements_id_array[] = (int)$element_record["id"];

							$module_link = $DP_Config->domain_path . $DP_Config->backend_dir . "/modules/module?module_id=" . $element_record["id"];
						?>
							<tr>
								<td><input type="checkbox" class="module-checkbox" id="checked_<?php echo $element_record["id"]; ?>" name="checked_<?php echo $element_record["id"]; ?>" /></td>
								<td><a href="<?php echo $module_link; ?>"><?php echo $element_record["id"]; ?></a></td>
								<td><a href="<?php echo $module_link; ?>"><?php echo htmlspecialchars($element_record["caption"], ENT_QUOTES, "UTF-8", false); ?></a></td>
								<td><a href="<?php echo $module_link; ?>"><?php echo htmlspecialchars($element_record["prototype_name"], ENT_QUOTES, "UTF-8", false); ?></a></td>
								<td><a href="<?php echo $module_link; ?>"><?php echo htmlspecialchars($element_record["content_type"], ENT_QUOTES, "UTF-8", false); ?></a></td>
								<td><a href="<?php echo $module_link; ?>"><?php echo htmlspecialchars($element_record["position"], ENT_QUOTES, "UTF-8", false); ?></a></td>
								<td class="text-center">
									<?php
									if ($element_record["activated"] == 1) {
									?>
										<a href="javascript:void(0);" class="toggle-activation" data-module-id="<?php echo $element_record["id"]; ?>" data-activate-value="0"><img class="a_col_img" src="/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/on.png" /></a>
									<?php
									} else {
									?>
										<a href="javascript:void(0);" class="toggle-activation" data-module-id="<?php echo $element_record["id"]; ?>" data-activate-value="1"><img class="a_col_img" src="/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/off.png" /></a>
									<?php
									}
									?>
								</td>
							</tr>
						<?php
						} //foreach
						?>
					</tbody>
				</table>
			</div>

			<?php echo $paginator->renderSwitches("/" . $DP_Config->backend_dir . "/modules/modules_manager"); ?>

		</div>
	</div>
</div>

<!-- START Общая форма для действий менеджера: активация/деактивация/удаление -->
<form name="modules_manager_action_form" method="POST" style="display:none">
	<input type="hidden" name="modules_action" id="modules_action" value="modules_action" /><!-- Говорит, что есть действие -->
	<input type="hidden" name="modules_action_type" id="modules_action_type" value="" /><!-- Тип действия (Удаление или Активация) -->
	<input type="hidden" name="flag_value" id="flag_value" value="" /><!-- Значение действия -->
	<input type="hidden" name="modules_list" id="modules_list" value="" />
	<input type="hidden" name="is_frontend" id="is_frontend" value="<?php echo $is_frontend; ?>" style="display:none" />
	<input type="hidden" name="csrf_guard_key" value="<?php echo $user_session["csrf_guard_key"]; ?>" />
</form>
<!-- END Общая форма для действий менеджера: активация/деактивация/удаление -->

<!--Start Модальное окно: Выбор прототипа создаваемого модуля -->
<div class="text-center m-b-md">
	<div class="modal fade" id="modalWindow_1" tabindex="-1" role="dialog" aria-hidden="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="color-line"></div>
				<div class="modal-header">
					<h4 class="modal-title">Прототип создаваемого модуля</h4>
				</div>
				<div class="modal-body">
					<div class="row">
						<?php
						//Выводим список прототипов
							$prototypes_query = ModulesManagerModel::getPrototypesByFrontend($is_frontend);

						//Таблицу выводим в две колонки
						while ($prototype_record = $prototypes_query->fetch()) {
						?>
							<div class="col-lg-4">
								<a href="/<?php echo $DP_Config->backend_dir; ?>/modules/module?prototype_id=<?php echo $prototype_record["id"]; ?>"><?php echo htmlspecialchars($prototype_record["prototype_name"], ENT_QUOTES, "UTF-8", false); ?></a>
							</div>
						<?php
						}
						?>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-default" data-dismiss="modal">Закрыть</button>
				</div>
			</div>
		</div>
	</div>
</div>

<!--Start Модальное окно: Выбор прототипа создаваемого модуля -->

<script>
	window.modulesManagerData = {
		setEditModeUrl: "<?php echo $DP_Config->domain_path . $DP_Config->backend_dir; ?>/content/control/set_edit_mode_cookie.php",
		managerUrl: "<?php echo $DP_Config->domain_path . $DP_Config->backend_dir; ?>/modules/modules_manager",
		csrf_guardKey: "<?php echo $user_session["csrf_guard_key"]; ?>",
		elementsArray: <?php echo json_encode($elements_array); ?>,
		elementsIdArray: <?php echo json_encode($elements_id_array); ?>
	};
</script>
<script src="/<?php echo $DP_Config->backend_dir; ?>/content/modules_control/module.js?v=<?php echo $DP_Config->cache_version; ?>"></script>