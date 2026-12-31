<?php

declare(strict_types=1);

namespace App\Application\Notification\Messenger;

use App\Application\Notification\DTO\SendNotificationCommand;

/**
 * Сообщение Messenger для асинхронной отправки уведомления.
 */
final readonly class SendNotificationMessage
{
    public function __construct(
        public SendNotificationCommand $command,
    ) {}
}
