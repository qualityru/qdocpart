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

if (!(isset($request_object["api_key"]) && !empty($request_object["api_key"]))) {
	throw new Exception("Отсутствует API Ключ для подключения к поставщику.");
}

/*****Учетные данные*****/
$api_key = $request_object["api_key"];
/*****Учетные данные*****/

$headers = [
	"X-API-KEY: " . $api_key,
];

switch ($request_object['action']) {
	case 'get_data':
		try {
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, "https://api.moskvorechie.ru/v1/profile");
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
			curl_setopt($ch, CURLOPT_HEADER, 0);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			$response = curl_exec($ch);

			$response = json_decode($response, true);

			if (empty($response["data"])) {
				throw new Exception("Ошибка получения данных профиля");
			}
		} catch (Exception $e) {
			$result['status'] = false;
			$result['message'] = "Ошибка: " . $e->getMessage();
		}

		//Формируем ответ для вывода
		if ($response['data']) {
			$connection_options = isset($request_object["connection_options"]) ? $request_object["connection_options"] : array();

			$result['html'] = "<div class=\"hpanel\">
        		<div class=\"panel-heading hbuilt\">
        			Настройки Москворечье Личный кабинет
        		</div>
        		<div class=\"panel-body\">";

			$kontragents = array();
			$delivery_terms = array();
			$payment_terms = array();

			if (!empty($response["data"]["order_settings"]["kontragents"])) {
				$kontragents = $response["data"]["order_settings"]["kontragents"];
			}

			if (!empty($response["data"]["delivery_terms"])) {
				$delivery_terms = $response["data"]["delivery_terms"];
			}

			if (!empty($response["data"]["payment_terms"])) {
				$payment_terms = $response["data"]["payment_terms"];
			}

			if (!empty($kontragents)) {
				foreach ($kontragents as $kontragent) {
					if (empty($kontragent["agreements"])) {
						continue;
					}

					$agreements = $kontragent["agreements"];
					$delivery_addresses = $kontragent["delivery_addresses"];
				}

				$result['html'] .= "<div class=\"form-group\">
                                <label class=\"col-lg-6 control-label\">Договор</label>
                                <div class=\"col-lg-6\">
                                     <select class=\"form-control\" id=\"agreement_id\">
                                        <option value=\"\">Не выбран</option>";

				foreach ($agreements as $agreement) {
					$agreement_terms = $agreement["agreement_terms"];
					foreach ($agreement_terms as $agreement_term) {
						$agreement_id = $agreement_term["term"]["id"];
						$term_title = $agreement_term["term"]["term_title"];
						$agreement_number = $agreement["number"];
						$agreement_organization = $agreement["organization"]["short_name"];

						$is_selected = false;
						if (!empty($connection_options) && isset($connection_options['agreement_id']) && $connection_options['agreement_id'] == $agreement_id) $is_selected = true;

						$selected = $is_selected ? 'selected' : '';
						$result['html'] .= "<option value=\"" . $agreement_id . "\" " . $selected . ">" . $term_title . ", Договор № " . $agreement_number . ", " . $agreement_organization . "</option>";
					}
				}

				$result['html'] .= "</select>
                        </div>
                    </div>
                    <div class=\"hr-line-dashed col-lg-12\"></div>";

				$result['html'] .= "<div class=\"form-group\">
                                <label class=\"col-lg-6 control-label\">Адрес</label>
                                <div class=\"col-lg-6\">
                                     <select class=\"form-control\" id=\"delivery_addresses_id\">
                                        <option value=\"\">Не выбран</option>";

				foreach ($delivery_addresses as $delivery_item) {
					$delivery_id = $delivery_item["id"];
					$delivery_address = $delivery_item["address"];

					$is_selected = false;
					if (!empty($connection_options) && isset($connection_options['delivery_addresses_id']) && $connection_options['delivery_addresses_id'] == $delivery_id) $is_selected = true;

					$selected = $is_selected ? 'selected' : '';
					$result['html'] .= "<option value=\"" . $delivery_id . "\" " . $selected . ">" . $delivery_address . "</option>";
				}

				$result['html'] .= "</select>
                        </div>
                    </div>
                    <div class=\"hr-line-dashed col-lg-12\"></div>";

				$result['html'] .= "<div class=\"form-group\">
                            <label class=\"col-lg-6 control-label\">Способ доставки</label>
                            <div class=\"col-lg-6\">
                                    <select class=\"form-control\" id=\"delivery_term_id\">
                                    <option value=\"\">Не выбран</option>";

				foreach ($delivery_terms as $delivery_term) {
					$delivery_term_id = $delivery_term["id"];
					$delivery_term_name = $delivery_term["name"];

					$is_selected = false;
					if (!empty($connection_options) && isset($connection_options['delivery_term_id']) && $connection_options['delivery_term_id'] == $delivery_term_id) $is_selected = true;

					$selected = $is_selected ? 'selected' : '';
					$result['html'] .= "<option value=\"" . $delivery_term_id . "\" " . $selected . ">" . $delivery_term_name . "</option>";
				}

				$result['html'] .= "</select>
                        </div>
                    </div>
                    <div class=\"hr-line-dashed col-lg-12\"></div>";

				$result['html'] .= "<div class=\"form-group\">
                    <label class=\"col-lg-6 control-label\">Способ оплаты</label>
                    <div class=\"col-lg-6\">
                            <select class=\"form-control\" id=\"payment_term_id\">
                            <option value=\"\">Не выбран</option>";

				foreach ($payment_terms as $payment_term) {
					$payment_term_id = $payment_term["id"];
					$payment_term_name = $payment_term["name"];

					$is_selected = false;
					if (!empty($connection_options) && isset($connection_options['payment_term_id']) && $connection_options['payment_term_id'] == $payment_term_id) $is_selected = true;

					$selected = $is_selected ? 'selected' : '';
					$result['html'] .= "<option value=\"" . $payment_term_id . "\" " . $selected . ">" . $payment_term_name . "</option>";
				}

				$result['html'] .= "</select>
                        </div>
                    </div>
                    <div class=\"hr-line-dashed col-lg-12\"></div>";
			}
		} else {
			$result['html'] = "<div class=\"hpanel\">
        		<div class=\"panel-heading hbuilt\">
        			Настройки Москворечье Личный кабинет
        		</div>
        		<div class=\"panel-body\"><div class=\"alert alert-danger\">" . $result['message'] . "</div></div>
        	</div>";
		}

		break;
	case 'get_statuses':
		try {
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, "https://api.moskvorechie.ru/v1/orders/statuses");
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0); // отключение сертификата
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); // отключение сертификата
			curl_setopt($ch, CURLOPT_HEADER, 0);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			$response = curl_exec($ch);

			$response = json_decode($response, true);

			if (empty($response["data"])) {
				throw new Exception("Ошибка получения статусов");
			}
		} catch (Exception $e) //Не можем создать клиент SOAP
		{
			$result['status'] = false;
			$result['message'] = "Ошибка: " . $e->getMessage();
		}

		//Формируем ответ для вывода
		if (!empty($response['data']["orders_items_statuses"])) {

			$statuses = $response['data']["orders_items_statuses"];

			$result['html'] = "<div class=\"hpanel panel-collapse\">
            		<div class=\"panel-heading hbuilt\">
            			Статусы поставщика Москворечье
            			<div class=\"panel-tools\"><a class=\"showhide\"><i class=\"fa fa-chevron-down\" style=\"color:#000;\"></i></a></div>
            		</div>
            		<div class=\"panel-body\" style=\"display: none;\">
            		    <table class=\"table\" style=\"\"><tbody>
            		        <tr>
            		            <td style=\"font-weight: 600;\">Наименование статуса</td>
            		            <td style=\"font-weight: 600;\">Код статуса</td>
            		        </tr>";

			foreach ($statuses as $status) {

				$result['html'] .= "<tr>
                            		            <td style=\"\">" . $status['name'] . "</td>
                            		            <td style=\"\">" . $status['status_code'] . "</td>
                            		        </tr>";
			}

			$result['html'] .= "</tbody></table></div></div>";
		} else {
			$result['html'] = "<div class=\"hpanel\">
            		<div class=\"panel-heading hbuilt\">
            			Статусы Москворечье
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
