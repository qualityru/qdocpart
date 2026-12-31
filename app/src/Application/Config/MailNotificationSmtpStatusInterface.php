<?php

declare(strict_types=1);

namespace App\Application\Config;

/**
 * Проверка полноты SMTP-настроек оповещений (DOCPART_MAIL_*).
 */
interface MailNotificationSmtpStatusInterface
{
    public function isConfigured(): bool;
}
