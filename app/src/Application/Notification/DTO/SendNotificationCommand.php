<?php

declare(strict_types=1);

namespace App\Application\Notification\DTO;

use App\Domain\Notification\ValueObject\NotificationChannelOverrides;
use App\Domain\Notification\ValueObject\NotificationRecipient;

/**
 * Команда отправки системного уведомления.
 */
final readonly class SendNotificationCommand
{
    /**
     * @param array<string, mixed> $variables
     * @param list<NotificationRecipient> $recipients
     * @param list<array{path: string, name?: string}> $attachments
     */
    public function __construct(
        public string $code,
        public array $variables,
        public array $recipients,
        public array $attachments = [],
        public NotificationChannelOverrides $channelOverrides = new NotificationChannelOverrides(),
        public ?string $mailProfileId = null,
        public ?string $smsProfileId = null,
    ) {}
}
