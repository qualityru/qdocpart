<?php
/**
 * Плагин аутентификации администраторов бэкэнда
*/
defined('_ASTEXE_') or die('No access');

require_once($_SERVER["DOCUMENT_ROOT"]."/content/users/dp_user.php");//Класс пользователь




//Авторизован ли пользователь, как администратор
if(DP_User::isAdmin() == 0)//Если не авторизован...
{
    //Удаляем сессию Docpart
    setcookie("admin_session", '', time()-1000, "/", '',false,true);
    setcookie("admin_u_id", '', time()-1000, "/", '',false,true);

    //Редирект на форму аутентификации Symfony
    ?>
    <script>
        location="/<?php echo $DP_Config->backend_dir; ?>/login?redirect=/<?php echo getPageRoute(); ?>";
    </script>
    <?php
    exit();
}//if(DP_Admin::getAdminId() == 0)
else//Если авторизован...
{
    // Logout до sync legacy-cookies: иначе при отсутствии admin_session POST logout уходит в recreate → главная
    if(!empty($_POST["logout"]))
    {
		// -------------------------------------------------------------------------------
		//Защита от CSRF-атак
		require_once($_SERVER["DOCUMENT_ROOT"]."/content/users/stop_csrf.php");
		// -------------------------------------------------------------------------------

        DP_User::logoutAdmin();

        header('Location: /'.trim($DP_Config->backend_dir, '/').'/login');
        exit();
    }

    //Аутентификация теперь идет только на стороне Symfony. Но, для совместимости старого функционала, необходимо продолжать создавать и обрабатывать сессии в таблице sessions
    if( ! isset($_COOKIE["admin_session"]) || ! isset($_COOKIE["admin_u_id"]) ){
        $time = time();
        $user_id = DP_User::getAdminId();
        $session_succession = md5(DP_User::getAdminProfile()['email'].DP_User::getAdminProfile()['phone'].$time.$DP_Config->secret_succession);//Код сессии - собираем его из логина, текущего дампа времени и секретной последовательности
        
        //Сначала очищаем старые неактивные сессии данного пользователя
        $last_activiti_time_to_del = time()-2592000;//До этого времени - удалять (30 суток)
        //Пользовательские настройки
        $db_link->prepare("DELETE FROM `users_options` WHERE `session_id` IN (SELECT `id` FROM `sessions` WHERE `user_id` = ? AND `last_activiti_time` < ?);")->execute( array($user_id, $last_activiti_time_to_del) );
        //Сами сессии
        $db_link->prepare("DELETE FROM `sessions` WHERE `user_id` = ? AND `last_activiti_time` < ?;")->execute( array($user_id, $last_activiti_time_to_del) );
        
        
        //Ключ защиты от CSRF-атак:
        $csrf_guard_key = sha1( $DP_Config->secret_succession . $session_succession . $_SERVER["REMOTE_ADDR"] . $_SERVER["HTTP_USER_AGENT"] );

        // Канал входа из Symfony session (symfonyAdminLoginContactType), иначе email
        $contact_type = 'email';
        if (isset($_SESSION['_sf2_attributes']['symfonyAdminLoginContactType'])) {
            $loginContactType = $_SESSION['_sf2_attributes']['symfonyAdminLoginContactType'];
            if ($loginContactType === 'phone' || $loginContactType === 'email') {
                $contact_type = $loginContactType;
            }
        }
        
        //Записываем сеcсию в БД
        $db_link->prepare("INSERT INTO `sessions` (`session`, `user_id`, `time`, `data`, `type`, `contact_type`, `csrf_guard_key`) VALUES (?,?,?,?,?,?,?);")->execute( array($session_succession, $user_id, $time, '', 1, $contact_type,$csrf_guard_key) );
        
        
        //Записываем сессию в куки:
        if(!empty($_POST["rememberme"]))
        {
            $cookietime = time()+9999999;//Запоминаем пользователя на долго
        }
        else
        {
            $cookietime = 0; // На время работы браузера
        }
        setcookie("admin_session", $session_succession, $cookietime, "/", '',false,true);
        setcookie("admin_u_id", $user_id, $cookietime, "/", '',false,true);
        
        header("Location: ".getPageUrl());
        exit();
    }

	else
	{
		//Авторизован и не пытается выйти - ставим время активности сессии и время последнего визита
		//В учетную запись пользователя (старый вариант)
		$stmt = $db_link->prepare('UPDATE `users` SET `time_last_visit`= ? WHERE `user_id`=?;')->execute( array(time(), DP_User::getAdminId()) );
		
		//В учетную запись сессии (на разных устройствах у пользователя разные сессии). Время последней активности для сессии нужно для функции очистки старых неактивных сессий
		$db_link->prepare("UPDATE `sessions` SET `last_activiti_time` = ? WHERE `session` = ? AND `user_id` = ?;")->execute( array(time(), $_COOKIE["admin_session"], DP_User::getAdminId()) );
	}
}
?>