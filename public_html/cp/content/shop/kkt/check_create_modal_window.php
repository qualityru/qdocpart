<?php
//Скрипт с модальным окном для ручного создания чека. Подключается только в desktop.php
defined('_ASTEXE_') or die('No access');
?>

<?php
// Настройки параметров чека
$shop_kkt_default_setting_query = $db_link->prepare("SELECT * FROM `shop_kkt_default_setting` WHERE `type` = 2 LIMIT 1;");
$shop_kkt_default_setting_query->execute();
$check_default_options = $shop_kkt_default_setting_query->fetch();

if(empty($check_default_options)){
	//Настройки чека по умолчанию (настраиваются в корневом разделе по чекам)
	if( isset($_COOKIE["check_default_options"]) )
	{
		$check_default_options = json_decode($_COOKIE["check_default_options"], true);
	}
	else
	{
		$check_default_options = null;
	}
	//Если куки не записано, или прочитано некорректно через json_decode - задаем значения по умолчанию из БД
	if( $check_default_options == null )
	{
		//Получаем настройки по умолчанию из БД
		$check_default_options_query_SQL = "SELECT 
			(SELECT `value` FROM `shop_kkt_ref_tag_1055` ORDER BY `value` LIMIT 1) AS `taxationSystem`,
			(SELECT `id` FROM `shop_kkt_devices` ORDER BY `id` LIMIT 1) AS `kkt_device_id`,
			(SELECT `value` FROM `shop_kkt_ref_tag_1199` ORDER BY `value` LIMIT 1) AS `check_product_tax`,
			(SELECT `value` FROM `shop_kkt_ref_tag_1214` ORDER BY `value` LIMIT 1) AS `check_product_paymentMethodType`,
			(SELECT `value` FROM `shop_kkt_ref_tag_1212` ORDER BY `value` LIMIT 1) AS `check_product_paymentSubjectType`,
			(SELECT `value` FROM `shop_kkt_ref_payment_types_tags` ORDER BY `value` LIMIT 1) AS `check_payment_type`
		FROM shop_kkt_devices";
		
		$check_default_options_query = $db_link->prepare($check_default_options_query_SQL);
		$check_default_options_query->execute();
		$check_default_options = $check_default_options_query->fetch();
		$check_default_options['check_product_mark_flag'] = 1;//Флаг - маркируемый товар (Честный знак)
		$check_default_options['check_product_let_mode_flag'] = 1;//Флаг - установить чекбокс разрешительного режима по умолчанию (Честный знак)
		/*$check_default_options = array("taxationSystem"=>"0", "kkt_device_id"=>"", "check_product_tax"=>"1", "check_product_paymentMethodType"=>"1", "check_product_paymentSubjectType"=>"1", "check_payment_type"=>"1");*/
	}
}
?>

<div class="text-center m-b-md">
	<div class="modal fade" id="modal_kkt_create_new_check" tabindex="-1" role="dialog"  aria-hidden="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="color-line"></div>
				<div class="modal-header">
					<h4 class="modal-title">Создание нового чека</h4>
				</div>
				<div class="modal-body">
					<div class="row text-center" id="modal_body_row_loading" style="display:none;">
						<img src="/content/files/images/ajax-loader-transparent.gif" /><br>
						Пожалуйста, подождите...
					</div>
					<div class="row" id="modal_body_row">
						
						<div class="col-md-6 form-horizontal" id="div_check_widgets">
							
							<h5>1. Информация</h5>
							
							<div class="form-group">
								<label class="col-sm-4 control-label">Тип чека</label>

								<div class="col-sm-8">
									<select onchange="check_object_init_general_info();preview_check();" class="form-control m-b" id="tag_1054_select">
										<?php
										$ref_tag_1054_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_tag_1054` ORDER BY `value`;");
										$ref_tag_1054_query->execute();
										while( $ref_tag_1054 = $ref_tag_1054_query->fetch() )
										{
											?>
											<option value="<?php echo $ref_tag_1054["value"]; ?>"><?php echo $ref_tag_1054["for_print"]; ?></option>
											<?php
										}
										?>
									</select>
								</div>
							</div>
							
							
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label">Налогообложение</label>

								<div class="col-sm-8">
									<select onchange="check_object_init_general_info();preview_check();" class="form-control m-b" id="tag_1055_select">
										<?php
										$ref_tag_1055_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_tag_1055` ORDER BY `value`;");
										$ref_tag_1055_query->execute();
										while( $ref_tag_1055 = $ref_tag_1055_query->fetch() )
										{
											?>
											<option value="<?php echo $ref_tag_1055["value"]; ?>"><?php echo $ref_tag_1055["for_print"]; ?></option>
											<?php
										}
										?>
									</select>
								</div>
							</div>
							
							
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label">Касса</label>

								<div class="col-sm-8">
									<select onchange="check_object_init_general_info();preview_check();" class="form-control m-b" id="kkt_id_select">
										<?php
										$kkt_devices_query = $db_link->prepare("SELECT * FROM `shop_kkt_devices` ORDER BY `id`;");
										$kkt_devices_query->execute();
										while( $device = $kkt_devices_query->fetch() )
										{
											?>
											<option value="<?php echo $device["id"]; ?>"><?php echo $device["name"]; ?></option>
											<?php
										}
										?>
									</select>
								</div>
							</div>
							
							
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="customer_contact_input">Контакт покупателя</label>
								<div class="col-sm-8">
								
									<?php
									$customer_contact = '';
									if( !isset($customer_id) )
									{
										$customer_id = null;
									}
									if($customer_id > 0){
										// Клиент зарегистрирован
										$main_field_query = $db_link->prepare("SELECT `email`, `phone` FROM `users` WHERE `user_id` = ".$customer_id);
										$main_field_query->execute();
										$main_field_record = $main_field_query->fetch();
										
										$main_field = '';
										if(!empty($main_field_record["email"])){
											$main_field = trim($main_field_record["email"]);
										}else{
											if(!empty($main_field_record["phone"])){
												$main_field = trim($main_field_record["phone"]);
											}
										}
										
										if(!empty($main_field)){
											if(strpos($main_field, '@') === false){
												$phone = str_replace(array(' ', '+7', '(', ')', '-', '_'), '', $main_field);
												if(strlen($phone) == 11){
													$phone = substr($phone, 1);
												}
												$customer_contact = '+7'.$phone;
											}else{
												$customer_contact = $main_field;
											}
										}
									}else{
										if( !isset($order_id) )
										{
											$order_id = null;
										}
										
										$order_id_tmp = (int) trim($order_id);
										$order_data_query = $db_link->prepare("SELECT `how_get_json`, `phone_not_auth`, `email_not_auth` FROM `shop_orders` WHERE `id` = $order_id_tmp;");
										$order_data_query->execute();
										$order_data_record = $order_data_query->fetch();
										
										if( $order_data_record )
										{
											$notify_settings = '';
											if(!empty($order_data_record["email_not_auth"])){
												$notify_settings = trim($order_data_record["email_not_auth"]);
											}else{
												if(!empty($order_data_record["phone_not_auth"])){
													$notify_settings = trim($order_data_record["phone_not_auth"]);
												}
											}
											
											if(!empty($notify_settings)){
												if(strpos($notify_settings, '@') === false){
													$phone = str_replace(array(' ', '+7', '(', ')', '-', '_'), '', $notify_settings);
													if(strlen($phone) == 11){
														$phone = substr($phone, 1);
													}
													$customer_contact = '+7'.$phone;
												}else{
													$customer_contact = $notify_settings;
												}
											}else{
												$how_get_json = json_decode($order_data_record["how_get_json"], true);
												if(!empty($how_get_json['phone_not_auth'])){
													$phone = $how_get_json['phone_not_auth'];
													$phone = str_replace(array(' ', '+7', '(', ')', '-', '_'), '', $phone);
													if(strlen($phone) == 11){
														$phone = substr($phone, 1);
													}
													$customer_contact = '+7'.$phone;
												}else{
													if(!empty($how_get_json['phone'])){
														$phone = $how_get_json['phone'];
														$phone = str_replace(array(' ', '+7', '(', ')', '-', '_'), '', $phone);
														if(strlen($phone) == 11){
															$phone = substr($phone, 1);
														}
														$customer_contact = '+7'.$phone;
													}
												}
											}
										}
									}
									?>
								
									<input onkeyup="check_object_init_general_info();preview_check();" id="customer_contact_input" type="text" class="form-control" placeholder="Укажите email или телефон" value="<?=$customer_contact;?>"/>
								</div>
							</div>
							
							
							
							
							<div class="hr-line-dashed"></div>
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="customer_inn_input">ИНН покупателя (ИП или ООО)</label>
								<div class="col-sm-8">
									<input onkeyup="check_object_init_general_info();preview_check();" id="customer_inn_input" type="text" class="form-control" placeholder="ИНН (для оптовой продажи)" value="" />
								</div>
							</div>
							
							
							<div class="hr-line-dashed"></div>
							
							
							
							<h5>2. Добавление товара</h5>
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="product_name_input">Наименование</label>
								<div class="col-sm-8">
									<input id="product_name_input" type="text" class="form-control" placeholder=""/>
								</div>
							</div>
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="product_price_input">Цена за ед.</label>
								<div class="col-sm-8">
									<input id="product_price_input" type="text" class="form-control" placeholder=""/>
								</div>
							</div>
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="product_count_input">Количество</label>
								<div class="col-sm-8">
									<input id="product_count_input" type="text" class="form-control" placeholder=""/>
								</div>
							</div>
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="tag_1199_select">Ставка НДС</label>
								<div class="col-sm-8">
									<select class="form-control m-b" id="tag_1199_select">
										<?php
										$ref_tag_1199_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_tag_1199` ORDER BY `value`;");
										$ref_tag_1199_query->execute();
										while( $ref_tag_1199 = $ref_tag_1199_query->fetch() )
										{
											?>
											<option value="<?php echo $ref_tag_1199["value"]; ?>"><?php echo $ref_tag_1199["for_print"]; ?></option>
											<?php
										}
										?>
									</select>
								</div>
							</div>
							
							
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="tag_1214_select">Платежный метод</label>
								<div class="col-sm-8">
									<select class="form-control m-b" id="tag_1214_select">
										<?php
										$ref_tag_1214_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_tag_1214` ORDER BY `value`;");
										$ref_tag_1214_query->execute();
										while( $ref_tag_1214 = $ref_tag_1214_query->fetch() )
										{
											?>
											<option value="<?php echo $ref_tag_1214["value"]; ?>"><?php echo $ref_tag_1214["for_print"]; ?></option>
											<?php
										}
										?>
									</select>
								</div>
							</div>
							
							
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="tag_1212_select">Предмет расчета</label>

								<div class="col-sm-8">
									<select class="form-control m-b" id="tag_1212_select">
										<?php
										$ref_tag_1212_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_tag_1212` ORDER BY `value`;");
										$ref_tag_1212_query->execute();
										while( $ref_tag_1212 = $ref_tag_1212_query->fetch() )
										{
											?>
											<option value="<?php echo $ref_tag_1212["value"]; ?>"><?php echo $ref_tag_1212["for_print"]; ?></option>
											<?php
										}
										?>
									</select>
								</div>
							</div>
							
							
							
							<div class="form-group">
								<div class="col-sm-12">
									<button class="btn btn-primary" onclick="add_product_to_check();">Добавить в чек</button>
								</div>
							</div>
							
							
							<div class="hr-line-dashed"></div>
							
							
							<h5>3. Добавление оплаты</h5>
							
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="payment_types_tag_select">Тип платежа</label>
								<div class="col-sm-8">
									<select class="form-control m-b" id="payment_types_tag_select">
										<?php
										$ref_payment_types_tags_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_payment_types_tags` ORDER BY `value`;");
										$ref_payment_types_tags_query->execute();
										while( $ref_payment_type_tag = $ref_payment_types_tags_query->fetch() )
										{
											?>
											<option value="<?php echo $ref_payment_type_tag["value"]; ?>"><?php echo $ref_payment_type_tag["for_print"]; ?></option>
											<?php
										}
										?>
									</select>
								</div>
							</div>
							
							
							<div class="form-group">
								<label class="col-sm-4 control-label" for="payment_amount">Сумма</label>
								<div class="col-sm-8">
									<input id="payment_amount" type="text" class="form-control" placeholder=""/>
								</div>
							</div>
							
							
							<div class="form-group">
								<div class="col-sm-12">
									<button class="btn btn-primary" onclick="add_payment_to_check();">Добавить в чек</button>
								</div>
							</div>
							
						</div>
						
						<div class="col-md-6" id="div_check_preview">
							
							
							
						</div>
						
						
					</div>
				</div>
				<div class="modal-footer" id="modal_kkt_create_new_check_footer">
					<button type="button" class="btn btn-default" data-dismiss="modal">Отмена</button>
					
					<button type="button" class="btn btn-success" onclick="create_check();"><i class="fas fa-receipt"></i> Создать чек</button>
				</div>
			</div>
		</div>
	</div>
</div>
<script>
// ----------------------------------------------------------------------------
var check_flag = 0;//Переменная для хранения статуса отправки запроса, что бы исключить двойной запрос.
var check_object = "";//Переменная для хранения объекта создаваемого чека.
var checks_created_count = 0;//Количество чеков, созданных окном
var check_default_options = JSON.parse('<?php echo json_encode($check_default_options); ?>');//Настройки для чека по умолчанию (может использоваться при заполнении чека на основе позиций заказов)
var kkt_changes_started = false;//Флаг - есть начатые изменения в окне (чтобы спросить подтверждение при закрытии)
// ----------------------------------------------------------------------------
//Функция создания чека (создание в базе и отправка на реальный ККТ, если подключен)
function create_check()
{
	if(check_flag == 1){
		return;
	}
	
	check_flag = 1;
	
	//Сначала проверяем данные объекта.
	if( check_object.customer_contact == "" )
	{
		if( !confirm("Не указан контакт покупателя. Всё равно создать чек?") )
		{
			check_flag = 0;
			return;
		}
	}
	
	
	
	
	//ПРОВЕРКА ПО МАРКИРОВКЕ ЧЕСТНЫЙ ЗНАК. Для маркированных товаров должны быть указаны все коды маркировки и они должны пройти валидацию
	for( var i = 0 ; i < check_object.products.length ; i++ )
	{
		//Если товар маркированный
		if( parseInt( check_object.products[i].mark_flag ) == 1 )
		{
			//Проверяем его юниты
			for( var u = 0 ; u < check_object.products[i].count ; u++ )
			{
				if( parseInt( check_object.products[i].units[u].mark_code.gs1m.status ) != 1 )
				{
					//Код маркировки не указан, либо указан некорректный. Далее зависит от платежного метода. Если это полный расчет - такой чек создать нельзя, т.к. код маркировки обязателен. Если это другой метод оплаты - покажем предупреждение.
					
					if( parseInt(check_object.products[i].tag_1214) == 4 )
					{
						//Полный расчет - чек с некорректным кодом не пропускаем
						alert( "Для товарной позиции " + check_object.products[i].name + " необходимо указать корректный код маркировки (юнит N "+(u+1)+")" );
						check_flag = 0;
						return;
					}
					else
					{
						//Не полный расчет - предупреждение и далее не усмотрение продавца
						if( !confirm( "Для товарной позиции " + check_object.products[i].name + " не указан корректный код маркировки (юнит N "+(u+1)+"). Всё равно создать чек?" ) )
						{
							check_flag = 0;
							return;
						}
					}
				}
			}
		}
	}
	
	
	
	
	//Содержимое товарных позиций и платежей не проверяем, т.к. все это проверяется на этапе добавления/редактирования. Достаточно только проверить наличие позиций, платежей и равенство сумм по позициям и платежам
	if( check_object.products.length == 0 )
	{
		alert("В чек не добавлена ни одна товарная позиция");
		check_flag = 0;
		return;
	}
	if( check_object.payments.length == 0 )
	{
		alert("В чек не добавлен ни один платеж");
		check_flag = 0;
		return;
	}
	//Равенство сумм по позициям и платежам
	var products_sum = 0;
	var payments_sum = 0;
	for(var i=0; i < check_object.products.length; i++)
	{
		products_sum = products_sum + (check_object.products[i].price * check_object.products[i].count);
	}
	for(var i=0; i < check_object.payments.length; i++)
	{
		payments_sum = payments_sum + parseFloat(check_object.payments[i].amount);
	}
	if( products_sum != payments_sum )
	{
		alert("Сумма по позициям не равна сумме по платежам "+products_sum+" - "+payments_sum);
		check_flag = 0;
		return;
	}
	
	
	<?php
	//Для работы с пользователем
	require_once( $_SERVER['DOCUMENT_ROOT']."/content/users/dp_user.php" );
	$user_session = DP_User::getAdminSession();
	?>
	
	
	// internet
	check_object.tag_1125 = new Object;
	check_object.tag_1125.value = 0;
	
	// Место расчетов
	check_object.tag_1187 = new Object;
	check_object.tag_1187.value = '<?php echo $DP_Config->domain_path; ?>';
	<?php
	if(isset($office_id) && $office_id > 0)
	{
		$offices_query = $db_link->prepare("SELECT * FROM `shop_offices` WHERE `id` = ?;");
		$offices_query->execute( array($office_id) );
		$office = $offices_query->fetch();
		if($office['city'] != ''){
			$tag_1187 = $office['city'] .', '. $office['address'];
			$tag_1187 = strip_tags($tag_1187);
			$tag_1187 = str_replace(array("\r","\n","\t"), '', $tag_1187);
		}
	}
	?>
	check_object.tag_1187.value = '<?php echo (!empty($tag_1187))? $tag_1187 : $DP_Config->domain_path; ?>';
	
	
	jQuery.ajax({
		type: "POST",
		async: true,
		url: "/<?php echo $DP_Config->backend_dir; ?>/content/shop/kkt/ajax_create_check.php",
		dataType: "text",
		data: "check_object=" + encodeURIComponent(JSON.stringify(check_object))+"&csrf_guard_key=<?php echo $user_session["csrf_guard_key"]; ?>",
		beforeSend: function()
		{
			//Скрываем виджеты чека
			document.getElementById("modal_body_row").setAttribute("style", "display:none;");
			document.getElementById("modal_kkt_create_new_check_footer").setAttribute("style", "display:none;");
			document.getElementById("modal_body_row_loading").setAttribute("style", "");
		},
		success: function(answer)
		{
			console.log(answer);
			var answer_ob = JSON.parse(answer);
			check_flag = 0;
			
			if( typeof answer_ob.status === "undefined" )
			{
				alert("Ошибка выполнения скрипта создания чека");
				
				//Показываем виджеты чека
				document.getElementById("modal_body_row").setAttribute("style", "");
				document.getElementById("modal_kkt_create_new_check_footer").setAttribute("style", "");
				document.getElementById("modal_body_row_loading").setAttribute("style", "display:none;");
			}
			else
			{
				if(answer_ob.status == true)
				{
					alert("Чек успешно создан. Вы можете создать еще чек");
					
					//Показываем виджеты чека
					document.getElementById("modal_body_row").setAttribute("style", "");
					document.getElementById("modal_kkt_create_new_check_footer").setAttribute("style", "");
					document.getElementById("modal_body_row_loading").setAttribute("style", "display:none;");
					
					init_modal_kkt_create_new_check();//Переинициализация окна
					
					checks_created_count++;
				}
				else
				{
					alert(answer_ob.message);
					
					//Показываем виджеты чека
					document.getElementById("modal_body_row").setAttribute("style", "");
					document.getElementById("modal_kkt_create_new_check_footer").setAttribute("style", "");
					document.getElementById("modal_body_row_loading").setAttribute("style", "display:none;");
				}
			}
		},
		error: function (e, ajaxOptions, thrownError){
			check_flag = 0;
			alert("Ошибка. Проверьте результат на стороне кассы.");
			return;
		}
	});
}
// ----------------------------------------------------------------------------
/*
//Отмена создания чека (просто закрыть окно)
function cancel_check()
{
	
}
*/
// ----------------------------------------------------------------------------
var name_default = "";
var price_default = "";
var count_default = "";
//Инициализация модального окна для создания чека (при нажатии кнопки "Новый чек")
function init_modal_kkt_create_new_check()
{
	//Полный сброс переменной для создаваемого чека
	check_object = new Object;
	check_object.check_type = 'usual';//Обычный чек (т.е. не чек коррекции)
	check_object.products = new Array();
	check_object.payments = new Array();
	
	kkt_changes_started = false;//Флаг - пока не начали делать изменения
	
	//Перед открытие модального окна - выставляем все его виджеты в исходное состояние
	//1. Тип чека (Приход/расход и т.д.)
	document.getElementById("tag_1054_select").selectedIndex = 0;
	//2. Налогообложение
	document.getElementById("tag_1055_select").value = <?php echo $check_default_options["taxationSystem"]; ?>;
	//3. Выбор ККТ
	document.getElementById("kkt_id_select").value = <?php echo $check_default_options["kkt_device_id"]; ?>;
	//4. Контакт клиента
	//document.getElementById("customer_contact_input").value = "";
	
	//5. Наименование товара
	document.getElementById("product_name_input").value = name_default;
	//6. Цена за единицу
	document.getElementById("product_price_input").value = price_default;
	//7. Количество товара
	document.getElementById("product_count_input").value = count_default;
	//8. Ставка НДС
	document.getElementById("tag_1199_select").value = <?php echo $check_default_options["check_product_tax"]; ?>;
	//9. Платежный метод
	document.getElementById("tag_1214_select").value = <?php echo $check_default_options["check_product_paymentMethodType"]; ?>;
	//10.Предмет расчета
	document.getElementById("tag_1212_select").value = <?php echo $check_default_options["check_product_paymentSubjectType"]; ?>;
	
	
	//11.Тип платежа
	document.getElementById("payment_types_tag_select").value = <?php echo $check_default_options["check_payment_type"]; ?>;
	//12. Сумма
	document.getElementById("payment_amount").value = "";
	
	
	
	//Инициализация объекта чека общими настройками (т.е. кроме товаров и платежей)
	check_object_init_general_info();
	
	//Предпросмотр чека
	preview_check();
	
	
	//ОТКРЫВАЕМ ОКНО
	jQuery('#modal_kkt_create_new_check').modal();
	
	
	//Делаем активной область добавления данных в чек и footer окна (если к примеру пользователь закрыл окно находясь в режиме редактирования)
	document.getElementById("div_check_widgets").setAttribute("style", "");
	document.getElementById("modal_kkt_create_new_check_footer").setAttribute("style", "");
}
// ----------------------------------------------------------------------------
//Инициализация объекта чека (Кроме товаров и платежей)
function check_object_init_general_info()
{
	//Тип чека
	check_object.tag_1054 = new Object;
	check_object.tag_1054.value = document.getElementById("tag_1054_select").value;
	check_object.tag_1054.for_print = document.getElementById("tag_1054_select").options[document.getElementById("tag_1054_select").selectedIndex].text;
	
	//Налогообложение
	check_object.tag_1055 = new Object;
	check_object.tag_1055.value = document.getElementById("tag_1055_select").value;
	check_object.tag_1055.for_print = document.getElementById("tag_1055_select").options[document.getElementById("tag_1055_select").selectedIndex].text;
	
	//Касса
	check_object.kkt = new Object;
	check_object.kkt.id = document.getElementById("kkt_id_select").value;
	check_object.kkt.for_print = document.getElementById("kkt_id_select").options[document.getElementById("kkt_id_select").selectedIndex].text;
	
	//Контакт покупателя
	check_object.customer_contact = document.getElementById("customer_contact_input").value;
	//ИНН покупателя
	check_object.customer_inn = document.getElementById("customer_inn_input").value;
}
// ----------------------------------------------------------------------------
//Добавить товар (предмет расчета) в чек
var product_next_local_id = 1;
function add_product_to_check()
{
	//Формируем объект товара и добавляем его в check_object
	var product = new Object;
	product.local_id = product_next_local_id;
	product.name = document.getElementById("product_name_input").value;//Наименование
	product.price = document.getElementById("product_price_input").value;//Цена
	product.count = document.getElementById("product_count_input").value;//Количество
	product.tag_1199 = document.getElementById("tag_1199_select").value;//Ставка НДС
	product.tag_1214 = document.getElementById("tag_1214_select").value;//Признак способа расчета
	product.tag_1212 = document.getElementById("tag_1212_select").value;//Признак предмета расчета
	product.order_item_id = 0;
	
	//Маркировка "Честный знак"
	if( parseInt(<?php echo $check_default_options['check_product_mark_flag']; ?>) )
	{
		product.mark_flag = 1;//Флаг - товар маркируемый
	}
	else
	{
		product.mark_flag = 0;
	}
	product.units = init_units_for_product(product.count);//Массив юнитов, в т.ч. под коды маркировки
	//Разрешительный режим для честного знака
	if( parseInt('<?php echo $check_default_options['check_product_let_mode_flag']; ?>') == 1 )
	{
		product.let_mode = 1;//Разрешительный режим включен по умолчанию для маркируемых товаров
	}
	else
	{
		product.let_mode = 0;
	}
	
	
	//Проверки и расчеты
	if( product.name == "" )
	{
		alert("Наименование товара не заполнено");
		return;
	}
	if( isNaN(product.price) )
	{
		alert("Некорректное значение цены (требуется число)");
		return;
	}
	else if( product.price <= 0 )
	{
		alert("Некорректное значение цены (должно быть больше 0)");
		return;
	}
	if( isNaN(product.count) )
	{
		alert("Некорректное значение количества (требуется число)");
		return;
	}
	if( product.count != parseInt(product.count) || product.count < 1 )
	{
		alert("Некорректное значение количества (требуется целое число больше 0)");
		return;
	}
	
	
	check_object.products[check_object.products.length] = product;
	
	product_next_local_id++;
	
	preview_check();
	
	//Флаг - начали делать изменения в окне
	kkt_changes_started = true;
	
	//Сброс виджетов для добавления товара
	document.getElementById("product_name_input").value = name_default;
	document.getElementById("product_price_input").value = price_default;
	document.getElementById("product_count_input").value = count_default;
	document.getElementById("tag_1199_select").value = <?php echo $check_default_options["check_product_tax"]; ?>;
	document.getElementById("tag_1214_select").value = <?php echo $check_default_options["check_product_paymentMethodType"]; ?>;
	document.getElementById("tag_1212_select").value = <?php echo $check_default_options["check_product_paymentSubjectType"]; ?>;
}
// ----------------------------------------------------------------------------
//Добавление оплаты в чек
var payment_next_local_id = 1;
function add_payment_to_check()
{
	//Формируем объект оплаты и добавляем его в check_object
	var payment = new Object;
	payment.local_id = payment_next_local_id;
	payment.type_tag = document.getElementById("payment_types_tag_select").value;
	payment.amount = document.getElementById("payment_amount").value;
	
	
	if( isNaN(payment.amount) )
	{
		alert("Некорректное значение суммы платежа (требуется число)");
		return;
	}
	else if( payment.amount <= 0 )
	{
		alert("Некорректное значение суммы платежа (должно быть больше 0)");
		return;
	}
	
	
	//Логически - не должно быть несколько платежей одним способом, т.е. вот так: наличными 500, наличными 1500, ИТОГО 2000. Поэтому, все платежи одним способом - соединяем в один объект платежа:
	var same_type_exists = false;//Флаг - платеж таким способом уже есть
	for(var i=0; i < check_object.payments.length; i++)
	{
		//Если платеж таким способом уже есть
		if( check_object.payments[i].type_tag == payment.type_tag )
		{
			//Суммируем размер
			payment.amount = parseFloat(payment.amount) + parseFloat(check_object.payments[i].amount);
			//Перезаписываем объект в массиве платежей
			check_object.payments[i] = payment;
			
			same_type_exists = true;
		}
	}
	//Если платежа таким способом еще не было - добавлям его в массив платежей
	if( ! same_type_exists )
	{
		check_object.payments[check_object.payments.length] = payment;
	}
	
	payment_next_local_id++;
	
	preview_check();
	
	//Флаг - начали делать изменения в окне
	kkt_changes_started = true;
	
	//Сброс виджетов для добавления платежа
	document.getElementById("payment_types_tag_select").value = <?php echo $check_default_options["check_payment_type"]; ?>;
	document.getElementById("payment_amount").value = "";
}
// ----------------------------------------------------------------------------
//Функция предпросмотра чека
function preview_check()
{
	var div_check_preview = document.getElementById("div_check_preview");
	
	var check_preview_html = "<div id=\"elem_1\" class=\"text-center\"><?php echo date("d.m.Y",time()); ?></div>";
	check_preview_html += "<div id=\"elem_2\" class=\"text-center\">Чек №__ Смена №__</div>";
	
	//Тип чека (Приход/Расход и т.д.)
	check_preview_html += "<div id=\"elem_3\" class=\"text-center\" style=\"border-bottom:1px solid #e5e5e5;\"><b>"+check_object.tag_1054.for_print+"</b></div>";
	
	
	//Товары
	var total_price_by_products = 0;//ИТОГО по товарам (чтобы сравнивать с платежами)
	check_preview_html += "<table style=\"width:100%;\">";
	check_preview_html += "<tr id=\"elem_4\"> <th>№</th> <th>Название</th> <th>Цена</th> <th>Кол.</th> <th>Сумма</th> <th></th> </tr>";
	for(var i=0; i < check_object.products.length; i++)
	{
		total_price_by_products = total_price_by_products + (check_object.products[i].price * check_object.products[i].count);
		
		var local_id = check_object.products[i].local_id;
		
		var dotted_line = "";
		if( i > 0 )
		{
			dotted_line = " style=\"border-top:1px dotted #e5e5e5;\"";
		}
		
		
		
		//HTML кнопки редактирования позиции чека
		var edit_button = "<i class=\"fas fa-pencil-alt\" style=\"color:#3A3;cursor:pointer;\" title=\"Отредактировать позицию\" onclick=\"edit_product_in_check_object("+local_id+");\"></i>";
		/*
		//Если потребуется запретить редактирование позиций заказов - расскомментить этот блок
		if( check_object.products[i].order_item_id > 0 )
		{
			edit_button = "<button class=\"btn btn-xs btn-info btn-circle\" type=\"button\" onclick=\"show_hint('Эта позиция привязана к заказу. Ее нельзя отредактировать в чеке.');\"><i class=\"fa fa-info\"></i></button>";
		}
		*/
		
		
		check_preview_html += "<tr"+dotted_line+" id=\"tr_1_"+local_id+"\"> <td style=\"vertical-align:top;\">"+(i+1)+"</td> <td id=\"td_name_"+local_id+"\" style=\"word-break:break-all;vertical-align:top;\">"+check_object.products[i].name+"</td> <td id=\"td_price_"+local_id+"\" style=\"vertical-align:top;\">"+check_object.products[i].price+"</td> <td id=\"td_count_"+local_id+"\" style=\"vertical-align:top;\">"+check_object.products[i].count+"</td> <td style=\"vertical-align:top;\">"+(check_object.products[i].price * check_object.products[i].count) +"</td> <td id=\"td_actions_"+local_id+"\" style=\"vertical-align:top;\"> "+edit_button+" <i class=\"far fa-trash-alt\" style=\"color:#C33;cursor:pointer;\" title=\"Удалить позицию\" onclick=\"delete_product_from_check_object("+local_id+");\"></i>  </td> </tr>";
		
		//Значения из селектов:
		var tag_1212 = "";
		for(var i_1212 = 0; i_1212 < document.getElementById("tag_1212_select").options.length; i_1212++ )
		{
			if( document.getElementById("tag_1212_select").options[i_1212].value == check_object.products[i].tag_1212 )
			{
				tag_1212 = document.getElementById("tag_1212_select").options[i_1212].text;
				break;
			}
		}
		var tag_1199 = "";
		for(var i_1199 = 0; i_1199 < document.getElementById("tag_1199_select").options.length; i_1199++ )
		{
			if( document.getElementById("tag_1199_select").options[i_1199].value == check_object.products[i].tag_1199 )
			{
				tag_1199 = document.getElementById("tag_1199_select").options[i_1199].text;
				break;
			}
		}
		var tag_1214 = "";
		for(var i_1214 = 0; i_1214 < document.getElementById("tag_1214_select").options.length; i_1214++ )
		{
			if( document.getElementById("tag_1214_select").options[i_1214].value == check_object.products[i].tag_1214 )
			{
				tag_1214 = document.getElementById("tag_1214_select").options[i_1214].text;
				break;
			}
		}
		
		
		check_preview_html += "<tr id=\"tr_2_"+local_id+"\"> <td colspan=\"2\" id=\"td_1212_"+local_id+"\">"+tag_1212+"</td> <td colspan=\"2\" id=\"td_1199_"+local_id+"\">"+tag_1199+"</td> <td colspan=\"2\" id=\"td_1214_"+local_id+"\">"+tag_1214+"</td> </tr>";
		
		
		//Блок маркировки Честный знак
		var mark_checked = '';
		if( parseInt(check_object.products[i].mark_flag) == 1 )
		{
			mark_checked = " checked=\""+ mark_checked +"\" ";
		}
		check_preview_html += "<tr id=\"tr_3_"+local_id+"\"> <td colspan=\"6\"> <input type=\"checkbox\" "+mark_checked+" id=\"mark_checkbox_"+local_id+"\" onchange=\"on_mark_checkbox_change();\" /> <label for=\"mark_checkbox_"+local_id+"\" style=\"vertical-align:middle;margin-bottom:6px!important;\">Честный знак <img src=\"/content/files/images/checkmark_logo/logo-Checkmark-yellow.svg\" style=\"width:14px;vertical-align:middle;\"/></label>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input type=\"checkbox\" id=\"let_mode_checkbox_"+local_id+"\" onchange=\"on_let_mode_change("+local_id+");\" /> <label for=\"let_mode_checkbox_"+local_id+"\" style=\"vertical-align:middle;margin-bottom:6px!important;\">Разрешительный режим </label> </td> </tr>";
		//Для виджетов указания маркировки
		check_preview_html += "<tr id=\"tr_4_"+local_id+"\"> <td colspan=\"6\"><div id=\"div_4_"+local_id+"\" style=\"text-align:right;margin-bottom:20px;\"></div></td> </tr>";
	}
	total_price_by_products = total_price_by_products.toFixed(2);
	check_preview_html += "<tr id=\"elem_5\"> <td></td> <td></td> <td colspan=\"2\" style=\"font-weight:bold;\">Сумма по товарам</td> <td style=\"font-weight:bold;\">"+total_price_by_products+"</td> <td></td> </tr>";
	check_preview_html += "</table>";
	
	
	//Платежи
	var payments_by = new Array();//Для распределения платежей по видам
	var total_sum = 0;
	<?php
	$ref_payment_types_tags_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_payment_types_tags` ORDER BY `value`;");
	$ref_payment_types_tags_query->execute();
	while( $ref_payment_type_tag = $ref_payment_types_tags_query->fetch() )
	{
		?>
		var payment_by = new Object;
		payment_by.value = <?php echo $ref_payment_type_tag["value"] ; ?>;
		payment_by.for_print = '<?php echo $ref_payment_type_tag["for_print"] ; ?>';
		payment_by.sum = 0;
		
		payments_by[payments_by.length] = payment_by;
		<?php
	}
	?>
	//Распределяем платежи по видам
	for(var i=0; i < check_object.payments.length; i++)
	{
		//Общая сумма
		total_sum = total_sum + parseFloat(check_object.payments[i].amount);
		
		for( var i_p = 0 ; i_p < payments_by.length ; i_p++ )
		{
			if( parseInt(payments_by[i_p].value) == parseInt(check_object.payments[i].type_tag) )
			{
				payments_by[i_p].sum = parseFloat(payments_by[i_p].sum) + parseFloat(check_object.payments[i].amount);
				payments_by[i_p].sum = payments_by[i_p].sum.toFixed(2);
			}
		}
	}
	total_sum = total_sum.toFixed(2);
	//Отображаем платежи по всем видам
	check_preview_html += "<div id=\"elem_6\" class=\"text-center\" style=\"border-bottom:1px solid #e5e5e5;\"></div>";
	check_preview_html +="<table id=\"elem_7\" style=\"width:100%;\">";
	check_preview_html += "<tr id=\"elem_9\"> <td style=\"font-weight:bold;font-size:18px;\">ИТОГО</td> <td style=\"font-weight:bold;font-size:18px;\">"+total_sum+"</td> <td></td> </tr>";
	for( var i_p = 0 ; i_p < payments_by.length ; i_p++ )
	{
		if( payments_by[i_p].sum > 0 )
		{
			check_preview_html += "<tr id=\"tr_payment_"+payments_by[i_p].value+"\"> <td>"+payments_by[i_p].for_print+"</td> <td id=\"td_edit_payment_"+payments_by[i_p].value+"\">"+payments_by[i_p].sum+"</td> <td id=\"td_payment_actions_"+payments_by[i_p].value+"\"> <i class=\"fas fa-pencil-alt\" style=\"color:#3A3;cursor:pointer;\" title=\"Отредактировать платеж данного типа\" onclick=\"edit_payment_in_check_object("+payments_by[i_p].value+");\"></i> <i class=\"far fa-trash-alt\" style=\"color:#C33;cursor:pointer;\" title=\"Удалить платеж данного типа\" onclick=\"delete_payment_from_check_object("+payments_by[i_p].value+");\"></i> </td> </tr>";
		}
	}
	check_preview_html +="</table>";
	
	
	
	
	check_preview_html += "<div id=\"elem_8\"><div class=\"text-center\" style=\"border-bottom:1px dotted #e5e5e5;margin-top:10px;\"></div>";
	check_preview_html += "<div class=\"\">Вид налогообложения: "+check_object.tag_1055.for_print+"</div>";
	check_preview_html += "<div class=\"\">Контакт покупателя: "+check_object.customer_contact+"</div>";
	check_preview_html += "<div class=\"\">ИНН покупателя: "+check_object.customer_inn+"</div>";
	check_preview_html += "<div class=\"\">Будет использована касса: "+check_object.kkt.for_print+" (ID "+check_object.kkt.id+")</div></div>";
	
	
	div_check_preview.innerHTML = check_preview_html;
	
	//Обработка чекбоксов "Маркированный товар"
	on_mark_checkbox_change();
}
// ----------------------------------------------------------------------------
</script>

<style>
.units_widget_table td
{
	padding-left:2px;
	color:#CCC;
	vertical-align:top;
	text-align:left;
}


/*Активный инпут для ввода кода маркировки*/
/*Стиль для магающего фона*/
@-webkit-keyframes mark_code_input_waiting_blinking {
  0%, 49% {
    background-color: #e8ce21;
  }
  50%, 100% {
    background-color: #FFF;
  }
}
/*Стиль самого инпута*/
.mark_code_input_waiting
{
	caret-color: transparent;
	width:0px!important;
	height:0px!important;
	border: none;
	outline: none;
	opacity: 0;
	/*
	-webkit-animation: mark_code_input_waiting_blinking 1s infinite;
	-moz-animation: mark_code_input_waiting_blinking 1s infinite;
	-o-animation: mark_code_input_waiting_blinking 1s infinite;
	animation: mark_code_input_waiting_blinking 1s infinite;
	*/
}

/*Мигающая стрелка для индикации ожидания ввода кода маркировки*/
.blink {
  animation: blink-animation 0.8s steps(2, start) infinite;
  -webkit-animation: blink-animation 0.8s steps(2, start) infinite;
}
@keyframes blink-animation {
  to {
    visibility: hidden;
  }
}
@-webkit-keyframes blink-animation {
  to {
    visibility: hidden;
  }
}
</style>

<script>
// ----------------------------------------------------------------------------
/*
ЧЕСТНЫЙ ЗНАК

МАССИВ units:
Структура массива units (Массив объектов юнитов, который используется в том числе для кодов маркировки внутри одной товарной позиции).
Один элемент массива units - это объект с описанием юнита, который содержит в том числе его код маркировки.
Также массив units используется для управления и индикации процесса указания кодов со сканера.

Юнит - это одна единица товарной позиции

units[u] - Object. Значение кодов маркировки хранятся во вложенных объектах вида:
units[u].mark_code.<code_type> - объект кода соответствующего типа, аналог тега 1163 с подтегами, т.е. вложенными объектами (Коды могут быть разные - "Честный знак" - gs1m, "ЕГАИС" - egais20, egais30, и т.д.), например:
	units[u].mark_code.gs1m - Object для кода "Честный знак" (используется хардкодом по умолчанию), Код товара в формате GS1, нанесенный на товар, подлежащий подлежащий маркировке средствами идентификации, тег 1305
	units[u].mark_code.egais20 - Object для кода "ЕГАИС" версии 2.0 (указано справочно). Пока не используется, но, при необходимости можно доработать, Код товара в формате ЕГАИС-2.0, тег 1308
	units[u].mark_code.ean8 - Object для кода Код товара в формате EAN-8, тег 1301
	units[u].mark_code.ean13 - Object для кода Код товара в формате EAN-13, тег 1302
	units[u].mark_code.itf14 - Object для кода Код товара в формате ITF-14, тег 1303
	units[u].mark_code.gs10 - Object для кода Код товара в формате GS1, нанесенный на товар, не подлежащий маркировке средствами идентификации, тег 1304
	units[u].mark_code.short - Object для кода, Код товара в формате короткого кода маркировки, нанесенный на товар, подлежащий маркировке средствами идентификации, тег 1306
	units[u].mark_code.fur - Object для кода, Контрольно-идентификационный знак мехового изделия, тег 1307
	units[u].mark_code.egais30 - Object для кода, Код товара в формате ЕГАИС-3.0, тег 1309
	units[u].mark_code.unknown - Object для кода формат которого не идентифицирован, как один из реквизитов, тег 1300

Структура любого из этих объектов units[u].mark_code.<code_type>:
units[u].mark_code.<code_type>.value - сам код маркировки
Поля для разрешительного режима находятся во вложенном объекте:
units[u].mark_code.<code_type>.sectoral_item_props (тег 1260 для чека - в нем указываются данные о проведении проверки для разрешительного режима). Его вложенные поля:
	units[u].mark_code.<code_type>.sectoral_item_props.federal_id - тег 1262 (Идентификатор Федеральных органов исполнительной власти (ФОИВ))
	units[u].mark_code.<code_type>.sectoral_item_props.date - тег 1263 (Дата документа основания)
	units[u].mark_code.<code_type>.sectoral_item_props.number - тег 1264 (Номер документа основания)
	units[u].mark_code.<code_type>.sectoral_item_props.value - тег 1265 (Значение отраслевого реквизита)
//Статус, текст ошибки
units[u].mark_code.<code_type>.status (Код указан корректно - 1, код не указан - 0, код указанн некорректно - 2)
units[u].mark_code.<code_type>.error_message - текст ошибки



ПОРЯДОК РАБОТЫ СО СКАНЕРОМ:
- Ввод кода со сканера в один момент времени возможен только для одного юнита
- После ввода кода запускается валидация введенного кода. Валидация может занять несколько секунд. При этом она проходит асинхронно через AJAX-скрипт. На этот период ставится семафор, запрещающий ожидание ввода кода для следующего юнита. Таким образом исключаются различные колизии. Пока не закончится валидация текущего кода, нельзя ввести новый код.
- серверный скрипт валидации проводит проверки введенного кода, а также полностью отвечает за разрешительный режим в соответствии с настройками. Если разрешительный режим не включен, проводятся только локальный проверки кода на корректность и уникальность.
- если валидация юнита не прошла - его статус выставляется в 2, а в error_message записывается сообщение об ошибке, которое можно прочитать, кликнув на индикацию юнита.



ИНДИКАЦИЯ ЮНИТА:
- пустой серый круг - "Код не указан"
- мигающий треугольник - юнит в фокусе - ожидает ввод со сканера
- spinner - юнит в процессе валидации после введения кода
- зеленый чек - код успешно прошел валидацию (чек можно пробивать)
- красный треугольник с восклицательным знаком - валидация не прошла. Текст ошибки можно посмотреть, кликнув на треугольник. Чек с таким юнитом нельзя пробить на кассе.



РАЗРЕШИТЕЛЬНЫЙ РЕЖИМ:
- может быть применим или неприменим для конкретной товарной позиции (определяется галкой в окне создания чека, а после внедрение складской программы - на уровне БД с товарной номенклатурой)
- если неприменим - в чек записывается только код маркировки (валидация только на уникальность и корректность)
- если применим. Далее два варианта: работа с ЧЗ напрямую по разрешительному режиму самостоятельно, либо, работа через оператора ККТ (например, комтет).
Если работа по разрешительному режиму выполняется напрямую через API честного знака, то, скрипт валидации выполняет запрос к API честного знака и затем возвращает результат, который окно записывает в объект юнита (поля sectoral_item_props).
Если работа по разрешительному режиму выполняется на стороне оператора ККТ (например, комтет), то в чек передается только код маркировки. А проверка в API честного знака осуществляется уже на стороне оператора ККТ.
НАСТРОЙКИ РАЗРЕШИТЕЛЬНОГО РЕЖИМА:
- в таблицу shop_kkt_devices - добавляется колонки "вкл разрешительный режим", "разрешительный режим самостоятельно", "токен разрешительного режима"
- к галке "Честный знак" рядом с товарной позицией добавляется галка "Разрешительный режим" при выставлении которой мы определяем применимость этого режима к данному конкретному товару (Когда у нас появится складская программа - обе эти галки будут не нужны, а пока - так)
Скрипт валидации исходя из указанных настроек - либо сам делает запрос к ЧЗ, либо, не делает его.


ОТПРАВКА ЧЕКА:
- перед отправкой формируется итоговый массив позиций чека. Для немаркируемых товаров - позиции копируются в итоговый массив "как есть". Для маркируемых в итоговом массиве создаются отдельные позиции для каждого юнита.
- маркируемые позиции перед отправкой проходят проверку на статус



ОБРАБОТКА РЕЗУЛЬТАТА СОЗДАНИЯ ЧЕКА:
- после отправки чека на кассу (операту ККТ, например, комтет), нужно дождаться ответа. В случае, если произошла ошибка - необходимо показать пользователю причину ошибки и отобразить окно в состоянии, как было перед нажатием кнопки "Отправить на кассу" - чтобы пользователь мог внести коррективы без необходимости заново наполнять чек товарами.


*/
// ----------------------------------------------------------------------------
//Инициализация (создание) массива units для товарной позиции; count - сколько юнитов в товарной позиции
function init_units_for_product(count)
{
	var units = new Array();
	
	for( var u = 0 ; u < count; u++ )
	{
		units[u] = create_unit();
	}
	
	return units;
}
// ----------------------------------------------------------------------------
//Функция создания объекта юнита
function create_unit()
{
	var unit = new Object;
	
	unit['mark_code'] = new Object;
	unit['mark_code']['gs1m'] = new Object;//Пока используем только этот тип кодов маркировки.
	unit['mark_code']['gs1m']['value'] = '';
	unit['mark_code']['gs1m']['sectoral_item_props'] = new Object;
	unit['mark_code']['gs1m']['sectoral_item_props']['federal_id'] = '';
	unit['mark_code']['gs1m']['sectoral_item_props']['date'] = '';
	unit['mark_code']['gs1m']['sectoral_item_props']['number'] = '';
	unit['mark_code']['gs1m']['sectoral_item_props']['value'] = '';
	unit['mark_code']['gs1m']['status'] = 0;
	unit['mark_code']['gs1m']['error_message'] = '';
	
	
	return unit;
}
// ----------------------------------------------------------------------------
//Обработка чекбоксов "Маркированный товар" - отрисовывает виджеты с юнитами под товарными позициями с актуальными статусами кодов маркировки.
function on_mark_checkbox_change()
{
	//Обрабатываем все товарным позициям
	for(var i=0; i < check_object.products.length; i++)
	{
		//Если выставлена галка "Маркированный товар"
		if( document.getElementById('mark_checkbox_' + check_object.products[i].local_id ).checked == true )
		{
			check_object.products[i].mark_flag = 1;//Флаг в объекте позиции
			
			//Виджеты юнитов для проставления кодов маркировки
			var units_widget = '<table style="width:100%;margin-left:20px;" class="units_widget_table">';
			//Отрисовываем строки для каждого юнита
			for(var u = 0 ; u < check_object.products[i].count ; u++ )
			{
				units_widget += '<tr onclick="on_unit_click('+check_object.products[i].local_id+','+u+');" style="cursor:pointer;">';//Начали строку для юнита
				
				units_widget += '<td style="width:20px;">' + String(u+1) + '</td>';//Порядковый номер единицы
				units_widget += '<td style="width:200px;">'+check_object.products[i].name+'</td>';//Наименование
				units_widget += '<td style="width:50px;">'+check_object.products[i].price+'</td>';//Цена
				units_widget += '<td style="width:20px;">1</td>';//Количество
				units_widget += '<td style="width:50px;">'+check_object.products[i].price+'</td>';//Сумма (Цена x 1)
				
				//Определяем флаг "Юнит в процессе валидации"
				var is_validation = false;
				if( check_object.products[i].local_id == local_id_validation && u == unit_num_validation )
				{
					is_validation = true;
				}
				
				//Индикация статуса кода маркировки (если в процессе валидации - индикация процесса)
				if( !is_validation )
				{
					//Если код маркировки указан для юнита
					if( check_object.products[i].units[u].mark_code.gs1m.status == 1 )
					{
						units_widget += '<td id="unit_mark_status_td_'+check_object.products[i].local_id+'_'+u+'"><i class="fa fa-check-circle" style="color:#3A3;"></i></td>';
					}
					else if( check_object.products[i].units[u].mark_code.gs1m.status == 0 )
					{
						//Если код не указан
						units_widget += '<td id="unit_mark_status_td_'+check_object.products[i].local_id+'_'+u+'"><i class="fa fa-circle" style="color:#EEE;"></i></td>';
					}
					else
					{
						//Ошибка валидации кода
						units_widget += '<td id="unit_mark_status_td_'+check_object.products[i].local_id+'_'+u+'"><i class="fa fa-exclamation-triangle" style="color:#C33;" onclick="alert(\''+check_object.products[i].units[u].mark_code.gs1m.error_message+'\');"></i></td>';
					}
				}
				else
				{
					//Пока в процессе валидации
					units_widget += '<td id="unit_mark_status_td_'+check_object.products[i].local_id+'_'+u+'"><i class="fa fa-spinner fa-pulse fa-3x fa-fw" style="font-size:1em;color:#e8ce21;"></i></td>';
				}
				
				
				
				//Инпут для приема кода со сканера штрихкродов
				units_widget += '<td id="unit_mark_input_td_'+check_object.products[i].local_id+'_'+u+'"></td>';
				
				
				units_widget += '</tr>';//Закрыли строку для единицы товара
			}
			units_widget += '</table>';
			document.getElementById( 'div_4_' + check_object.products[i].local_id ).innerHTML = units_widget;
			
			
			//Разрешительный режим активен
			jQuery( '#let_mode_checkbox_' + check_object.products[i].local_id ).prop('disabled', false);//Чекбокс активен
			if( check_object.products[i].let_mode == 1 )
			{
				jQuery( '#let_mode_checkbox_' + check_object.products[i].local_id ).prop('checked', true);
			}
			else
			{
				jQuery( '#let_mode_checkbox_' + check_object.products[i].local_id ).prop('checked', false);
			}
		}
		else
		{
			check_object.products[i].mark_flag = 0;//Флаг в объекте позиции - товар не маркированных
			//check_object.products[i].units = init_units_for_product(check_object.products[i].count);//Сброс массива юнитов. Закомментил, т.к. сбрасывать коды маркировки, возможно не обязательно - на случай, если галку сняли случайно
			//Виджеты юнитов для проставления кодов маркировки
			document.getElementById( 'div_4_' + check_object.products[i].local_id ).innerHTML = '';
			
			//Разрешительный режим не активен
			jQuery( '#let_mode_checkbox_' + check_object.products[i].local_id ).prop('disabled', true);//Чекбокс не активен
			jQuery( '#let_mode_checkbox_' + check_object.products[i].local_id ).prop('checked', false);//Чекбокс снят
		}
	}
}
// ----------------------------------------------------------------------------
//Обработка чекбокса разрешительного режима для товарной позиции
function on_let_mode_change(local_id)
{
	//Ищем товарную позицию
	for( var i = 0 ; i < check_object.products.length ; i++ )
	{
		//Нашли
		if( parseInt( check_object.products[i].local_id ) == local_id )
		{
			//Если чекбок выставлен
			if( document.getElementById('let_mode_checkbox_' + local_id ).checked == true )
			{
				check_object.products[i].let_mode = 1;
				
				//Обрабатываем юниты. Правило такое: если юнит уже прошел валидацию, то она действительна только если была пройдена с разрешительным режимом. Если была пройдена без разрешительного режима - считаем, что код маркировки валиден и валидацию нужно проходить заново
				for( var u = 0 ; u < check_object.products[i].count ; u++ )
				{
					if( parseInt(check_object.products[i].units[u].mark_code.gs1m.status) == 1 && parseInt(check_object.products[i].units[u].mark_code.gs1m.validated_with_let_mode) == 0 )
					{
						check_object.products[i].units[u].mark_code.gs1m.status = 0;
						check_object.products[i].units[u].mark_code.gs1m.value = '';
					}
				}
			}
			else
			{
				check_object.products[i].let_mode = 0;
			}
			
			break;
		}
	}
	
	//Перерисовка виджетов
	on_mark_checkbox_change();
}
// ----------------------------------------------------------------------------
</script>
<script src="/<?php echo $DP_Config->backend_dir; ?>/content/shop/kkt/honest_sign/docpart_scaner_lib.js"></script>
<script>
// ----------------------------------------------------------------------------
//Обработка клика на юнит. Активируется прием кода маркировки со сканера штрихкродов
function on_unit_click(local_id, unit_num)
{
	//Нельзя ожидать ввод, если сейчас идет валидация
	if( ! ready_read_mark_code )
	{
		alert('Дождитесь валидации текущего кода');
		return;
	}
	
	console.log('Начинаем ожидать ввод', local_id, unit_num);
	
	//Активация библиотеки docpart_scaner_lib
	window.addEventListener('keydown', onKeyDown, true);
	catch_all_press = true;
	result_km = '';
	
	//Создаем инпут для приема от сканера штрихкродов
	document.getElementById('unit_mark_input_td_'+local_id+'_'+unit_num).innerHTML = '<textarea id="unit_mark_input_'+local_id+'_'+unit_num+'" onBlur="on_mark_checkbox_change();" oninput="on_unit_mark_input_change('+local_id+','+unit_num+');" class="mark_code_input_waiting"></textarea>';
	
	//Индикация статуса указания маркировки для данной единицы (ожидание ввода кода)
	document.getElementById('unit_mark_status_td_'+local_id+'_'+unit_num).innerHTML = '<i class="fas fa-play fa-rotate-180 blink" style="font-size:1em;color:orange;font-weight:bold;"></i>';
	
	//Фокус в инпут
	document.getElementById('unit_mark_input_'+local_id+'_'+unit_num).focus();
}
// ----------------------------------------------------------------------------
//Обработка ввода в инпут для маркировки
function on_unit_mark_input_change(local_id, unit_num)
{
	//Код маркировки должен заканчиваться знаком переноса строки (сканер вводит посимвольно и поэтому нужно дождаться завершения ввода)
	if( ! ( document.getElementById('unit_mark_input_'+local_id+'_'+unit_num).value.indexOf("\n") == -1 ) )
	{
		//КОД МАРКИРОВКИ ВВЕДЕН
		
		//Деактивация библиотеки docpart_scaner_lib
		catch_all_press = false;
		window.onkeydown = null;
		//result_km = '';
		
		//Флаг - начали делать изменения в окне
		kkt_changes_started = true;
		
		//Получили введенный код
		var mark_code_entered = document.getElementById('unit_mark_input_'+local_id+'_'+unit_num).value;
		mark_code_entered = result_km;
		result_km = '';
		console.log("Код маркировки введен: " + mark_code_entered);
		
		//Снимаем фокус с инпута, т.к. инпут больше не нужен (будет перерисовка виджетов)
		document.getElementById('unit_mark_input_'+local_id+'_'+unit_num).blur();
		
		//Валидация и запись в объект
		validate_mark_code(local_id, unit_num, mark_code_entered);
	}
}
// ----------------------------------------------------------------------------
//Функция валидации введенного кода. Делает необходимые проверки (уникальность, разрешительный режим, корректность и т.д.)
var ready_read_mark_code = true;//Флаг (семафор). Готовы считывать следующий код.
var local_id_validation = 0;//В какой товарной позиции сейчас валидация (это порядковый номер)
var unit_num_validation = 0;//В каком юните сейчас валидация (это индекс)
function validate_mark_code(local_id, unit_num, mark_code_entered)
{
	//Семафор - нельзя считывать следующий код, пока не закончится валидация текущего
	ready_read_mark_code = false;
	//Запоминаем текущий объект валидации
	local_id_validation = local_id;
	unit_num_validation = unit_num;
	
	//Флаг - начали делать изменения в окне
	kkt_changes_started = true;
	
	//Индикация валидации
	document.getElementById('unit_mark_status_td_'+local_id+'_'+unit_num).innerHTML = '<i class="fa fa-spinner fa-pulse fa-3x fa-fw" style="font-size:1em;color:#e8ce21;"></i>';
	
	//Тут еще можем получить нужные параметры
	var let_mode = 0;
	//Ищем товарную позицию
	for( var i = 0 ; i < check_object.products.length ; i++ )
	{
		//Нашли
		if( parseInt( check_object.products[i].local_id ) == local_id )
		{
			let_mode = check_object.products[i].let_mode;
			break;
		}
	}
	
	
	//Запускаем функцию валидации асинхронно
	jQuery.ajax({
		type: "POST",
		async: true,
		url: "<?php echo $DP_Config->domain_path.$DP_Config->backend_dir; ?>/content/shop/kkt/honest_sign/validate_mark_code.php",
		dataType: "text",//Тип возвращаемого значения
		data: "local_id="+local_id+"&unit_num="+unit_num+"&mark_code="+encodeURIComponent(mark_code_entered)+"&let_mode="+let_mode+"&check_products="+encodeURIComponent( JSON.stringify(check_object.products) ) + "&kkt_id=" + document.getElementById("kkt_id_select").value,
		success: function(answer)
		{
			//Разрешаем сканировать следующий код
			ready_read_mark_code = true;
			
			var mark_code = '';
			var validation_status = 0;
			var error_message = '';
			var validated_with_let_mode = 0;//Флаг - валидация была с разрешительным режимом
			//Поля для разрешительного режима
			var let_mode_federal_id = '';
			var let_mode_date = '';
			var let_mode_number = '';
			var let_mode_value = '';
			
			
			//Парсим ответ скрипта валидации кода маркировки
			console.log('Ответ скрипта валидации: ' + answer);
			var answer_ob = JSON.parse(answer);
			if( typeof answer_ob.status == 'undefined' )
			{
				validation_status = 2;
				error_message = 'Ошибка парсинга результата валидации кода';
			}
			else
			{
				//Ответ распарсили
				if( answer_ob.status == true )
				{
					validation_status = 1;
					mark_code = answer_ob.mark_code;
					console.log("Код маркировки после валидации: ", mark_code);
					validated_with_let_mode = answer_ob.validated_with_let_mode;
					
					//Для разрешительного режима дописываем данные проверки
					if( parseInt( validated_with_let_mode ) == 1  )
					{
						let_mode_federal_id = answer_ob.let_mode_federal_id;
						let_mode_date = answer_ob.let_mode_date;
						let_mode_number = answer_ob.let_mode_number;
						let_mode_value = answer_ob.let_mode_value;
					}
				}
				else
				{
					validation_status = 2;
					error_message = answer_ob.error_message;
				}
			}
			
			//Нужно, в том числе, если опять запустится ожидание ввода, чтобы пользователь понял, что там была ошибка
			if( error_message != '' )
			{
				alert(error_message);
			}
			
			
			//Записываем результат в объект
			//По всем товарным позициям
			for( var i = 0 ; i < check_object.products.length ; i++ )
			{
				//Нашли нужную товарную позицию по local_id
				if( parseInt(check_object.products[i].local_id) == parseInt(local_id_validation) )
				{
					//Записываем результат в объект
					check_object.products[i].units[unit_num_validation].mark_code.gs1m.status = validation_status;
					check_object.products[i].units[unit_num_validation].mark_code.gs1m.error_message = error_message;
					check_object.products[i].units[unit_num_validation].mark_code.gs1m.value = mark_code;
					check_object.products[i].units[unit_num_validation].mark_code.gs1m.validated_with_let_mode = validated_with_let_mode;
					check_object.products[i].units[unit_num_validation].mark_code.gs1m.sectoral_item_props.federal_id = let_mode_federal_id;
					check_object.products[i].units[unit_num_validation].mark_code.gs1m.sectoral_item_props.date = let_mode_date;
					check_object.products[i].units[unit_num_validation].mark_code.gs1m.sectoral_item_props.number = let_mode_number;
					check_object.products[i].units[unit_num_validation].mark_code.gs1m.sectoral_item_props.value = let_mode_value;
					

					//Определяем, для какого следующего юнита ожидать ввод кода (автопереход к следеющему юниту)
					//Если это был последний юнит данной позиции
					if( unit_num_validation == check_object.products[i].count-1 )
					{
						//К следующей товарной позиции, к ее нулевому юниту
						if( i == check_object.products.length-1 )
						{
							//Для поиска с начала (с нулевой товарной позиции)
							local_id_started = check_object.products[0].local_id;//С какой позиции начали перебор
						}
						else
						{
							//Для следующей товарной позиции
							local_id_started = check_object.products[i+1].local_id;//С какой позиции начали перебор
						}
						unit_num_started = 0;//С какого юнита начали перебор
					}
					else
					{
						//К этой же позиции, к следующему юниту
						local_id_started = local_id;//С какой позиции начали перебор
						unit_num_started = unit_num_validation+1;//С какого юнита начали перебор
					}
					console.log('Следующий юнит для проверки: ', local_id_started, unit_num_started);
					
					//Сбрасываем переменные с текущим объектом валидации
					local_id_validation = 0;
					unit_num_validation = 0;
					
					
					//Перерисовка виджетов
					on_mark_checkbox_change();
					
					//Переходим к проверке следующего юнита
					find_next_not_fixed_unit(local_id_started, unit_num_started);
					return;
				}
			}
		}
	});
	
	
}
// ----------------------------------------------------------------------------
//Рекурсивная функция для запуска ожидания ввода от сканера кода маркировки для следующего юнита. Функция зациклинная, т.к. может начинать не с начала и после перебора всех юнитов до последненего - начинает поиск с начала. Перед ее исходным запуском (сразу после ввода кода маркировки для текущего юнита) устанавливаются глобальные переменные local_id_started и unit_num_started, указывающие, с какого юнита далее продолжить проверку. И эти же переменные передаются в качестве аргументов в исходных запуск функции и затем в течение одного круга выполнения функции эти глобальные переменные не меняются. При рекурсивных вызовах - в качестве аргументов передаются на проверку следующие по порядку позиции и юниты. А глобальные переменные используются для выхода из рекурсивных вызовов - когда проверили все юниты по кругу.
//Арументы local_id, unit_num - текущий кандидат на проверку
var local_id_started = 0;//С какой позиции начали перебор
var unit_num_started = 0;//С какого юнита начали перебор
function find_next_not_fixed_unit(local_id, unit_num)
{
	console.log("Проверяем: ", local_id, ', ', unit_num);
	
	//По всем товарным позициям
	for( var i = 0 ; i < check_object.products.length ; i++ )
	{
		//Нашли объект текущей проверяемой позиции
		if( parseInt(check_object.products[i].local_id) == parseInt(local_id) )
		{
			//Позиция маркируется
			if( check_object.products[i].mark_flag == 1 )
			{
				//Если код уже указан
				if( check_object.products[i].units[unit_num].mark_code.gs1m.value )
				{
					//Код уже указан - переходим к следующему юниту
					//Если юнит последний в этой позиции - нужно перейти к следующий позиции к нулевому юниту
					if( unit_num == check_object.products[i].count-1 )
					{
						//К следующей позиции к нулевому юниту
						//Если эта позиция последняя - начнем с начала
						if( i == check_object.products.length-1 )
						{
							//Нужно продолжать проверку с нулевой позиции с нулевого юнита
							//Если следующие позиция-юнит - те, с которых начали проверку, значит всё проверили - выходим
							if( check_object.products[0].local_id == local_id_started && 0 == unit_num_started )
							{
								//Перебрали все варианты
								console.log('Проверили все варианты 1');
								return;
							}
							else
							{
								find_next_not_fixed_unit(check_object.products[0].local_id, 0);
								return;
							}
						}
						else
						{
							//Продолжаем поиск
							//Если следующие позиция-юнит - те, с которых начали проверку, значит всё проверили - выходим
							if( check_object.products[i+1].local_id == local_id_started && 0 == unit_num_started )
							{
								//Перебрали все варианты
								console.log('Проверили все варианты 2');
								return;
							}
							else
							{
								find_next_not_fixed_unit(check_object.products[i+1].local_id, 0);
								return;
							}
						}
					}
					else
					{
						//К этой же позиции, к следующему юниту
						//Если следующие позиция-юнит - те, с которых начали проверку, значит всё проверили - выходим
						if( local_id == local_id_started && unit_num+1 == unit_num_started )
						{
							//Перебрали все варианты
							console.log('Проверили все варианты 3');
							return;
						}
						else
						{
							find_next_not_fixed_unit(local_id, unit_num+1);
							return;
						}
					}
				}
				else
				{
					//Код не указан - нашли, кликаем (ожидаем ввод кода)
					on_unit_click(local_id, unit_num);
					return;
				}
			}
			else
			{
				//Позиция не маркируется - нужно перейти к следующей позиции на нулевой юнит
				//Если эта позиция была последней - переход к нулевой позиции
				if( i == check_object.products.length-1 )
				{
					//Если следующие позиция-юнит - те, с которых начали проверку, значит всё проверили - выходим
					if( check_object.products[0].local_id == local_id_started && 0 == unit_num_started )
					{
						//Перебрали все варианты
						console.log('Проверили все варианты 4');
						return;
					}
					else
					{
						//Запуск поиска с начала
						find_next_not_fixed_unit(check_object.products[0].local_id, 0);
						return;
					}
				}
				else
				{
					//Продолжаем поиск - переход к следующей позиции на нулевой юнит
					//Если следующие позиция-юнит - те, с которых начали проверку, значит всё проверили - выходим
					if( check_object.products[i+1].local_id == local_id_started && 0 == unit_num_started )
					{
						//Перебрали все варианты
						console.log('Проверили все варианты 5');
						return;
					}
					else
					{
						find_next_not_fixed_unit(check_object.products[i+1].local_id, 0);
						return;
					}
				}
			}
		}
	}
}
// ----------------------------------------------------------------------------
//Удаление позиции из чека
function delete_product_from_check_object(local_id)
{
	for(var i=0; i < check_object.products.length; i++)
	{
		if( parseInt(check_object.products[i].local_id) == parseInt(local_id) )
		{
			check_object.products.splice(i, 1);
			break;
		}
	}
	
	preview_check();
	
	
	//Флаг - начали делать изменения в окне
	kkt_changes_started = true;
}
// ----------------------------------------------------------------------------
//Активация редактирования позиции
function edit_product_in_check_object(local_id)
{
	//На месте записи показываем виджеты для редактирования, кнопки "Сохранить", "Отмена"
	for(var i=0; i < check_object.products.length; i++)
	{
		if( parseInt(check_object.products[i].local_id) == parseInt(local_id) )
		{
			document.getElementById("td_name_"+local_id).innerHTML = "<input class=\"form-control\" type=\"text\" id=\"edit_name_"+local_id+"\" value=\""+check_object.products[i].name+"\" >";
			document.getElementById("td_price_"+local_id).innerHTML = "<input class=\"form-control\" style=\"width:50px\" type=\"text\" id=\"edit_price_"+local_id+"\" value=\""+check_object.products[i].price+"\" >";
			document.getElementById("td_count_"+local_id).innerHTML = "<input class=\"form-control\" style=\"width:50px\" type=\"text\" id=\"edit_count_"+local_id+"\" value=\""+check_object.products[i].count+"\" >";
			
			
			document.getElementById("td_1212_"+local_id).innerHTML = "<select class=\"form-control m-b\" id=\"edit_1212_"+local_id+"\"><?php $ref_tag_1212_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_tag_1212` ORDER BY `value`;"); $ref_tag_1212_query->execute(); while( $ref_tag_1212 = $ref_tag_1212_query->fetch() ){?> <option value=\"<?php echo $ref_tag_1212["value"]; ?>\"><?php echo $ref_tag_1212["for_print"]; ?></option><?php } ?></select>";
			document.getElementById("edit_1212_"+local_id).value = check_object.products[i].tag_1212;
			
			document.getElementById("td_1199_"+local_id).innerHTML = "<select class=\"form-control m-b\" id=\"edit_1199_"+local_id+"\"><?php $ref_tag_1199_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_tag_1199` ORDER BY `value`;"); $ref_tag_1199_query->execute(); while( $ref_tag_1199 = $ref_tag_1199_query->fetch() ){?> <option value=\"<?php echo $ref_tag_1199["value"]; ?>\"><?php echo $ref_tag_1199["for_print"]; ?></option><?php } ?></select>";
			document.getElementById("edit_1199_"+local_id).value = check_object.products[i].tag_1199;
			
			document.getElementById("td_1214_"+local_id).innerHTML = "<select class=\"form-control m-b\" id=\"edit_1214_"+local_id+"\"><?php $ref_tag_1214_query = $db_link->prepare("SELECT * FROM `shop_kkt_ref_tag_1214` ORDER BY `value`;"); $ref_tag_1214_query->execute(); while( $ref_tag_1214 = $ref_tag_1214_query->fetch() ){?> <option value=\"<?php echo $ref_tag_1214["value"]; ?>\"><?php echo $ref_tag_1214["for_print"]; ?></option><?php } ?></select>";
			document.getElementById("edit_1214_"+local_id).value = check_object.products[i].tag_1214;
			
			
			document.getElementById("td_actions_"+local_id).innerHTML = "<i class=\"far fa-save\" style=\"color:#3A3;cursor:pointer;\" title=\"Применить\" onclick=\"save_edit_product("+local_id+");\"></i> <i class=\"far fa-window-close\" style=\"color:#C33;cursor:pointer;\" title=\"Отмена\" onclick=\"calcel_edit_product();\"></i>";
			
			//Для честного знака - блок и для этой позиции тоже не доступен для изменения
			document.getElementById("tr_3_"+check_object.products[i].local_id).setAttribute("style", "pointer-events: none; opacity: 0.4;");
			document.getElementById("tr_4_"+check_object.products[i].local_id).setAttribute("style", "pointer-events: none; opacity: 0.4;");
		}
		else
		{
			//Все виджеты делаем недоступными, пока редактируется данная позиция
			document.getElementById("tr_1_"+check_object.products[i].local_id).setAttribute("style", "pointer-events: none; opacity: 0.4;");
			document.getElementById("tr_2_"+check_object.products[i].local_id).setAttribute("style", "pointer-events: none; opacity: 0.4;");
			document.getElementById("tr_3_"+check_object.products[i].local_id).setAttribute("style", "pointer-events: none; opacity: 0.4;");
			document.getElementById("tr_4_"+check_object.products[i].local_id).setAttribute("style", "pointer-events: none; opacity: 0.4;");
		}
	}
	
	
	
	//Все виджеты делаем недоступными, пока редактируется данная позиция
	document.getElementById("div_check_widgets").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("modal_kkt_create_new_check_footer").setAttribute("style", "pointer-events: none; opacity: 0.4;background-color:#AAA;");
	document.getElementById("elem_1").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_2").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_3").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_4").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_5").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_6").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_7").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_8").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	
	
	
	//После нажатия "Сохранить" - запись изменений в объект и preview_check(), "Отмена" - preview_check()
}
// ----------------------------------------------------------------------------
//Отмена режима редактирования без сохранения изменений
function calcel_edit_product()
{
	//Делаем доступной область добавления данных для чека и footer окна (остальные сами перерисуются)
	document.getElementById("div_check_widgets").setAttribute("style", "");
	document.getElementById("modal_kkt_create_new_check_footer").setAttribute("style", "");
	
	
	//Перерисовка предпросмотра чека
	preview_check();
}
// ----------------------------------------------------------------------------
//Сохранение изменений при редактировании позиции чека
function save_edit_product(local_id)
{
	//Флаг - начали делать изменения в окне
	kkt_changes_started = true;
	
	
	for(var i=0; i < check_object.products.length; i++)
	{
		if( parseInt(check_object.products[i].local_id) == parseInt(local_id) )
		{
			//Пересоздаем объект позиции (его local_id - такой же)
			var product = new Object;
			product.local_id = local_id;
			product.name = document.getElementById("edit_name_"+local_id).value;//Наименование
			product.price = document.getElementById("edit_price_"+local_id).value;//Цена
			product.count = document.getElementById("edit_count_"+local_id).value;//Количество
			product.tag_1199 = document.getElementById("edit_1199_"+local_id).value;//Ставка НДС
			product.tag_1214 = document.getElementById("edit_1214_"+local_id).value;//Платежный метод
			product.tag_1212 = document.getElementById("edit_1212_"+local_id).value;//Предмет расчета
			product.order_item_id = check_object.products[i].order_item_id;
			//Маркировка Честный знак
			product.mark_flag = check_object.products[i].mark_flag;
			product.units = new Array();
			if( product.mark_flag == 1 )
			{
				//Копируем старый массив с объектами units
				product.units = JSON.parse( JSON.stringify(check_object.products[i].units) );
				
				//Если количество увеличилось
				if( product.count > check_object.products[i].count )
				{
					//Добавляем пустые юниты
					for( var u = check_object.products[i].count; u < product.count ; u++ )
					{
						product.units[u] = create_unit();
					}
				}
				else if(  product.count < check_object.products[i].count )
				{
					//Если уменьшили количество - убираем лишние юниты из массива
					product.units.splice( product.count, check_object.products[i].count - product.count );
				}
			}

			
			
			//Проверки и расчеты (такие же, как при создании позиции чека)
			if( product.name == "" )
			{
				alert("Наименование товара не заполнено");
				return;
			}
			if( isNaN(product.price) )
			{
				alert("Некорректное значение цены (требуется число)");
				return;
			}
			else if( product.price <= 0 )
			{
				alert("Некорректное значение цены (должно быть больше 0)");
				return;
			}
			if( isNaN(product.count) )
			{
				alert("Некорректное значение количества (требуется число)");
				return;
			}
			if( product.count != parseInt(product.count) || product.count < 1 )
			{
				alert("Некорректное значение количества (требуется целое число больше 0)");
				return;
			}
			
			
			//Проверки пройдены - перезаписываем объект в массиве
			check_object.products[i] = product;
		}
	}
	
	
	//Вызываем функцию "Отмены редактирования" - там идет просто снятие блокировки с виджетов и перерисовка чека
	calcel_edit_product();
}
// ----------------------------------------------------------------------------
//Удаление платежа определенного типа
function delete_payment_from_check_object(type_tag)
{
	for(var i=0; i < check_object.payments.length; i++)
	{
		if( parseInt(check_object.payments[i].type_tag) == parseInt(type_tag) )
		{
			check_object.payments.splice(i, 1);
			break;
		}
	}
	
	//Флаг - начали делать изменения в окне
	kkt_changes_started = true;
	
	//Перерисовка предпросмотра чека
	preview_check();
}
// ----------------------------------------------------------------------------
//Редактирование платежа определенного типа
function edit_payment_in_check_object(type_tag)
{
	for(var i=0; i < check_object.payments.length; i++)
	{
		if( parseInt(check_object.payments[i].type_tag) == parseInt(type_tag) )
		{
			//Показываем поле ввода для редактирования значения
			document.getElementById("td_edit_payment_"+type_tag).innerHTML = "<input type=\"text\" value=\""+check_object.payments[i].amount+"\" id=\"input_edit_payment_"+type_tag+"\" class=\"form-control\" />";
			
			
			//Кнопки Сохранить и отмена
			document.getElementById("td_payment_actions_"+type_tag).innerHTML = "<i class=\"far fa-save\" style=\"color:#3A3;cursor:pointer;\" title=\"Применить\" onclick=\"save_edit_payment("+type_tag+");\"></i> <i class=\"far fa-window-close\" style=\"color:#C33;cursor:pointer;\" title=\"Отмена\" onclick=\"calcel_edit_payment();\"></i>";
			
		}
		else
		{
			//Виджеты для остальных типов платежей делаем недоступными
			document.getElementById("tr_payment_"+check_object.payments[i].type_tag).setAttribute("style", "pointer-events: none; opacity: 0.4;");
		}
	}
	
	
	
	//Все виджеты делаем недоступными, пока редактируется платеж данного типа
	document.getElementById("div_check_widgets").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("modal_kkt_create_new_check_footer").setAttribute("style", "pointer-events: none; opacity: 0.4;background-color:#AAA;");
	document.getElementById("elem_1").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_2").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_3").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_4").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_5").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_6").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	//document.getElementById("elem_7").setAttribute("style", "pointer-events: none; opacity: 0.4;");//Блок с платежами блокировать весь не нужно.
	document.getElementById("elem_8").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	document.getElementById("elem_9").setAttribute("style", "pointer-events: none; opacity: 0.4;");
	//Блокируем виджеты товарных позиций
	for(var i=0; i < check_object.products.length; i++)
	{
		document.getElementById("tr_1_"+check_object.products[i].local_id).setAttribute("style", "pointer-events: none; opacity: 0.4;");
		document.getElementById("tr_2_"+check_object.products[i].local_id).setAttribute("style", "pointer-events: none; opacity: 0.4;");
	}
	
	
	//Флаг - начали делать изменения в окне
	kkt_changes_started = true;
}
// ----------------------------------------------------------------------------
//Отмена редактирования платежа
function calcel_edit_payment()
{
	//Делаем доступной область добавления данных для чека и footer окна (остальные сами перерисуются)
	document.getElementById("div_check_widgets").setAttribute("style", "");
	document.getElementById("modal_kkt_create_new_check_footer").setAttribute("style", "");
	
	
	//Перерисовка предпросмотра чека
	preview_check();
}
// ----------------------------------------------------------------------------
//Сохранить изменение платежа
function save_edit_payment(type_tag)
{
	for(var i=0; i < check_object.payments.length; i++)
	{
		if( parseInt(check_object.payments[i].type_tag) == parseInt(type_tag) )
		{
			//Пересоздаем объект платежа
			var payment = new Object;
			payment.local_id = check_object.payments[i].local_id;//Такой же
			payment.type_tag = type_tag;
			payment.amount = document.getElementById("input_edit_payment_"+type_tag).value;
			
			
			if( isNaN(payment.amount) )
			{
				alert("Некорректное значение суммы платежа (требуется число)");
				return;
			}
			else if( payment.amount <= 0 )
			{
				alert("Некорректное значение суммы платежа (должно быть больше 0)");
				return;
			}
			
			//Перезаписываем объект платежа в массиве платежей
			check_object.payments[i] = payment;
			
			break;
		}
	}
	
	//Флаг - начали делать изменения в окне
	kkt_changes_started = true;
	
	
	//Вызываем функцию "Отмены редактирования" - там идет просто снятие блокировки с виджетов и перерисовка чека
	calcel_edit_payment();
}
// ----------------------------------------------------------------------------
</script>






<script>
//START - Блок для создания чеков по указанным позициям заказов
// -----------------------------------------------------------------------------------------------------------
//Функция, вызываемая по нажатию кнопки "Оформить чек" (для выбранных позиций заказов - на странице "Заказ" и "Позиции заказов")
function create_check_for_orders_items()
{
	var orders_items = getCheckedElements();//Список отмеченных заказов
	if(orders_items.length == 0)
	{
		alert("Выберите товарные позиции из списка");
		return;
	}
	
	//Открываем модальное окно для создания чека
	init_modal_kkt_create_new_check();
	
	
	//Заполняем объект чека позициями
	var sum_by_all_products = 0;//Сумма по всем позициям
	for(var i=0; i < orders_items.length; i++)
	{
		sum_by_all_products = sum_by_all_products + ( orders_items_ids_to_orders_items_objects[orders_items[i]].price*orders_items_ids_to_orders_items_objects[orders_items[i]].count_need );
		
		
		//Формируем объект товара
		var product = new Object;
		product.local_id = product_next_local_id;
		product.name = orders_items_ids_to_orders_items_objects[orders_items[i]].product_name;//Наименование
		product.price = orders_items_ids_to_orders_items_objects[orders_items[i]].price;//Цена
		product.count = orders_items_ids_to_orders_items_objects[orders_items[i]].count_need;//Количество
		product.tag_1199 = check_default_options.check_product_tax;//Ставка НДС
		product.tag_1214 = check_default_options.check_product_paymentMethodType;//Признак способа расчета
		product.tag_1212 = check_default_options.check_product_paymentSubjectType;//Признак предмета расчета
		product.order_item_id = orders_items[i];
		
		
		//Маркировка честный знак. Если настройка по умолчанию "Товары маркируемые" == true, то выставляем флаг
		if(<?php echo $check_default_options['check_product_mark_flag']; ?>)
		{
			product.mark_flag = 1;
		}
		else
		{
			product.mark_flag = 0;
		}
		product.units = init_units_for_product(product.count);//Массив объектов юнитов, в т.ч. для кодов маркировки
		//Разрешительный режим для маркируемых товаров
		if( parseInt('<?php echo $check_default_options['check_product_let_mode_flag']; ?>') == 1 )
		{
			product.let_mode = 1;
		}
		else
		{
			product.let_mode = 0;
		}
		
		
		//Добавляем его в check_object
		check_object.products[check_object.products.length] = product;
		
		//Следующий локальный ID позиции чека
		product_next_local_id++;
	}
	
	
	//Добавляем платеж
	var payment = new Object;
	payment.local_id = payment_next_local_id;
	payment.type_tag = check_default_options.check_payment_type;
	payment.amount = sum_by_all_products;
	check_object.payments[check_object.payments.length] = payment;
	payment_next_local_id++;
	
	//Предпросмотр чека
	preview_check();
}
// -----------------------------------------------------------------------------------------------------------
//Переход на страницу с отображением чеков позиции заказа
function show_order_item_checks(order_item_id)
{
	var filter = new Object;
	
	//...Установка фильтров
	filter.order_item_id = order_item_id;
	
	//Устанавливаем cookie (на полгода)
	var date = new Date(new Date().getTime() + 15552000 * 1000);
	document.cookie = "checks_filter="+JSON.stringify(filter)+"; path=/; expires=" + date.toUTCString();
	
	//Переход на страницу чеков
	var win = window.open('/<?php echo $DP_Config->backend_dir; ?>/shop/onlajn-kassy/checks', '_blank');
	win.focus();
}
// -----------------------------------------------------------------------------------------------------------
//Переход на страницу с отображением чеков по заказу
function show_order_checks(order_id)
{
	var filter = new Object;
	
	//...Установка фильтров
	filter.order_id = order_id;
	
	//Устанавливаем cookie (на полгода)
	var date = new Date(new Date().getTime() + 15552000 * 1000);
	document.cookie = "checks_filter="+JSON.stringify(filter)+"; path=/; expires=" + date.toUTCString();
	
	//Переход на страницу чеков
	var win = window.open('/<?php echo $DP_Config->backend_dir; ?>/shop/onlajn-kassy/checks', '_blank');
	win.focus();
}
// -----------------------------------------------------------------------------------------------------------
//END - Блок для создания чеков по указанным позициям заказов
</script>






<script>
	jQuery( window ).load(function() {
		//Если были созданы чеки, то, после закрытия окна - перезагружаем страницу (чтобы чеки отобразились, например в таблице чеков)
		$("#modal_kkt_create_new_check").on('hidden.bs.modal', function(){
			if( checks_created_count > 0 )
			{
				location.reload();
			}
		});
		
		//Подтверждение закрытия окна - если начаты какие-либо изменения
		$("#modal_kkt_create_new_check").on('hide.bs.modal', function(){
			
			if( kkt_changes_started )
			{
				if( !confirm('При закрытии окна, начатые в нем изменения не сохранятся. Закрыть окно?') )
				{
					return false;
				}
				else
				{
					//Закрываем окно
					
					//Не дожидаемся ответа от скрипта валидации кода маркировки, если она была запущена
					ready_read_mark_code = true;
				}
			}
		});
	});
</script>