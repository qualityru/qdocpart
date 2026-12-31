<?php

declare(strict_types=1);

namespace App\Domain\Notification\ValueObject;

/**
 * Профиль почты для отправки уведомлений.
 */
final readonly class NotificationMailProfile
{
    public function __construct(
        public string $id,
        public string $fromEmail,
        public string $fromName,
        public bool $configured,
    ) {}
}
