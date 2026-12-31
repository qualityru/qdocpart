<?php
//Скрипт для старта сессии - подключается везде через htaccess. Используется для доступа из старого Docpart к сессии Symfony

if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID');
    session_start([
        'read_and_close' => true //Чтобы не блокировать сессию в Symfony
    ]);
}

?>