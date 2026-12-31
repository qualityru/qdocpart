<link href="/modules/templates/header/modex/style.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />

<div class="header-top-line">
	<div class="container">
		<div class="row">
			<div class="col-xs-6">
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
					<!-- Модуль географического узла -->
					<docpart type="module" name="geo_point" />
				</div>
				<?php
				if ($module_geo['activated'] == 0) {
					// Если модуль выключен то отображаем данные из настроек магазина
				?>
					<i style="font-size:13px;" class="fa fa-map-marker hidden" aria-hidden="true"></i>
					<span><?= 'г. ' . trim($customer_office_info['city']) . ' ул. ' . trim($customer_office_info['address']); ?></span>
				<?php
				}
				?>
			</div>

			<div class="col-xs-6 text-right">
				<span><?= trim($customer_office_info['phone']); ?></span>
				<i style="margin:0px 15px;" class="fa fa-exchange hidden-xs" aria-hidden="true"></i>
				<span class="hidden-xs"><?= trim($customer_office_info['email']); ?></span>
			</div>
		</div>
	</div>
</div>

<div id="header-box">
	<header id="header-full-top" class="<?php echo $header_class; ?>">
		<div class="container">
			<div class="row">
				<div class="col-lg-12">
					<div class="table-group">
						<div class="table-control">
							<a class="header-logo" href="<?php echo $DP_Config->domain_path; ?>">
								<img src="<?= $DP_Template->data_value->logo_file; ?>?v=<?= (int)$DP_Template->data_value->version; ?>" alt="" />
							</a>
						</div>
						<div class="table-control header-search-box">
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
							<script>
								//Функция изменяет форму поиска
								function change_header_search_form(id) {
									if (id == 1) {
										if ($('.header_search_form_1').hasClass('hidden')) {
											$('.header_search_form_1').removeClass('hidden');
											if (!$('.header_search_form_2').hasClass('hidden')) {
												$('.header_search_form_2').addClass('hidden');
											}
										}
									} else if (id == 2) {
										if ($('.header_search_form_2').hasClass('hidden')) {
											$('.header_search_form_2').removeClass('hidden');
											if (!$('.header_search_form_1').hasClass('hidden')) {
												$('.header_search_form_1').addClass('hidden');
											}
										}
									}
									return false;
								}
							</script>
						</div>
						<div class="table-control header-user-box">
							<div class="new-header-user-box">
								<a href="/shop/cart" class="header-cart-box">
									<span id="header_cart_items_count"></span>
									<span id="header_cart_items_sum"></span>
									<i class="fa fa-shopping-cart"></i>
								</a>
								<script>
									//Функция обновления информации по корзине
									function updateCartInfoHeader() {

										//Создаем данные для формы
										var formData = new FormData();
										formData.append('csrf_guard_key', '<?php echo $user_session["csrf_guard_key"]; ?>');

										jQuery.ajax({
											type: "POST",
											async: true,
											data: formData,
											url: "/content/shop/order_process/ajax_get_cart_info.php",
											dataType: "json",
											processData: false,
											contentType: false,
											success: function(answer) {

												//answer.cart_items_count = 3;
												//answer.cart_items_sum = 300;

												document.getElementById("header_cart_items_count").innerHTML = answer.cart_items_count;
												document.getElementById("header_cart_items_sum").innerHTML = answer.cart_items_sum;
												if (answer.cart_items_count == 0) {
													//document.getElementById("header_cart_items_count").setAttribute("class", "hidden badge badge-default badge-round ");//Указатель количества
												} else {
													//document.getElementById("header_cart_items_count").setAttribute("class", "badge badge-primary badge-round");//Указатель количества
												}
											}
										});
									}

									updateCartInfoHeader(); //После загрузки страницы обновляем модуль корзин
									//Функция показа лэйбла "Добавлено"
									//function showAdded(){return false;}//Расскомментировать если убрана нижняя панель
								</script>
							</div>

							<!-- Модуль индикации непросмотренных сообщений -->
							<div id="not_viewed_msg" class="new-header-user-box" style="display:none;">
								<a href="/shop/orders?read=0" class="header-cart-box">
									<span id="not_viewed_msg_count"></span>
									<i class="fa fa-envelope"></i>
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
								<a href="/requests" class="header-cart-box">
									<span id="header_vin_count"></span>
									<i class="fa fa-paper-plane"></i>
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
								<a href="/shop/returns/returns_list?read=0" class="header-cart-box">
									<span id="not_viewed_msg_count_returns"></span>
									<i class="fa fa-reply"></i>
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

							<div class="new-header-user-box dropdown" id="loginDropdown">
								<?php
								require_once($_SERVER["DOCUMENT_ROOT"] . "/content/users/dp_user.php");
								$user_tab_caption = "Личный кабинет";
								if (DP_User::getUserId() != 0) {
									$userProfile = DP_User::getUserProfile();
									$user_tab_caption = '';
									if (isset($user_profile["name"])) {
										$user_tab_caption = $user_profile["name"];
									}
									if (isset($user_profile["surname"])) {
										if ($user_tab_caption != '') {
											$user_tab_caption = $user_tab_caption . ' ';
										}
										$user_tab_caption = $user_tab_caption . $user_profile["surname"];
									}
									if ($user_tab_caption == '') {
										$user_tab_caption = 'Имя не указано';
									}
								}
								?>
								<span class="dropdown-toggle" data-toggle="dropdown">
									<i class="fa fa-chevron-down" aria-hidden="true"></i>
									<span><?php echo $user_tab_caption; ?></span>
									<i class="fa fa-user" aria-hidden="true"></i>
								</span>
								<div class="dropdown-menu dropdown-menu-right dropdown-login-box animated flipCenter" id="onDropDownProc">
									<?php
									//Единый механизм формы авторизации
									$login_form_postfix = "header_top_tab";
									require($_SERVER["DOCUMENT_ROOT"] . "/modules/login/login_form_general.php");
									?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</header>

	<nav class="navbar navbar-default navbar-header-full <?php echo $navbar_class; ?> yamm navbar-static-top" role="navigation" id="header">
		<div class="container">
			<!-- Brand and toggle get grouped for better mobile display -->
			<div class="navbar-header">
				<button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#bs-example-navbar-collapse-1"><i class="fa fa-bars"></i></button>

				<a id="ar-brand" class="logo_min<?php echo $navbar_logo_class; ?>" href="<?php echo $DP_Config->domain_path; ?>">
					<img src="<?= $DP_Template->data_value->logo_file; ?>?v=<?= (int)$DP_Template->data_value->version; ?>" alt="" />
				</a>

				<button type="button" class="navbar-toggle header_fa_user_btn" data-toggle="collapse" data-target="#bs-example-navbar-collapse-2"><i class="fa fa-user"></i></button>
			</div> <!-- navbar-header -->

			<!-- Collect the nav links, forms, and other content for toggling -->

			<div class="collapse navbar-collapse" id="bs-example-navbar-collapse-1">
				<docpart type="module" name="top_menu_catalog" />
				<docpart type="module" name="top_menu" />
			</div><!-- navbar-collapse -->
			<button class="no_header_fa_user_btn" type="button" data-toggle="collapse" data-target="#bs-example-navbar-collapse-2"><i class="fa fa-user"></i></button>
			<div class="row">
				<div class="collapse " id="bs-example-navbar-collapse-2">
					<div class="header-user-box">
						<div class="new-header-user-box">
							<?php
							//Единый механизм формы авторизации
							$login_form_postfix = "header_top_tab_mob";
							require($_SERVER["DOCUMENT_ROOT"] . "/modules/login/login_form_general.php");
							?>
						</div>
					</div>
				</div>
			</div><!-- navbar-collapse -->

		</div><!-- container -->
	</nav>
</div>

<!-- search box for mobile -->
<div class="col-xs-12 hidden-sm hidden-md hidden-lg" style="margin-top: 20px;">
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
</div>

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