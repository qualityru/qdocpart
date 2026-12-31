<?php
/*
	Библиотека функций для формирования производных CSS-переменных шаблона.
	Вызывается из template_edit.php при сохранении шаблона.
*/
defined('_ASTEXE_') or die('No access');


/**
 * Дополняет $data_value производными значениями
 * Логика пока остается стандартной, но выполняется теперь здесь, а не в desktop.php шаблона
 *
 * main_color_text          — цвет текста на основном фоне
 * main_color_gradient      — затемнённый main_color (для градиентов)
 * header_color_text        — цвет текста в шапке
 * navbar_color_dark        — цвет «тёмной» зоны меню
 * navbar_color_text        — цвет текста меню
 * navbar_color_text_hover  — цвет текста меню при наведении
 * link_color_hover         — цвет ссылки при наведении
 * logo_bg                  — фон логотипа ('transparent' или hex без '#')
 * schearch_line_bg         — фон строки поиска для nero
 *
 */

function generateTemplateVars($data_value)
{
	// Нормализация: у всех hex-значений срезаем '#', если он пришёл из формы.
	// foreach ($data_value as &$value) {
	// 	if (is_string($value) && strlen($value) > 0 && $value[0] === '#') {
	// 		$value = substr($value, 1);
	// 	}
	// }
	// unset($value);

	$dark  = '#222';
	$light = '#fff';

	$main_bg = isset($data_value['main_color']) && !empty($data_value['main_color']) ? $data_value['main_color'] : '';
	$main_style = isset($data_value['main_style']) && !empty($data_value['main_style']) ? $data_value['main_style'] : 'dark';
	$navbar_style = isset($data_value['navbar_style']) && !empty($data_value['navbar_style']) ? $data_value['navbar_style'] : 'light';

	if (!empty($main_bg)) {
		$data_value['main_color_text'] = ($main_style === 'light') ? $dark : $light;
	}

	if (!empty($main_bg)) {
		$rgb = hexToRgb($main_bg);
		if ($rgb !== false) {
			$data_value['main_color_gradient'] = '#' . rgbToHex(array(
				max(0, $rgb['red']   - 10),
				max(0, $rgb['green'] - 10),
				max(0, $rgb['blue']  - 10),
			));
		}
	}

	if (!empty($data_value['header_color'])) {
		$header_style = isset($data_value['header_style']) && !empty($data_value['header_style']) ? $data_value['header_style'] : 'light';
		$data_value['header_color_text'] = ($header_style === 'light') ? $dark : $light;
	}

	if (!empty($data_value['navbar_color'])) {
		$data_value['navbar_color_dark'] = $data_value['navbar_color'];

		if ($navbar_style === 'light') {
			$data_value['navbar_color_text']       = $dark;
			$data_value['navbar_color_text_hover'] = $main_bg;
			$data_value['navbar_color_dark']       = '#444';
		} elseif ($navbar_style === 'dark') {
			$data_value['navbar_color_text']       = $light;
			$data_value['navbar_color_text_hover'] = $main_bg;
		} elseif ($navbar_style === 'inverse') {
			if ($main_style === 'light') {
				$data_value['navbar_color_text']       = $dark;
				$data_value['navbar_color_text_hover'] = $light;
			} else {
				$data_value['navbar_color_text']       = $light;
				$data_value['navbar_color_text_hover'] = $dark;
			}
		}
	}

	if (!empty($data_value['link_color'])) {
		$data_value['link_color_hover'] = ($main_style === 'light') ? $dark : $main_bg;
	}

	$data_value['logo_bg'] = (isset($data_value['bg_transparent_logo']) && !empty($data_value['bg_transparent_logo']) && (int)$data_value['bg_transparent_logo'] === 1 && !empty($main_bg)) ? $main_bg : 'transparent';

	$data_value['schearch_line_bg'] = isset($data_value['schearch_line_bg']) && !empty($data_value['schearch_line_bg']) ? $data_value['schearch_line_bg'] : '#f2f2f2';

	$data_value['container_type'] = isset($data_value['container_type']) && !empty($data_value['container_type']) ? $data_value['container_type'] : '';

	return $data_value;
}

function hexToRgb($color)
{
	if (strlen($color) > 0 && $color[0] === '#') {
		$color = substr($color, 1);
	}

	if (strlen($color) === 6) {
		list($red, $green, $blue) = array(
			$color[0] . $color[1],
			$color[2] . $color[3],
			$color[4] . $color[5],
		);
	} elseif (strlen($color) === 3) {
		list($red, $green, $blue) = array(
			$color[0] . $color[0],
			$color[1] . $color[1],
			$color[2] . $color[2],
		);
	} else {
		return false;
	}

	return array(
		'red'   => hexdec($red),
		'green' => hexdec($green),
		'blue'  => hexdec($blue),
	);
}

function rgbToHex($color)
{
	return str_pad(dechex((int)$color[0]), 2, '0', STR_PAD_LEFT)
		. str_pad(dechex((int)$color[1]), 2, '0', STR_PAD_LEFT)
		. str_pad(dechex((int)$color[2]), 2, '0', STR_PAD_LEFT);
}
