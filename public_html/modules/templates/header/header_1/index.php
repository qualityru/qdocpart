<link href="/modules/templates/header/header_1/style.css?v=<?= $DP_Config->cache_version; ?>" rel="stylesheet" type="text/css" />

<header id="header" class="header header_1">

	<div class="header__topLine">
		<div class="container">

			<nav class="dp-navbar is-flex align-center">
				<div class="dp-navbar-start">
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
							<docpart type="module" name="geo_point" />
						</div>
						<?php
						if ($module_geo['activated'] == 0) {
						?>
							<span><?= trim($customer_office_info['city']) . ' ' . trim($customer_office_info['address']); ?></span>
						<?php
						}
						?>
					</div>
				</div>

				<div class="dp-navbar-center">
					<div class="bstrp-clear-menu menu-top" role="navigation">
						<docpart type="module" name="top_menu" />
					</div>
				</div>

				<div class="dp-navbar-end">
					<?php
					//Несколько телефонов
					$office_phones = explode(",", $customer_office_info['phone']);
					?>
					<?php if (!empty($office_phones)) : ?>
						<div class="header-topLine__phone">
							<svg width="20px" height="20px" class="header-topLine__phoneIcon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M10 2.5H9.5V3C9.5 3.00908 9.5 3.01815 9.5 3.0272C9.49995 3.23924 9.49991 3.4453 9.52276 3.61526C9.54852 3.80686 9.61129 4.0255 9.79289 4.20711C9.9745 4.38871 10.1931 4.45148 10.3847 4.47724C10.5547 4.50009 10.7608 4.50005 10.9728 4.5C10.9819 4.5 10.9909 4.5 11 4.5H13C13.0091 4.5 13.0181 4.5 13.0272 4.5C13.2392 4.50005 13.4453 4.50009 13.6153 4.47724C13.8069 4.45148 14.0255 4.38871 14.2071 4.20711C14.3887 4.0255 14.4515 3.80686 14.4772 3.61526C14.5001 3.4453 14.5 3.23924 14.5 3.0272C14.5 3.01815 14.5 3.00908 14.5 3V2.5H14H10Z" stroke="#222222" />
								<rect x="6.5" y="2.5" width="11" height="19" rx="1.5" stroke="#222222" />
								<circle cx="12" cy="18" r="1" fill="#222222" />
							</svg>
							<?php $office_phone = trim($office_phones[0]); ?>
							<a class="link" href="tel:<?= str_replace(array(' ', '-', '(', ')'), '', $office_phone); ?>"><?= $office_phone; ?></a>
						</div>
					<?php endif; ?>

					<?php
					//Социальные сети
					if (isset($db_link)) {
						$query_social = $db_link->prepare("SELECT *  FROM `multibutton`;");
						$query_social->execute();
						$social_rows = $query_social->fetchAll();
						$social_row = $social_rows[0];

						if (!empty($social_row) && $social_row['public'] == 1) {
					?>
							<ul class="header-topLine__social">
								<?php if (!empty($social_row["vk"])) : ?>
									<li>
										<a href="https://vk.me/<?= $social_row["vk"]; ?>" class="header-topLine__socialLink header-topLine__socialLink--vk" target="_blank" rel="nofollow noopener"><i class="fa fa-vk" aria-hidden="true"></i></a>
									</li>
								<?php endif; ?>
								<?php if (!empty($social_row["max"])) : ?>
									<li>
										<a href="https://max.ru/<?= $social_row["max"]; ?>" class="header-topLine__socialLink header-topLine__socialLink--max" rel="nofollow noopener">
											<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 720 720" width="16" height="16">
												<path fill="#fff" d="M350.4,9.6C141.8,20.5,4.1,184.1,12.8,390.4c3.8,90.3,40.1,168,48.7,253.7,2.2,22.2-4.2,49.6,21.4,59.3,31.5,11.9,79.8-8.1,106.2-26.4,9-6.1,17.6-13.2,24.2-22,27.3,18.1,53.2,35.6,85.7,43.4,143.1,34.3,299.9-44.2,369.6-170.3C799.6,291.2,622.5-4.6,350.4,9.6h0ZM269.4,504c-11.3,8.8-22.2,20.8-34.7,27.7-18.1,9.7-23.7-.4-30.5-16.4-21.4-50.9-24-137.6-11.5-190.9,16.8-72.5,72.9-136.3,150-143.1,78-6.9,150.4,32.7,183.1,104.2,72.4,159.1-112.9,316.2-256.4,218.6h0Z" />
											</svg>
										</a>
									</li>
								<?php endif; ?>
								<?php if (!empty($social_row["tme"])) : ?>
									<li>
										<a href="https://t.me/<?= $social_row["tme"]; ?>" class="header-topLine__socialLink header-topLine__socialLink--tme" target="_blank" rel="nofollow noopener">
											<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path d="M20.65 4.1052L2.93388 10.6219C1.72482 11.0851 1.73182 11.7285 2.71205 12.0154L7.2605 13.3689L17.7843 7.03519C18.2819 6.74638 18.7365 6.90175 18.3628 7.21819L9.83648 14.5584H9.83448L9.83648 14.5594L9.52273 19.0315C9.98237 19.0315 10.1852 18.8304 10.443 18.5931L12.6523 16.5438L17.2477 19.7817C18.095 20.2268 18.7036 19.998 18.9144 19.0334L21.931 5.47202C22.2398 4.29107 21.4584 3.75635 20.65 4.1052Z" fill="#fff" />
											</svg>
										</a>
									</li>
								<?php endif; ?>
								<?php if (!empty($social_row["whatsapp"])) : ?>
									<li>
										<a href="https://wa.me/<?= $social_row["whatsapp"]; ?>" class="header-topLine__socialLink header-topLine__socialLink--wap" rel="nofollow noopener"><i class="fa fa-whatsapp" aria-hidden="true"></i></a>
									</li>
								<?php endif; ?>
								<?php if (!empty($social_row["viber"])) : ?>
									<li>
										<a href="viber://chat?number=%2B<?= $social_row["viber"]; ?>" class="header-topLine__socialLink header-topLine__socialLink--vib" rel="nofollow noopener">
											<svg width="24px" height="24px" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="none">
												<path d="M12.743 13.455s.356.03.547-.206l.374-.47c.18-.232.614-.38 1.04-.144a11.005 11.005 0 0 1 .928.593c.282.207.86.69.862.69.276.233.34.574.152.934l-.002.008a3.896 3.896 0 0 1-.777.957l-.007.005q-.401.335-.789.381a.522.522 0 0 1-.115.008 1.05 1.05 0 0 1-.335-.052l-.009-.012c-.398-.113-1.062-.394-2.169-1.004a12.917 12.917 0 0 1-1.822-1.204 9.553 9.553 0 0 1-.82-.727l-.027-.027-.028-.028-.028-.027-.027-.028a9.553 9.553 0 0 1-.727-.82A12.93 12.93 0 0 1 7.76 10.46c-.61-1.107-.891-1.77-1.004-2.17l-.012-.008a1.05 1.05 0 0 1-.051-.335.506.506 0 0 1 .007-.115q.048-.387.382-.79l.005-.007a3.888 3.888 0 0 1 .957-.777l.007-.001c.36-.188.702-.124.934.15.002.001.484.58.69.862a11.005 11.005 0 0 1 .593.929c.237.425.089.86-.144 1.04l-.47.373c-.237.192-.206.548-.206.548s.696 2.633 3.295 3.296zm-.878-7.875a.253.253 0 0 0-.256.252.253.253 0 0 0 .252.254c1.353.01 2.454.447 3.356 1.326.894.872 1.351 2.057 1.363 3.611a.253.253 0 0 0 .254.252.253.253 0 0 0 .252-.255c-.013-1.654-.517-2.996-1.516-3.97-.99-.965-2.242-1.46-3.705-1.47Zm.463 1.313a.253.253 0 0 0-.271.234.253.253 0 0 0 .234.271c.966.071 1.682.387 2.205.957.524.573.773 1.27.754 2.141a.253.253 0 0 0 .248.258.253.253 0 0 0 .258-.246c.021-.978-.276-1.827-.887-2.494-.617-.674-1.48-1.044-2.54-1.121Zm.379 1.357a.253.253 0 0 0-.266.24.253.253 0 0 0 .239.266c.436.023.73.146.93.351.198.206.32.516.343.971a.253.253 0 0 0 .264.24.253.253 0 0 0 .24-.263c-.027-.537-.18-.984-.484-1.3-.305-.314-.743-.478-1.266-.505Zm6.636-4.3c-.497-.458-2.506-1.916-6.98-1.936 0 0-5.275-.318-7.847 2.041-1.431 1.432-1.935 3.527-1.988 6.125-.053 2.597-.122 7.465 4.57 8.785h.005L7.1 20.98s-.03.815.507.981c.65.202 1.03-.418 1.65-1.086.341-.367.811-.905 1.165-1.317 3.21.27 5.678-.347 5.958-.439.648-.21 4.315-.68 4.91-5.547.616-5.017-.297-8.19-1.947-9.621Zm.544 9.262c-.504 4.064-3.478 4.32-4.026 4.496-.233.075-2.401.614-5.127.436 0 0-2.031 2.45-2.666 3.088-.099.1-.215.14-.293.12-.11-.027-.14-.156-.138-.345l.017-3.347s-.002 0 0 0c-3.97-1.102-3.738-5.246-3.693-7.415.045-2.17.453-3.947 1.664-5.143C7.8 3.132 12.28 3.426 12.28 3.426c3.784.017 5.598 1.157 6.018 1.538 1.396 1.196 2.108 4.056 1.588 8.247z" class="cls-1" fill="#fff" style="stroke-width:.0300125" />
											</svg>
										</a>
									</li>
								<?php endif; ?>
							</ul>
					<?php
						}
					}
					?>
				</div>
			</nav>

		</div>
	</div>

	<?php
	//header__searchBox--dropdown 
	//header__searchBox--tabs
	?>

	<div class="header__logoLine sticky-content">
		<div class="container">

			<div class="header__logoLineInner">
				<div class="header__logo">
					<a class="header-logo" href="<?php echo $DP_Config->domain_path; ?>">
						<img src="<?= $DP_Template->data_value->logo_file; ?>?v=<?= (int)$DP_Template->data_value->version; ?>" alt="logotype" />
					</a>
				</div>

				<div class="header__search">

					<div class="header__catalog">
						<?php
						$stmt = $db_link->prepare('SELECT COUNT(`id`) AS `count_id` FROM `shop_catalogue_categories` WHERE `published_flag` = ? AND `parent` = ?;');
						$stmt->execute(array(1, 0));
						$check_categories_exist_record = $stmt->fetch(PDO::FETCH_ASSOC);
						if ($check_categories_exist_record["count_id"] > 0) : ?>
							<a class="header__catalogBtn" onClick="showCatalogMenu();">
								<svg width="20" height="20" class="catalogBtn__icon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
									<g clip-path="url(#clip0_2797_15398)">
										<path fill-rule="evenodd" clip-rule="evenodd" d="M10.5527 8.92188C11.1419 8.44132 12.0114 8.47621 12.5605 9.02539L13.9746 10.4395L14.0781 10.5537C14.5261 11.1034 14.5261 11.8966 14.0781 12.4463L13.9746 12.5605L12.5605 13.9746C12.0114 14.5238 11.1419 14.5587 10.5527 14.0781L10.4395 13.9746L9.02539 12.5605C8.4396 11.9748 8.4396 11.0252 9.02539 10.4395L10.4395 9.02539L10.5527 8.92188ZM11.6768 9.90918C11.5791 9.81155 11.4209 9.81155 11.3232 9.90918L9.90918 11.3232C9.81155 11.4209 9.81155 11.5791 9.90918 11.6768L11.3232 13.0908C11.4209 13.1885 11.5791 13.1885 11.6768 13.0908L13.0908 11.6768C13.1885 11.5791 13.1885 11.4209 13.0908 11.3232L11.6768 9.90918Z" fill="var(--template-main-color)"></path>
										<path fill-rule="evenodd" clip-rule="evenodd" d="M5.65332 9.00781C6.40972 9.08461 7 9.72334 7 10.5V12.5L6.99219 12.6533C6.92051 13.3593 6.35931 13.9205 5.65332 13.9922L5.5 14H3.5C2.72334 14 2.08461 13.4097 2.00781 12.6533L2 12.5V10.5C2 9.67157 2.67157 9 3.5 9H5.5L5.65332 9.00781ZM3.5 10.25C3.36193 10.25 3.25 10.3619 3.25 10.5V12.5C3.25 12.6381 3.36193 12.75 3.5 12.75H5.5C5.63807 12.75 5.75 12.6381 5.75 12.5V10.5C5.75 10.3619 5.63807 10.25 5.5 10.25H3.5Z" fill="var(--template-main-color)"></path>
										<path fill-rule="evenodd" clip-rule="evenodd" d="M5.65332 2.00781C6.40972 2.08461 7 2.72334 7 3.5V5.5L6.99219 5.65332C6.92051 6.35931 6.35931 6.92051 5.65332 6.99219L5.5 7H3.5C2.72334 7 2.08461 6.40972 2.00781 5.65332L2 5.5V3.5C2 2.67157 2.67157 2 3.5 2H5.5L5.65332 2.00781ZM3.5 3.25C3.36193 3.25 3.25 3.36193 3.25 3.5V5.5C3.25 5.63807 3.36193 5.75 3.5 5.75H5.5C5.63807 5.75 5.75 5.63807 5.75 5.5V3.5C5.75 3.36193 5.63807 3.25 5.5 3.25H3.5Z" fill="var(--template-main-color)"></path>
										<path fill-rule="evenodd" clip-rule="evenodd" d="M12.6533 2.00781C13.4097 2.08461 14 2.72334 14 3.5V5.5L13.9922 5.65332C13.9205 6.35931 13.3593 6.92051 12.6533 6.99219L12.5 7H10.5C9.72334 7 9.08461 6.40972 9.00781 5.65332L9 5.5V3.5C9 2.67157 9.67157 2 10.5 2H12.5L12.6533 2.00781ZM10.5 3.25C10.3619 3.25 10.25 3.36193 10.25 3.5V5.5C10.25 5.63807 10.3619 5.75 10.5 5.75H12.5C12.6381 5.75 12.75 5.63807 12.75 5.5V3.5C12.75 3.36193 12.6381 3.25 12.5 3.25H10.5Z" fill="var(--template-main-color)"></path>
									</g>
									<defs>
										<clipPath id="clip0_2797_15398">
											<rect width="20" height="20" fill="transparent"></rect>
										</clipPath>
									</defs>
								</svg>
								<span class="catalogBtn__text">Каталог</span>
							</a>
						<?php endif; ?>
					</div>

					<div class="header-search-box header__searchBox <?= $header_search_type_class; ?>">

						<div class="tab-content header__searchContent">
							<?php
							$header_search_form_1_hidden = '';
							$header_search_form_2_hidden = 'hidden';
							$header_search_tab_text = 'По артикулу';
							if ($DP_Content->content_type == "category" || $DP_Content->url == "shop/search") {
								$header_search_form_1_hidden = 'hidden';
								$header_search_form_2_hidden = '';
								$header_search_tab_text = 'По наименованию';
							}
							?>
							<div class="dropdown header__searchTabsDropdown">
								<span class="dropdown-toggle search-logo-dropdown" data-toggle="dropdown">
									<b class="search-logo-dropdown__text" id="search-logo-dropdown__text"><?=  $header_search_tab_text ;?></b>
									<svg class="svg-icon">
										<use xlink:href="/templates/assets/images/icons/icons-menu.svg#settings-h1"></use>
									</svg>
								</span>
								<ul class="dropdown-menu dropdown-menu-left animated flipCenter header__searchTabsDropdownMenu">
									<li><a href="javascript:void(0);" data-dropdown-label="По артикулу" onclick="change_header_search_form(1);">Поиск по артикулу</a></li>
									<li><a href="javascript:void(0);" data-dropdown-label="По наименованию" onclick="change_header_search_form(2);">Поиск по наименованию</a></li>
								</ul>
							</div>

							<form action="/shop/part_search" method="GET" class="header_search_form_1 <?= $header_search_form_1_hidden; ?>">
								<div class="header__searchFormInput">
									<input type="hidden" name="csrf_guard_key" value="<?= $user_session["csrf_guard_key"]; ?>" />
									<input value="" type="text" class="form-control js-typing-placeholder" placeholder="Введите код запчасти" name="article" autocomplete="off" data-typing-phrases='["Введите код запчасти","Например: OC90","Поиск по всем поставщикам", "Поиск любых запчастей по артикулу"]' />
								</div>
								<div class="header__searchFormButton">
									<button class="btn btn-ar btn-primary" type="submit">
										<span class="header__searchFormButtonText">Поиск</span>
										<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="svg-icon icon-search" viewBox="0 0 16 16">
											<path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"></path>
										</svg>
									</button>
								</div>
							</form>
							<form action="/shop/search" method="GET" class="header_search_form_2 <?= $header_search_form_2_hidden; ?>">
								<div class="header__searchFormInput">
									<input type="hidden" name="csrf_guard_key" value="<?= $user_session["csrf_guard_key"]; ?>" />
									<input value="<?= $value_for_input_search_string; ?>" type="text" class="form-control js-typing-placeholder" placeholder="Поиск по каталогу наличия" name="search_string" data-typing-phrases='["Поиск по каталогу наличия","Например: масляный фильтр","Например: тормозные колодки"]' />
								</div>
								<div class="header__searchFormButton">
									<button class="btn btn-ar btn-primary" type="submit">
										<span class="header__searchFormButtonText">Поиск</span>
										<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-search" viewBox="0 0 16 16">
											<path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"></path>
										</svg>
									</button>
								</div>
							</form>
						</div>
						<ul class="nav nav-tabs header__searchTabs">
							<li class="active">
								<a data-toggle="tab" href="#search_article_form" aria-expanded="true">
									<span class="">по артикулу</span>
								</a>
							</li>
							<li>
								<a data-toggle="tab" href="#search_name_form">
									<span class="">по наименованию</span>
								</a>
							</li>
							<?php /*
							<li>
								<a data-toggle="tab" href="#search_vin" aria-expanded="false">
									<span class="hidden-sm">Поиск по VIN-номеру</span>
									<span class="hidden-md hidden-lg">
										<svg xmlns="http://www.w3.org/2000/svg" style="margin-bottom: -5px;" width="22" height="22" fill="currentColor" class="bi bi-gear" viewBox="0 0 16 16">
											<path d="M8 4.754a3.246 3.246 0 1 0 0 6.492 3.246 3.246 0 0 0 0-6.492zM5.754 8a2.246 2.246 0 1 1 4.492 0 2.246 2.246 0 0 1-4.492 0z"></path>
											<path d="M9.796 1.343c-.527-1.79-3.065-1.79-3.592 0l-.094.319a.873.873 0 0 1-1.255.52l-.292-.16c-1.64-.892-3.433.902-2.54 2.541l.159.292a.873.873 0 0 1-.52 1.255l-.319.094c-1.79.527-1.79 3.065 0 3.592l.319.094a.873.873 0 0 1 .52 1.255l-.16.292c-.892 1.64.901 3.434 2.541 2.54l.292-.159a.873.873 0 0 1 1.255.52l.094.319c.527 1.79 3.065 1.79 3.592 0l.094-.319a.873.873 0 0 1 1.255-.52l.292.16c1.64.893 3.434-.902 2.54-2.541l-.159-.292a.873.873 0 0 1 .52-1.255l.319-.094c1.79-.527 1.79-3.065 0-3.592l-.319-.094a.873.873 0 0 1-.52-1.255l.16-.292c.893-1.64-.902-3.433-2.541-2.54l-.292.159a.873.873 0 0 1-1.255-.52l-.094-.319zm-2.633.283c.246-.835 1.428-.835 1.674 0l.094.319a1.873 1.873 0 0 0 2.693 1.115l.291-.16c.764-.415 1.6.42 1.184 1.185l-.159.292a1.873 1.873 0 0 0 1.116 2.692l.318.094c.835.246.835 1.428 0 1.674l-.319.094a1.873 1.873 0 0 0-1.115 2.693l.16.291c.415.764-.42 1.6-1.185 1.184l-.291-.159a1.873 1.873 0 0 0-2.693 1.116l-.094.318c-.246.835-1.428.835-1.674 0l-.094-.319a1.873 1.873 0 0 0-2.692-1.115l-.292.16c-.764.415-1.6-.42-1.184-1.185l.159-.291A1.873 1.873 0 0 0 1.945 8.93l-.319-.094c-.835-.246-.835-1.428 0-1.674l.319-.094A1.873 1.873 0 0 0 3.06 4.377l-.16-.292c-.415-.764.42-1.6 1.185-1.184l.292.159a1.873 1.873 0 0 0 2.692-1.115l.094-.319z"></path>
										</svg>
									</span>
								</a>
							</li>
							*/ ?>
						</ul>

					</div>
				</div>

				<div class="header__login">

					<a class="header__loginMenuItem header__loginItem header__loginOrders" href="/shop/orders">
						<span class="header__loginMenuItemLink header__loginOrdersLink" title="Заказы">
							<svg class="menu-box-icon svg-icon">
								<use xlink:href="/templates/assets/images/icons/icons-menu.svg#orders-h1"></use>
							</svg>
							<span class="" id="header_orders_items_count"></span>
						</span>
						<span class="header__loginMenuItemText header__loginOrdersText">Заказы</span>
					</a>

					<a class="header__loginMenuItem header__loginItem header__loginCart" href="/shop/cart">
						<span class="header__loginMenuItemLink header__loginCartLink" title="Корзина">
							<svg class="menu-box-icon svg-icon">
								<use xlink:href="/templates/assets/images/icons/icons-menu.svg#cart-fill-h1"></use>
							</svg>
							<span class="" id="header_cart_items_count"></span>
						</span>
						<span class="header__loginMenuItemText header__loginCartText">Корзина</span>
					</a>

					<div class="new-header-user-box dropdown header__loginItem header__loginProfile" id="loginDropdown">
						<?php
						$user_tab_caption = "Войти";
						$user_tab_icon = '<i class="fa fa-sign-in" aria-hidden="true"></i> ';
						if (DP_User::getUserId() != 0) {
							$userProfile = DP_User::getUserProfile();
							$user_tab_caption = 'Профиль';
							$user_tab_icon = '<i class="fa fa-user" aria-hidden="true"></i> ';
						}
						?>
						<span class="dropdown-toggle header__loginMenuItem" data-toggle="dropdown">
							<a class="header__loginMenuItemLink"><?php echo $user_tab_icon; ?></a>
							<span class="header__loginMenuItemText"><?php echo $user_tab_caption; ?></span>
						</span>
						<div class="dropdown-menu dropdown-menu-right dropdown-login-box animated flipCenter" id="onDropDownProc">
							<?php
							$login_form_postfix = "header_top_tab";
							require($_SERVER["DOCUMENT_ROOT"] . "/modules/login/login_form_general.php");
							?>
						</div>
					</div>

					<div class="header__loginMenuItem header__loginTopMenu collapsed" data-toggle="collapse" data-target="#mobile-top-menu" aria-expanded="false">
						<a class="header__loginMenuItemLink" title="Меню" href="javascript:void(0)">
							<svg class="menu-box-icon svg-icon">
								<use xlink:href="/templates/assets/images/icons/icons-menu.svg#burger-h1"></use>
							</svg>
						</a>
						<span class="header__loginMenuItemText">Меню</span>
					</div>


				</div>
			</div>

			<!-- mobile top menu -->
			<div class="mobile-top-menu">
				<nav class="navbar navbar-default">
					<div class="navbar-collapse collapse" id="mobile-top-menu">
						<div class="mobile-menu-container">
							<docpart type="module" name="top_menu_catalog" />
							<docpart type="module" name="top_menu" />
						</div>
					</div>
				</nav>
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


<script src="/modules/templates/header/header_1/typing-placeholder.js?v=<?= $DP_Config->cache_version; ?>"></script>
<script>
	TypingPlaceholder.init('.header_search_form_1 .js-typing-placeholder, .header_search_form_2 .js-typing-placeholder', {
		tabs: '.header__searchTabs'
	});
</script>

<script>
	if (jQuery('#loginDropdown').length > 0) {
		jQuery('#loginDropdown').on('hide.bs.dropdown', function(event) {
			if (document.querySelector('#onDropDownProc').contains(window.event.target)) {
				event.stopImmediatePropagation()
				return false;
			}
		});
	}
</script>