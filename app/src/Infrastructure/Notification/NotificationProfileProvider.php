<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Domain\Notification\Entity\SmsApi;
use App\Domain\Notification\Repository\NotificationProfileProviderInterface;
use App\Domain\Notification\Repository\SmsApiRepositoryInterface;
use App\Domain\Notification\ValueObject\NotificationMailProfile;
use App\Domain\Notification\ValueObject\NotificationSmsProfile;
use App\Infrastructure\Notification\Mail\DocpartMailSmtpSettings;

/**
 * Профили почты (DOCPART_MAIL_*) и SMS (sms_api).
 */
final class NotificationProfileProvider implements NotificationProfileProviderInterface
{
    public function __construct(
        private DocpartMailSmtpSettings $smtpSettings,
        private SmsApiRepositoryInterface $smsApiRepository,
    ) {}

    public function getMailProfile(?string $profileId = null): NotificationMailProfile
    {
        return new NotificationMailProfile(
            id: $profileId ?? 'default',
            fromEmail: $this->smtpSettings->fromEmail,
            fromName: $this->smtpSettings->fromName,
            configured: $this->smtpSettings->isConfigured(),
        );
    }

    public function getActiveSmsProfile(?string $profileId = null): ?NotificationSmsProfile
    {
        if ($profileId !== null) {
            $smsApi = $this->smsApiRepository->findById((int) $profileId);
        } else {
            $smsApi = $this->smsApiRepository->findActive();
        }

        if ($smsApi === null) {
            return null;
        }

        return $this->mapProfile($smsApi);
    }

    private function mapProfile(SmsApi $smsApi): NotificationSmsProfile
    {
        return new NotificationSmsProfile(
            id: (string) $smsApi->getId(),
            handler: (string) ($smsApi->getHandler() ?? ''),
            active: $smsApi->isActive(),
            parametersValues: $smsApi->getParametersValues(),
        );
    }
}
