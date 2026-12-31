<?php
// Товары
defined('_EAcatalog_') or die('No access');





// Категории

// ................................................................................................................

// Получаем список категорий 2 уровня

$data_array = array();

/*
// Получаем данные из сохраненного лога - только для теста - ПОТОМ УДАЛИТЬ ЭТОТ БЛОК
if(file_exists($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_categories.json"))
{
	$json = file_get_contents($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_categories.json");
	$tmp_log = json_decode($json, true);
	
	if( !empty($tmp_log['timestamp']) && !empty($tmp_log['data_array']) )
	{
		if( (time() - $tmp_log['timestamp']) < (3600 * 840) )
		{
			$data_array = $tmp_log['data_array'];
		}
	}
}
*/

// Получаем данные от API
if(empty($data_array))
{
	$curl_result = GET_curl('/products/categories/vehicles/models/'.$request_object['model']);
	$result = json_decode($curl_result, true);

	if(!empty($result['data']['categories']))
	{
		$data_array = $result['data']['categories'];
	}
}

$categories = array();
foreach($data_array as $category)
{
	if(!empty($category['parent']))
	{
		$parent_id = $category['parent']["id"];
		if($parent_id == $request_object['category']){
			if($category['offers']['types'][0] == 'used' || $category['offers']['types'][1] == 'used'){
				$categories[] = array('id'=>$category['id'], 'name'=>$category['name']);
			}
		}
	}
}


if(empty($request_object['category2']))
{
	$request_object['category2'] = $categories[0]['id'];
}

// ................................................................................................................

/*
if($admin_id > 0)
{
	echo '<pre style="max-height: 300px; overflow: auto;">';
	var_dump($result);
	echo '</pre>';
}
*/










// Товары

$data_array = array();


/*
// Получаем данные из сохраненного лога - только для теста - ПОТОМ УДАЛИТЬ ЭТОТ БЛОК
if(file_exists($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_products.json"))
{
	$json = file_get_contents($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_products.json");
	$tmp_log = json_decode($json, true);
	
	if( !empty($tmp_log['timestamp']) && !empty($tmp_log['data_array']) )
	{
		if( (time() - $tmp_log['timestamp']) < (3600 * 840) )
		{
			$data_array = $tmp_log['data_array'];
		}
	}
}
*/


// Получаем данные от API
if(empty($data_array))
{
	
	$curl_result = GET_curl('/offers/vehicles/models/'.$request_object['model'].'/used?category_id='.$request_object['category2'].'&limit=100');
	$result = json_decode($curl_result, true);

	if(!empty($result['data']))
	{
		$data_array = $result['data'];
		
		//$f = fopen($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_products.json", "w");
		//fwrite($f, json_encode(array('timestamp'=>time(), 'date'=>date('d.m.Y H:i'), 'data_array'=>$data_array)));
	}
	else
	{
		//$f = fopen($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_products_eror.json", "w");
		//fwrite($f, json_encode(array('timestamp'=>time(), 'date'=>date('d.m.Y H:i'), 'data_array'=>$curl_result)));
	}

}


/*
if($admin_id > 0)
{
	echo '<pre style="max-height: 300px; overflow: auto;">';
	var_dump($result);
	echo '</pre>';
}
*/


// Формируем HTML
if(!empty($categories))
{
?>
	<div class="row">
	
		<div class="col-xs-12 col-sm-12 col-md-4">
		
			<div class="EA_search_container">
				<input type="text" id="EA_searchInput" placeholder="Поиск по разделам..." />
			</div>
			
			<ul id="EA_list">
			<?php
			foreach($categories as $category)
			{
			?>
				<li>
					<div onClick="EAcatalog_loading('get_products', '<?php echo $request_object['type']; ?>', '<?php echo $request_object['marka']; ?>', '<?php echo $request_object['marka_name']; ?>', '<?php echo $request_object['model']; ?>', '<?php echo $request_object['model_name']; ?>', '<?php echo $request_object['category']; ?>', '<?php echo $request_object['category_name']; ?>', '<?php echo $category['id']; ?>', '<?php echo $category['name']; ?>');">
						<div>
							<span><?php echo $category["name"]; ?></span>
						</div>
					</div>
				</li>
			<?php
			}
			?>
			</ul>
			
		</div>
		
		
		
		
		
		<div class="col-xs-12 col-sm-12 col-md-8">
			<div id="EA_products_div">
				
				<?php
				// ------------------------------------------------
				
				// Наценки
				
				require_once($_SERVER["DOCUMENT_ROOT"]."/content/shop/order_process/get_customer_offices.php");
				$office_id = $customer_offices[0];
				
				$markups = array();
				$markups_query = $db_link->prepare('SELECT `min_point`, `max_point`, `markup`/100 AS `markup` FROM `shop_offices_storages_map` WHERE `office_id` = ? AND `storage_id` = ? AND `group_id`=? ORDER BY `min_point`;');
				$markups_query->execute( array($office_id, $storage_id, $group_id) );
				while( $markup = $markups_query->fetch() )
				{
					array_push($markups, $markup );
				}
				
				// ------------------------------------------------
				
				if(empty($data_array["products"])){
					echo 'Товары в данной категории отсутствуют...';
				}
				
				// Цикл по товарам
				foreach($data_array["products"] as $key => $product)
				{
					$price = 0;
					$exist = 0;
					
					// Цикл по ценам что бы найти цену данного товара
					foreach($data_array['offers'] as $offer)
					{
						if($offer['product_id'] == $key)
						{
							
							$offer_id = $offer['id'];
							
							$product['name']['name'] = $product['name']['name'] . ' ('.$offer['id'].')';// Добавляем к наименованию ID складской записи
							
							$manufacturer = $data_array['manufacturer_codes'][$product['manufacturer_code']]['manufacturer']['name'];
							$article = $data_array['manufacturer_codes'][$product['manufacturer_code']]['code'];
							$article_show = $data_array['manufacturer_codes'][$product['manufacturer_code']]['code'];
							$name = $product['name']['name'];
							$exist = $offer['quantity'];
							$price = $offer['price'];
							$time_to_exe = 1;
							$time_to_exe_guaranteed = 10;
							$storage = '';
							$min_order = $offer['multiple'];
							$probability = 100;
							$office_id = 1;
							$storage_id = 3;
							$price_purchase = $offer['price'];
							$markup = 0;
							
							$json_params = '';
							// Б.У.
							if($product['condition'] == 'used'){
								$json_params = json_encode(array('used'=>1, 'product_id'=>$key, 'offer_id'=>$offer_id));// Для того что бы добавлять в корзину одинаковые товары
							}
							
							$product_type = 2;
							
							
							// Наценка
							// ------------------------------------------------
							
							$work_price = $price;//Берем закупочную цену
							
							//Ищем наценку для этой цены и обрабатываем округление
							foreach( $markups AS $markup_range )
							{
								if( $work_price >= $markup_range["min_point"] && $work_price <= $markup_range["max_point"] )
								{
									//Добавили наценку
									$work_price = $work_price + $work_price*$markup_range["markup"];
									
									$work_price = number_format($work_price, 2, '.', '');//Округление по умолчанию
									
									//Округление цены
									if($DP_Config->price_rounding == '1')//Без копеечной части
									{
										if($work_price > (int)$work_price)
										{
											$work_price = (int)$work_price+1;
										}
										else
										{
											$work_price = (int)$work_price;
										}
									}
									else if($DP_Config->price_rounding == '2')//До 5 руб
									{
										$work_price = (integer)$work_price;
										$price_str = (string)$work_price;
										$price_str_last_char = (integer)$price_str[strlen($price_str)-1];
										if($price_str_last_char > 0 && $price_str_last_char < 5)
										{
											$work_price = $work_price + (5 - $price_str_last_char);
										}
										else if($price_str_last_char > 5 && $price_str_last_char <= 9)
										{
											$work_price = $work_price + (10 - $price_str_last_char);
										}
									}
									else if($DP_Config->price_rounding == '3')//До 10 руб
									{
										$work_price = (integer)$work_price;
										$price_str = (string)$work_price;
										$price_str_last_char = (integer)$price_str[strlen($price_str)-1];
										if($price_str_last_char != 0)
										{
											$work_price = $work_price + (10 - $price_str_last_char);
										}
									}
									
									$price = $work_price;
									$markup = (int)($markup_range["markup"]*100);
									
									break;
								}
							}
							
							// ------------------------------------------------
							
							
							$check_hash = md5($manufacturer.$article.$article_show.$name.$exist.$price.$time_to_exe.$time_to_exe_guaranteed.$storage.$min_order.$probability.$office_id.$storage_id.$price_purchase.$markup.$json_params.$product_type.$DP_Config->tech_key);
							
							
							$count_need = 1;
							
							$product_object = array(
								'manufacturer' => $manufacturer,
								'article' => $article,
								'article_show' => $article_show,
								'name' => $name,
								'exist' => $exist,
								'price' => $price,
								'time_to_exe' => $time_to_exe,
								'time_to_exe_guaranteed' => $time_to_exe_guaranteed,
								'storage' => $storage,
								'min_order' => $min_order,
								'probability' => $probability,
								'office_id' => $office_id,
								'storage_id' => $storage_id,
								'price_purchase' => $price_purchase,
								'markup' => $markup,
								'json_params' => $json_params,
								'product_type' => $product_type,
								'check_hash' => $check_hash,
								'count_need' => $count_need
							);
							
							break;
						}
					}
					
					// Если нет цены или наличия пропускаем товара
					if($price <= 0 || $exist <= 0){
						continue;
					}
					
					// Отображаем HTML
					?>
					<div class="col-sm-6 col-md-6">
					<div style="margin-bottom:30px; margin-bottom: 30px; border: 1px solid #eee; border-radius: 5px; padding: 15px; position: relative;">
						
						<?php
						// Картинка
						$img = $product['media']['images'][0]['thumbnail'];
						?>
						<div class="EAcatalog_product_img" style="display: inline-block; position:relative;">
							<div onClick="EAcatalog_loading('get_product_all_info', '<?php echo $request_object['type']; ?>', '<?php echo $request_object['marka']; ?>', '<?php echo $request_object['marka_name']; ?>', '<?php echo $request_object['model']; ?>', '<?php echo $request_object['model_name']; ?>', '<?php echo $request_object['category']; ?>', '<?php echo $request_object['category_name']; ?>', '<?php echo $request_object['category2']; ?>', '<?php echo $request_object['category2_name']; ?>', '<?php echo $offer_id; ?>');" style="display: inline-block; width: 120px; height: 100px; background: url('<?php echo $img; ?>'); background-size: contain; background-repeat: no-repeat;"><i style="position: absolute; font-size: 50px; color: #fff; opacity: .8; top: 17px; left: 37px;" class="fa fa-search" aria-hidden="true"></i></div>
						</div>
						
						<div id="EAcatalog_product_img_big_<?php echo $offer_id; ?>" style="display: none;"></div>
						
						<div class="EAcatalog_product_text" style="display: inline-block; vertical-align: top; margin-left: 15px;">
							
							<div style="display: inline-block; font-size: 18px; font-weight: 500;">
								<?php
								// Производитель и Артикул
								echo $data_array['manufacturer_codes'][$product['manufacturer_code']]['manufacturer']['name'] .' '. $data_array['manufacturer_codes'][$product['manufacturer_code']]['code'];
								?>
							</div>
							
							<div style="color:#a58b8b;"><small><?php echo $product['name']['name']; ?></small></div>
							
							<div>
								<?php
								if(!isset($product['attributes']['wearout'])){
									echo 'Состояние: <small style="color: #34c153;">Отличное</small>';
								}else if($product['attributes']['wearout'] <= 30){
									echo 'Состояние: <small style="color: #3ba2c1;">Хорошее</small>';
								}else{
									echo 'Состояние: <small style="color: #ff768f;">Удовлетворительное</small>';
								}
								?>
							</div>
							
							<div>
								<?php
								// Состояние товара
								if($product['condition'] == 'new'){
									echo '<span style="color: #55d513; border: 1px solid #55d513; border-radius: 5px; padding: 1px 5px; line-height: 1em; font-size: 12px;">Новый</span>';
								}
								if($product['condition'] == 'used'){
									echo '<span style="color: #34aad7; border: 1px solid #34aad7; border-radius: 5px; padding: 1px 5px; line-height: 1em; font-size: 12px;">Б/У</span>';
								}
								?>
								
								<small style="color:#a58b8b;">В наличии: <?php echo $exist; ?> шт.</small>
								<br/>
								<small style="color:#a58b8b;">Срок поставки: <?php echo $time_to_exe .' - '. $time_to_exe_guaranteed; ?> дн.</small>
								
							</div>
							
							<span style="font-size: 16px; font-weight: bold;">Цена: <?php echo number_format($price, 2, '.', ' '); ?></span>
							<br/>
							<a style="width: 100%;" class="btn btn-ar btn-primary" onClick="EAcatalog_addToCart('<?php echo $offer_id; ?>')">В корзину</a>
							
						</div>
						
						<span style="display:none;" id="EAcatalog_product_object_<?php echo $offer_id; ?>"><?php echo json_encode($product_object); ?></span>
						
					</div>
					</div>
					<?php
				}
				?>
			</div>
		</div>
		
	</div>
<?php
}
?>