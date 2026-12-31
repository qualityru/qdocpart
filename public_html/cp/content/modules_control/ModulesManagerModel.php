<?php
defined('_ASTEXE_') or die('No access');

class ModulesManagerModel
{
	private static function buildWhereByIds($ids, &$binding_values)
	{
		$binding_values = array();
		$parts = array();

		foreach ($ids as $id) {
			$parts[] = " `id` = ?";
			$binding_values[] = (int)$id;
		}

		if (count($parts) === 0) {
			return " 1=0 ";
		}

		return implode(" OR ", $parts);
	}

	public static function deleteModulesByIds($ids)
	{
		global $db_link;

		$where = self::buildWhereByIds($ids, $binding_values);
		return $db_link->prepare("DELETE FROM `modules` WHERE " . $where)->execute($binding_values);
	}

	public static function updateModulesActivatedByIds($ids, $flag_value)
	{
		global $db_link;

		$where = self::buildWhereByIds($ids, $binding_values);
		return $db_link->prepare("UPDATE `modules` SET `activated` = " . (int)$flag_value . " WHERE " . $where)->execute($binding_values);
	}

	public static function getContentByFrontend($is_frontend)
	{
		global $db_link;

		$content_query = $db_link->prepare("SELECT * FROM `content` WHERE `is_frontend` = ?;");
		$content_query->execute(array((int)$is_frontend));
		return $content_query;
	}

	public static function updateContentModulesArray($content_id, $modules_array)
	{
		global $db_link;

		return $db_link->prepare("UPDATE `content` SET `modules_array` = ? WHERE `id` = ?;")->execute(array(json_encode($modules_array), $content_id));
	}

	public static function getModulesForManagerWithFoundRows($is_frontend)
	{
		global $db_link;

		$elements_query = $db_link->prepare("SELECT SQL_CALC_FOUND_ROWS * FROM `modules` WHERE `is_frontend` = ? AND `is_prototype` = 0;");
		$elements_query->execute(array((int)$is_frontend));

		$elements_count_rows_query = $db_link->prepare('SELECT FOUND_ROWS();');
		$elements_count_rows_query->execute();
		$elements_count_rows = $elements_count_rows_query->fetchColumn();

		return array(
			"query" => $elements_query,
			"count" => $elements_count_rows
		);
	}

	public static function getModulesCountForManager($is_frontend)
	{
		global $db_link;

		$count_query = $db_link->prepare("SELECT COUNT(*) FROM `modules` WHERE `is_frontend` = ? AND `is_prototype` = 0;");
		$count_query->execute(array((int)$is_frontend));
		return (int)$count_query->fetchColumn();
	}

	public static function getModulesForManagerPage($is_frontend, $offset, $limit)
	{
		global $db_link;

		$offset = max(0, (int)$offset);
		$limit = max(1, (int)$limit);

		$elements_query = $db_link->prepare("SELECT * FROM `modules` WHERE `is_frontend` = ? AND `is_prototype` = 0 ORDER BY `id` ASC LIMIT " . $limit . " OFFSET " . $offset . ";");
		$elements_query->execute(array((int)$is_frontend));
		return $elements_query->fetchAll();
	}

	public static function getPrototypesByFrontend($is_frontend)
	{
		global $db_link;

		$prototypes_query = $db_link->prepare("SELECT * FROM `modules` WHERE `is_prototype` = 1 AND `is_frontend` = ?;");
		$prototypes_query->execute(array((int)$is_frontend));
		return $prototypes_query;
	}

	public static function getModuleById($module_id)
	{
		global $db_link;

		$stmt = $db_link->prepare("SELECT * FROM `modules` WHERE `id` = ?;");
		$stmt->execute(array((int)$module_id));
		return $stmt->fetch();
	}

	public static function getCssJsByModuleId($module_id)
	{
		global $db_link;

		$stmt = $db_link->prepare("SELECT `css_js` FROM `modules` WHERE `id` = ?;");
		$stmt->execute(array((int)$module_id));
		$row = $stmt->fetch();
		$res = $row ? $row["css_js"] : "";
		return $res;
	}

	public static function insertModuleFromEditForm($is_frontend, $prototype_id, $prototype_name, $caption, $content_type, $content, $position, $activated, $data_value, $show_caption, $order, $css_js, $for_all)
	{
		global $db_link;

		$sql = "INSERT INTO `modules` (`is_frontend`, `is_prototype`, `prototype_id`, `prototype_name`, `caption`, `content_type`, `content`, `position`, `activated`, `data`, `show_caption`, `order`, `css_js`, `for_all`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?);";
		$ok = $db_link->prepare($sql)->execute(array(
			(int)$is_frontend,
			0,
			(int)$prototype_id,
			$prototype_name,
			$caption,
			$content_type,
			$content,
			$position,
			(int)$activated,
			$data_value,
			(int)$show_caption,
			(int)$order,
			$css_js,
			(int)$for_all
		));
		if (!$ok) {
			return false;
		}
		return (int)$db_link->lastInsertId();
	}

	public static function updateModuleFromEditForm($module_id, $caption, $content, $position, $activated, $data_value, $show_caption, $order, $css_js, $for_all)
	{
		global $db_link;

		$sql = "UPDATE `modules` SET `caption` = ?, `content` = ?, `position` = ?, `activated` = ?, `data` = ?, `show_caption` = ?, `order` = ?, `css_js` = ?, `for_all` = ? WHERE `id` = ?;";
		return $db_link->prepare($sql)->execute(array(
			$caption,
			$content,
			$position,
			(int)$activated,
			$data_value,
			(int)$show_caption,
			(int)$order,
			$css_js,
			(int)$for_all,
			(int)$module_id
		));
	}

	public static function deleteModulesAccessByModuleId($module_id)
	{
		global $db_link;

		return $db_link->prepare("DELETE FROM `modules_access` WHERE `module_id` = ?;")->execute(array((int)$module_id));
	}

	public static function getModuleAccessGroupIdsByModuleId($module_id)
	{
		global $db_link;

		$stmt = $db_link->prepare("SELECT `group_id` FROM `modules_access` WHERE `module_id` = ?;");
		$stmt->execute(array((int)$module_id));

		$result = array();
		while ($row = $stmt->fetch()) {
			$result[] = (int)$row["group_id"];
		}
		return $result;
	}

	public static function insertModuleAccess($module_id, $group_id)
	{
		global $db_link;

		return $db_link->prepare("INSERT INTO `modules_access` (`module_id`, `group_id`) VALUES (?, ?);")->execute(array((int)$module_id, (int)$group_id));
	}

	public static function getTemplatesByFrontend($is_frontend)
	{
		global $db_link;

		$stmt = $db_link->prepare("SELECT * FROM `templates` WHERE `is_frontend` = ?;");
		$stmt->execute(array((int)$is_frontend));
		return $stmt->fetchAll();
	}
}
