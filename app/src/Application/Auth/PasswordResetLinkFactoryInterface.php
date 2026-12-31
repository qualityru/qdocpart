<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Порт: HTML-ссылка для письма восстановления пароля (переменная forgot_password_code_href).
 */
interface PasswordResetLinkFactoryInterface
{
    public function buildEmailResetHref(WebPageArea $area, string $code, string $contact): string;
}
