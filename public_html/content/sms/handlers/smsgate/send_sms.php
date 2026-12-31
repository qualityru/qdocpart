<?php
//Скрипт отправки SMS
$answer = array();
$answer["status"] = true;
$answer["message"] = "success";

// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

//Конфигурация CMS
require_once($_SERVER["DOCUMENT_ROOT"]."/config.php");
$DP_Config = new DP_Config;

// // Проверка прав на запуск скрипта
if( $_POST["check"] != $DP_Config->secret_succession ) {
    $answer["status"] = false;
    $answer["message"] = "Forbidden";
    exit( json_encode($answer) );
}

//Подключение к БД
try {
    $db_link = new PDO('mysql:host='.$DP_Config->host.';dbname='.$DP_Config->db, $DP_Config->user, $DP_Config->password);
} catch (PDOException $e) {
    $answer["status"] = false;
    $answer["message"] = "Error";
    exit( json_encode($answer) );
}
$db_link->query("SET NAMES utf8;");


//Подключаем вспомогательный класс
require_once($_SERVER["DOCUMENT_ROOT"] . "/content/sms/handlers/smsgate/SmsGate.php");

function updateSettings(PDO $db_link, SmsGate $SmsGate): bool {
    
    //Получаем новые данные
    $login = $SmsGate->getLogin();
    $password = $SmsGate->getPassword();
    $token = $SmsGate->getToken();
    $refresh_token = $SmsGate->getRefreshToken();
    $expires = $SmsGate->getExpires();

    //Сохраняем их в бд
    $settings = array(
        "login" => $login,
        "password" => $password,
        "token" => $token,
        "refresh_token" => $refresh_token,
        "expires" => $expires
    );

    return $db_link->prepare("UPDATE `sms_api` SET `parameters_values` = ? WHERE `name` = 'smsgate';")->execute([json_encode($settings)]);
}

try {
    //Получаем настройки SMS-оператора
    $sms_api_query = $db_link->prepare('SELECT * FROM `sms_api` WHERE `handler` = ?;');
    $sms_api_query->execute( array('smsgate') );
    $sms_api = $sms_api_query->fetch();
    $parameters_values = json_decode($sms_api["parameters_values"], true);

    //Данные для отправки
    $text = $_POST["body"];
    $phone = preg_replace('/\D/', '', $_POST['main_field']);

    $login = $parameters_values["login"];
    $password = $parameters_values["password"];
    $token = $parameters_values["token"];
    $refresh_token = $parameters_values["refresh_token"];
    $expires = (int)$parameters_values["expires"];
    $time_now = time();

    $SmsGate = new SmsGate($login, $password, $token, $refresh_token, $expires);

    if (!$SmsGate->ensureValidToken()) {
        throw new Exception('Token error');
    }
    
    if ($SmsGate->isTokenUpdated() && !updateSettings($db_link, $SmsGate)) {
        throw new Exception('Error update settings');
    }

    if(!$SmsGate->sendMessage($text, $phone)) {
    	$answer["status"] = false;
    	$answer["message"] = "error send message";
    }
} catch(Exception $e) {
    $answer['status'] = false;
    $answer['message'] = $e->getMessage();
}

exit( json_encode($answer) );
?>