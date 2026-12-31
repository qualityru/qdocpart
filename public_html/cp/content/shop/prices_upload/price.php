<?php
/**
 * Страница для создания и редактирования одного прайс-листа
*/
defined('_ASTEXE_') or die('No access');
?>

<?php
if( !empty($_POST["action"]) )//Действия
{
	// -------------------------------------------------------------------------------
	//Защита от CSRF-атак
	require_once($_SERVER["DOCUMENT_ROOT"]."/content/users/stop_csrf.php");
	// -------------------------------------------------------------------------------
	
	
    //Данные формы - одинаково для создания и редактирования
    $price_id = $_POST["price_id"];
    $name = htmlentities($_POST["name"]);
    $load_mode = $_POST["load_mode"];
    
    $ftp_host = $_POST["ftp_host"];
    $ftp_user = $_POST["ftp_user"];
    $ftp_password = $_POST["ftp_password"];
    
    $sender_email = $_POST["sender_email"];
	
	$delete_email_messages = 0;//Этот параметр больше не используется
	
	/*
	if( isset($_POST['delete_email_messages']) && $_POST['delete_email_messages'] == 'delete_email_messages' )
	{
		$delete_email_messages = 1;
	}
	else
	{
		$delete_email_messages = 0;
	}
	*/
	
	
    
    $strings_to_left = (int)$_POST["strings_to_left"];
    $manufacturer_col = (int)$_POST["manufacturer_col"];
    $article_col = (int)$_POST["article_col"];
    $name_col = (int)$_POST["name_col"];
    $exist_col = (int)$_POST["exist_col"];
    $price_col = (int)$_POST["price_col"];
    $time_to_exe_col = (int)$_POST["time_to_exe_col"];
    $storage_col = (int)$_POST["storage_col"];
    $min_order_col = (int)$_POST["min_order_col"];
    
	$used_col = (int)$_POST["used_col"];
	$images_col = (int)$_POST["images_col"];
    $certificate_col = (int)$_POST["certificate_col"];
    $dop_1_col = (int)$_POST["dop_1_col"];
    $dop_2_col = (int)$_POST["dop_2_col"];
    $dop_3_col = (int)$_POST["dop_3_col"];
    $dop_4_col = (int)$_POST["dop_4_col"];
    $dop_5_col = (int)$_POST["dop_5_col"];
    
	$file_name_substring = $_POST["file_name_substring"];
	
    $clean_before = 0;
    if(!empty($_POST["clean_before"]))
    {
        $clean_before = 1;
    }
    
    $link = trim($_POST["link"]);
	$encoding = trim($_POST["encoding"]);
	$separator = trim($_POST["separator"]);
	$h_time = (int) trim($_POST["h_time"]);
	
	$encoding_file = trim($_POST["encoding_file"]);
	$separator_file = trim($_POST["separator_file"]);
	$encoding = $encoding_file;
	$separator = $separator_file;
	/*
	if($load_mode == 1){
		$encoding = $encoding_file;
		$separator = $separator_file;
	}
	*/
	
	
	#Доработки при pyprices
	//Подстрока в имени архива
	$file_name_substring_arch = $_POST['file_name_substring_arch'];
	//Имя папки на FTP
	$ftp_folder = trim($_POST['ftp_folder']);
	//Не помечать письма прочитанными при обработке
	if( isset($_POST['not_mark_seen_email_messages']) && $_POST['not_mark_seen_email_messages'] == 'not_mark_seen_email_messages' )
	{
		$not_mark_seen_email_messages = 1;
	}
	else
	{
		$not_mark_seen_email_messages = 0;
	}
	//Подстрока в теме письма
	$message_header_substring = $_POST['message_header_substring'];
	
	
	if($h_time < 1){
		$h_time = 1;
	}
	
	
	// Значения по умолчанию
	$manufacturer_def = trim($_POST["manufacturer_def"]);
	$article_def = trim($_POST["article_def"]);
	$name_def = trim($_POST["name_def"]);
	$exist_def = trim($_POST["exist_def"]);
	$price_def = trim($_POST["price_def"]);
	$time_to_exe_def = trim($_POST["time_to_exe_def"]);
	$storage_def = trim($_POST["storage_def"]);
	$min_order_def = trim($_POST["min_order_def"]);
	$used_def = trim($_POST["used_def"]);
	$images_def = trim($_POST["images_def"]);
	$certificate_def = trim($_POST["certificate_def"]);
	$dop_1_def = trim($_POST["dop_1_def"]);
	$dop_2_def = trim($_POST["dop_2_def"]);
	$dop_3_def = trim($_POST["dop_3_def"]);
	$dop_4_def = trim($_POST["dop_4_def"]);
	$dop_5_def = trim($_POST["dop_5_def"]);
	
	
    if($_POST["action"] == "create")
    {
        if( $db_link->prepare("INSERT INTO `shop_docpart_prices` (`name`, `load_mode`, `ftp_host`, `ftp_user`, `ftp_password`, `sender_email`, `delete_email_messages`, `strings_to_left`, `manufacturer_col`, `article_col`, `name_col`, `exist_col`, `price_col`, `time_to_exe_col`, `storage_col`, `clean_before`, `min_order_col`, `used_col`, `images_col`, `certificate_col`, `dop_1_col`, `dop_2_col`, `dop_3_col`, `dop_4_col`, `dop_5_col`, `file_name_substring`, `link`, `encoding`, `separator`, `h_time`, `file_name_substring_arch`, `ftp_folder`, `not_mark_seen_email_messages`, `message_header_substring`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?);")->execute( array($name, $load_mode, $ftp_host, $ftp_user, $ftp_password, $sender_email, $delete_email_messages, $strings_to_left, $manufacturer_col, $article_col, $name_col, $exist_col, $price_col, $time_to_exe_col, $storage_col, $clean_before, $min_order_col, $used_col, $images_col, $certificate_col, $dop_1_col, $dop_2_col, $dop_3_col, $dop_4_col, $dop_5_col, $file_name_substring, $link, $encoding, $separator, $h_time, $file_name_substring_arch, $ftp_folder, $not_mark_seen_email_messages, $message_header_substring) ) != true)
        {
            $error_message = "Не удалось создать учетную запись прайс-листа";
            ?>
            <script>
                location="/<?php echo $DP_Config->backend_dir; ?>/shop/prices/price?error_message=<?php echo $error_message; ?>";
            </script>
            <?php
            exit;
        }
        else//Учетная запись создана
        {
            //Получаем ID созданной записи
            $price_id = $db_link->lastInsertId();
            
			// Значения по умолчанию
			if( $db_link->prepare("INSERT INTO `shop_docpart_prices_default_value` (`id`, `price_id`, `manufacturer_def`, `article_def`, `name_def`, `exist_def`, `price_def`, `time_to_exe_def`, `storage_def`, `min_order_def`, `used_def`, `images_def`, `certificate_def`, `dop_1_def`, `dop_2_def`, `dop_3_def`, `dop_4_def`, `dop_5_def`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?);")->execute( array(NULL, $price_id, $manufacturer_def, $article_def, $name_def, $exist_def, $price_def, $time_to_exe_def, $storage_def, $min_order_def, $used_def, $images_def, $certificate_def, $dop_1_def, $dop_2_def, $dop_3_def, $dop_4_def, $dop_5_def) ) != true)
			{
				$error_message = "Не удалось записать значение по умолчанию для прайс-листа";
				?>
				<script>
					location="/<?php echo $DP_Config->backend_dir; ?>/shop/prices/price?price_id=<?php echo $price_id; ?>&error_message=<?php echo $error_message; ?>";
				</script>
				<?php
				exit;
			}
			
            $success_message = "Конфигурация успешно создана";
			?>
			<script>
				location="/<?php echo $DP_Config->backend_dir; ?>/shop/prices/price?price_id=<?php echo $price_id; ?>&success_message=<?php echo $success_message; ?>";
			</script>
			<?php
			exit;
        }
    }
    else//Редактирование
    {
        $SQL_UPDATE = "UPDATE `shop_docpart_prices` SET 
            `name` = ?, 
            `load_mode` = ?, 
            `ftp_host` = ?, 
            `ftp_user` = ?, 
            `ftp_password` = ?, 
            `sender_email` = ?, 
			`delete_email_messages` = ?, 
            `strings_to_left` = ?, 
            `manufacturer_col` = ?, 
            `article_col` = ?,
            `name_col` = ?, 
            `exist_col` = ?, 
            `price_col` = ?, 
            `time_to_exe_col` = ?, 
            `storage_col` = ?, 
            `clean_before` = ?,
            `min_order_col` = ?,
			`used_col` = ?,
			`images_col` = ?,
			`certificate_col` = ?,
			`dop_1_col` = ?,
			`dop_2_col` = ?,
			`dop_3_col` = ?,
			`dop_4_col` = ?,
			`dop_5_col` = ?,
			`file_name_substring` = ?, 
			`link` = ?, 
			`encoding` = ?, 
			`separator` = ?, 
			`h_time` = ?,
			`file_name_substring_arch` = ?, 
			`ftp_folder` = ?, 
			`not_mark_seen_email_messages` = ?, 
			`message_header_substring` = ?
            WHERE `id` = ?;";
			
			
		$binding_values = array($name, $load_mode, $ftp_host, $ftp_user, $ftp_password, $sender_email, $delete_email_messages, $strings_to_left, $manufacturer_col, $article_col, $name_col, $exist_col, $price_col, $time_to_exe_col, $storage_col, $clean_before, $min_order_col, $used_col, $images_col, $certificate_col, $dop_1_col, $dop_2_col, $dop_3_col, $dop_4_col, $dop_5_col, $file_name_substring, $link, $encoding, $separator, $h_time, $file_name_substring_arch, $ftp_folder, $not_mark_seen_email_messages, $message_header_substring, $price_id);
			
        
        
        if( $db_link->prepare($SQL_UPDATE)->execute($binding_values) != true)
        {
            $error_message = "Не удалось обновить учетную запись прайс-листа";
            ?>
            <script>
                location="/<?php echo $DP_Config->backend_dir; ?>/shop/prices/price?price_id=<?php echo $price_id; ?>&error_message=<?php echo $error_message; ?>";
            </script>
            <?php
            exit;
        }
        else//Учетную запись обновили
        {
			// Значения по умолчанию
			$price_query = $db_link->prepare("SELECT * FROM `shop_docpart_prices_default_value` WHERE `price_id` = ?;");
			$price_query->execute( array($price_id) );
			$price_record_def = $price_query->fetch();
			
			if(empty($price_record_def))
			{
				if( $db_link->prepare("INSERT INTO `shop_docpart_prices_default_value` (`id`, `price_id`, `manufacturer_def`, `article_def`, `name_def`, `exist_def`, `price_def`, `time_to_exe_def`, `storage_def`, `min_order_def`, `used_def`, `images_def`, `certificate_def`, `dop_1_def`, `dop_2_def`, `dop_3_def`, `dop_4_def`, `dop_5_def`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?);")->execute( array(NULL, $price_id, $manufacturer_def, $article_def, $name_def, $exist_def, $price_def, $time_to_exe_def, $storage_def, $min_order_def, $used_def, $images_def, $certificate_def, $dop_1_def, $dop_2_def, $dop_3_def, $dop_4_def, $dop_5_def) ) != true)
				{
					$error_message = "Не удалось записать значение по умолчанию для прайс-листа";
					?>
					<script>
						location="/<?php echo $DP_Config->backend_dir; ?>/shop/prices/price?price_id=<?php echo $price_id; ?>&error_message=<?php echo $error_message; ?>";
					</script>
					<?php
					exit;
				}
			}
			else
			{
				$SQL_UPDATE = "UPDATE `shop_docpart_prices_default_value` SET `manufacturer_def`=?,`article_def`=?,`name_def`=?,`exist_def`=?,`price_def`=?,`time_to_exe_def`=?,`storage_def`=?,`min_order_def`=?,`used_def`=?,`images_def`=?,`certificate_def`=?,`dop_1_def`=?,`dop_2_def`=?,`dop_3_def`=?,`dop_4_def`=?,`dop_5_def`=? WHERE price_id = ?;";
				
				$binding_values = array($manufacturer_def, $article_def, $name_def, $exist_def, $price_def, $time_to_exe_def, $storage_def, $min_order_def, $used_def, $images_def, $certificate_def, $dop_1_def, $dop_2_def, $dop_3_def, $dop_4_def, $dop_5_def, $price_id);
				
				if( $db_link->prepare($SQL_UPDATE)->execute($binding_values) != true)
				{
					$error_message = "Не удалось обновить записи значений по умолчанию для прайс-листа";
					?>
					<script>
						location="/<?php echo $DP_Config->backend_dir; ?>/shop/prices/price?price_id=<?php echo $price_id; ?>&error_message=<?php echo $error_message; ?>";
					</script>
					<?php
					exit;
				}
			}
			
            $success_message = "Конфигурация успешно обновлена";
            ?>
            <script>
                location="/<?php echo $DP_Config->backend_dir; ?>/shop/prices/price?price_id=<?php echo $price_id; ?>&success_message=<?php echo $success_message; ?>";
            </script>
            <?php
            exit;
        }
    }
}//if( !empty($_POST["action"]) )//Действия
else//Действий нет - выводим страницу
{
	//Для работы с пользователем
	require_once( $_SERVER['DOCUMENT_ROOT']."/content/users/dp_user.php" );
	$user_session = DP_User::getAdminSession();
	
    ?>
    
    <?php
        require_once($_SERVER['DOCUMENT_ROOT'].'/'.$DP_Config->backend_dir.'/'."content/control/actions_alert.php");//Вывод сообщений о результатах действий
    ?>
    
    <?php
    //Исходные данные
    $price_id = 0;
    $page_name = "Создание учетной записи прайс-листа";
    $action_type = "create";
    
    $name = "";
    $load_mode = 1;
    
    $ftp_host = "";
    $ftp_user = "";
    $ftp_password = "";
    
    $sender_email = "";
	$delete_email_messages = 0;//Этот параметр больше не используется
    
    $strings_to_left = 0;
    $manufacturer_col = "";
    $article_col = "";
    $name_col = "";
    $exist_col = "";
    $price_col = "";
    $time_to_exe_col = "";
    $storage_col = "";
    $min_order_col = "";
	$used_col = "";
	$images_col = "";
	$certificate_col = "";
	$dop_1_col = "";
	$dop_2_col = "";
	$dop_3_col = "";
	$dop_4_col = "";
	$dop_5_col = "";
	$file_name_substring = "";
    $clean_before = 1;
	
	$link = '';
	$encoding = 'UTF-8';
	$separator = ';';
	$h_time = '1';
    
	#Доработки при pyprices
	$file_name_substring_arch = "";
	$ftp_folder = "";
	$not_mark_seen_email_messages = 0;
	$message_header_substring = "";
	
	//Значения по умолчанию
	$manufacturer_def = "";
	$article_def = "";
	$name_def = "";
	$exist_def = "";
	$price_def = "";
	$time_to_exe_def = "";
	$storage_def = "";
	$min_order_def = "";
	$used_def = "";
	$images_def = "";
	$certificate_def = "";
	$dop_1_def = "";
	$dop_2_def = "";
	$dop_3_def = "";
	$dop_4_def = "";
	$dop_5_def = "";
    
    //Переход для редактирования прайс-листа
    if(!empty($_GET["price_id"]))
    {
        $price_id = $_GET["price_id"];
		
		$price_query = $db_link->prepare("SELECT * FROM `shop_docpart_prices` WHERE `id` = ?;");
		$price_query->execute( array($price_id) );
        $price_record = $price_query->fetch();
        
        $name = $price_record["name"];
        $page_name = "Редактирование настроек прайс-листа \"$name\"";
        $action_type = "edit";
        $load_mode = $price_record["load_mode"];
        
        $ftp_host = $price_record["ftp_host"];
        $ftp_user = $price_record["ftp_user"];
        $ftp_password = $price_record["ftp_password"];
        
        $sender_email = $price_record["sender_email"];
		$delete_email_messages = $price_record["delete_email_messages"];//Этот параметр больше не используется
        
        $strings_to_left = $price_record["strings_to_left"];
        $manufacturer_col = $price_record["manufacturer_col"];
        $article_col = $price_record["article_col"];
        $name_col = $price_record["name_col"];
        $exist_col = $price_record["exist_col"];
        $price_col = $price_record["price_col"];
        $time_to_exe_col = $price_record["time_to_exe_col"];
        $storage_col = $price_record["storage_col"];
        $min_order_col = $price_record["min_order_col"];
		$used_col = $price_record["used_col"];
		$images_col = $price_record["images_col"];
		$certificate_col = $price_record["certificate_col"];
		$dop_1_col = $price_record["dop_1_col"];
		$dop_2_col = $price_record["dop_2_col"];
		$dop_3_col = $price_record["dop_3_col"];
		$dop_4_col = $price_record["dop_4_col"];
		$dop_5_col = $price_record["dop_5_col"];
		$file_name_substring = $price_record["file_name_substring"];
        $clean_before = $price_record["clean_before"];
		
		$link = $price_record["link"];
		$encoding = $price_record["encoding"];
		$separator = $price_record["separator"];
		$h_time = $price_record["h_time"];
		
		
		#Доработки при pyprices
		$file_name_substring_arch = $price_record['file_name_substring_arch'];
		$ftp_folder = $price_record['ftp_folder'];
		$not_mark_seen_email_messages = $price_record['not_mark_seen_email_messages'];
		$message_header_substring = $price_record['message_header_substring'];
		
		
		// ---------------------------------------------------------------------------------------------------------------------
		
		//Значения по умолчанию
		$price_query = $db_link->prepare("SELECT * FROM `shop_docpart_prices_default_value` WHERE `price_id` = ?;");
		$price_query->execute( array($price_id) );
        $price_record_def = $price_query->fetch();
		
		$manufacturer_def = $price_record_def["manufacturer_def"];
		$article_def = $price_record_def["article_def"];
		$name_def = $price_record_def["name_def"];
		$exist_def = $price_record_def["exist_def"];
		$price_def = $price_record_def["price_def"];
		$time_to_exe_def = $price_record_def["time_to_exe_def"];
		$storage_def = $price_record_def["storage_def"];
		$min_order_def = $price_record_def["min_order_def"];
		$used_def = $price_record_def["used_def"];
		$images_def = $price_record_def["images_def"];
		$certificate_def = $price_record_def["certificate_def"];
		$dop_1_def = $price_record_def["dop_1_def"];
		$dop_2_def = $price_record_def["dop_2_def"];
		$dop_3_def = $price_record_def["dop_3_def"];
		$dop_4_def = $price_record_def["dop_4_def"];
		$dop_5_def = $price_record_def["dop_5_def"];
    }
    
    ?>
	
	
	<div class="col-lg-12">
		<div class="hpanel">
			<div class="panel-heading hbuilt">
				Действия
			</div>
			<div class="panel-body">
				<a class="panel_a" href="javascript:void(0);" onclick="document.forms['save_form'].submit();">
					<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/save.png') 0 0 no-repeat;"></div>
					<div class="panel_a_caption">Сохранить</div>
				</a>
				
				
				
				<a class="panel_a" href="/<?php echo $DP_Config->backend_dir; ?>/shop/prices">
					<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/excel.png') 0 0 no-repeat;"></div>
					<div class="panel_a_caption">Менеджер прайс-листов</div>
				</a>
				
				
				<?php
				if( $price_id > 0 )
				{
					print_backend_button( array("url"=>"/".$DP_Config->backend_dir."/shop/prices/review?price_id=".$price_id, "background_color"=>"#8e44ad", "fontawesome_class"=>"fas fa-sync", "caption"=>"Простановка цен") );
				}
				?>

				<a class="panel_a" href="/<?php echo $DP_Config->backend_dir; ?>">
					<div class="panel_a_img" style="background: url('/<?php echo $DP_Config->backend_dir; ?>/templates/<?php echo $DP_Template->name; ?>/images/power_off.png') 0 0 no-repeat;"></div>
					<div class="panel_a_caption">Выход</div>
				</a>
			</div>
		</div>
	</div>
	
	
    

    
    
    
    <form method="POST" name="save_form">
		<input type="hidden" name="csrf_guard_key" value="<?php echo $user_session["csrf_guard_key"]; ?>" />
        <input type="hidden" name="action" value="<?php echo $action_type; ?>" />
        
        <input type="hidden" name="price_id" value="<?php echo $price_id; ?>" />
		
		<div class="col-lg-12">
			<div class="hpanel">
				<div class="panel-heading hbuilt">
					Общие настройки
				</div>
				<div class="panel-body">
				
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Название прайс-листа
						</label>
						<div class="col-lg-6">
							<input type="text" name="name" value="<?php echo $name; ?>" class="form-control" />
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Загрузка файлов от поставщиков
						</label>
						<div class="col-lg-6">
							<select name="load_mode" id="load_mode" onchange="on_load_mode_changed();" class="form-control">
    	                        <?php
    	                        //Получим способы загрузки прайс-листов
                                $load_modes_query = $db_link->prepare("SELECT * FROM `shop_docpart_prices_load_modes` ORDER BY `id` ASC;");
								$load_modes_query->execute();
                                while($load_mode_record = $load_modes_query->fetch() )
                                {
									//Способ загрузки "Ручной" переименовываем в "Нет", т.к. теперь используется другой контекст: в shop_docpart_prices_load_modes указаны способы получения прайсов от поставщиков (E-mail, FTP, URL). Поэтому первый способ, теперь означает "Нет", т.е. такой прайс обновляется только со своего ПК путем загрузки файла вручную. А вручную загружать файлы с ПК никто не запрещает.
									if($load_mode_record["id"] == 1)
									{
										$load_mode_record["name"] = "Нет";
									}
                                    ?>
                                    <option value="<?php echo $load_mode_record["id"]; ?>"><?php echo $load_mode_record["name"]; ?></option>
                                    <?php
                                }
    	                        ?>
    	                    </select>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Удалить старые товары при очередной<br>загрузке файла (или нескольких файлов за раз)
						</label>
						<div class="col-lg-6">
							<?php
							$clean_before_check = "";
							if($clean_before == 1)
							{
								$clean_before_check = "checked=\"checked\"";
							}
							?>
							<input type="checkbox" name="clean_before" <?php echo $clean_before_check; ?> />
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Подстрока в имени файла (CSV, TXT, XLS, XLSX)<br><small>(если не заполнено - параметр не учитывается)</small>
						</label>
						<div class="col-lg-6">
							<input type="text" name="file_name_substring" value="<?php echo $file_name_substring; ?>" class="form-control" placeholder="" />
						</div>
					</div>
					
					<div class="hr-line-dashed col-lg-12"></div>
					
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Подстрока в имени файла (ZIP, RAR, 7Z, TAR)<br><small>(если не заполнено - параметр не учитывается)</small>
						</label>
						<div class="col-lg-6">
							<input type="text" name="file_name_substring_arch" value="<?php echo $file_name_substring_arch; ?>" class="form-control" placeholder="" />
						</div>
					</div>
					
					
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Кодировка файла
						</label>
						<div class="col-lg-6">
							<select name="encoding_file" class="form-control">
								<option <?php echo ($encoding == 'auto')?'selected':''; ?> value="auto">Авто</option>
    	                        <option <?php echo ($encoding == 'utf-8')?'selected':''; ?> value="utf-8">UTF-8</option>
    	                        <option <?php echo ($encoding == 'cp1251')?'selected':''; ?> value="cp1251">Windows-1251 (ANSI)</option>
    	                    </select>
						</div>
					</div>
					<?php /*
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Разделитель колонок (для файлов CSV и TXT)
						</label>
						<div class="col-lg-6">
							<select name="separator_file" class="form-control">
    	                        <option <?php echo ($separator == ';')?'selected':''; ?> value=";">Точка с запятой</option>
    	                        <option <?php echo ($separator == '\t')?'selected':''; ?> value="\t">Табуляция</option>
    	                    </select>
						</div>
					</div>
					*/ ?>
					<!-- Заглушка. Теперь разделитель в текстовых файлах определяется автоматически -->
					<input type="hidden" name="separator_file" value=";" />
					
					
				</div>
			</div>
		</div>
		
		

        
        <script>
            //Обработка переключения способа загрузки
            function on_load_mode_changed()
            {
                var load_mode = parseInt(document.getElementById("load_mode").value);//Выбранный способ загрузки
                
                //var auto_upload_config_window_file = document.getElementById("auto_upload_config_window_file");//Окно настроек ручной загрузки
                var auto_upload_config_window_link = document.getElementById("auto_upload_config_window_link");//Окно настроек загрузки по ссылке
                var auto_upload_config_window_ftp = document.getElementById("auto_upload_config_window_ftp");//Окно настроек автозагрузки с FTP
                var auto_upload_config_window_email = document.getElementById("auto_upload_config_window_email");//Окно настроек автозагрузки с E-mail
                
                
                switch(load_mode)
				{
					case 1:
						//auto_upload_config_window_file.setAttribute("style", "display:block;");
						auto_upload_config_window_ftp.setAttribute("style", "display:none;");
						auto_upload_config_window_email.setAttribute("style", "display:none;");
						auto_upload_config_window_link.setAttribute("style", "display:none;");
						break;
					case 2:
						//auto_upload_config_window_file.setAttribute("style", "display:none;");
						auto_upload_config_window_ftp.setAttribute("style", "display:block;");
						auto_upload_config_window_email.setAttribute("style", "display:none;");
						auto_upload_config_window_link.setAttribute("style", "display:none;");
						break;
					case 3:
						//auto_upload_config_window_file.setAttribute("style", "display:none;");
						auto_upload_config_window_ftp.setAttribute("style", "display:none;");
						auto_upload_config_window_email.setAttribute("style", "display:block;");
						auto_upload_config_window_link.setAttribute("style", "display:none;");
						break;
					case 4:
						//auto_upload_config_window_file.setAttribute("style", "display:none;");
						auto_upload_config_window_ftp.setAttribute("style", "display:none;");
						auto_upload_config_window_email.setAttribute("style", "display:none;");
						auto_upload_config_window_link.setAttribute("style", "display:block;");
						break;
				}
            }
        </script>
        
		
		<!--
		<div class="col-lg-12" id="auto_upload_config_window_file" style="display:block;">
			<div class="hpanel">
				<div class="panel-heading hbuilt">
					Настройки ручной загрузки прайс-листа
				</div>
				<div class="panel-body">
					
				</div>
			</div>
		</div>
		-->
		
		
		<div class="col-lg-12" id="auto_upload_config_window_link" style="display:none;">
			<div class="hpanel">
				<div class="panel-heading hbuilt">
					Настройки загрузки прайс-листа по ссылке
				</div>
				<div class="panel-body">
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Ссылка (URL) на файл прайс-листа<br><small>(в полном формате -  http://domain.ru/folder1/folderN/file_name)</small>
						</label>
						<div class="col-lg-6">
							<input type="text" name="link" value="<?php echo $link; ?>" class="form-control" />
						</div>
					</div>		
				</div>
			</div>
		</div>
		
		
		
		<div class="col-lg-12" id="auto_upload_config_window_ftp" style="display:none;">
			<div class="hpanel">
				<div class="panel-heading hbuilt">
					Настройки загрузки прайс-листа с FTP-сервера
				</div>
				<div class="panel-body">
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							FTP-сервер
						</label>
						<div class="col-lg-6">
							<input type="text" name="ftp_host" value="<?php echo $ftp_host; ?>" class="form-control" />
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							FTP пользователь (логин)
						</label>
						<div class="col-lg-6">
							<input type="text" name="ftp_user" value="<?php echo $ftp_user; ?>" class="form-control" />
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							FTP пароль
						</label>
						<div class="col-lg-6">
							<input type="text" name="ftp_password" value="<?php echo $ftp_password; ?>" class="form-control" />
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Имя папки на FTP. Если брать файлы из корневой папки<br>(т.е. сразу при подключении), оставьте значение пустым
						</label>
						<div class="col-lg-6">
							<input type="text" name="ftp_folder" value="<?php echo $ftp_folder; ?>" class="form-control" />
						</div>
					</div>
					
				</div>
			</div>
		</div>
		
		
		
		<div class="col-lg-12" id="auto_upload_config_window_email" style="display:none;">
			<div class="hpanel">
				<div class="panel-heading hbuilt">
					Настройки загрузки прайс-листа с E-mail
				</div>
				<div class="panel-body">
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Адрес отправителя
						</label>
						<div class="col-lg-6">
							<input type="text" name="sender_email" value="<?php echo $sender_email; ?>" class="form-control" />
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Тема письма содержит текст<br><small>(если не заполнено - параметр не учитывается)</small>
						</label>
						<div class="col-lg-6">
							<input type="text" name="message_header_substring" value="<?php echo $message_header_substring; ?>" class="form-control" />
						</div>
					</div>
					
					
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-6 control-label">
							Не помечать письмо прочитанным после обработки<br>
							<small>(непрочитанное письмо будет доступно для следующих обработок;<br>эта настройка может потребоваться для тестирования и отладки)</small>
						</label>
						<div class="col-lg-6">
							<?php
							$checked = "";
							if($not_mark_seen_email_messages == 1)
							{
								$checked = " checked='checked' ";
							}
							?>
						
							<input type="checkbox" name="not_mark_seen_email_messages" value="not_mark_seen_email_messages" class="form-control" <?php echo $checked; ?> />
							
							<!-- Этот параметр больше не используется -->
							<input type="hidden" name="delete_email_messages" value="delete_email_messages" class="form-control" />
						</div>
					</div>
				</div>
			</div>
		</div>
		
		
		
		
		<div class="col-lg-12">
			<div class="hpanel">
				<div class="panel-heading hbuilt">
					Настройки структуры прайс-листа
				</div>
				<div class="panel-body">
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Сколько строк пропустить в начале файла<br><small>Если файл содержит название колонок, реквизиты<br>и контакты поставщика - такие строки можно пропустить</small>
						</label>
						<div class="col-lg-4">
							<input type="text" name="strings_to_left" value="<?php echo $strings_to_left; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<div class="col-lg-4">
							
						</div>
						<div class="col-lg-4">
							<strong class="hidden-xs hidden-sm hidden-md">Номер колонки в файле:</strong>
							<button class="btn btn-xs btn-info btn-circle" type="button" onclick="show_hint('Укажите, в какой по счёту колонке вашего прайс-листа находится это значение. Колонки считаются слева направо, начиная с 1. Например, если цена товара указана в третьей по счету колонке Excel-файла введите число 3');"><i class="fa fa-info"></i></button>
						</div>
						<div class="col-lg-4">
							<strong class="hidden-xs hidden-sm hidden-md">Значение по умолчанию при отсутствии в файле:</strong>
							<button class="btn btn-xs btn-info btn-circle" type="button" onclick="show_hint('Если колонка отсутствует в загружаемом прайсе вы можете указать значение которое подставится в свойство товара. Например в прайс-листе нет указания наличия, вы можете указать для всех товаров данного прайса собственное наличие, например: 10');"><i class="fa fa-info"></i></button>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Производитель"
						</label>
						<div class="col-lg-4">
							<input type="text" name="manufacturer_col" value="<?php echo $manufacturer_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="manufacturer_def" value="<?php echo $manufacturer_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Артикул"
						</label>
						<div class="col-lg-4">
							<input type="text" name="article_col" value="<?php echo $article_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="article_def" value="<?php echo $article_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Наименование"
						</label>
						<div class="col-lg-4">
							<input type="text" name="name_col" value="<?php echo $name_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="name_def" value="<?php echo $name_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Цена"
						</label>
						<div class="col-lg-4">
							<input type="text" name="price_col" value="<?php echo $price_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="price_def" value="<?php echo $price_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Наличие"
						</label>
						<div class="col-lg-4">
							<input type="text" name="exist_col" value="<?php echo $exist_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="exist_def" value="<?php echo $exist_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Номер склада"
						</label>
						<div class="col-lg-4">
							<input type="text" name="storage_col" value="<?php echo $storage_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="storage_def" value="<?php echo $storage_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Срок доставки"
						</label>
						<div class="col-lg-4">
							<input type="text" name="time_to_exe_col" value="<?php echo $time_to_exe_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="time_to_exe_def" value="<?php echo $time_to_exe_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Минимальный заказ"
						</label>
						<div class="col-lg-4">
							<input type="text" name="min_order_col" value="<?php echo $min_order_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="min_order_def" value="<?php echo $min_order_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Б\У товар" <button class="btn btn-xs btn-info btn-circle" type="button" onclick="show_hint('Флаг символизирующий о том что данный товар является бывшем в употреблении. Пометка в колонке файла может быть в виде: 1, Да, Б\\У. Товар с такой меткой будет отображаться на странице проценки в отдельном блоке для Б\\У товаров.');"><i class="fa fa-info"></i></button>
						</label>
						<div class="col-lg-4">
							<input type="text" name="used_col" value="<?php echo $used_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="used_def" value="<?php echo $used_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Картинки" <button class="btn btn-xs btn-info btn-circle" type="button" onclick="show_hint('Фотографии товара должны быть перечислены в колонке загружаемого файла через запятую в виде прямых ссылок на файлы картинок.');"><i class="fa fa-info"></i></button>
						</label>
						<div class="col-lg-4">
							<input type="text" name="images_col" value="<?php echo $images_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="images_def" value="<?php echo $images_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Сертификат" <button class="btn btn-xs btn-info btn-circle" type="button" onclick="show_hint('Ссылка на сертификат соответствия или его номер.');"><i class="fa fa-info"></i></button>
						</label>
						<div class="col-lg-4">
							<input type="text" name="certificate_col" value="<?php echo $certificate_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="certificate_def" value="<?php echo $certificate_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Дополнительное поле №1" <button class="btn btn-xs btn-info btn-circle" type="button" onclick="show_hint('Дополнительные поля ни как не используются в стандартном функционале и существуют в качестве резервных полей для добавления каких то данных из прайс листов необходимых для какой либо дополнительной доработки которую вы можете заказать на сайте технической поддержке.');"><i class="fa fa-info"></i></button>
						</label>
						<div class="col-lg-4">
							<input type="text" name="dop_1_col" value="<?php echo $dop_1_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="dop_1_def" value="<?php echo $dop_1_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Дополнительное поле №2"
						</label>
						<div class="col-lg-4">
							<input type="text" name="dop_2_col" value="<?php echo $dop_2_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="dop_2_def" value="<?php echo $dop_2_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Дополнительное поле №3"
						</label>
						<div class="col-lg-4">
							<input type="text" name="dop_3_col" value="<?php echo $dop_3_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="dop_3_def" value="<?php echo $dop_3_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Дополнительное поле №4"
						</label>
						<div class="col-lg-4">
							<input type="text" name="dop_4_col" value="<?php echo $dop_4_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="dop_4_def" value="<?php echo $dop_4_def; ?>" class="form-control"/>
						</div>
					</div>
					<div class="hr-line-dashed col-lg-12"></div>
					<div class="form-group">
						<label for="" class="col-lg-4 control-label">
							Номер колонки "Дополнительное поле №5"
						</label>
						<div class="col-lg-4">
							<input type="text" name="dop_5_col" value="<?php echo $dop_5_col; ?>" class="form-control" />
						</div>
						<div class="col-lg-4">
							<strong class="hidden-lg">Значение по умолчанию:</strong>
							<input type="text" name="dop_5_def" value="<?php echo $dop_5_def; ?>" class="form-control"/>
						</div>
					</div>
				
				</div>
			</div>
		</div>
    </form>
    
    
    <?php
    //Если был переход для редатирования существующего прайс-листа - инициализируем виджеты
    if($action_type == "edit")
    {
        ?>
        <script>
            //Выставляем способ загрузки
            document.getElementById("load_mode").value = <?php echo $load_mode; ?>;
            on_load_mode_changed();
        </script>
        <?php
    }
    ?>
    
    
    
    
    
    
    <?php
}
?>