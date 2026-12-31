<?php
// Mарки транспортных средств
defined('_EAcatalog_') or die('No access');



$data_array = array();



// Получаем данные из сохраненного лога
if(file_exists($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_marks.json"))
{
	$json = file_get_contents($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_marks.json");
	$tmp_log = json_decode($json, true);
	
	if( !empty($tmp_log['timestamp']) && !empty($tmp_log['data_array']) )
	{
		if( (time() - $tmp_log['timestamp']) < (3600 * 24) )
		{
			$data_array = $tmp_log['data_array'];
		}
	}
}



// Получаем данные от API
if(empty($data_array))
{
	$curl_result = GET_curl('/vehicles/manufacturers');
	$result = json_decode($curl_result, true);

	if(!empty($result['data']['manufacturers']))
	{
		$data_array = $result['data']['manufacturers'];
		
		$f = fopen($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_marks.json", "w");
		fwrite($f, json_encode(array('timestamp'=>time(), 'date'=>date('d.m.Y H:i'), 'data_array'=>$data_array)));
	}
	else
	{
		$f = fopen($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_marks_eror.json", "w");
		fwrite($f, json_encode(array('timestamp'=>time(), 'date'=>date('d.m.Y H:i'), 'data_array'=>$curl_result)));
	}
}



// Формируем HTML
if(!empty($data_array))
{
	$data = array();// Общий массив данных со всеми марками
	
	
	// Разбиваем марки по типу ТС которые доступны для отображения согласно натсройкам
	foreach($data_array as $item)
	{
		if(isset($item['models']['types']))
		{
			foreach($item['models']['types'] as $type)
			{
				if($type == 'car' && $type_show_car == true)
				{
					$data['car'][] = array('id'=>$item['id'], 'name'=>$item['name']);// Легковые
				}
				else if($type == 'truck' && $type_show_truck == true)
				{
					$data['truck'][] = array('id'=>$item['id'], 'name'=>$item['name']);// Грузовые
				}
				else if($type == 'moto' && $type_show_moto == true)
				{
					$data['moto'][]= array('id'=>$item['id'], 'name'=>$item['name']);// Мотоциклы
				}
			}
		}
	}
	
	
	if(!empty($data))
	{
		// Выводим типы ТС если включено отображение более 1 типа ТС
		if(count($data) > 1)
		{
		?>
			<div id="EA_header_btn_type_box">
				<?php
				foreach($data as $type => $arr)
				{
					if(!empty($arr))
					{
						// Проверяем включено ли отображение данного типа ТС
						if(${'type_show_'.$type})
						{
							$class = '';
							if($type == $request_object['type']){
								$class = 'active';
							}
							?>
							<div class="EA_header_btn_type <?php echo $class; ?>" onClick="EAcatalog_loading('get_marks', '<?php echo $type; ?>');">
								<?php
								if($type == 'car')
								{
									echo 'Легковые';
								}
								else if($type == 'truck')
								{
									echo 'Грузовые';
								}
								else if($type == 'moto')
								{
									echo 'Мотоциклы';
								}
								?>
							</div>
							<?php
						}
						else
						{
							continue;
						}
					}
				}
				?>
			</div>
		<?php
		}else{
			echo '<div><br/><br/></div>';
		}
	
	
		// Выводим основную шапку с блоками марка, модель и т.д.
		?>
		<div class="hidden-xs hidden-sm" style="position: absolute; top: 30px; right: 15px; font-size: 16px; background: #f2f2f2; display: inline-block; margin-bottom: 5px; border-radius: 7px; padding: 3px 13px;">Подбор Б/У запчастей по марке автомобиля:</div>
		<div id="EAcatalog_header">
			<div id="EAcatalog_header_btn_marks" class="EAcatalog_header_btn active" onClick="EAcatalog_header_show_box('marks');"><span id="EAcatalog_header_btn_marks_span">Выберите марку</span> <i class="fa fa-chevron-down" aria-hidden="true"></i></div>
			<div id="EAcatalog_header_btn_models" class="EAcatalog_header_btn" onClick="EAcatalog_header_show_box('models');"><span id="EAcatalog_header_btn_models_span">Модель</span> <i class="fa fa-chevron-down" aria-hidden="true"></i></div>
			<div id="EAcatalog_header_btn_categories" class="EAcatalog_header_btn" onClick="EAcatalog_header_show_box('categories');"><span id="EAcatalog_header_btn_categories_span">Категории</span> <i class="fa fa-chevron-down" aria-hidden="true"></i></div>
			<div id="EAcatalog_header_btn_products" class="EAcatalog_header_btn" onClick="EAcatalog_header_show_box('products');"><span id="EAcatalog_header_btn_products_span">Товары</span> <i class="fa fa-chevron-down" aria-hidden="true"></i></div>
		</div>
		<?php
		
		
		// Выводим основной контетн страницы
		foreach($data as $type => $arr)
		{
			if(!empty($arr))
			{
				// Если выбранный тип ТС не равен обрабатываемому тогда пропускаем блок марок данного типа
				if($request_object['type'] != $type)
				{
					continue;
				}
				?>
				
				
				<div id="EAcatalog_content_marks" class="EA_content_box">
					<div class="row">
					
					
						<?php
						if($EAcatalog_show_images_icons == true)
						{
							// Формируем Большие популярные марки
							foreach($arr as $marka)
							{
								$marka["name"] = trim($marka["name"]);
								
								if( !in_array($marka["name"], ${'big_popular_'.$request_object['type']}) ){
									continue;
								}
								
								$big_popular_flag = true;
								
								$background_image = '';
								$url = "/api/EAcatalog/images/marks/". str_replace(' ','-',strtolower($marka["name"])) .".png";
								if(file_exists($_SERVER["DOCUMENT_ROOT"].$url)){
									$background_image = "background:url('".$url."'); background-size: contain; background-repeat: no-repeat; background-position: center;";
								}else{
									$background_image = "background:url('/api/EAcatalog/images/marks/no_image.png'); background-size: contain; background-repeat: no-repeat; background-position: center;";
								}
								
								?>
								<div class="col-xs-1 hidden-xs hidden-sm EAcatalog_tab_element_BIG <?php echo $class; ?>">
									<div onClick="EAcatalog_loading('get_models', '<?php echo $type; ?>', '<?php echo $marka["id"]; ?>', '<?php echo $marka["name"]; ?>');"><div style="<?php echo $background_image; ?> padding: 7px 0px; height: 45px;" title="<?php echo $marka["name"]; ?>"></div></div>
								</div>
							<?php
							}
							
							if($big_popular_flag){
								echo '<div style="margin-bottom:20px;" class="row hidden-xs hidden-sm"></div>';
							}
						}
						?>
					
					
					
					
					
						<?php
						// Формируем быстрые кнопки букв
						$popular_flag = false;
						$letters = array();
						foreach($arr as $marka)
						{
							$marka["name"] = trim($marka["name"]);
							if( in_array($marka["name"], ${'filter_'.$request_object['type']}) ){
								continue;
							}
							$letter = (string) mb_substr($marka["name"],0,1,'UTF-8');
							if(!in_array($letter, $letters)){
								$letters[] = $letter;
							}
							if( in_array($marka["name"], ${'popular_'.$request_object['type']}) ){
								$popular_flag = true;
							}
						}
						
						if(!empty($letters)){
						?>
						<div class="col-md-12">
							<ul class="EAcatalog_nav_letters">
								<?php
								if($popular_flag){
									?>
									<li id="EAcatalog_nav_letter_popular" class="active" onClick="EAcatalog_letter('popular');">Популярные</li>
									<li id="EAcatalog_nav_letter_all" onClick="EAcatalog_letter('all');">Все</li>
									<?php
								}else{
									?>
									<li id="EAcatalog_nav_letter_all" class="active" onClick="EAcatalog_letter('all');">Все</li>
									<?php
								}
								?>
								
								<?php
								foreach($letters as $letter)
								{
								?>
								<li id="EAcatalog_nav_letter_<?php echo $letter; ?>" onClick="EAcatalog_letter('<?php echo $letter; ?>');"><?php echo $letter; ?></li>
								<?php
								}
								?>
							</ul>
						</div>
						<?php
						}
						?>
						
						
						
						
						
						<?php
						// Формируем блоки марок
						foreach($arr as $marka)
						{
							$marka["name"] = trim($marka["name"]);
							if( in_array($marka["name"], ${'filter_'.$request_object['type']}) ){
								continue;
							}
							$letter = (string) mb_substr($marka["name"],0,1,'UTF-8');
							$class = 'letter_'.$letter;
							if($popular_flag){
								if( in_array($marka["name"], ${'popular_'.$request_object['type']}) ){
									$class .= ' popular';
								}else{
									$class .= ' hidden';
								}
							}
							
							$background_image = '';
							if($EAcatalog_show_images_icons == true)
							{
								$url = "/api/EAcatalog/images/marks/". str_replace(' ','-',strtolower($marka["name"])) .".png";
								if(file_exists($_SERVER["DOCUMENT_ROOT"].$url)){
									$background_image = "padding: 7px 0px; background:url('".$url."'); background-size: contain; background-repeat: no-repeat; background-position: right;";
								}else{
									$background_image = "padding: 7px 0px; background:url('/api/EAcatalog/images/marks/no_image.png'); background-size: contain; background-repeat: no-repeat; background-position: right;";
								}
							}
							?>
							<div class="col-xs-6 col-sm-6 col-md-3 EAcatalog_tab_element <?php echo $class; ?>">
								<div onClick="EAcatalog_loading('get_models', '<?php echo $type; ?>', '<?php echo $marka["id"]; ?>', '<?php echo $marka["name"]; ?>');"><div style="<?php echo $background_image; ?>"><?php echo $marka["name"]; ?></div></div>
							</div>
						<?php
						}
						?>
					
					
					</div>
				</div>
				
				<div id="EAcatalog_content_models" class="EA_content_box hidden"></div>
				<div id="EAcatalog_content_categories" class="EA_content_box hidden"></div>
				<div id="EAcatalog_content_products" class="EA_content_box hidden"></div>
				
				<?php
			}
		}
	}
}
?>