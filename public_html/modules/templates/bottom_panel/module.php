<?php

//Маска ввода телефона
require_once($_SERVER["DOCUMENT_ROOT"] . "/lib/inputmask/phone_mask.php");

//Для работы с пользователем
require_once($_SERVER['DOCUMENT_ROOT'] . "/content/users/dp_user.php");
$user_session = DP_User::getUserSession();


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
 * show_panel (bool)
 * show_on_mobile (bool)
 * panel_icons (array)
 * 
 */

//Для шаблона должна быть создана папка с таким же названием и внутри должен быть index.php файл
$template = (!empty($module_data['template']) && file_exists($_SERVER["DOCUMENT_ROOT"] . "/modules/templates/bottom_panel/" .$module_data['template']. "/index.php")) ? $module_data['template'] : 'new_25';
$show_panel = $module_data['show_panel'];
$show_on_mobile = $module_data['show_on_mobile'];
$panel_icons = $module_data['panel_icons'];

$is_show_on_mobile_class = $show_on_mobile ? 'visible-onMobile' : '';

?>

<?php
		//Блок для тестовых версий (настройки)
		$link_module_bottom_panel = "/" . $DP_Config->backend_dir . "/modules/module?module_id=";
		$module_panel_id = '77';
	
		$SQL_panel_module = "SELECT * FROM `modules` WHERE `name` = ?;";
		$query_panel_module = $db_link->prepare($SQL_panel_module);
		$query_panel_module->execute(array('bottom_panel'));
		$panel_module = $query_panel_module->fetch();
	
		if (!empty($panel_module['id'])) {
			$module_panel_id = $panel_module['id'];
		}
	
		$link_module_bottom_panel .= $module_panel_id;
	
	?>

<?php
	//Подключение встроенного слайдера с редактором из ПУ
	if($show_panel) require_once($_SERVER["DOCUMENT_ROOT"] . "/modules/templates/bottom_panel/" .$template. "/index.php");
?>

<script>
	// возвращает cookie с именем name, если есть, если нет, то undefined
	function getCookieForBPanel(name) {
		var matches = document.cookie.match(new RegExp(
			"(?:^|; )" + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + "=([^;]*)"
		));
		return matches ? decodeURIComponent(matches[1]) : undefined;
	}
	//--------------------------------------------
	//--------------------------------------------
	//Функция отображения количества товаров в сравнении
	function compareReview() {
		//Получаем уже добавленные товары
		var compare = getCookieForBPanel('compare');
		if (compare == undefined) {
			compare = new Array();
		} else {
			compare = JSON.parse(compare);
		}

		if (document.getElementById("compare_count")) {
			if (compare.length == 0) {
				document.getElementById("compare_count").setAttribute("class", "badge badge-default badge-round ");
			} else {
				document.getElementById("compare_count").setAttribute("class", "badge badge-primary badge-round ");
			}

			document.getElementById("compare_count").innerHTML = compare.length;
		}

		if (document.getElementById("header_compare_count")) {
			document.getElementById("header_compare_count").innerHTML = compare.length;

			if (compare.length == 0) {
				document.getElementById("header_compare_count").setAttribute("class", "hidden badge badge-default badge-round "); //Указатель количества
			} else {
				document.getElementById("header_compare_count").setAttribute("class", "badge badge-primary badge-round"); //Указатель количества
			}
		}
	}
	//--------------------------------------------
	//Функция добавления в сравнения
	function addToCompare(product_id, link) {
		//Получаем уже добавленные закладки
		var compare = getCookieForBPanel('compare');
		if (compare == undefined) {
			compare = new Array();
		} else {
			compare = JSON.parse(compare);
		}

		compare.push(product_id); //Добавляем в сравнения

		//Устанавливаем cookie (на полгода)
		var date = new Date(new Date().getTime() + 15552000 * 1000);
		document.cookie = "compare=" + JSON.stringify(compare) + "; path=/; expires=" + date.toUTCString();

		compareReview(); //Переотображаем указатель сравнений

		showAdded_compare(); //Показываем лэйбл "Добавлено"

		//Обрабытываем вызывающую ссылку
		link.innerHTML = "<i class=\"glyphicon glyphicon-duplicate\"></i> <span>В сравнениях</span>";
		link.setAttribute("onclick", "location = '/shop/sravneniya'; ");
		link.setAttribute("title", "На страницу сравненения товаров");
		link.blur();
	}
	//--------------------------------------------
	//Удалить товар из сравнений
	function removeCompare(product_id, link) {
		//Получаем уже добавленные товары
		var compare = getCookieForBPanel('compare');
		compare = JSON.parse(compare);

		//Удаляем элемент массива
		for (var i = 0; i < compare.length; i++) {
			if (compare[i] == product_id) {
				compare.splice(i, 1);
				break;
			}
		}


		//Устанавливаем cookie (на полгода)
		var date = new Date(new Date().getTime() + 15552000 * 1000);
		document.cookie = "compare=" + JSON.stringify(compare) + "; path=/; expires=" + date.toUTCString();

		compareReview(); //Переотображаем указатель


		//Удаляем объект товара из локальных переменных на странице сравнений
		for (var i = 0; i < products_objects.length; i++) {
			if (parseInt(products_objects[i].id) == parseInt(product_id)) {
				products_objects.splice(i, 1);
				break;
			}
		}


		//Если сравнений не осталось
		if (compare.length == 0 && document.getElementById("work_area")) {
			document.getElementById("work_area").innerHTML = "<p>Здесь Вы можете сравнивать товары по различным свойствам. Чтобы добавлять сюда товары для сравнения, нажимайте ссылку \"В сравнения\" рядом с блоками товаров в каталоге</p><p>Список товаров для сравнения пока пуст</p>";

			return;
		}


		allReview();
	}
	//--------------------------------------------
	//Функция показа лэйбла "Добавлено"
	function showAdded_compare() {
		if (document.getElementById("mark_compare_popup_added")) {
			document.getElementById("mark_compare_popup_added").setAttribute("class", "badge-primary badge-round panel-primary");

			setTimeout(function() {
				hideAdded_compare();
			}, 5000);
		}
	}
	//--------------------------------------------
	//Функция скрытия лэйбла "Добавлено"
	function hideAdded_compare() {
		if (document.getElementById("mark_compare_popup_added")) {
			document.getElementById("mark_compare_popup_added").setAttribute("class", "badge-primary badge-round panel-primary hidden");
		}
	}
	//--------------------------------------------
	//--------------------------------------------
	//Функция отображения количества закладок
	function bookmarksReview() {
		//Получаем уже добавленные закладки
		var bookmarks = getCookieForBPanel('bookmarks');
		if (bookmarks == undefined) {
			bookmarks = new Array();
		} else {
			bookmarks = JSON.parse(bookmarks);
		}

		if (document.getElementById("bookmarks_count")) {
			if (bookmarks.length == 0) {
				document.getElementById("bookmarks_count").setAttribute("class", "badge badge-default badge-round ");
			} else {
				document.getElementById("bookmarks_count").setAttribute("class", "badge badge-primary badge-round ");
			}

			document.getElementById("bookmarks_count").innerHTML = bookmarks.length;
		}

		if (document.getElementById("header_bookmarks_count")) {
			document.getElementById("header_bookmarks_count").innerHTML = bookmarks.length;

			if (bookmarks.length == 0) {
				document.getElementById("header_bookmarks_count").setAttribute("class", "hidden badge badge-default badge-round "); //Указатель количества
			} else {
				document.getElementById("header_bookmarks_count").setAttribute("class", "badge badge-primary badge-round"); //Указатель количества
			}
		}
	}
	//--------------------------------------------
	//Функция добавления в закладки
	function addToBookmarks(product_id, link) {
		//Получаем уже добавленные закладки
		var bookmarks = getCookieForBPanel('bookmarks');
		if (bookmarks == undefined) {
			bookmarks = new Array();
		} else {
			bookmarks = JSON.parse(bookmarks);
		}

		bookmarks.push(product_id); //Добавляем закладку

		//Устанавливаем cookie (на полгода)
		var date = new Date(new Date().getTime() + 15552000 * 1000);
		document.cookie = "bookmarks=" + JSON.stringify(bookmarks) + "; path=/; expires=" + date.toUTCString();

		bookmarksReview(); //Переотображаем указатель закладок

		showAdded_bookmarks(); //Показываем лэйбл "Добавлено"

		//Обрабытываем вызывающую ссылку
		link.innerHTML = "<i class=\"fa fa-bookmark\"></i> <span>В закладках</span>";
		link.setAttribute("onclick", "location = '/shop/zakladki'; ");
		link.setAttribute("title", "Перейти в закладки");
		link.blur();
	}
	//--------------------------------------------
	//Удалить закладку
	function removeBookmark(product_id, link) {
		//Получаем уже добавленные закладки
		var bookmarks = getCookieForBPanel('bookmarks');
		bookmarks = JSON.parse(bookmarks);

		//Удаляем элемент массива
		for (var i = 0; i < bookmarks.length; i++) {
			if (bookmarks[i] == product_id) {
				bookmarks.splice(i, 1);
				break;
			}
		}


		//Устанавливаем cookie (на полгода)
		var date = new Date(new Date().getTime() + 15552000 * 1000);
		document.cookie = "bookmarks=" + JSON.stringify(bookmarks) + "; path=/; expires=" + date.toUTCString();

		bookmarksReview(); //Переотображаем указатель закладок


		//Удаляем сам блок товара
		var area = link.parentNode.parentNode.parentNode;
		area.removeChild(link.parentNode.parentNode);

		//Если закладок не осталось
		if (bookmarks.length == 0) {
			area.innerHTML = "<p>Чтобы добавлять сюда закладки, нажимайте ссылку \"В закладки\" рядом с блоками товаров в каталоге</p><p>Список Ваших закладок пока пуст</p>";

			if (document.getElementById("products_area_turning")) {
				document.getElementById("products_area_turning").innerHTML = "";
			}
		}
	}
	//--------------------------------------------
	//Функция показа лэйбла "Добавлено"
	function showAdded_bookmarks() {
		if (document.getElementById("mark_bookmarks_popup_added")) {
			document.getElementById("mark_bookmarks_popup_added").setAttribute("class", "badge-primary badge-round panel-primary");

			setTimeout(function() {
				hideAdded_bookmarks();
			}, 5000);
		}
	}
	//--------------------------------------------
	//Функция скрытия лэйбла "Добавлено"
	function hideAdded_bookmarks() {
		if (document.getElementById("mark_bookmarks_popup_added")) {
			document.getElementById("mark_bookmarks_popup_added").setAttribute("class", "badge-primary badge-round panel-primary hidden");
		}
	}
	//--------------------------------------------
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
			document.getElementById("mark_popup_added").setAttribute("class", "badge-primary panel-primary badge-round");

			setTimeout(function() {
				hideAdded();
			}, 5000);
		}
	}
	//Функция скрытия лэйбла "Добавлено"
	function hideAdded() {
		if (document.getElementById("mark_popup_added")) {
			document.getElementById("mark_popup_added").setAttribute("class", "badge-primary badge-round panel-primary hidden");
		}
	}
	<?php
	if (isset($_COOKIE["session"])) {
	?>
		bookmarksReview(); //После загрузки страницы указываем количество закладок
		compareReview(); //После загрузки страницы указываем количество товаров в сравнениях
		updateCartInfo(); //После загрузки страницы обновляем модуль корзины
	<?php
	}
	?>
</script>