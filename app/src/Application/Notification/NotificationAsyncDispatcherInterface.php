<?php

declare(strict_types=1);

namespace App\Application\Notification;

use App\Application\Notification\DTO\SendNotificationCommand;

/**
 * Порт асинхронной постановки уведомления в очередь (реализация — Infrastructure/Messenger).
 */
interface NotificationAsyncDispatcherInterface
{
    public function dispatch(SendNotificationCommand $command): void;
}
