<?php

/**
 * Скрипт для обработки данных в личном кабинете Автоевро
 */
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING); //Предотвратить вывод сообщений об ошибках

$result = array(
    'status'  => true,
    'message' => '',
    'html'    => '',
    'data'    => array()
);

//Получаем данные
$request_object = json_decode($_POST['request_object'], true);

if (!(isset($request_object["login"]) && !empty($request_object["password"]))) {
    throw new Exception("Отсутствует логин или пароль для подключения к поставщику.");
}

/*****Учетные данные*****/
$login = $request_object["login"];
$password = $request_object["password"];
/*****Учетные данные*****/

//Заголовки
$headers = array(
    "Accept: application/json",
    "Content-Type: application/json"
);

switch ($request_object['action']) {
    case 'get_data':
        try {
            //Авторизация
            $url = "https://api.motexc.by/api/v1/Auth/login";

            $postdata = array(
                "login" => $login,
                "password" => $password,
            );

            // Получаем токен
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_HTTPHEADER, 0);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            $curl_result = curl_exec($ch);
            $curl_result = json_decode($curl_result, true);
            curl_close($ch);

            $token = isset($curl_result["response"]["token"]) ? $curl_result["response"]["token"] : "";

            if ($token == "") {
                throw new Exception("Ошибка авторизации");
            }

            //Получение данных
            $url = "https://api.motexc.by/api/v1/Users/GetUserDeliveryAddresses";

            $headers[] = "Authorization: Bearer " . $token;

            // Получаем токен
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_HTTPHEADER, 0);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            $curl_result = curl_exec($ch);
            $curl_result = json_decode($curl_result, true);
            curl_close($ch);

            if ($curl_result["status"] != 200) {
                throw new Exception("Ошибка при получении данных о доставке");
            }

            $response = $curl_result["response"];
        } catch (Exception $e) {
            $result['status'] = false;
            $result['message'] = "Ошибка: " . $e->getMessage();
        }

        //Формируем ответ для вывода
        if ($response['deliveryAddresses']) {
            $connection_options = isset($request_object["connection_options"]) ? $request_object["connection_options"] : array();

            $result['html'] = "<div class=\"hpanel\">
        		<div class=\"panel-heading hbuilt\">
        			Настройки Motexc Личный кабинет
        		</div>
        		<div class=\"panel-body\">";

            $delivery_addresses = $response['deliveryAddresses'];

            $result['html'] .= "<div class=\"form-group\">
                                <label class=\"col-lg-6 control-label\">Адрес доставки</label>
                                <div class=\"col-lg-6\">
                                     <select class=\"form-control\" id=\"delivery_address_code\">
                                        <option value=\"\">Не выбран</option>";

            foreach ($delivery_addresses as $delivery_item) {
                $delivery_code = $delivery_item["code"];
                $delivery_address = $delivery_item["address"];

                $is_selected = false;
                if (!empty($connection_options) && isset($connection_options['delivery_address_code']) && $connection_options['delivery_address_code'] == $delivery_code) $is_selected = true;

                $selected = $is_selected ? 'selected' : '';
                $result['html'] .= "<option value=\"" . $delivery_code . "\" " . $selected . ">" . $delivery_address . "</option>";
            }

            $result['html'] .= "</select>
                        </div>
                    </div>
                    <div class=\"hr-line-dashed col-lg-12\"></div>";

            //Чекбокс - самовывоз
            $in_store_pickup = false;
            if(!empty($connection_options) && isset($connection_options['in_store_pickup'])) $in_store_pickup = $connection_options['in_store_pickup'];

            $checked = $in_store_pickup ? "checked" : "";
            $result['html'] .= "<div class=\"form-group\">
                            <label class=\"col-lg-6 control-label\">Cамовывоз (если не выбран, используется доставка по адресу)</label>
                            <div class=\"col-lg-6\">
                                <input class=\"form-control\" type=\"checkbox\" id=\"in_store_pickup\" $checked />
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";
        } else {
            $result['html'] = "<div class=\"hpanel\">
        		<div class=\"panel-heading hbuilt\">
        			Настройки Motexc Личный кабинет
        		</div>
        		<div class=\"panel-body\"><div class=\"alert alert-danger\">" . $result['message'] . "</div></div>
        	</div>";
        }

        break;
    default:
        $result['status'] = false;
        $result['message'] = 'Неизвестное действие';
}

exit(json_encode($result));
