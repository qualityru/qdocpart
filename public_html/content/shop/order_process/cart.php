<?php

/**
 * Страничный скрипт для корзины
 */
defined('_ASTEXE_') or die('No access');
//Для работы с пользователем
require_once($_SERVER['DOCUMENT_ROOT'] . "/content/users/dp_user.php");
require_once($_SERVER['DOCUMENT_ROOT'] . "/content/shop/order_process/cart/Cart.php");
require_once($_SERVER['DOCUMENT_ROOT'] . "/content/shop/order_process/cart/CartRecord.php");

// Текст ошибок для использования в js
$js_errors_text = array(
	"ajax_text" => "Подождите немного. Операция еще выполняется... Или обновите страницу.",
	"not_enough" => "Превышено наличие на складе. Попробуйте позже или обратитесь к менеджеру магазина.",
	"plus_count_need" => "Ошибка добавления количества. Попробуйте позже или обратитесь к менеджеру магазина.",
	"minus_count_need" => "Ошибка уменьшения количества. Попробуйте позже или обратитесь к менеджеру магазина.",
	"input_count_need" => "Ошибка изменения количества",
	"uncorrect_value" => "Введено недопустимое значение",
	"delete" => "Ошибка удаления. Попробуйте позже или обратитесь к менеджеру магазина.",
	"reprice_data" => "Данные позиции изменились. Перепроцените ее.",
	"server_err" => "Серверная ошибка. Попробуйте позже или обратитесь к менеджеру магазина."
);
$user_id = DP_User::getUserId();
$user_session = DP_User::getUserSession();
$Cart = new Cart();
if ($user_id > 0) {
	//Поля для авторизованного пользователя
	$session_id = 0;
} else {
	//Поля для НЕ авторизованного пользователя
	$session_record = DP_User::getUserSession();
	if ($session_record == false) {
		$result = array();
		$result["status"] = false;
		$result["code"] = "incorrect_session";
		$result["message"] = "Ошибка сессии";
		exit(json_encode($result));
	}
	$session_id = $session_record["id"];
}
// Выберем в массив названия складов для отображения их в фильтре по складами
$storages_query = $db_link->prepare('SELECT `id`, `short_name` AS `name` FROM `shop_storages`;');
$storages_query->execute();
$all_storages = array();
while ($storage = $storages_query->fetch()) {
	$all_storages[$storage['id']] = $storage['name'];
}
$cart_records = array(); //Список записей корзины для этого пользователя
//Получаем содержимое корзины из базы данных
$cart_records_query = $db_link->prepare('SELECT * FROM `shop_carts` WHERE `user_id` = ? AND `session_id` = ?;');
$cart_records_query->execute(array($user_id, $session_id));
while ($cart_record = $cart_records_query->fetch()) {
	$CartRecord = new CartRecord($cart_record);
	array_push($cart_records, $CartRecord);
}
//Доработка: Распределение всех позиций по магазину и складу
// $group_by_office_storage_cart_records = $Cart->groupRecordsByStorage($cart_records);
$update_url = $_SERVER['REQUEST_URI'];
$update_url = explode('?', $update_url);
$update_url = $update_url[0];


$order_link = "/shop/checkout/login_offer"; //Предложить авторизацию
//В зависимости от того, зарегистрирован ли пользователь - указываем ссылку для кнопки "Оформить заказ"
if ($user_id > 0) {
	$order_link = "/shop/checkout/how_get"; //Сразу на страницу выбора способа получения
}

//Новая страница Оформления заказа
if ($DP_Config->order_single_page_enable == '1') {
	$order_link = "/shop/create_order";
}

$cart_design_type = "cart_typeFlex";
if ($DP_Config->cart_design_type == "cart_typeTable") {
	$cart_design_type = "cart_typeTable";
}

function getCartPrintDocsButtons($db_link, $DP_Config, $user_session)
{
	$print_docs_buttons = "";
	$print_docs_query = $db_link->prepare("SELECT * FROM `shop_print_docs` WHERE `name` IN('user_cart') ORDER BY `id` ASC;");
	$print_docs_query->execute();
	while ($print_doc = $print_docs_query->fetch()) {
		$print_doc["parameters_values"] = json_decode($print_doc["parameters_values"], true);

		if (isset($DP_Config->wholesaler)) {
			$print_docs_offices_query = $db_link->prepare("SELECT * FROM `shop_offices`;");
			$print_docs_offices_query->execute();
			while ($print_docs_office = $print_docs_offices_query->fetch()) {
				$doc_query_2 = $db_link->prepare("SELECT * FROM `shop_print_docs_wholesaler` WHERE `doc_name` = ? AND `office_id` = ?;");
				$doc_query_2->execute(array($print_doc["name"], $print_docs_office['id']));
				$doc_record_2 = $doc_query_2->fetch();
				if ($doc_record_2 != false) {
					$print_doc["parameters_values"] = json_decode($doc_record_2["parameters_values"], true);

					if (! DP_User::isAdmin()) {
						if ((int)$print_doc["parameters_values"]["button_visible_for_user"] != 1) {
							continue;
						}
					}

					$print_docs_buttons = $print_docs_buttons . "<a class=\"btn btn-ar btn-primary\" style=\"margin-right:10px;\" href=\"/content/shop/print_docs/service/print.php?doc_name=" . $print_doc["name"] . "&office_id=" . $print_docs_office['id'] . "&csrf_guard_key=" . $user_session["csrf_guard_key"] . "\" target=\"_blank\"><i class=\"fa fa-print\"></i> " . $print_doc["caption"] . " " . $print_docs_office['caption'] . "</a>";
				}
			}
		} else {
			if ((int) $print_doc["parameters_values"]["button_visible_for_pages"] === 1) {
				if ($print_docs_buttons != "") {
					$print_docs_buttons = $print_docs_buttons . " ";
				}
				$print_docs_buttons = $print_docs_buttons . "<a class=\"btn btn-ar btn-primary\" href=\"/content/shop/print_docs/service/print.php?doc_name=" . $print_doc["name"] . "&csrf_guard_key=" . $user_session["csrf_guard_key"] . "\" target=\"_blank\"><i class=\"fa fa-print\"></i> " . $print_doc["caption"] . "</a>";
			}
		}
	}
	return $print_docs_buttons;
}

?>
<link rel="stylesheet" href="/content/shop/order_process/cart/cart.css?v=<?= $DP_Config->cache_version; ?>">
<script src="/content/shop/order_process/cart/cart.js?v=<?= $DP_Config->cache_version; ?>"></script>
<div id="cart_area">
	<input type="hidden" name="csrf_guard_key" id="csrf_guard_key" value="<?php echo $user_session["csrf_guard_key"]; ?>" />
	<input type="hidden" name="update_link" id="update_link" value="<?php echo $update_url; ?>" />
	<input type="hidden" name="order_link" id="order_link" value="<?php echo $order_link; ?>" />
	<?php if (!empty($cart_records)) : ?>
		<?php
		//Флаги различных блоков
		$flag_no_access_exist = false;
		$all_checked_status = $Cart->setAllCheckedStatus($cart_records);
		$all_image_exist = $Cart->setImageExistStatus($cart_records);

		$flag_checked_status = $Cart->setFlagCheckedStatus($cart_records);
		// $all_checked_user_markup = $Cart->setAllCheckedUserMarkup($cart_records);
		// $flag_no_price_update = $Cart->setFlagNoPriceUpdate($cart_records);
		// $flag_no_exist_update = $Cart->setFlagNoExistUpdate($cart_records);

		$price_total = 0;
		?>

		<div style="overflow: hidden; overflow-x: auto;">

			<?php if ($cart_design_type == "cart_typeFlex") {
				require_once($_SERVER['DOCUMENT_ROOT'] . "/content/shop/order_process/cart/cart_typeFlex.php");

			} elseif ($cart_design_type == "cart_typeTable") {
				require_once($_SERVER['DOCUMENT_ROOT'] . "/content/shop/order_process/cart/cart_typeTable.php");
			} ?>

			<?php if ($flag_no_access_exist == true) : ?>
				<p class="cart-notice cart-notice--warning"><i class="fa fa-info-circle" aria-hidden="true"></i> Некоторые позиции корзины устарели. Перед оформлением заказа выделенные позиции необходимо перезаказать - нажмите <i class="fa fa-refresh" aria-hidden="true"></i></p>
			<?php endif; ?>
			<?php /*<p class="cart-notice"><i class="fa fa-info-circle" aria-hidden="true"></i> Цена и количество может измениться. Внимательно проверьте заказ перед оформлением. Стоимость заказа в корзине указана без учета доставки.</p>*/ ?>
			<p class="cart-notice"><i class="fa fa-info-circle" aria-hidden="true"></i> Стоимость заказа в корзине указана на условиях самовывоза. Для выполнения заказа может потребоваться предоплата.</p>

			<?php $print_docs_buttons = getCartPrintDocsButtons($db_link, $DP_Config, $user_session); ?>

			<?php	if ($print_docs_buttons !== "" && (float) $price_total > 0) : ?>
				<div>
					<?php echo $print_docs_buttons; ?>
				</div>
			<?php endif; ?>

			<div class="cart-total"><span>Итого:</span> <?= $Cart->addCurrencyToPriceHtml($price_total); ?></div>

			<div class="cart-toolbar" style="text-align: right; margin-bottom: 80px;">
				<?php if($flag_checked_status) : ?>
					<a type="button" class="btn btn-ar btn-danger btn-delete-selected" onclick="deleteSelectedRecords();" title="Удалить выбранные позиции">
						<i class="fa fa-trash" aria-hidden="true"></i> Удалить выбранные
					</a>
				<?php endif; ?>
				<?php if ((float)$price_total > 0) : ?>
					<a type="button" class="btn btn-ar btn-primary" onclick="orderNext();">Оформить заказ</a>
				<?php endif; ?>
			</div>

		</div>

	<?php else : ?>
		<span>Корзина пуста</span>
	<?php endif; ?>
</div>
<?php require_once($_SERVER['DOCUMENT_ROOT'] . "/content/shop/order_process/cart/cart_garage.php"); ?>

<script>
	const js_errors_text = JSON.parse('<?php echo json_encode($js_errors_text); ?>');
</script>