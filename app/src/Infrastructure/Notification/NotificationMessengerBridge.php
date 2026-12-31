<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\DTO\SendNotificationCommand;
use App\Application\Notification\Messenger\SendNotificationMessage;
use App\Application\Notification\NotificationAsyncDispatcherInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Постановка SendNotificationCommand в очередь Messenger.
 */
final class NotificationMessengerBridge implements NotificationAsyncDispatcherInterface
{
    public function __construct(
        private MessageBusInterface $messageBus,
    ) {}

    public function dispatch(SendNotificationCommand $command): void
    {
        $this->messageBus->dispatch(new SendNotificationMessage($command));
    }
}
