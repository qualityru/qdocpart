<?php
defined('_ASTEXE_') or die('No access');

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

//Для работы с пользователем
require_once($_SERVER['DOCUMENT_ROOT'] . "/content/users/dp_user.php");
$user_session = DP_User::getUserSession();

//Переменные для подстановки в input модулей поисковых строк
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/docpart/search_strs_for_inputs.php");

$container_type = "width-full";
switch ($DP_Template->data_value->container_type) {
	case "boxed":
		$container_type = "width-boxed";
		break;
	default:
		$container_type = "width-full";
}

// Получаем информацию об офисе
$customer_office_info = array();
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/order_process/get_customer_offices.php");
if ($customer_offices[0] > 0) {
	$customer_office_query = $db_link->prepare('SELECT * FROM `shop_offices` WHERE `id` = ?;');
	$customer_office_query->execute(array($customer_offices[0]));
	$customer_office_info = $customer_office_query->fetch(PDO::FETCH_ASSOC);
}

$ws_uri_parts = explode('?', $_SERVER['REQUEST_URI'], 2);
if (!empty($generator_pages_settings) && !empty($REQUEST_URI)) {
	$ws_uri_parts = explode('?', $REQUEST_URI, 2); //Получаем актуальный адрес из генератора страницы
}

$canonical_url = $DP_Config->domain_path;
if ($ws_uri_parts[0] != '/') {
	$ws_uri_parts = explode('/', $ws_uri_parts[0], 2);
	$canonical_url .= $ws_uri_parts[1];
}

$mainContent_container_class = 'container';
if (isset($DP_Template->data_value->template_mainContent_fluid) && $DP_Template->data_value->template_mainContent_fluid == 1) {
	$mainContent_container_class = 'container-fluid';
}

?>
<!DOCTYPE html>
<html>

<head>
	<base href="/templates/modex/" />

	<meta charset="UTF-8" />

	<?php if (preg_match("/katalog-laximo?/i", $DP_Content->url)) { ?>
		<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php } else { ?>
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no" />
	<?php } ?>

	<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
	<meta http-equiv="Pragma" content="no-cache" />
	<meta http-equiv="Expires" content="0" />

	<link rel="canonical" href="<?php echo $canonical_url; ?>" />

	<link rel="icon" href="/favicon.ico" type="image/x-icon">

	<!-- CSS -->
	<link href="/templates/assets/css/bootstrap-3.3.6.min.css" rel="stylesheet" type="text/css" />
	<link href="/lib/jQuery_ui/jquery-ui.min.css" rel="stylesheet" type="text/css" />
	<link href="/lib/Lightbox/css/lightbox.css" rel="stylesheet" type="text/css" />
	<link href="/templates/assets/css/fontawesome-4.5.0.min.css" rel="stylesheet" type="text/css" />
	<link href="/templates/assets/plugins/slidebars/slidebars.css" rel="stylesheet" type="text/css" />
	<link href="/templates/assets/plugins/fancyapps/fancybox/fancybox.css" rel="stylesheet" type="text/css" />
	<link href="/templates/assets/plugins/listree/listree.min.css" rel="stylesheet" type="text/css" />
	<link href="/templates/assets/plugins/swiper/swiper-8.4.7.bundle.min.css" rel="stylesheet" type="text/css" />

	<link href="/templates/assets/css/common.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />
	<link href="/templates/assets/css/app.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />
	<link href="/templates/assets/css/catalogue.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />

	<link href="/templates/modex/assets/css/modex.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />
	<link href="/templates/modex/assets/css/astself.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />

	<?php
	$tplColorMap = [
		'--template-main-bg'             => 'main_color',
		'--template-main-color'          => 'main_color_text',
		'--template-main-bg-gradient'    => 'main_color_gradient',
		'--template-header-bg'           => 'header_color',
		'--template-header-color'        => 'header_color_text',
		'--template-navbar-bg'           => 'navbar_color',
		'--template-navbar-bg-dark'      => 'navbar_color_dark',
		'--template-navbar-color'        => 'navbar_color_text',
		'--template-navbar-color-hover'  => 'navbar_color_text_hover',
		'--template-link-color'          => 'link_color',
		'--template-link-color-hover'    => 'link_color_hover',
		'--template-logo-bg'             => 'logo_bg',
		'--template-schearch-line-bg'    => 'schearch_line_bg',
		'--template-top-line-bg'         => 'top_menu_color'
	];
	$tplData = isset($DP_Template->data_value) && !empty($DP_Template->data_value) ? $DP_Template->data_value : null;
	$tplOverrides = [];
	if (is_object($tplData)) {
		foreach ($tplColorMap as $cssVar => $phpVar) {
			if (!empty($tplData->$phpVar)) {
				$tplOverrides[$cssVar] = $tplData->$phpVar;
			}
		}
	}
	?>
	<?php if (!empty($tplOverrides)) : ?>
		<style>
			:root {
				<?php foreach ($tplOverrides as $cssVar => $value) : ?><?= $cssVar; ?>: <?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>;
				<?php endforeach; ?>
			}
		</style>
	<?php endif; ?>

	<!-- JS -->
	<script src="/templates/assets/js/jquery-2.1.4.min.js"></script>
	<script src="/templates/assets/js/bootstrap-3.3.6.min.js"></script>
	<script src="/lib/jQuery_ui/jquery-ui.min.js"></script>
	<script src="/lib/Lightbox/js/lightbox.js"></script>

	<script src="/templates/assets/plugins/swiper/swiper-8.4.7.bundle.min.js"></script>
	<script src="/templates/assets/plugins/fancyapps/fancybox/fancybox.umd.js"></script>
	<script src="/templates/assets/plugins/listree/listree.umd.min.js"></script>
	<script src="/templates/assets/js/slidebars-0.10.3.min.js"></script>

	<docpart type="head" name="head" />

	<?php if (!preg_match("/katalog-laximo?/i", $DP_Content->url)) { ?>
		<script src="/content/laximo/com_guayaquil/assets/colorbox/jquery.colorbox.js?v=<?= $DP_Config->cache_version; ?>" type="text/javascript"></script>
	<?php } ?>

	<?php require_once($_SERVER["DOCUMENT_ROOT"] . "/templates/modex/schema.php"); ?>
</head>

<body class="container-<?php echo $container_type; ?>">

	<?php if (!preg_match("/katalog-laximo?/i", $DP_Content->url)) { ?>
		<?php
		if (isset($_COOKIE["session"])) {
		?>
			<!-- Preloader -->
			<div id="preloader" class="">
				<div id="status">&nbsp;</div>
			</div>
		<?php
		}
		?>
	<?php } ?>

	<div class="container">
		<?php
		require_once($_SERVER["DOCUMENT_ROOT"] . "/content/general/actions_alert.php"); //Вывод сообщений о результатах выполнения действий
		?>
	</div>

	<?php
	if (!empty($DP_Template->data_value->message_header)) {
	?>
		<div class="alert alert-info" style="background-color: #f5f5f5; border: solid 1px #ddd; margin: 0; border-left: 0; border-right: 0; border-top: 0;">
			<div class="container">
				<h4><strong><i class="fa fa-bullhorn"></i> Объявление</strong></h4>
				<div><?= $DP_Template->data_value->message_header; ?></div>
			</div>
		</div>
	<?php
	}
	?>

	<docpart type="module" name="header" />

	<?php if (!empty($DP_Content->service_data['article']) || !empty($DP_Content->service_data['manufacturer'])) : ?>
		<div id="ApiStoragesLogsContainer" class="apiStorages__logs">
			<div class="apiStorages__mainContent">
				<div class="apiStorages__title">
					<span>Статистика опроса</span>
				</div>

				<div class="apiStorages__listContainer">
					<ul id="apiStorages__list" class="listree apiStorages__list"></ul>
				</div>
			</div>

			<div class="apiStorages__buttonContainer" onclick="showApiStoragesLogs()">
				<span class="apiStorages__buttonContent">Опрос складов</span>
			</div>
		</div>
	<?php endif; ?>

	<div id="sb-site">
		<div class="boxed">

			<?php
			if (! $DP_Content->main_flag) {
			?>
				<div class="main-header">
					<div class="<?= $mainContent_container_class; ?>">
						<div class="row">
							<div class="col-sm-6">
								<h1 class="page-title"><?php echo $DP_Content->value; ?></h1>
							</div>
							<div class="col-sm-6">
								<docpart type="module" name="bread_crumbs" />
							</div>
						</div>
					</div>
				</div>
			<?php
			} else {
			?>
				<div class="<?= $mainContent_container_class; ?>">
					<docpart type="module" name="slider_banner" />
				</div>
			<?php
			}
			?>

			<?php
			if ($DP_Content->main_flag) {
				// Б.У. каталог от Euroauto
				require($_SERVER["DOCUMENT_ROOT"] . "/api/EAcatalog/EAcatalog_index.php");
			}
			?>

			<?php
			if ($DP_Content->main_flag) {
				//API UCatalog
			?>

				<div class="<?= $mainContent_container_class; ?>">
					<?php require_once($_SERVER["DOCUMENT_ROOT"] . "/api/UCatalog/ucatalog_index.php"); ?>
				</div>

			<?php
				//Секция "Отправить запрос продавцу"
				if (isset($DP_Config->section_send_request) && $DP_Config->section_send_request) {
					echo '<br/>';
					require_once($_SERVER["DOCUMENT_ROOT"] . "/content/general_pages/vin_zapros/section_vin_request.php");
				}
			}
			?>

			<?php
			if (! isset($product_id)) {
				$product_id = null;
			}
			if ($DP_Content->content_type == "category" || $DP_Content->url == "shop/search" || $DP_Content->id == 324 || $DP_Content->id == 326 || $DP_Content->id == 328 || $DP_Content->id == 330 || $DP_Content->id == 332 || $DP_Content->id == 334 || isset($DP_Content->service_data["sp"])) {
				$left_col_class = " class=\"hidden-xs hidden-sm col-md-3\"";
				$right_col_class = " class=\"col-md-9\"";
				$btn_show_hide_left_coll = " class=\"hidden-md hidden-lg\"";
			} else {
				$left_col_class = " class=\"hidden-xs hidden-sm hidden-md hidden-lg\"";
				$right_col_class = " class=\"col-md-12\"";
				$btn_show_hide_left_coll = " class=\"hidden-xs hidden-sm hidden-md hidden-lg\"";
			}

			// Для некоторых страниц нужно дополнительно добавить обертку
			$add_row_div = 'style="margin:0;"';
			if ($product_id > 0 || $DP_Content->content_type == "category" || $DP_Content->id == 298 || $DP_Content->id == 302 || $DP_Content->id == 376 || $DP_Content->id == 385 || $DP_Content->id == 385 || isset($DP_Content->service_data["article_search_chpu"])) {
				$add_row_div = '';
			}
			?>

			<div class="<?= $mainContent_container_class; ?>">
				<div class="row">

					<div <?= $btn_show_hide_left_coll; ?>>
						<div class="row" style="margin: 0px 0px 15px 0px;">
							<div class="col-xs-12">
								<a onClick="show_hide_left_coll();" style="text-decoration: none; background-color: #f9f9f9; border: 1px solid #ddd; color: #222; position: relative; padding: 5px 10px;"><i class="fa fa-filter" aria-hidden="true"></i> <span>Отобразить фильтры</span></a>
							</div>
						</div>
						<script>
							function show_hide_left_coll() {
								if ($('#left_col').hasClass('hidden-xs')) {
									$('#left_col').removeClass('hidden-xs');
									$('#left_col').removeClass('hidden-sm');
								} else {
									$('#left_col').addClass('hidden-sm');
									$('#left_col').addClass('hidden-xs');
								}
							}
						</script>
					</div>

					<div <?php echo $left_col_class; ?> id="left_col">
						<docpart type="module" name="left_menu" />
					</div>

					<div <?php echo $right_col_class; ?> id="right_col">
						<div class="row" id="Container">
							<?php
							//Получаем дополнительный текст для URL
							$text_before_main = ""; //Если текст нужен до основного содержимого
							$text_after_main = ""; //Если текст нужен после основного содержимого
							$url = getPageUrl();

							$stmt = $db_link->prepare('SELECT * FROM `text_for_url` WHERE `url` = :url;');
							$stmt->bindValue(':url', $url);
							$stmt->execute();
							$url_text_record = $stmt->fetch(PDO::FETCH_ASSOC);

							if ($url_text_record != false) {
								if ($url_text_record["before_main"] == 1) {
									$text_before_main = $url_text_record["content"];
								} else {
									$text_after_main = $url_text_record["content"];
								}
							}
							// Дополнительный текст страницы
							if ($text_before_main != '') {
								echo "<div class=\"col-lg-12\"><br/>" . $text_before_main . "</div>";
							}
							?>
							<div class="row" <?= $add_row_div; ?>>
								<div class="col-lg-12">
									<docpart type="main" name="main" />
								</div>
							</div>
							<?php
							//Отображаем блок новостей на главной
							if ($DP_Content->main_flag) {
								$news_access = 1;
								$root_content = 311; // id корневого материала раздела Новости
								$news_count = 4; // Количество новостей для отображения

								$news_arr = array();

								//Получаем новости из БД
								$stmt = $db_link->prepare('SELECT `id`, `value`, `time_created`, `description_tag`, `url` FROM `content` WHERE `parent` = :parent ORDER BY `id` DESC LIMIT :limit;');
								$stmt->bindValue(':parent', (int)$root_content);
								$stmt->bindValue(':limit', (int)$news_count, PDO::PARAM_INT);
								$stmt->execute();
								while ($news = $stmt->fetch(PDO::FETCH_ASSOC)) {
									$news_arr[] = $news;
								}

								if (!empty($news_arr)) {
							?>
									<div class="news_box col-lg-12">
										<h2 class="section-title" onClick="location='/novosti';">Новости</h2>
										<div class="row">
											<?php
											foreach ($news_arr as $news) {
											?>
												<div class="col-sm-6 col-md-3">
													<div class="news_item_box">
														<a href="<?php echo "/" . $news["url"]; ?>">
															<div>
																<i class="fa fa-link" aria-hidden="true"></i>
																<div class="news_item_name"><?php echo $news["value"]; ?></div>
																<div class="news_item_text"><?php echo $news["description_tag"]; ?></div>
																<small class="news_item_clock"><i class="fa fa-clock-o" aria-hidden="true"></i> <?php echo date("d.m.Y", $news["time_created"]); ?></small>
															</div>
														</a>
													</div>
												</div>
											<?php
											}
											?>
										</div>
									</div>
							<?php
								}
							}
							?>
							<?php
							// Дополнительный текст страницы
							if ($text_after_main != '') {
								echo "<div class=\"col-lg-12\"><br/>" . $text_after_main . "</div>";
							}
							?>
						</div>
					</div>
				</div>
			</div>

			<aside id="footer-widgets">
				<div class="container">
					<div class="row">
						<div class="col-md-7">

							<div class="row">
								<div class="col-sm-4">
									<docpart type="module" name="footer-menu-1" />
								</div>
								<div class="col-sm-4">
									<docpart type="module" name="footer-menu-2" />
								</div>
								<div class="col-sm-4">
									<docpart type="module" name="footer-menu-3" />
								</div>
							</div>

							<h3 class="footer-widget-title">Отправить запрос</h3>
							<p>Если Вы не нашли нужные запчасти, или Вам требуется помощь в подборе,<br />отправьте нам запрос - мы Вам поможем</p>
							<div class="input-group">
								<a class="btn btn-block btn-ar btn-primary" href="/zapros-prodavczu">Отправить запрос продавцу</a>
							</div>

						</div>

						<div class="col-md-1"></div>

						<div class="col-md-4">
							<div class="row">

								<div class="col-sm-6 col-md-12">
									<h3 class="footer-widget-title">Контакты</h3>
									<div><?= 'г. ' . trim($customer_office_info['city']) . ' ул. ' . trim($customer_office_info['address']); ?></div>
									<div><?= trim($customer_office_info['phone']); ?></div>
									<div><?= trim($customer_office_info['email']); ?></div>
								</div>
								<div class="col-sm-6 col-md-12">
									<h3 class="footer-widget-title">Режим работы</h3>
									<div><?= trim(html_entity_decode($customer_office_info['timetable'])); ?></div>
								</div>

								<?php
								$data_value = (array) $DP_Template->data_value;
								if (!empty($data_value)) {
									$pay_arr = array();
									foreach ($data_value as $item_data_value_key => $item_data_value) {
										if (strpos($item_data_value_key, 'pay_') === 0) {
											if ($item_data_value === 1) {
												$pay_arr[] = str_replace('pay_', '', $item_data_value_key);
											}
										}
									}
									if (!empty($pay_arr)) {
								?>
										<div class="col-xs-12">
											<h3 class="footer-widget-title">Принимаем к оплате</h3>
											<div style="line-height:1em;">
												<?php
												foreach ($pay_arr as $item_pay_name) {
												?>
													<div class="footer_pay_box">
														<div class="footer_pay_logo" style="background:url('/content/files/images/icons/pay/<?= $item_pay_name; ?>.jpg') no-repeat; background-size:contain; background-position:center;"></div>
													</div>
												<?php
												}
												?>
											</div>
										</div>
								<?php
									}
								}
								?>

							</div>
						</div>

					</div> <!-- row -->
				</div> <!-- container -->
			</aside> <!-- footer-widgets -->

			<footer id="footer" style="position: relative;">

				<p>&copy; <?php echo date("Y", time()); ?> <?php echo $DP_Config->site_name; ?></p>

				<div style="text-align: left; position: absolute; left: 6px; top: 2px;">
					<script src="https://yastatic.net/es5-shims/0.0.2/es5-shims.min.js"></script>
					<script src="https://yastatic.net/share2/share.js"></script>
					<div class="ya-share2" data-services="vkontakte,odnoklassniki" data-limit="0"></div>
					<?php
					//Получаем ссылку на сайт разработчика (если хотите убрать ссылку, то, уберите тег A ниже)
					require_once($_SERVER['DOCUMENT_ROOT'] . '/content/general/docpart_href.php');
					?>
					<a class="hidden-xs" title="<?php echo $docpart_title; ?>" target="_blank" href="<?php echo $docpart_href; ?>">
						<img style="background-color: #fff; border-radius: 2px; padding: 0px; position: absolute; top: 5px; left: 40px; height: 35px; border: 1px solid #ccc;" src="<?php echo $docpart_href; ?>content/files/images/Logo_footer_transparent.png" border="0" />
					</a>
				</div>
			</footer>

		</div> <!-- boxed -->
	</div> <!-- sb-site -->


	<?php if ($DP_Config->show_cookie) : ?>
		<div id="cookie-message">
			<div class="cookie-inner">
				<p>Мы используем cookie. Это позволяет нам анализировать взаимодействие посетителей с сайтом и делать его лучше. Продолжая пользоваться сайтом, вы соглашаетесь с использованием файлов cookie.</p>
				<button class="btn btn-sm cookie-btn">Принять</button>
			</div>
		</div>
	<?php endif; ?>


	<?php
	if ($DP_Content->id == 349) {
	?>
		<!-- Модальное Окно для страницы vin-запроса -->
		<link href="/content/general_pages/vin_zapros/hystmodal.min.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />
		<script src="/content/general_pages/vin_zapros/hystmodal.min.js?v=<?= $DP_Config->cache_version; ?>"></script>
		<div class="hystmodal" id="vinModal" aria-hidden="true">
			<div class="hystmodal__wrap">
				<div class="hystmodal__window" role="dialog" aria-modal="true">
					<button data-hystclose class="hystmodal__close">Закрыть</button>
					<!-- Ваш HTML код модального окна -->
					<div class="body_modal">
						<div class="text">
							<h4>Где найти?</h4>
							<p>Госномер вы найдёте в Свидетельстве о регистрации (СТС) в строке «Регистрационный знак», а VIN в строке «Идентификационный номер».</p>
							<p>Также эти данные можно найти в Паспорте транспортного средства (ПТС) и полисе ОСАГО.</p>
						</div>
						<div class="img"><img src="/content/general_pages/vin_zapros/vin.png" alt=""></div>
					</div>
				</div>
			</div>
		</div>
	<?php
	}
	?>

	<docpart type="module" name="bottom_panel" />

	<?php require_once($_SERVER["DOCUMENT_ROOT"] . "/modules/shop/multibutton/multi_button.php"); ?>

	<div id="back-top">
		<a href="#header"><i class="fa fa-chevron-up"></i></a>
	</div>

	<script src="/templates/assets/js/app.js?v=<?= $DP_Config->cache_version; ?>"></script>

</body>

</html>