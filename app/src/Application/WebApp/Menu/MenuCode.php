<?php

namespace App\Application\WebApp\Menu;

/**
 * Коды встроенных меню. API провайдера принимает string, чтобы в будущем модуле
 * меню коды могли приходить из БД; enum лишь убирает «магические строки» для
 * известных сейчас меню.
 */
enum MenuCode: string
{
    // Меню кнопок панели управления (дашборд + будущий сайдбар админки).
    case AdminControlPanel = 'admin_control_panel';
}
