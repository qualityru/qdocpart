<?php

$module_id = (int)"<module_id>"; //Получаем ID модуля из ядра

//Получаем специальные настройки модуля меню
$module_query = $db_link->prepare('SELECT * FROM `modules` WHERE `id` = ?;');
$module_query->execute(array($module_id));
$module_record = $module_query->fetch(PDO::FETCH_ASSOC);
$module_data = json_decode($module_record["data"], true); //Свои спецнастройки


/**
 * Переменные модуля
 * 
 * template (text)
 * 
 * show_slider (bool)
 * show_banners (bool)
 * 
 * slider_fullscreen (bool)
 *
 * slider_images (array)
 * banner_images (array)
 * 
 * slider_count_images (int)
 * slider_count_images_swipe (int)
 * slider_speed (int)
 * slider_images_fit (text)
 * banner_images_fit (text)
 * slider_images_autoheight (bool)
 * 
 */

//Для шаблона должна быть создана папка с таким же названием и внутри должен быть index.php файл
$template = (!empty($module_data['template']) && file_exists($_SERVER["DOCUMENT_ROOT"] . "/modules/templates/slider_banner/" .$module_data['template']. "/index.php")) ? $module_data['template'] : 'slider_1_2';

$show_slider = $module_data['show_slider'];
$show_banners = $module_data['show_banners'];

$slider_fullscreen = $module_data['slider_fullscreen'];
$slider_images_autoheight = $module_data['slider_images_autoheight'];

$slider_images = !empty($module_data['slider_images']) ? $module_data['slider_images'] : array('image' => $default_slider_img, 'link' => '');
$banner_images = $module_data['banner_images'];

$slider_count_images = (!empty($module_data['slider_count_images'])) ? (int) $module_data['slider_count_images'] : 1;
$slider_count_images_swipe = (!empty($module_data['slider_count_images_swipe'])) ? (int) $module_data['slider_count_images_swipe'] : 1;
$slider_speed = (!empty($module_data['slider_speed'])) ? (int) $module_data['slider_speed'] : 1000;

$slider_images_fit = !empty($module_data['slider_images_fit']) ? 'img-' . $module_data['slider_images_fit'] : '';
$banner_images_fit = !empty($module_data['banner_images_fit']) ? 'img-' . $module_data['banner_images_fit'] : '';

$default_slider_img = '/content/files/slider/default.jpg';
$default_banner_1 = '/content/files/slider/banner_1_default.jpg';
$default_banner_2 = '/content/files/slider/banner_2_default.jpg';
$default_banner_link = 'javascript:void();';
$default_banner_text = '';

$slider_container_class = "col-lg-8";
$banner_container_class = "col-lg-4";

//Если нет баннеров, то растягиваем слайдер
$is_width_slider_class = ($show_banners == 1) ? '' : 'fullWidth';
$is_autoheight_slider_class = ($slider_images_autoheight == 1) ? '' : 'fixedHeight'; 

if ($show_slider == 0) $banner_container_class = "col-lg-12";
if ($show_banners == 0) $slider_container_class = "col-lg-12";


?>

<link href="/modules/templates/slider_banner/assets/style.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />


<section class="section sectionBanner">

	<?php
		//Блок для тестовых версий (настройки)
		$link_module_slider_banner = "/" . $DP_Config->backend_dir . "/modules/module?module_id=";
		$module_slider_id = '75';
	
		$SQL_slider_module = "SELECT * FROM `modules` WHERE `name` = ?;";
		$query_slider_module = $db_link->prepare($SQL_slider_module);
		$query_slider_module->execute(array('slider_banner'));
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
						<span class="demo-module-setting__text">Настройки слайдера</span>
						<img src="/templates/assets/images/icons/module_settings.png" alt="" />
					</a>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<div class="<?= ($slider_fullscreen) ? 'container-fluid' : 'container'; ?>">
		<?php
			//Подключение встроенного слайдера с редактором из ПУ
			require_once($_SERVER["DOCUMENT_ROOT"] . "/modules/templates/slider_banner/" .$template. "/index.php");
		?>
	</div>
</section>