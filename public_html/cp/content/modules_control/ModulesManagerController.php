<?php
defined('_ASTEXE_') or die('No access');

if (!class_exists("ModulesManagerModel")) {
	require_once($_SERVER["DOCUMENT_ROOT"] . "/" . $DP_Config->backend_dir . "/content/modules_control/ModulesManagerModel.php");
}

class ModulesManagerController
{
	private static function checkCSRFAndEditModeSynced($is_frontend, $posted_is_frontend)
	{
		global $db_link, $DP_Config;
		// -------------------------------------------------------------------------------
		//Защита от CSRF-атак
		require_once($_SERVER["DOCUMENT_ROOT"] . "/content/users/stop_csrf.php");
		// -------------------------------------------------------------------------------

		//Если админ в другой вкладке браузера переключил режим редактирования (фронтенд/бэкенд), то, запрещаем сохранять изменения.
		if (!DP_BackendFunctions::isEditModeSynced($is_frontend, $posted_is_frontend)) {
			DP_BackendFunctions::redirectWithMessage("/", "warning_message", "Возможно, в другой вкладке браузера был изменен режим редактирования сайта (фронтенд/бэкенд). Изменения не сохранены.");
		}
	}

	private static function buildEditWarningsMessage($no_error_bind_to_content, $no_error_access_delete_old, $no_error_access_insert)
	{
		$warnings = array();

		if (!$no_error_bind_to_content) {
			$warnings[] = "Возникли ошибки привязки модуля к страницам";
		}

		if (!$no_error_access_delete_old) {
			$warnings[] = "Старые записи прав доступа не удалены - новые не созданы";
		} else if (!$no_error_access_insert) {
			$warnings[] = "Ошибка создания записей прав доступа";
		}

		return implode(". ", $warnings);
	}

	public static function handlePost($is_frontend)
	{
		if (empty($_POST["modules_action"])) {
			return false;
		}

		self::checkCSRFAndEditModeSynced($is_frontend, $_POST["is_frontend"]);

		$modules_list = json_decode($_POST["modules_list"], true); //Список модулей

		if ($_POST["modules_action_type"] == "delete") {
			if (ModulesManagerModel::deleteModulesByIds($modules_list) != true) {
				//Возникла ошибка
				DP_BackendFunctions::redirectWithMessage("/modules/modules_manager", "error_message", "Ошибка - Указанные модули не удалены");
			} else //Модули удалены успешно
			{
				//Теперь нужно отвязать удаленные модули от страниц
				$content_untie_no_error = true; //Флаг - указыват, что отвязка модулей от материалов прошла успешно
				//Цикл по списку удаленных модулей
				for ($i = 0; $i < count($modules_list); $i++) {
					//Получаем список материалов
					$content_query = ModulesManagerModel::getContentByFrontend($is_frontend);
					//Цикл по списку материалов
					while ($content_record = $content_query->fetch()) {
						$modules_array = json_decode($content_record["modules_array"], true); //Список модулей, подключнных к данному материалу
						//Если данный модуль был привязан к странице - убираем его из списка модулей страницы:
						if (array_search($modules_list[$i], $modules_array) !== false) {
							$modules_array_new = array(); //Новый массив с модулями страницы в который не попадет данный модуль
							//По старому списку модулей страницы
							for ($j = 0; $j < count($modules_array); $j++) {
								if ($modules_array[$j] != $modules_list[$i]) //Если этот элемент списка модулей страницы не равен удаляемому модулю - оставляем его в списке модулей страницы
								{
									array_push($modules_array_new, (int)$modules_array[$j]);
								}
							}
							//Обновляем список модулей в странице
							if (ModulesManagerModel::updateContentModulesArray($content_record["id"], $modules_array_new) != true) {
								$content_untie_no_error = false;
							}
						} //if - если этот модуль был в списке страницы
					} //for($c) - по списку страниц
				} //for($i) - по всем удаляемым модулям

				$warning_message = "";
				if (!$content_untie_no_error) {
					$warning_message = "&warning_message=Возникли ошибки при отвязке удаляемых модулей от страниц";
				}

				//Выполнено без ошибок
				$success_message = "Указанные модули удалены успешно" . $warning_message;
				DP_BackendFunctions::redirectWithMessage("/modules/modules_manager", "success_message", $success_message);
			}
		} //if - удаление модулей
		else if ($_POST["modules_action_type"] == "activated") {
			if (ModulesManagerModel::updateModulesActivatedByIds($modules_list, $_POST["flag_value"]) != true) {
				//Возникла ошибка
				DP_BackendFunctions::redirectWithMessage("/modules/modules_manager", "error_message", "Ошибка - не выполнено");
			} else {
				//Выполнено без ошибок
				DP_BackendFunctions::redirectWithMessage("/modules/modules_manager", "success_message", "Выполнено без ошибок");
			}
		} //~else if($_POST["modules_action_type"] == "activated")

		return true;
	}

	public static function handleEditPost($is_frontend)
	{
		if (empty($_POST["module_save_action"])) {
			return false;
		}

		self::checkCSRFAndEditModeSynced($is_frontend, $_POST["is_frontend"]);

		$css_js = ModulesManagerModel::getCssJsByModuleId((int)$_POST["prototype_id"]);

		//Создание
		if ($_POST["module_save_action"] == "create") {
			if ($_POST["content_type"] != 'php' && $_POST["content_type"] != 'text') {
				return false;
			}

			if (strtolower($_POST["content_type"]) == 'php') {
				$file_extension = explode(".", $_POST["content"]);
				$file_extension = strtolower($file_extension[count($file_extension) - 1]);
				if ($file_extension != 'php') {
					return false;
				}
			}

			if (strtolower($_POST["content_type"]) == 'text') {
				do {
					$_POST["content"] = str_replace('<?', '[CODE]', $_POST["content"]);
				} while (strpos($_POST["content"], '<?') !== false);
				do {
					$_POST["content"] = str_replace('?>', '[/CODE]', $_POST["content"]);
				} while (strpos($_POST["content"], '?>') !== false);
			}

			$_POST["prototype_name"] = htmlentities($_POST["prototype_name"], ENT_QUOTES, "UTF-8", false);
			$_POST["caption"] = htmlentities($_POST["caption"], ENT_QUOTES, "UTF-8", false);
			$_POST["position"] = htmlentities($_POST["position"], ENT_QUOTES, "UTF-8", false);
			$_POST["data_value"] = json_decode($_POST["data_value"], true);
			$_POST["data_value"] = DP_BackendFunctions::tree_htmlentities($_POST["data_value"]);
			$_POST["data_value"] = json_encode($_POST["data_value"]);

			$module_id = ModulesManagerModel::insertModuleFromEditForm(
				$is_frontend,
				(int)$_POST["prototype_id"],
				$_POST["prototype_name"],
				$_POST["caption"],
				$_POST["content_type"],
				$_POST["content"],
				$_POST["position"],
				(int)$_POST["activated"],
				$_POST["data_value"],
				(int)$_POST["show_caption"],
				(int)$_POST["order"],
				$css_js,
				(int)$_POST["for_all"]
			);
			if ($module_id === false) {
				DP_BackendFunctions::redirectWithMessage("/modules/module?prototype_id=" . (int)$_POST["prototype_id"], "error_message", "Ошибка добавления записи в таблицу modules - Модуль не создан");
			}
			$success_message = "Модуль успешно создан";
		} else if ($_POST["module_save_action"] == "edit") {
			$module_id = (int)$_POST["id"];

			if ($_POST["content_type"] != 'php' && $_POST["content_type"] != 'text') {
				return false;
			}

			if (strtolower($_POST["content_type"]) == 'php') {
				$file_extension = explode(".", $_POST["content"]);
				$file_extension = strtolower($file_extension[count($file_extension) - 1]);
				if ($file_extension != 'php') {
					return false;
				}
			}

			if (strtolower($_POST["content_type"]) == 'text') {
				do {
					$_POST["content"] = str_replace('<?', '[CODE]', $_POST["content"]);
				} while (strpos($_POST["content"], '<?') !== false);
				do {
					$_POST["content"] = str_replace('?>', '[/CODE]', $_POST["content"]);
				} while (strpos($_POST["content"], '?>') !== false);
			}

			$_POST["caption"] = htmlentities($_POST["caption"], ENT_QUOTES, "UTF-8", false);
			$_POST["position"] = htmlentities($_POST["position"], ENT_QUOTES, "UTF-8", false);

			$_POST["data_value"] = json_decode($_POST["data_value"], true);
			$_POST["data_value"] = DP_BackendFunctions::tree_htmlentities($_POST["data_value"]);
			$_POST["data_value"] = json_encode($_POST["data_value"]);

			if ($_POST["id"] == 33) {
				$_POST["content"] = '<div style="margin-left:20px; margin-top:10px;"><div id="side_properties_widgets_div" class="side_properties_widgets_div" style="display: none;"></div></div>';
			}
			if ($_POST["id"] == 34) {
				$_POST["content"] = '<div id="side_properties_widgets_div" class="side_properties_widgets_div" style="display:none"></div>';
			}

			if (ModulesManagerModel::updateModuleFromEditForm($module_id, $_POST["caption"], $_POST["content"], $_POST["position"], (int)$_POST["activated"], $_POST["data_value"], (int)$_POST["show_caption"], (int)$_POST["order"], $css_js, (int)$_POST["for_all"]) != true) {
				DP_BackendFunctions::redirectWithMessage("/modules/module?module_id=" . $module_id, "error_message", "Ошибка записи данных в таблицу modules - Модуль не изменен");
			}

			$success_message = "Модуль успешно изменен";
		}

		$no_error_bind_to_content = true;
		$content_array = json_decode($_POST["content_array"], true);
		$content_query = ModulesManagerModel::getContentByFrontend($is_frontend);
		while ($content_record = $content_query->fetch()) {
			$modules_array = json_decode($content_record["modules_array"], true);
			if (array_search($content_record["id"], $content_array) !== false) {
				if (array_search($module_id, $modules_array) === false) {
					array_push($modules_array, (int)$module_id);
					if (ModulesManagerModel::updateContentModulesArray($content_record["id"], $modules_array) != true) {
						$no_error_bind_to_content = false;
					}
				}
			} else {
				if (array_search($module_id, $modules_array) !== false) {
					$modules_array_new = array();
					for ($j = 0; $j < count($modules_array); $j++) {
						if ($modules_array[$j] != $module_id) {
							array_push($modules_array_new, (int)$modules_array[$j]);
						}
					}
					if (ModulesManagerModel::updateContentModulesArray($content_record["id"], $modules_array_new) != true) {
						$no_error_bind_to_content = false;
					}
				}
			}
		}

		$no_error_access_delete_old = true;
		$no_error_access_insert = true;
		if (ModulesManagerModel::deleteModulesAccessByModuleId($module_id) != true) {
			$no_error_access_delete_old = false;
		} else {
			$groups_allowed = json_decode($_POST["groups_allowed"], true);
			for ($i = 0; $i < count($groups_allowed); $i++) {
				if (ModulesManagerModel::insertModuleAccess($module_id, (int)$groups_allowed[$i]) != true) {
					$no_error_access_insert = false;
				}
			}
		}

		$warning_message = self::buildEditWarningsMessage($no_error_bind_to_content, $no_error_access_delete_old, $no_error_access_insert);

		DP_BackendFunctions::redirectWithMessage("/modules/module?module_id=" . $module_id, "success_message", $success_message . ($warning_message !== "" ? ". " . $warning_message : ""));
	}
}
