<link href="/modules/templates/bottom_panel/panel_new_25/style.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />

<div class="dp-bottom-panel <?= $is_show_on_mobile_class ;?>">

	<?php if(isset($is_service_mode) && $is_service_mode ==  true) : ?>
		<div class="demo-module-settings" title="Только для администраторов">
			<div class="demo-module-settings__inner">
				<a class="demo-module-setting__handle" target="_blank" href="<?= $link_module_bottom_panel ;?>">
					<img src="/templates/assets/images/icons/module_settings.png" alt="" />
					<span class="demo-module-setting__text">Настройки нижней панели</span>
					<span class="demo-module-setting__notify">(демо режим)</span>
				</a>
			</div>
		</div>
	<?php endif; ?>

	<div class="dp-bottom-panel__inner">
		<div class="container">
			<nav class="dp-bottom-panel__menu">

				<?php if ($panel_icons) : ?>
					<?php foreach ($panel_icons as $panel_icon) : ?>

						<div class="dp-bottom-panel__button">

							<?php if($panel_icon['icon_key'] == "cart") : ?>

								<span id="mark_popup_added" class="badge-primary badge-round hidden ">
									Добавлено
								</span>

							<?php endif; ?>

							<a href="<?= $panel_icon['link']; ?>" class="dp-bottom-panel__link">
								<div class="dp-bottom-panel__iconText">
									<div class="dp-bottom-panel__icon">
										<img src="<?= $panel_icon['image']; ?>" alt="">
									</div>
									<div class="dp-bottom-panel__text"><?= $panel_icon['text']; ?></div>
								</div>

								<?php if($panel_icon['icon_key'] == "cart") : ?>

									<div class="dp-bottom-panel__badge">
										<span class="badge badge-primary badge-round" id="cart_items_count"></span>
										<span id="cart_items_sum" class="dp-bottom-panel__cartSum"></span>
									</div>

								<?php endif; ?>
							</a>
						</div>

					<?php endforeach; ?>
				<?php endif; ?>
			</nav>
		</div>
	</div>
</div>
<script>
	jQuery(document).ready(function() {
		if (jQuery('.dp-bottom-panel__link').length > 0) {
			jQuery('.dp-bottom-panel__link').each(function() {
				jQuery(this).on('click', function() {
					jQuery(this).addClass('nwy--click');
					jQuery(this).one('webkitAnimationEnd oanimationend msAnimationEnd animationend',
						function(e) {
							jQuery(this).removeClass('nwy--click');
						});
				})
			});

			if (true) {
				let location = window.location.pathname;
				jQuery('.dp-bottom-panel .dp-bottom-panel__button').each(function() {
					let link = jQuery(this).find('a').attr('href');
					if (link == location) {
						jQuery(this).addClass('active');
					}
				});
			}
		}

		<?php
			if (isset($_COOKIE["session"])) {
				?>
					updateCartInfo(); //После загрузки страницы обновляем модуль корзины
				<?php
			}
		?>
	});

	//Функция обновления информации по корзине
	function updateCartInfo() {
		//updateCartInfoHeader();
		jQuery.ajax({
			type: "POST",
			async: true,
			url: "/content/shop/order_process/ajax_get_cart_info.php",
			dataType: "json",
			data: "csrf_guard_key=<?php echo $user_session["csrf_guard_key"]; ?>",
			success: function(answer) {
				if (document.getElementById("cart_items_sum")) {
					document.getElementById("cart_items_sum").innerHTML = answer.cart_items_sum;
				}

				if (document.getElementById("cart_items_count")) {
					document.getElementById("cart_items_count").innerHTML = answer.cart_items_count;

					if (answer.cart_items_count == 0) {
						document.getElementById("cart_items_count").setAttribute("class", "badge badge-default badge-round "); //Указатель количества
					} else {
						document.getElementById("cart_items_count").setAttribute("class", "badge badge-primary badge-round "); //Указатель количества
					}
				}

				if (document.getElementById("header_cart_items_sum")) {
					document.getElementById("header_cart_items_sum").innerHTML = answer.cart_items_sum;
				}

				if (document.getElementById("header_cart_items_count")) {

					document.getElementById("header_cart_items_count").innerHTML = answer.cart_items_count;

					<?php
					if ($DP_Template->id == 63) {
					?>
						if (answer.cart_items_count == 0) {
							document.getElementById("header_cart_items_count").setAttribute("class", "hidden badge badge-default badge-round "); //Указатель количества
						} else {
							document.getElementById("header_cart_items_count").setAttribute("class", "badge badge-primary badge-round"); //Указатель количества
						}
					<?php
					}
					?>
				}

				if (document.getElementById("header_cart_items_count_mobile")) {
					document.getElementById("header_cart_items_count_mobile").innerHTML = answer.cart_items_count;

					if (answer.cart_items_count == 0) {
						document.getElementById("header_cart_items_count_mobile").setAttribute("class", "hidden badge badge-default badge-round "); //Указатель количества
					} else {
						document.getElementById("header_cart_items_count_mobile").setAttribute("class", "badge badge-primary badge-round"); //Указатель количества
					}
				}
			}
		});
	}
				
	//Функция показа лэйбла "Добавлено"
	function showAdded() {
		if (document.getElementById("mark_popup_added")) {
			document.getElementById("mark_popup_added").setAttribute("class", "badge-primary badge-round");

			setTimeout(function() {
				hideAdded();
			}, 5000);
		}
	}

	//Функция скрытия лэйбла "Добавлено"
	function hideAdded() {
		if (document.getElementById("mark_popup_added")) {
			document.getElementById("mark_popup_added").setAttribute("class", "badge-primary badge-round hidden");
		}
	}
</script>