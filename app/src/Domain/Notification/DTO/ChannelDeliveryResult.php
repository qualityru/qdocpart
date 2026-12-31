<?php

declare(strict_types=1);

namespace App\Domain\Notification\DTO;

/**
 * Результат отправки по одному каналу и одному адресату.
 */
final readonly class ChannelDeliveryResult
{
    public function __construct(
        public string $channelCode,
        public string $address,
        public bool $attempted,
        public bool $success,
    ) {}
}
