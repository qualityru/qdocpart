<?php

/**
 * Скрипт для обработки данных в личном кабинете ТИСС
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

switch ($request_object['action']) {
	case 'get_data':
		try {
			if (!(isset($request_object["api_key"]) && !empty($request_object["api_key"]))) {
				throw new Exception("Отсутствует Ключ API для подключения к ТИСС.");
			}

			/*****Учетные данные*****/
			$api_key = $request_object["api_key"];
			/*****Учетные данные*****/

			//1. ЗАПРОС НА ПОЛУЧЕНИЕ СПИСКА ДОСТУПНЫХ ОРГАНИЗАЦИЙ
			$curl = curl_init();
			curl_setopt($curl, CURLOPT_URL, "https://api.tiss.ru/external/v1/legal-organizations");
			curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
			//Авторизация
			$headers = array(
				'X-External-Api-Key: ' . $api_key,
				'Content-Type: application/json',
				'Accept: application/json'
			);
			curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
			$curl_result = curl_exec($curl);
			curl_close($curl);

			if (!isset($curl_result['errors']) && !isset($curl_result['messages']) && $curl_result != "Request limit. Try after 20 sec") {
				$result['data']['organizations'] = json_decode($curl_result, true);

				// Если есть организация в запросе
				$organization_id = "";
				$contract_id = "";
				$outlet_id = "";

				$connection_options = isset($request_object["connection_options"]) ? $request_object["connection_options"] : array();
				if (!empty($connection_options) && isset($connection_options['organization_id'])) {
					$organization_id = $connection_options['organization_id'];
				}
				if (!empty($request_object["organization_id"])) {
					$organization_id = $request_object["organization_id"];
				}

				if (!empty($connection_options) && isset($connection_options['contract_id'])) {
					$contract_id = $connection_options['contract_id'];
				}

				if (!empty($request_object["contract_id"])) {
					$contract_id = $request_object["contract_id"];
				}

				if (!empty($connection_options) && isset($connection_options['outlet_id'])) {
					$outlet_id = $connection_options['outlet_id'];
				}

				if (!empty($request_object["outlet_id"])) {
					$outlet_id = $request_object["outlet_id"];
				}

				if (!empty($organization_id)) {
					//2. ЗАПРОС НА ПОЛУЧЕНИЕ СПИСКА ДОСТУПНЫХ ДОГОВОРОВ
					$curl = curl_init();
					curl_setopt($curl, CURLOPT_URL, "https://api.tiss.ru/external/v1/contracts?legalOrganizationId=" . $organization_id);
					curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
					//Авторизация
					$headers = array(
						'X-External-Api-Key: ' . $api_key,
						'Content-Type: application/json',
						'Accept: application/json'
					);
					curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

					$curl_result = curl_exec($curl);
					curl_close($curl);

					if (!isset($curl_result['errors']) && !isset($curl_result['messages'])) {
						$result['data']['contracts'] = json_decode($curl_result, true);
					} else {
						throw new Exception("Ошибка получения списка договоров");
					}

					if (!empty($contract_id)) {
						//3. ЗАПРОС НА ПОЛУЧЕНИЕ СПИСКА ДОСТУПНЫХ СКЛАДОВ
						$curl = curl_init();
						curl_setopt($curl, CURLOPT_URL, "https://api.tiss.ru/external/v1/outlets?contractId=" . $contract_id);
						curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
						//Авторизация
						$headers = array(
							'X-External-Api-Key: ' . $api_key,
							'Content-Type: application/json',
							'Accept: application/json'
						);
						curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

						$curl_result = curl_exec($curl);
						curl_close($curl);

						$curl_result = json_decode($curl_result, true);
						if (!isset($curl_result['errors']) && !isset($curl_result['messages'])) {
							$result['data']['outlets'] = $curl_result;
						} else {
							throw new Exception("Ошибка получения списка торговых точек");
						}
					}

					if (!empty($outlet_id)) {
						//3. ЗАПРОС НА ПОЛУЧЕНИЕ СПИСКА ДОСТУПНЫХ СКЛАДОВ
						$curl = curl_init();
						curl_setopt($curl, CURLOPT_URL, "https://api.tiss.ru/external/v1/users/profile/warehouses/" . $outlet_id);
						curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
						//Авторизация
						$headers = array(
							'X-External-Api-Key: ' . $api_key,
							'Content-Type: application/json',
							'Accept: application/json'
						);
						curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

						$curl_result = curl_exec($curl);
						curl_close($curl);

						$curl_result = json_decode($curl_result, true);
						if (!isset($curl_result['errors']) && !isset($curl_result['messages'])) {
							$result['data']['warehouses'] = $curl_result;
						} else {
							throw new Exception("Ошибка получения списка складов");
						}
					}
				}
			} else {
				throw new Exception("Ошибка получения списка организаций");
			}
		} catch (Exception $e) {
			$result['status'] = false;
			$result['message'] = $e->getMessage();
		}

		// $result['html'] = "<pre>" . print_r($result['data'], true) . "</pre>";
		// $result['html'] = "<pre>" . print_r($connection_options, true) . "</pre>";
		// $result['html'] = "<pre>" . print_r($request_object, true) . "</pre>";



		//Формируем ответ для вывода
		if ($result['status']) {

			$connection_options = isset($request_object["connection_options"]) ? $request_object["connection_options"] : array();

			$result['html'] .= "<div class=\"hpanel\">
                <div class=\"panel-heading hbuilt\">
                    Настройки ТИСС Личный кабинет
                </div>
                <div class=\"panel-body\">";

			if (!empty($result['data']['organizations'])) {

				$organizations = $result['data']['organizations'];

				if (!empty($organizations['items'])) {
					$result['html'] .= "<div class=\"form-group\">
                        <label class=\"col-lg-6 control-label\">Организация</label>
                        <div class=\"col-lg-6\">
                        <select class=\"form-control dynamic_add_input\" id=\"organization_id\">
                        <option value=\"0\">Выберите организацию</option>";

					foreach ($organizations['items'] as $organizations_item) {
						$is_selected = false;
						$organization_name = $organizations_item['name'];
						$organization_tin = $organizations_item['tin'];
						$organization_kpp = $organizations_item['kpp'];

						if (!empty($organization_id) && $organization_id == $organizations_item['id']) $is_selected = true;
						$selected = $is_selected ? 'selected' : '';
						$result['html'] .= "<option value=\"" . $organizations_item["id"] . "\" " . $selected . ">" . $organization_name . " ИНН: " . $organization_tin . " КПП: " . $organization_kpp . "</option>";
					}

					$result['html'] .= "</select>
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";
				}
			} else {
				$result['html'] .= "<div class=\"form-group\" style=\"display: none;\">
                    <label class=\"col-lg-6 control-label\">Организация</label>
                    <div class=\"col-lg-6\">
                    <select class=\"form-control dynamic_add_input\" id=\"organization_id\">";
				$result['html'] .= "</select>
                            </div>
                        </div>";
			}


			if (!empty($result['data']['contracts'])) {
				$contracts = $result['data']['contracts'];
				if (!empty($contracts)) {
					$result['html'] .= "<div class=\"form-group\">
                        <label class=\"col-lg-6 control-label\">Договор</label>
                        <div class=\"col-lg-6\">
                        <select class=\"form-control dynamic_add_input\" id=\"contract_id\">
                        <option value=\"0\">Выберите договор</option>";

					foreach ($contracts as $contracts_item) {
						$is_selected = false;
						$contract_name = $contracts_item['name'];

						if (!empty($contract_id) && $contract_id == $contracts_item['id']) $is_selected = true;
						$selected = $is_selected ? 'selected' : '';
						$result['html'] .= "<option value=\"" . $contracts_item["id"] . "\" " . $selected . ">" . $contract_name . "</option>";
					}

					$result['html'] .= "</select>
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";
				}
			} else {
				$result['html'] .= "<div class=\"form-group\" style=\"display: none;\">
                    <label class=\"col-lg-6 control-label\">Договор</label>
                    <div class=\"col-lg-6\">
                    <select class=\"form-control dynamic_add_input\" id=\"contract_id\">";
				$result['html'] .= "</select>
                            </div>
                        </div>";
			}

			if (!empty($result['data']['outlets'])) {
				$outlets = $result['data']['outlets'];
				if (!empty($outlets)) {
					$result['html'] .= "<div class=\"form-group\">
                        <label class=\"col-lg-6 control-label\">Торговая точка</label>
                        <div class=\"col-lg-6\">
            
                        <select class=\"form-control dynamic_add_input\" id=\"outlet_id\">
                        <option value=\"0\">Выберите торговую точку</option>";

					foreach ($outlets as $outlets_item) {
						$is_selected = false;

						if (!empty($outlet_id) && $outlet_id == $outlets_item['id']) $is_selected = true;
						$selected = $is_selected ? 'selected' : '';
						$result['html'] .= "<option value=\"" . $outlets_item["id"] . "\" " . $selected . ">" . $outlets_item["address"] . "</option>";
					}

					$result['html'] .= "</select>
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";
				}
			} else {
				$result['html'] .= "<div class=\"form-group\" style=\"display: none;\">
                    <label class=\"col-lg-6 control-label\">Торговая точка</label>
                    <div class=\"col-lg-6\">
                    <select class=\"form-control dynamic_add_input\" id=\"outlet_id\">";
				$result['html'] .= "</select>
                            </div>
                        </div>";
			}

			if (!empty($result['data']['warehouses'])) {
				$warehouses = $result['data']['warehouses'];
				if (!empty($warehouses)) {
					$result['html'] .= "<div class=\"form-group\">
                        <label class=\"col-lg-6 control-label\">Склад</label>
                        <div class=\"col-lg-6\">
            
                        <select class=\"form-control\" id=\"warehouse_id\">
                        <option value=\"0\">Выберите склад</option>";

					foreach ($warehouses as $warehouses_item) {
						$is_selected = false;

						if (!empty($connection_options['warehouse_id']) && $connection_options['warehouse_id'] == $warehouses_item['id']) $is_selected = true;
						$selected = $is_selected ? 'selected' : '';
						$result['html'] .= "<option value=\"" . $warehouses_item["id"] . "\" " . $selected . ">" . $warehouses_item["address"] . "</option>";
					}

					$result['html'] .= "</select>
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";
				}
			} else {
				$result['html'] .= "<div class=\"form-group\" style=\"display: none;\">
                    <label class=\"col-lg-6 control-label\">Склад</label>
                    <div class=\"col-lg-6\">
                    <select class=\"form-control \" id=\"warehouse_id\">";
				$result['html'] .= "</select>
                            </div>
                        </div>";
			}

			//Форма оплаты
			$delivery_types = [
				[
					"id" => 1,
					"name" => "Самовывоз"
				],
				[
					"id" => 2,
					"name" => "Доставка до торговой точки"
				],
				[
					"id" => 4,
					"name" => "Доставка до клиента"
				]
			];

			$result['html'] .= "<div class=\"form-group\">
                                <label class=\"col-lg-6 control-label\">Тип доставки</label>
                                <div class=\"col-lg-6\">
                                     <select class=\"form-control\" id=\"delivery_type\">

                                        <option value=\"\">Не выбран</option>";
			foreach ($delivery_types as $delivery_item) {
				$delivery_item_name = $delivery_item["name"];
				$is_selected = false;
				if (!empty($connection_options) && isset($connection_options['delivery_type']) && $connection_options['delivery_type'] == $delivery_item["id"]) $is_selected = true;
				$selected = $is_selected ? 'selected' : '';
				$result['html'] .= "<option value=\"" . $delivery_item["id"] . "\" " . $selected . ">" . $delivery_item_name . "</option>";
			}

			$result['html'] .= "</select>
                    </div>
                </div>
                <div class=\"hr-line-dashed col-lg-12\"></div>";

			//Номер телефона покупателя
			$phone_number = '';
			if (!empty($connection_options) && isset($connection_options['phone_number'])) $phone = $connection_options['phone_number'];

			$result['html'] .= "<div class=\"form-group\">
                            <label class=\"col-lg-6 control-label\">Номер телефона покупателя</label>
                            <div class=\"col-lg-6\">
                                <input class=\"form-control\" type=\"text\" id=\"phone_number\" value=\"" . $phone . "\" />
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";

			//Комментарий к заказу
			$comment = '';
			if (!empty($connection_options) && isset($connection_options['comment'])) $comment = $connection_options['comment'];

			$result['html'] .= "<div class=\"form-group\">
                            <label class=\"col-lg-6 control-label\">Комментарий к заказу (необяз.)</label>
                            <div class=\"col-lg-6\">
                                <input class=\"form-control\" type=\"text\" id=\"comment\" value=\"" . $comment . "\" />
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";

			//Экспресс доставка
			$express_delivery = false;
			if (!empty($connection_options) && isset($connection_options['express_delivery'])) $express_delivery = $connection_options['express_delivery'];

			$checked = $express_delivery ? "checked" : "";
			$result['html'] .= "<div class=\"form-group\">
                            <label class=\"col-lg-6 control-label\">Экспресс доставка</label>
                            <div class=\"col-lg-6\">
                                <input class=\"form-control\" type=\"checkbox\" id=\"express_delivery\" $checked />
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";

			//Не объединять заказы с другими заказами
			$not_group_reserves = false;
			if (!empty($connection_options) && isset($connection_options['not_group_reserves'])) $not_group_reserves = $connection_options['not_group_reserves'];

			$checked = $not_group_reserves ? "checked" : "";
			$result['html'] .= "<div class=\"form-group\">
                            <label class=\"col-lg-6 control-label\">Не объединять заказы с другими </label>
                            <div class=\"col-lg-6\">
                                <input class=\"form-control\" type=\"checkbox\" id=\"not_group_reserves\" $checked />
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";

			//Единовременная доставка
			$one_time_delivery = false;
			if (!empty($connection_options) && isset($connection_options['one_time_delivery'])) $one_time_delivery = $connection_options['not_group_reserves'];

			$checked = $one_time_delivery ? "checked" : "";
			$result['html'] .= "<div class=\"form-group\">
                            <label class=\"col-lg-6 control-label\">Единовременная доставка </label>
                            <div class=\"col-lg-6\">
                                <input class=\"form-control\" type=\"checkbox\" id=\"one_time_delivery\" $checked />
                            </div>
                        </div>
                        <div class=\"hr-line-dashed col-lg-12\"></div>";


			$result['html'] .= "</div></div>";
		} else {
			$result['html'] = "<div class=\"hpanel\">
                <div class=\"panel-heading hbuilt\">
                    Настройки ТИСС Личный кабинет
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
