<?php
/**
 * Плагин двухфакторной аутентификации администраторов бэкэнда.
 * Тонкий guard: redirect на Symfony /two-factor, если 2FA не пройдена (см. doc/2FA.md).
 */
defined('_ASTEXE_') or die('No access');

require_once($_SERVER['DOCUMENT_ROOT'].'/content/users/dp_user.php');

if (DP_User::isAdmin() && !DP_User::is2FASessionAdmin()) {
    global $DP_Config;

    $target = rtrim($DP_Config->domain_path, '/')
        .'/'.trim($DP_Config->backend_dir, '/')
        .'/two-factor';

    $pageRoute = getPageRoute();
    if ($pageRoute !== '') {
        $target .= '?redirect='.rawurlencode('/'.$pageRoute);
    }

    header('Location: '.$target);
    exit;
}
?>
