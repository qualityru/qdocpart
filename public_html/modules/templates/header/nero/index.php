<link href="/modules/templates/header/nero/style.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />

<header class="hidden-xs">
	<div class="top-menu-line" style="background: <?= $DP_Template->data_value->top_menu_color; ?>;">
		<div class="container">
			<table>
				<tr>
					<td>
						<nav class="navbar navbar-default navbar-header-full yamm navbar-static-top" role="navigation">
							<docpart type="module" name="top_menu" />
						</nav>
					</td>
					<td>
						<?php
						//Баланс покупателя
						if (DP_User::getUserId() > 0) {
						?>
							<!-- Модуль индикации непросмотренных сообщений -->
							<div id="not_viewed_msg" class="new-header-user-box" style="display:none;">
								<a href="/shop/orders?read=0">
									<i class="fa fa-envelope"></i>
									<small><span id="not_viewed_msg_count"></span></small>
								</a>
								<script>
									//Функция обновления информации о количестве непрочитанных сообщений
									function update_cnt_not_viewed_msg() {
										jQuery.ajax({
											type: "POST",
											async: true,
											url: "/content/shop/order_process/ajax_get_cnt_not_viewed_msg.php?csrf_guard_key=<?php echo $user_session["csrf_guard_key"]; ?>",
											dataType: "json", //Тип возвращаемого значения
											success: function(answer) {
												if (answer.status == 1) {
													if (answer.count > 0) {
														document.getElementById("not_viewed_msg_count").innerHTML = answer.count;
														document.getElementById("not_viewed_msg").style.display = 'inline-block';
													} else {
														document.getElementById("not_viewed_msg").style.display = 'none';
													}
												} else {
													document.getElementById("not_viewed_msg").style.display = 'none';
												}
											}
										});
									}
									update_cnt_not_viewed_msg(); //Запрос при загрузке страницы
									//Запускаем запросы непросмотренных сообщений
									var timerId_cnt_not_viewed_msg = setInterval(function() {
										update_cnt_not_viewed_msg();
									}, 400000);
								</script>
							</div>

							<!-- Модуль индикации непросмотренных сообщений по VIN запросам -->
							<div id="not_viewed_msg_vin" class="new-header-user-box" style="display:none;">
								<a href="/requests">
									<i class="fa fa-rocket"></i>
									<small><span id="header_vin_count"></span></small>
								</a>
							</div>
							<script>
								//Функция обновления информации по корзине
								function update_cnt_not_viewed_msg_vin() {
									jQuery.ajax({
										type: "POST",
										async: true,
										url: "/content/requests/ajax_get_vin_info.php?csrf_guard_key=<?php echo $user_session["csrf_guard_key"]; ?>",
										dataType: "json",
										success: function(answer) {
											if (answer.count > 0) {
												document.getElementById("header_vin_count").innerHTML = answer.count;
												document.getElementById("not_viewed_msg_vin").style.display = 'inline-block';
											} else {
												document.getElementById("not_viewed_msg_vin").style.display = 'none';
											}
										}
									});
								}

								update_cnt_not_viewed_msg_vin(); //Запрос при загрузке страницы
								//Запускаем запросы непросмотренных сообщений
								var timerId_cnt_not_viewed_msg_vin = setInterval(function() {
									update_cnt_not_viewed_msg_vin();
								}, 400000);
							</script>

							<!-- Модуль индикации непросмотренных сообщений по возвратам -->
							<div id="not_viewed_msg_returns" class="new-header-user-box" style="display:none;">
								<a href="/shop/returns/returns_list?read=0">
									<i class="fa fa-reply"></i>
									<small><span id="not_viewed_msg_count_returns"></span></small>
								</a>
								<script>
									//Функция обновления информации о количестве непрочитанных сообщений
									function update_cnt_not_viewed_msg_returns() {
										jQuery.ajax({
											type: "POST",
											async: true,
											url: "/content/shop/order_process/ajax_get_cnt_not_viewed_msg.php?returns=1&csrf_guard_key=<?php echo $user_session["csrf_guard_key"]; ?>",
											dataType: "json", //Тип возвращаемого значения
											success: function(answer) {
												if (answer.status == 1) {
													if (answer.count > 0) {
														document.getElementById("not_viewed_msg_count_returns").innerHTML = answer.count;
														document.getElementById("not_viewed_msg_returns").style.display = 'inline-block';
													} else {
														document.getElementById("not_viewed_msg_returns").style.display = 'none';
													}
												} else {
													document.getElementById("not_viewed_msg_returns").style.display = 'none';
												}
											}
										});
									}
									update_cnt_not_viewed_msg_returns(); //Запрос при загрузке страницы
									//Запускаем запросы непросмотренных сообщений
									var timerId_cnt_not_viewed_msg_returns = setInterval(function() {
										update_cnt_not_viewed_msg_returns();
									}, 400000);
								</script>
							</div>

							<div class="new-header-user-box">
								<a href="/shop/balans" class="user_balance">
									<i><span class="balance_indicator"><?= $currency_indicator; ?></span></i>
									<span class="balance_text">
										<?php
										$stmt = $db_link->prepare('SELECT *,( IFNULL((SELECT SUM(`amount`) FROM `shop_users_accounting` WHERE `user_id` = :user_id AND `income`=1 AND `active` = 1), 0) - IFNULL((SELECT SUM(`amount`) FROM `shop_users_accounting` WHERE `user_id` = :user_id AND `income`=0 AND `active` = 1),0) ) AS `balance` FROM `shop_users_accounting` WHERE `user_id` = :user_id AND `active` = 1;');
										$stmt->bindValue(':user_id', DP_User::getUserId());
										$stmt->execute();
										$balance_record = $stmt->fetch(PDO::FETCH_ASSOC);
										if ($balance_record !== false) {
											$balance = (float) $balance_record["balance"];
										} else {
											$balance = 0;
										}
										$balance = number_format($balance, 2, '.', ' ');
										echo $balance;
										?>
									</span>
								</a>
							</div>

						<?php
						}
						?>

						<div class="new-header-user-box dropdown" id="loginDropdown">
							<?php
							$user_tab_caption = "Войти";
							$user_tab_icon = '<i class="fa fa-sign-in" aria-hidden="true"></i> ';
							if (DP_User::getUserId() != 0) {
								$userProfile = DP_User::getUserProfile();
								$user_tab_caption = $userProfile["name"] . " " . $userProfile["surname"];
								$user_tab_icon = '<i class="fa fa-user" aria-hidden="true"></i> ';
							}
							?>
							<span class="dropdown-toggle" data-toggle="dropdown">
								<a><?php echo $user_tab_icon . $user_tab_caption; ?></a>
							</span>
							<div class="dropdown-menu dropdown-menu-right dropdown-login-box animated flipCenter" id="onDropDownProc">
								<?php
								$login_form_postfix = "header_top_tab";
								require($_SERVER["DOCUMENT_ROOT"] . "/modules/login/login_form_general.php");
								?>
							</div>
						</div>

						<?php
						if (((int) DP_User::getUserId() == 0) && ((int) $DP_Config->simple_register_available == 0)) {
						?>
							<div class="new-header-user-box">
								<a href="/users/registration"><i class="fa fa-user-plus" aria-hidden="true"></i> Регистрация</a>
							</div>
						<?php
						}
						?>

					</td>
				</tr>
			</table>
		</div>
	</div>

	<div class="logo-line" style="background: <?= $DP_Template->data_value->header_color; ?>;">
		<div class="container">
			<div class="table-group">

				<div class="table-control">
					<a class="header-logo" href="<?php echo $DP_Config->domain_path; ?>">
						<img src="<?= $DP_Template->data_value->logo_file; ?>?v=<?= (int)$DP_Template->data_value->version; ?>" alt="logotype" />
					</a>
				</div>

				<div class="table-control text-right">
					<div class="geo-point-box text-left">
						<?php
						$geo_point_class = 'hidden';
						$query_geo = $db_link->prepare("SELECT `activated` FROM `modules` WHERE `id` = ?;");
						$query_geo->execute(array(38));
						$module_geo = $query_geo->fetch();
						if ($module_geo['activated'] == 1) {
							$geo_point_class = '';
						}
						?>
						<div class="<?= $geo_point_class; ?>">
							<table>
								<tr>
									<td><i class="fa fa-location-arrow" aria-hidden="true"></i></td>
									<td><span>
											<docpart type="module" name="geo_point" />
										</span></td>
								</tr>
							</table>
						</div>
						<?php
						if ($module_geo['activated'] == 0) {
						?>
							<table>
								<tr>
									<td><i class="fa fa-location-arrow" aria-hidden="true"></i></td>
									<td><span><?= trim($customer_office_info['city']) . '<br/>' . trim($customer_office_info['address']); ?></span></td>
								</tr>
							</table>
						<?php
						}
						?>
					</div>
				</div>

				<div class="table-control text-right">
					<div class="timetable-box text-left">
						<table>
							<tr>
								<td><i class="fa fa-clock-o" aria-hidden="true"></i></td>
								<td><span><?= trim(html_entity_decode($customer_office_info['timetable'])); ?></span></td>
							</tr>
						</table>
					</div>
				</div>

				<div class="table-control text-right">
					<?php
					//Несколько телефонов
					$office_phones = explode(",", $customer_office_info['phone']);
					?>
					<?php if (!empty($office_phones)) : ?>

						<div class="header-phone-box">
							<?php foreach ($office_phones as $office_phone) : ?>
								<a href="tel:<?= str_replace(array(' ', '-', '(', ')'), '', trim($office_phone)); ?>" class="phone call-me"><?= trim($office_phone); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<div class="header-call-box"><a href="/zapros-prodavczu">Заказать обратный звонок</a></div>
				</div>

			</div>
		</div>
	</div>

	<div class="schearch-line">
		<div class="container">
			<div class="row">
				<div class="col-sm-7 col-md-8">
					<table>
						<tr>
							<td>
								<a class="header-home-btn" href="/"><i class="fa fa-home" aria-hidden="true"></i></a>

								<?php
								$stmt = $db_link->prepare('SELECT COUNT(`id`) AS `count_id` FROM `shop_catalogue_categories` WHERE `published_flag` = ? AND `parent` = ?;');
								$stmt->execute(array(1, 0));
								$check_categories_exist_record = $stmt->fetch(PDO::FETCH_ASSOC);
								if ($check_categories_exist_record["count_id"] > 0) {
								?>
									<a class="header-cat-btn" onClick="showCatalogMenu();"><i class="fa fa-bars" aria-hidden="true"></i> Каталог <span class="hidden-sm">товаров</span></a>
								<?php
								}
								?>
							</td>
							<td class="search-table-td">
								<div class="header-search-box">
									<div class="dropdown">
										<span class="dropdown-toggle" data-toggle="dropdown"><i class="fa fa-chevron-down" aria-hidden="true"></i></span>
										<ul class="dropdown-menu dropdown-menu-left dropdown-login-box animated flipCenter">
											<li><a href="javascript:void(0);" onClick="change_header_search_form(1);">Поиск по артикулу</a></li>
											<li><a href="javascript:void(0);" onClick="change_header_search_form(2);">Поиск по наименованию</a></li>
										</ul>
									</div>
									<?php
									$header_search_form_1_hidden = '';
									$header_search_form_2_hidden = 'hidden';
									if ($DP_Content->content_type == "category" || $DP_Content->url == "shop/search") {
										$header_search_form_1_hidden = 'hidden';
										$header_search_form_2_hidden = '';
									}
									?>
									<form action="/shop/part_search" method="GET" class="header_search_form_1 <?= $header_search_form_1_hidden; ?>">
										<input type="hidden" name="csrf_guard_key" value="<?php echo $user_session["csrf_guard_key"]; ?>" />
										<div class="input-group">
											<input value="<?= $value_for_input_search; ?>" type="text" class="form-control" placeholder="Поиск по артикулу" name="article" />
											<span class="input-group-btn">
												<button class="btn btn-ar btn-primary" type="submit">Поиск</button>
											</span>
										</div>
									</form>
									<form action="/shop/search" method="GET" class="header_search_form_2 <?= $header_search_form_2_hidden; ?>">
										<input type="hidden" name="csrf_guard_key" value="<?php echo $user_session["csrf_guard_key"]; ?>" />
										<div class="input-group">
											<input value="<?= $value_for_input_search_string; ?>" type="text" class="form-control" placeholder="По каталогу наличия" name="search_string" />
											<span class="input-group-btn">
												<button class="btn btn-ar btn-primary" type="submit">Поиск</button>
											</span>
										</div>
									</form>
								</div>
							</td>
						</tr>
					</table>
				</div>

				<div class="col-sm-5 col-md-4">
					<div class="menu-box">

						<div class="menu-box-item">
							<a title="Заказы" href="/shop/orders" class="orders-i">
								<svg class="menu-box-icon svg-icon">
									<use xlink:href="/templates/nero/assets/images/menu-i.svg#orders-i"></use>
								</svg>
							</a>
						</div>

						<div class="menu-box-item">
							<a title="Сравнения" href="/shop/sravneniya">
								<svg class="menu-box-icon svg-icon">
									<use xlink:href="/templates/nero/assets/images/menu-i.svg#compare-i"></use>
								</svg>
								<span class="" id="header_compare_count"></span>
							</a>
						</div>

						<div class="menu-box-item">
							<a title="Закладки" href="/shop/zakladki">
								<svg class="menu-box-icon svg-icon">
									<use xlink:href="/templates/nero/assets/images/menu-i.svg#bookmarks-i"></use>
								</svg>
								<span class="" id="header_bookmarks_count"></span>
							</a>
						</div>

						<div class="menu-box-item">
							<a title="Гараж" href="/garazh">
								<svg class="menu-box-icon svg-icon">
									<use xlink:href="/templates/nero/assets/images/menu-i.svg#garage-i"></use>
								</svg>
							</a>
						</div>

						<div class="menu-box-item">
							<a title="Баланс" href="/shop/balans">
								<svg class="menu-box-icon svg-icon">
									<use xlink:href="/templates/nero/assets/images/menu-i.svg#balance-i"></use>
								</svg>
							</a>
						</div>

						<div class="menu-box-item">
							<a title="Корзина" href="/shop/cart">
								<svg class="menu-box-icon svg-icon">
									<use xlink:href="/templates/nero/assets/images/menu-i.svg#cart-i"></use>
								</svg>
								<span class="" id="header_cart_items_count"></span>
							</a>
						</div>

					</div>
				</div>
			</div>
		</div>
		<div id="dp_menu">
			<div class="container">
				<div class="vertical-tabs-right">
					<?php
					include($_SERVER["DOCUMENT_ROOT"] . "/modules/shop/catalogue/dp_menu.php");
					?>
				</div>
			</div>
		</div>
	</div>
</header>

<!-- header box for mobile -->
<div class="header-box-mobile hidden-sm hidden-md hidden-lg">
	<nav class="navbar navbar-default navbar-header-full yamm navbar-static-top" role="navigation">
		<div class="container">
			<div class="navbar-header">
				<a id="ar-brand" class="logo_min" href="<?php echo $DP_Config->domain_path; ?>">
					<img src="<?= $DP_Template->data_value->logo_file; ?>?v=<?= (int)$DP_Template->data_value->version; ?>" alt="logotype" />
				</a>

				<?php
				//Несколько телефонов
				$office_phones = explode(",", $customer_office_info['phone']);
				?>
				<?php if (!empty($office_phones)) : ?>
					<a class="mobile-box-phone" href="tel:<?= str_replace(array(' ', '-', '(', ')'), '', trim($office_phones[0])); ?>"><?= trim($office_phones[0]); ?></a>
				<?php endif; ?>
				<button type="button" class="navbar-toggle header_fa_user_btn" data-toggle="collapse" data-target="#bs-example-navbar-collapse-2"><i class="fa fa-user"></i></button>

				<button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#bs-example-navbar-collapse-1"><i class="fa fa-bars"></i></button>
			</div>

			<div class="collapse navbar-collapse" id="bs-example-navbar-collapse-1">
				<docpart type="module" name="top_menu_catalog" />
				<docpart type="module" name="top_menu" />
			</div>

			<div class="row">
				<div class="collapse" id="bs-example-navbar-collapse-2">
					<div class="header-user-box">
						<div class="new-header-user-box">
							<?php
							if ($module_geo['activated'] == 1) {
							?>
								<div class="geo-point-user-box" onclick="openPopupWindow_CityList();">
									<table>
										<tr>
											<td class="geo-td-icon"><i class="fa fa-location-arrow" aria-hidden="true"></i></td>
											<td class="geo-td-text"><span><?= trim($customer_office_info['city']) . '<br/>' . trim($customer_office_info['address']); ?></span></td>
										</tr>
									</table>
								</div>
							<?php
							}
							//Единый механизм формы авторизации
							$login_form_postfix = "header_top_tab_mob";
							require($_SERVER["DOCUMENT_ROOT"] . "/modules/login/login_form_general.php");
							?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</nav>

	<div class="col-xs-12 mobile-search-div">
		<table>
			<tr>
				<td>
					<div class="header-search-box">
						<div class="dropdown">
							<span class="dropdown-toggle" data-toggle="dropdown"><i class="fa fa-chevron-down" aria-hidden="true"></i></span>
							<ul class="dropdown-menu dropdown-menu-left dropdown-login-box animated flipCenter">
								<li><a href="javascript:void(0);" onClick="change_header_search_form(1);">Поиск по артикулу</a></li>
								<li><a href="javascript:void(0);" onClick="change_header_search_form(2);">Поиск по наименованию</a></li>
							</ul>
						</div>
						<form action="/shop/part_search" method="GET" class="header_search_form_1 <?= $header_search_form_1_hidden; ?>">
							<input type="hidden" name="csrf_guard_key" value="<?php echo $user_session["csrf_guard_key"]; ?>" />
							<div class="input-group">
								<input value="<?= $value_for_input_search; ?>" type="text" class="form-control" placeholder="Поиск по артикулу" name="article" />
								<span class="input-group-btn">
									<button class="btn btn-ar" type="submit"><i class="fa fa-search" aria-hidden="true"></i></button>
								</span>
							</div>
						</form>
						<form action="/shop/search" method="GET" class="header_search_form_2 <?= $header_search_form_2_hidden; ?>">
							<input type="hidden" name="csrf_guard_key" value="<?php echo $user_session["csrf_guard_key"]; ?>" />
							<div class="input-group">
								<input value="<?= $value_for_input_search_string; ?>" type="text" class="form-control" placeholder="По каталогу наличия" name="search_string" />
								<span class="input-group-btn">
									<button class="btn btn-ar" type="submit"><i class="fa fa-search" aria-hidden="true"></i></button>
								</span>
							</div>
						</form>
					</div>
				</td>
				<td>
					<a href="/shop/cart" class="header-cart-box">
						<i class="fa fa-shopping-cart" aria-hidden="true"></i>
						<span class="" id="header_cart_items_count_mobile"></span>
					</a>
				</td>
			</tr>
		</table>
	</div>
</div>
<div class="row"></div>
<!-- end header box for mobile -->

<script>
	if(jQuery('#loginDropdown').length > 0) {
		jQuery('#loginDropdown').on('hide.bs.dropdown', function(event) {
			if (document.querySelector('#onDropDownProc').contains(window.event.target)) {
				event.stopImmediatePropagation()
				return false;
			}
		});
	}
</script>