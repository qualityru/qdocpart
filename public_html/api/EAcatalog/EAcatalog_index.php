<?php
// Запрашиваем настройки подключения со склада
$query = $db_link->prepare("SELECT * FROM `shop_storages` WHERE `interface_type` IN(SELECT `id` FROM `shop_storages_interfaces_types` WHERE `handler_folder` = 'euroauto');");
$query->execute();

$flag_show_catalog = false;

while($record = $query->fetch())
{
	if(!empty($record['connection_options']))
	{
		$connection_options = json_decode($record['connection_options'], true);
		if($connection_options['EAcatalog_active'] == 1)
		{
			$flag_show_catalog = true;
			break;
		}
	}
}
if($flag_show_catalog)
	{
?>
<!-- EAcatalog -->

<div>
	<div class="container">
		<div class="row">
			<div class="col-lg-12">
			
				<div id="EAcatalog_container">
					
				</div>
				
			</div>
		</div>
	</div>
</div>


<link href="/api/EAcatalog/style.css?v=<?php echo time(); ?>" rel="stylesheet" type="text/css"/>
<script src="/api/EAcatalog/api.js?v=<?php echo time(); ?>"></script>

<?php /*
<link href="/lib/Lightbox/css/lightbox.css" rel="stylesheet" type="text/css"/>
<script type="text/javascript" src="/lib/Lightbox/js/lightbox.js"></script>
*/ ?>

<?php	
}
?>