<?php
/**
 * Вспомогательные функции для безопасной подстановки списков ID в SQL IN (...).
 */

if (!function_exists('marketplace_normalize_int_ids')) {
	/**
	 * Нормализует массив ID категорий/сущностей к списку положительных целых чисел.
	 */
	function marketplace_normalize_int_ids($ids)
	{
		$normalized = array_map('intval', (array)$ids);

		return array_values(array_filter($normalized, function ($id) {
			return $id > 0;
		}));
	}
}

if (!function_exists('marketplace_build_in_clause')) {
	/**
	 * Формирует плейсхолдеры ?,?,? и массив значений для IN (...).
	 * При пустом списке возвращает IN (0) без параметров — защита от синтаксической ошибки.
	 */
	function marketplace_build_in_clause($ids)
	{
		$normalized_ids = marketplace_normalize_int_ids($ids);

		if (empty($normalized_ids)) {
			return array('placeholders' => '0', 'values' => array());
		}

		return array(
			'placeholders' => implode(',', array_fill(0, count($normalized_ids), '?')),
			'values' => $normalized_ids,
		);
	}
}
