<?php

declare(strict_types=1);

namespace App\Application\Notification;

use App\Domain\Notification\DTO\PreparedNotification;
use App\Domain\Notification\DTO\ChannelDeliveryResult;

/**
 * Доставка подготовленного уведомления по каналам (email, sms, …).
 */
interface NotificationDeliveryGatewayInterface
{
    /**
     * @return list<ChannelDeliveryResult>
     */
    public function deliver(PreparedNotification $notification): array;
}
