<?php
defined('_ASTEXE_') or die('No access');

class DP_BackendFunctions
{

	/**
	 * Возвращает режим редактирования:
	 * 1 - frontend, 0 - backend.
	 */
	public static function getEditModeFlag()
	{
		$edit_mode = self::getEditMode();
		switch ($edit_mode) {
			case "backend":
				return 0;
			case "frontend":
			default:
				return 1;
		}
	}

	public static function getEditMode()
	{
		$edit_mode = null;
		if (isset($_COOKIE["edit_mode"])) {
			$edit_mode = $_COOKIE["edit_mode"];
		}
		return $edit_mode;
	}

	/**
	 * Проверяет, что режим не изменился в другой вкладке.
	 */
	public static function isEditModeSynced($current_mode, $posted_mode)
	{
		return (int)$current_mode === (int)$posted_mode;
	}

	/**
	 * Редирект в панель с сообщением.
	 */
	public static function redirectWithMessage($path, $message_type, $message)
	{
		global $DP_Config;

		$location = $DP_Config->domain_path . $DP_Config->backend_dir . $path;
		if ($message !== "") {
			$location .= (strpos($location, "?") === false ? "?" : "&") . $message_type . "=" . urlencode($message);
		}

		echo '<script>location = "' . $location . '";</script>';
		exit;
	}

	/**
	 * Рекурсивно экранирует ключи/значения в древовидном массиве.
	 */
	public static function tree_htmlentities($data)
	{
		if (!is_array($data)) {
			return array();
		}

		foreach ($data as $key => $item) {
			//Проверяем ключ
			if (htmlentities($key, ENT_QUOTES, "UTF-8", false) != $key) {
				unset($data[$key]);
				continue;
			}

			if (is_array($item)) {
				$item = self::tree_htmlentities($item);
			} else {
				$item = htmlentities($item, ENT_QUOTES, "UTF-8", false);
			}

			$data[$key] = $item;
		}

		return $data;
	}
}
