<?php
defined('_ASTEXE_') or die('No access');


//Получить список магазинов покупателя
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/order_process/get_customer_offices.php");


//Указатель валюты
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/general/get_currency_indicator.php");


//ДЛЯ РАБОТЫ С ПОЛЬЗОВАТЕЛЕМ
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/users/dp_user.php");
$userProfile = DP_User::getUserProfile();
$group_id = $userProfile["groups"][0]; //Берем первую группу пользователя


//Подключаем скрипт с общей функцией вывода блока товара ( printProductBlock(product) )
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/catalogue/helper.php");


//СТИЛЬ БЛОКА ДЛЯ ТОВАРА
$main_class_of_block = "product_div_tile col-xs-12 col-sm-4 col-md-3 col-lg-1-5";


//ТИП БЛОКА (1,2,3,4,5)
$product_block_type = 5; //ТИП ДЛЯ БЛОКОВ ТОВАРОВ НА ГЛАВНОЙ


//Исходные данные:
$groups_query = $db_link->prepare('SELECT * FROM `shop_main_page_groups` WHERE `active` = 1 ORDER BY `order`;');
$groups_query->execute();


//col-xs-12 col-sm-12 col-md-12 col-lg-12
?>

<div style="margin-bottom: 40px;">

	<?php

	while ($group_record = $groups_query->fetch()) //Цикл по группам товаров
	{
		// Настройки слайдера по умолчанию для текущей группы
		$slider_enabled = false;
		$slider_delay = 2000;
		$slider_speed = 2000;
		$slider_per_view = 1;

		if (!empty($group_record['slider']) && (int)$group_record['slider'] === 1) {
			$slider_enabled = true;

			if (!empty($group_record['slider_delay'])) {
				$slider_delay = (int)$group_record['slider_delay'];
			}

			if (!empty($group_record['slider_speed'])) {
				$slider_speed = (int)$group_record['slider_speed'];
			}

			if (!empty($group_record['slider_per_view'])) {
				$slider_per_view = (int)$group_record['slider_per_view'];
			}
		}
		?>
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

			<?php
			if ($group_record["show_caption"] == true) //Если нужно показать название блока
			{
			?>
				<h2 class="section-title"><?php echo $group_record["caption"]; ?></h2>
			<?php
			}
			?>

			<?php if ($slider_enabled): ?>
			<div class="swiper mainGroup-Swiper img-contain" id="mainGroup-Swiper-<?= $group_record["id"]; ?>">
					<div class="swiper-wrapper">
			<?php endif; ?>

					<?php

					//Получаем товары группы
					$products_list = array();
					$products_list_comma = "";

					$products_query = $db_link->prepare('SELECT `product_id` FROM `shop_main_page_products` WHERE `group_id` = :group_id ORDER BY `order`;');
					$products_query->bindValue(':group_id', $group_record["id"]);
					$products_query->execute();
					while ($product_record = $products_query->fetch()) {
						$product_record["product_id"] = (int)$product_record["product_id"];

						array_push($products_list, $product_record["product_id"]);


						if ($products_list_comma != "") {
							$products_list_comma = $products_list_comma . ",";
						}
						$products_list_comma = $products_list_comma . $product_record["product_id"];
					}

					// Подстрока для запроса товаров
					$products_ids_str = $products_list_comma;

					//Подключение построение запроса
					require($_SERVER["DOCUMENT_ROOT"] . "/content/shop/catalogue/query_builder/query_products_all.php");
					require($_SERVER["DOCUMENT_ROOT"] . "/content/shop/catalogue/query_builder/query_products_show.php");

					//Подключаем скрипт генерации объектов товаров единого формата ( $products_objects )
					require($_SERVER["DOCUMENT_ROOT"] . "/content/shop/catalogue/generate_products_objects_by_sql.php");

					if (count($products_objects) != 0) //Если объекты товаров
					{
						foreach ($products_objects as $product_id => $product) {
						?>
						<?php if ($slider_enabled): ?>
							<div class="swiper-slide">
								<?php
								printProductBlock($product, true);
								?>
							</div>
						<?php else:
							printProductBlock($product, false);
						endif;
						?>
						<?php
						}
						?>

						<?php if ($slider_enabled): ?>
							<script>
								jQuery(document).ready(function() {
									const mainSliderSwiper_<?= $group_record["id"]; ?> = new Swiper("#mainGroup-Swiper-<?= $group_record["id"]; ?>", {
										spaceBetween: 30,
										slidesPerView: 1,
										slidesPerGroup: 1,
										speed: <?= (int)$slider_speed; ?>,
										loop: true,
										navigation: {
											nextEl: ".mainGroup-button-next",
											prevEl: ".mainGroup-button-prev",
										},
										pagination: {
											el: ".mainGroup-pagination",
											clickable: true
										},
										autoplay: {
											delay: <?= (int)$slider_delay; ?>,
										},
										mousewheel: true,
										keyboard: true,
										autoHeight: true,
										breakpoints: {
											560: {
												slidesPerView: 2,
												slidesPerGroup: 2,
												autoHeight: true
											},
											767: {
												slidesPerView: 3,
												slidesPerGroup: 3,
												autoHeight: true
											},
											991: {
												slidesPerView: 4,
												slidesPerGroup: 4,
												autoHeight: true
											},
											1200: {
												slidesPerView: 5,
												slidesPerGroup: <?= (int)$slider_per_view; ?>,
												autoHeight: true
											}
										}
									});
								});
							</script>
						<?php endif; ?>
					<?php
					}
					$iterator_slider++;
					?>

			<?php if ($slider_enabled): ?>
				</div>
			</div>
			<?php endif; ?>
		</div>
	<?php
	}
	?>
</div>

<?php
//Функция добавления в корзину
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/shop/order_process/common_add_to_basket.php");
?>


<style>
	@media screen and (max-width: 768px) {
		.swiper .product_div_tile {
			width: 100%;
		}
	}
</style>