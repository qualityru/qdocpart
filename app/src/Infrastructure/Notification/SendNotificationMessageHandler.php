<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\Messenger\SendNotificationMessage;
use App\Application\Notification\SendNotificationHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Асинхронная обработка SendNotificationMessage.
 */
#[AsMessageHandler]
final class SendNotificationMessageHandler
{
    public function __construct(
        private SendNotificationHandler $handler,
    ) {}

    public function __invoke(SendNotificationMessage $message): void
    {
        $this->handler->handle($message->command);
    }
}
