<?php

declare(strict_types=1);

namespace App\Domain\Notification\DTO;

use App\Domain\Notification\Entity\NotificationSetting;
use App\Domain\Notification\ValueObject\NotificationChannelOverrides;

/**
 * Подготовленное уведомление: тексты, получатели и параметры доставки.
 */
final readonly class PreparedNotification
{
    /**
     * @param list<string> $emails
     * @param list<string> $phones
     * @param list<array{path: string, name?: string}> $attachments
     */
    public function __construct(
        public NotificationSetting $setting,
        public string $emailSubject,
        public string $emailBody,
        public string $smsBody,
        public array $emails,
        public array $phones,
        public array $attachments,
        public NotificationChannelOverrides $channelOverrides,
        public ?string $mailProfileId = null,
        public ?string $smsProfileId = null,
    ) {}
}
