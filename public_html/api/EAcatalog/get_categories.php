<?php
// Категории
defined('_EAcatalog_') or die('No access');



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
		
		//$f = fopen($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_categories.json", "w");
		//fwrite($f, json_encode(array('timestamp'=>time(), 'date'=>date('d.m.Y H:i'), 'data_array'=>$data_array)));
	}
	else
	{
		//$f = fopen($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_categories_eror.json", "w");
		//fwrite($f, json_encode(array('timestamp'=>time(), 'date'=>date('d.m.Y H:i'), 'data_array'=>$curl_result)));
	}
}








$categories = array();
foreach($data_array as $category)
{
	if(empty($category['parent']))
	{
		if($category['offers']['types'][0] == 'used' || $category['offers']['types'][1] == 'used'){
			$categories[] = array('id'=>$category['id'], 'name'=>$category['name']);
		}
	}
}


if(empty($categories)){
	echo 'Категории отсутствуют...';
}


// Формируем HTML
if(!empty($categories))
{
?>
	<div class="row">
		<?php
		
		$img_arr = array(
			'Двигатель' => 'dvigatel',
			'Инструмент' => 'komplektuyushhie',
			'Колёсные диски, покрышки' => 'kolyosa--shiny',
			'Кузов внутри' => 'sistema-bezopasnosti',
			'Кузов наружные элементы' => 'kuzov',
			'Кузовные стёкла' => '73',
			'Масла и технические жидкости' => '64',
			'Оптика' => 'sistema-ochistki-far',
			'Пневматическая система' => 'pnevmaticheskaya-sistema',
			'Подвеска двигателя / КПП' => 'glavnaya-peredacha',
			'Подвеска задних колёс' => 'podveska--amortiza2iya',
			'Подвеска передних колёс' => 'podveska-osi--sistema-podveski',
			'Рулевое управление' => 'rulevoe-upravleniya',
			'Система выпуска отработанных газов' => 'sistema-vypuska',
			'Система кондиционирования' => 'kondicioner',
			'Система охлаждения' => 'sistema-oxlazhdeniya',
			'Сопутствующие товары' => 'dopolnitelnye-udobstva',
			'Тормозная система' => 'tormoznaya-sistema',
			'Трансмиссия' => 'driveshaft',
			'Электрооснащение' => 'elektrika'
		);
		
		foreach($categories as $category)
		{
			$background_image = '';
			if($EAcatalog_show_images_icons == true)
			{
				$url = "/api/EAcatalog/images/categories/".$img_arr[$category["name"]].".png";
				if(file_exists($_SERVER["DOCUMENT_ROOT"].$url)){
					$background_image = "background:url('".$url."'); background-size: contain; background-repeat: no-repeat; background-position: right; padding: 35px 0px;";
				}else{
					$background_image = "background:url('/api/EAcatalog/images/marks/no_image.png'); background-size: contain; background-repeat: no-repeat; background-position: right; padding: 35px 0px;";
				}
			}
		?>
			<div class="col-xs-6 col-sm-6 col-md-4 col-lg-3 EAcatalog_tab_element">
				<div onClick="EAcatalog_loading('get_products', '<?php echo $request_object['type']; ?>', '<?php echo $request_object['marka']; ?>', '<?php echo $request_object['marka_name']; ?>', '<?php echo $request_object['model']; ?>', '<?php echo $request_object['model_name']; ?>', '<?php echo $category['id']; ?>', '<?php echo $category['name']; ?>');">
					<div style="<?php echo $background_image; ?>">
						<span style="margin-right: 100px; white-space: normal; position: absolute; top: 40px;"><?php echo $category["name"]; ?></span>
					</div>
				</div>
			</div>
		<?php
		}
		?>
	</div>
<?php
}
?>