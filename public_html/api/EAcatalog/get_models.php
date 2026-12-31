<?php
// Mодели транспортного средства выбранной ранее марки автомобиля
defined('_EAcatalog_') or die('No access');



$data_array = array();


/*
// Получаем данные из сохраненного лога - только для теста - ПОТОМ УДАЛИТЬ ЭТОТ БЛОК
if(file_exists($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_models.json"))
{
	$json = file_get_contents($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_models.json");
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
	$curl_result = GET_curl('/vehicles/manufacturers/'.$request_object['marka'].'/models/'.$request_object['type']);
	$result = json_decode($curl_result, true);

	if(!empty($result['data']['models']))
	{
		$data_array = $result['data']['models'];
		
		//$f = fopen($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_models.json", "w");
		//fwrite($f, json_encode(array('timestamp'=>time(), 'date'=>date('d.m.Y H:i'), 'data_array'=>$data_array)));
	}
	else
	{
		//$f = fopen($_SERVER["DOCUMENT_ROOT"]."/api/EAcatalog/.ht_models_eror.json", "w");
		//fwrite($f, json_encode(array('timestamp'=>time(), 'date'=>date('d.m.Y H:i'), 'data_array'=>$curl_result)));
	}
}








// Формируем HTML
if(!empty($data_array))
{
?>
	<div class="row">
		<?php
		foreach($data_array as $model)
		{
			$background_image = '';
			if($EAcatalog_show_images_icons == true)
			{
				$url = $model["media"]["images"][0]["url"];
				if(!empty($url)){
					$background_image = "padding: 7px 0px; background:url('".$url."'); background-size: contain; background-repeat: no-repeat; background-position: right;";
				}else{
					$background_image = "padding: 7px 0px; background:url('/api/EAcatalog/images/marks/no_image.png'); background-size: contain; background-repeat: no-repeat; background-position: right;";
				}
			}
		?>
			<div class="col-xs-6 col-sm-6 col-md-4 col-lg-3 EAcatalog_tab_element">
				<div onClick="EAcatalog_loading('get_categories', '<?php echo $model["type"]; ?>', '<?php echo $model["manufacturer"]["id"]; ?>', '<?php echo $model["manufacturer"]["name"]; ?>', '<?php echo $model["id"]; ?>', '<?php echo $model["name"]; ?>');">
					<div style="<?php echo $background_image; ?>">
						<span><?php echo $model["name"]; ?></span>
						<div><small><?php echo $model["years"][0] .' - '. $model["years"][1]; ?></small></div>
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