<?php

declare(strict_types=1);

namespace App\Application\Notification\DTO;

use App\Domain\Notification\DTO\ChannelDeliveryResult;

/**
 * Результат отправки уведомления.
 */
final readonly class SendNotificationResult
{
    /**
     * @param list<ChannelDeliveryResult> $deliveries
     */
    public function __construct(
        public bool $success,
        public bool $queued,
        public array $deliveries,
    ) {}

    public static function queued(): self
    {
        return new self(success: true, queued: true, deliveries: []);
    }
}
