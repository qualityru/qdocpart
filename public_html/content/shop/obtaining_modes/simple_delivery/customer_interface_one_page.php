<?php
defined('_ASTEXE_') or die('No access');
// Скрипт графического интерфеса покупателя. Используется на странице "Выбора способа получения товара" - frontend

$how_get = array("city"=>"", "street"=>"", "house"=>"", "block"=>"", "flat_office"=>"", "phone"=>"");

// Ранее заполненные данные доставки
if( isset($_COOKIE["how_get_simple_delivery"]) )
{
	$how_get = json_decode($_COOKIE["how_get_simple_delivery"], true);
}

$customer_phone = null;
if(isset($user_id) && $user_id > 0) {
    if(isset($user_profile) && isset($user_profile['phone']) && !empty($user_profile['phone'])) {
        $customer_phone = $user_profile['phone'];
    }
}

if(isset($how_get['phone']) && !empty($how_get['phone'])) {
    $customer_phone = $how_get['phone'];
}
?>
<style>
@media screen and (max-width: 767px) {
	.simple_delivery_table, .simple_delivery_table tbody, .simple_delivery_table tr, .simple_delivery_table th, .simple_delivery_table td{
		display:block;
		border:none !important;
		padding: 5px 0px 0px 0px !important;
	}
}
</style>

<p class="lead">Заполните данные о доставке:</p>

<table class="table simple_delivery_table">
<tr> <td>Город</td> <td><input class="form-control" id="city_input" type="text" value="<?=$how_get['city'];?>"/></td> </tr>
<tr> <td>Улица</td> <td><input class="form-control" id="street_input" type="text" value="<?=$how_get['street'];?>"/></td> </tr>
<tr> <td>Дом</td> <td><input class="form-control" id="house_input" type="text" value="<?=$how_get['house'];?>"/></td> </tr>
<tr> <td>Корпус</td> <td><input class="form-control" id="block_input" type="text" value="<?=$how_get['block'];?>"/></td> </tr>
<tr> <td>Квартира/Офис</td> <td><input class="form-control" id="flat_office_input" type="text" value="<?=$how_get['flat_office'];?>"/></td> </tr>
<tr> <td>Телефон</td> <td><input class="form-control" id="phone_input" type="text" value="<?= $customer_phone ;?>"/></td> </tr>
</table>

<script>
	function nextStep_simple_delivery() {
		//Записываем параметра способа получения в куки
		//Объект способа доставки    
		how_get.mode = current_obtaining_mode;
		how_get.city = encodeURIComponent(document.getElementById("city_input").value);
		how_get.street = encodeURIComponent(document.getElementById("street_input").value);
		how_get.house = encodeURIComponent(document.getElementById("house_input").value);
		how_get.block = encodeURIComponent(document.getElementById("block_input").value);
		how_get.flat_office = encodeURIComponent(document.getElementById("flat_office_input").value);
		how_get.phone = encodeURIComponent(document.getElementById("phone_input").value);

		if (how_get.city == "" || how_get.city == null) {
			alert("Поле Город - обязательно для заполнения");
			return false;
		}
		if (how_get.street == "" || how_get.street == null) {
			alert("Поле Улица - обязательно для заполнения");
			return false;
		}
		if (how_get.house == "" || how_get.house == null) {
			alert("Поле Дом - обязательно для заполнения");
			return false;
		}

		//Запишем данные о доставке для отображения при следующем оформлении заказа
		let date = new Date(new Date().getTime() + 15552000 * 1000);
		document.cookie = "how_get_simple_delivery="+JSON.stringify(how_get)+"; path=/; expires=" + date.toUTCString();

		return true;
	}
</script>