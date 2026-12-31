<?php
//Сервеный скрипт для валидации кода маркировки.
sleep(0);

// -----------------------------------------------------------------------------------------
//Если сканер штрихкода работает в режиме клавиатуры с русской раскладкой, автоматически меняем раскладку в строке
function switcher_en($value)
{
	//Строка уже в латинской раскладке
	if( hasLatinLetters($value) )
	{
		return $value;
	}
	
	
	$converter = array(
		'а' => 'f',	'б' => ',',	'в' => 'd',	'г' => 'u',	'д' => 'l',	'е' => 't',	'ё' => '`',
		'ж' => ';',	'з' => 'p',	'и' => 'b',	'й' => 'q',	'к' => 'r',	'л' => 'k',	'м' => 'v',
		'н' => 'y',	'о' => 'j',	'п' => 'g',	'р' => 'h',	'с' => 'c',	'т' => 'n',	'у' => 'e',
		'ф' => 'a',	'х' => '[',	'ц' => 'w',	'ч' => 'x',	'ш' => 'i',	'щ' => 'o',	'ь' => 'm',
		'ы' => 's',	'ъ' => ']',	'э' => "'",	'ю' => '.',	'я' => 'z',
 
		'А' => 'F',	'Б' => '<',	'В' => 'D',	'Г' => 'U',	'Д' => 'L',	'Е' => 'T',	'Ё' => '~',
		'Ж' => ':',	'З' => 'P',	'И' => 'B',	'Й' => 'Q',	'К' => 'R',	'Л' => 'K',	'М' => 'V',
		'Н' => 'Y',	'О' => 'J',	'П' => 'G',	'Р' => 'H',	'С' => 'C',	'Т' => 'N',	'У' => 'E',
		'Ф' => 'A',	'Х' => '{',	'Ц' => 'W',	'Ч' => 'X',	'Ш' => 'I',	'Щ' => 'O',	'Ь' => 'M',
		'Ы' => 'S',	'Ъ' => '}',	'Э' => '"',	'Ю' => '>',	'Я' => 'Z',
		
		'"' => '@',	'№' => '#',	';' => '$',	':' => '^',	'?' => '&',	'.' => '/',	',' => '?',
	);
 
	$value = strtr($value, $converter);
	return $value;
}
// -----------------------------------------------------------------------------------------
//Метод проверки наличия латинких букв в строке. Без него метод выше работает некорректно (заменяет символы из нижней строки массива $converter даже если строка уже была получена в английской раскладке клавиатуры)
function hasLatinLetters($string)
{
    return preg_match('/[A-Za-z]/', $string) === 1;
}
// -----------------------------------------------------------------------------------------

//Конфигурация CMS
require_once($_SERVER["DOCUMENT_ROOT"]."/config.php");
$DP_Config = new DP_Config;

//Подключение к БД
try
{
	$db_link = new PDO('mysql:host='.$DP_Config->host.';dbname='.$DP_Config->db, $DP_Config->user, $DP_Config->password);
}
catch (PDOException $e) 
{
	$answer = array();
	$answer["status"] = false;
	$answer["error_message"] = 'No DB connect';
	exit(json_encode($answer));
}
$db_link->query("SET NAMES utf8;");

// -----------------------------------------------------------------------------------------

//Проверка привелегий (пользователь должен иметь доступ к следующим страницам)
$pages_to_check = array();
$pages_to_check[] = array('url'=>'shop/orders/items', 'is_frontend' => 0);
$pages_to_check[] = array('url'=>'shop/orders/orders', 'is_frontend' => 0);
$pages_to_check[] = array('url'=>'shop/orders/order', 'is_frontend' => 0);
require_once($_SERVER["DOCUMENT_ROOT"]."/content/users/check_user_access.php");

// -----------------------------------------------------------------------------------------

//Объект ответа. В него записываем данные от клиета, чтобы он мог понять, для какого юнита пришел ответ
$answer = array();
$answer['local_id'] = $_POST['local_id'];
$answer['unit_num'] = $_POST['unit_num'];
$answer['mark_code'] = switcher_en( str_replace( "\n" , "" ,$_POST['mark_code']) );
$answer['let_mode'] = $_POST['let_mode'];
$answer['kkt_id'] = $_POST['kkt_id'];

// -----------------------------------------------------------------------------------------
// -----------------------------------------------------------------------------------------
//ДАЛЕЕ ВЫПОЛНЕНИЕ ВАЛИДАЦИИ - через try-catch


try
{
	//ВАЛИДАЦИЯ ФОРМАТА МАРКИРОВКИ
	
	
	//ЗДЕСЬ МОЖНО ПРОПИСАТЬ ЛЮБЫЕ ПРОВЕРКИ КОДА МАРКИРОВКИ.
	
	
	//Проверка уникальности кода маркировки в пределах одного чека
	$check_products = json_decode( $_POST['check_products'] , true );
	if( ! is_array($check_products) )
	{
		throw new Exception("Ошибка парсинга массива товарных позиций при валидации кода маркировки");
	}
	for( $i = 0 ; $i < count($check_products) ; $i++ )
	{
		//Если товар маркируемый
		if( $check_products[$i]['mark_flag'] == 1 )
		{
			//По его юнитам
			for( $u = 0 ; $u < count($check_products[$i]['units']) ; $u++ )
			{
				//Если это целевой юнит - пропускаем
				if( $check_products[$i]['local_id'] == $answer['local_id'] && $u == $answer['unit_num'] )
				{
					continue;
				}
				
				if( $check_products[$i]['units'][$u]['mark_code']['gs1m']['value'] == $answer['mark_code'] )
				{
					throw new Exception("В чек уже добавлен товар с таким кодом маркировки - ".$check_products[$i]['name'].", единица №".($u+1));
				}
			}
		}
	}
	
	
	
	//ВАЛИДАЦИЯ ПО РАЗРЕШИТЕЛЬНОМУ РЕЖИМУ - В ПОСЛЕДНЮЮ ОЧЕРЕДЬ
	if( $_POST['let_mode'] == 1 )
	{
		//Тут проверяем настройки из таблицы shop_kkt_devices.let_mode, shop_kkt_devices.let_mode_token, shop_kkt_devices.let_mode_by_kkt_service. Затем, либо выполняем запрос в API честного знака для разрешительного режима напрямую (через API Docpart), либо, если shop_kkt_devices.let_mode_by_kkt_service == 1, то проверка по разрешительному режиму будет уже на стороне сервиса ККТ (Комтет и т.д.)
		
		
		//Получаем настройки разрешительного режима для кассы
		$kkt_query = $db_link->prepare("SELECT * FROM `shop_kkt_devices` WHERE `id` = ?;");
		$kkt_query->execute( array($_POST['kkt_id']) );
		$kkt = $kkt_query->fetch();
		if( !$kkt )
		{
			throw new Exception("Ошибка получения настроек кассы");
		}
		if( $kkt['let_mode'] == 0 )
		{
			throw new Exception("Данная касса не работает в разрешительном режиме");
		}
		if( $kkt['let_mode_by_kkt_service'] == 0 )
		{
			if( empty($kkt['let_mode_token']) )
			{
				throw new Exception("В настройках кассы не указан токен для работы с API Честного знака");
			}
			
			
			//Делаем запрос в API Docpart, на стороне которого реализовано взаимодействие с API Честного знака
			//Аргументы запроса
			$postdata_array = array(
				"login"=>str_replace( array('http:', 'https:', '/') , '', $DP_Config->domain_path),
				"docpart_token"=>$DP_Config->docpart_token,
				"method"=>"honest_sign_let_mode_get_permission",
				"honest_sign_token"=>$kkt['let_mode_token'],
				"mark_code"=>$answer['mark_code']
				);
			$postdata = http_build_query($postdata_array);
			$curl = curl_init();
			curl_setopt($curl, CURLOPT_URL, 'https://api.docpart.online/');
			curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($curl, CURLOPT_POST, true);
			curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
			curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
			curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
			curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
			$curl_result_string = curl_exec($curl);
			curl_close($curl);
			
			$curl_result = json_decode($curl_result_string, true);
			if( ! is_array($curl_result) )
			{
				throw new Exception("Ошибка парсинга ответа от API Docpart");
			}
			
			if( $curl_result['status'] != true )
			{
				throw new Exception("API Docpart: ".$curl_result['message']);
			}
			
			$answer['let_mode_federal_id'] = $curl_result['let_mode_federal_id'];//ID ФОИВ - Значение реквизита "идентификатор ФОИВ" (тег 1262) (Честный знак)
			$answer['let_mode_date'] = $curl_result['let_mode_date'];//Значение реквизита "дата документа основания" (тег 1263)
			$answer['let_mode_number'] = $curl_result['let_mode_number'];//Значение реквизита "номер документа основания" (тег 1264)
			$answer['let_mode_value'] = $curl_result['let_mode_value'];//Значение реквизита "значение отраслевого реквизита" (тег 1265)
			
			
		}
		else
		{
			//Не отправляем прямой запрое в API Честного знака, т.к. данный запрос осуществляется на стороне сервиса по работе с кассой (Комтет, OrangeData и т.д.)
			
			$answer['let_mode_federal_id'] = null;//ID ФОИВ - Значение реквизита "идентификатор ФОИВ" (тег 1262) (Честный знак)
			$answer['let_mode_date'] = null;//Значение реквизита "дата документа основания" (тег 1263)
			$answer['let_mode_number'] = null;//Значение реквизита "номер документа основания" (тег 1264)
			$answer['let_mode_value'] = null;//Значение реквизита "значение отраслевого реквизита" (тег 1265)
		}
		
		/*
		Для отладки
		//При валидации по разрешительному режиму, указываем поля для чека:
		$answer['let_mode_federal_id'] = '030';//ID ФОИВ - Значение реквизита "идентификатор ФОИВ" (тег 1262) (Честный знак)
		$answer['let_mode_date'] = date("d.m.Y", time());//Значение реквизита "дата документа основания" (тег 1263)
		$answer['let_mode_number'] = '174';//Значение реквизита "номер документа основания" (тег 1264)
		$answer['let_mode_value'] = 'crpt=mrk';//Значение реквизита "значение отраслевого реквизита" (тег 1265)
		if( true )
		{
			//throw new Exception("Честный знак запретил продавать");
		}
		*/
	}
	
	
	//Дошли до сюда, значит валидация выполнена
	$answer['status'] = true;
	//Указываем, применен ли разрешительный режим при валидации
	$answer['validated_with_let_mode'] = $_POST['let_mode'];
	exit( json_encode($answer) );
}
catch (Exception $e)
{
	//Валидация не прошла
	$answer['status'] = false;
	$answer['error_message'] = $e->getMessage();
	exit( json_encode($answer) );
}
?>