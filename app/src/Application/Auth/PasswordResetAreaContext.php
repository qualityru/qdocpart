<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Маршруты и ключи i18n восстановления пароля по зоне сайта (admin / client).
 */
final class PasswordResetAreaContext
{
    public static function supportsPasswordReset(WebPageArea $area): bool
    {
        return match ($area) {
            WebPageArea::ADMIN, WebPageArea::CLIENT => true,
        };
    }

    /** @deprecated используйте supportsPasswordReset */
    public static function supportsEmailReset(WebPageArea $area): bool
    {
        return self::supportsPasswordReset($area);
    }

    /** Ключ перевода: `{admin|client}.auth.{suffix}`. */
    public static function messageKey(WebPageArea $area, string $suffix): string
    {
        $prefix = match ($area) {
            WebPageArea::ADMIN => 'admin.auth',
            WebPageArea::CLIENT => 'client.auth',
        };

        return $prefix.'.'.$suffix;
    }

    public static function loginRoute(WebPageArea $area): string
    {
        return match ($area) {
            WebPageArea::ADMIN => 'page_admin_login',
            WebPageArea::CLIENT => 'page_client_login',
        };
    }

    public static function forgotPasswordRoute(WebPageArea $area): string
    {
        return match ($area) {
            WebPageArea::ADMIN => 'page_admin_forgot_password',
            WebPageArea::CLIENT => 'page_client_forgot_password',
        };
    }

    public static function resetPasswordRoute(WebPageArea $area): string
    {
        return match ($area) {
            WebPageArea::ADMIN => 'page_admin_reset_password',
            WebPageArea::CLIENT => 'page_client_reset_password',
        };
    }
}
