<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

use App\Application\Auth\Enum\ContactType;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Маршруты, ключи i18n и коды уведомлений 2FA по зоне сайта.
 */
final class TwoFactorAreaContext
{
    /** Ключ перевода: `{admin|client}.auth.two_factor.{suffix}`. */
    public static function messageKey(WebPageArea $area, string $suffix): string
    {
        $prefix = match ($area) {
            WebPageArea::ADMIN => 'admin.auth.two_factor',
            WebPageArea::CLIENT => 'client.auth.two_factor',
        };

        return $prefix.'.'.$suffix;
    }

    public static function twoFactorRoute(WebPageArea $area): string
    {
        return match ($area) {
            WebPageArea::ADMIN => 'page_admin_two_factor',
            WebPageArea::CLIENT => 'page_client_two_factor',
        };
    }

    public static function twoFactorResendRoute(WebPageArea $area): string
    {
        return match ($area) {
            WebPageArea::ADMIN => 'page_admin_two_factor_resend',
            WebPageArea::CLIENT => 'page_client_two_factor_resend',
        };
    }

    public static function loginRoute(WebPageArea $area): string
    {
        return match ($area) {
            WebPageArea::ADMIN => 'page_admin_login',
            WebPageArea::CLIENT => 'page_client_login',
        };
    }

    public static function homeRoute(WebPageArea $area): string
    {
        return match ($area) {
            WebPageArea::ADMIN => 'page_admin_root',
            WebPageArea::CLIENT => 'page_client_root',
        };
    }

    /** Код шаблона notifications_settings для канала входа. */
    public static function notificationCode(WebPageArea $area, ContactType $contactType): string
    {
        $prefix = match ($area) {
            WebPageArea::ADMIN => 'backend_2fa_',
            WebPageArea::CLIENT => 'client_2fa_',
        };

        return $prefix.$contactType->value;
    }
}
