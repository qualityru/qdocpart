<?php

declare(strict_types=1);

namespace App\Infrastructure\Config;

use App\Application\Config\MailNotificationSmtpStatusInterface;
use App\Infrastructure\Notification\Mail\DocpartMailSmtpSettings;

/**
 * Статус SMTP-настроек оповещений по переменным DOCPART_MAIL_* из ENV.
 */
final class EnvMailNotificationSmtpStatus implements MailNotificationSmtpStatusInterface
{
    public function __construct(
        private DocpartMailSmtpSettings $smtpSettings,
    ) {}

    public function isConfigured(): bool
    {
        return $this->smtpSettings->isConfigured();
    }
}
