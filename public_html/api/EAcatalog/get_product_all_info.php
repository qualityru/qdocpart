<?php
// Товар - подробная информация, получаем все картинки
defined('_EAcatalog_') or die('No access');




// Товар

$data_array = array();


// Получаем данные от API
if(empty($data_array))
{
	
	$curl_result = GET_curl('/offers/'.$request_object['offer_id']);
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
	var_dump($result['data']['product']['media']['images']);
	echo '</pre>';
}
exit;
*/

// Формируем HTML
if(!empty($result['data']['product']['media']['images']))
{
	$i = 0;
	
	foreach($result['data']['product']['media']['images'] as $image)
	{
		$url = '';
		$i++;
		
		if($EAcatalog_show_big_images_product)
		{
			$url = $image['url'];
		}
		else
		{
			$url = $image['thumbnail'];
		}
		
		if(!empty($url))
		{
			?>
			<a id="EAcatalog_product_img_big_<?php echo $request_object['offer_id'] .'_'. $i; ?>" href="<?php echo $url; ?>" rel="lightbox-product-EA-<?php echo $request_object['offer_id']; ?>">img <?php echo $i; ?></a>
			<?php
		}
	}
}
?>