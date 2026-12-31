<?php

declare(strict_types=1);

namespace App\Domain\Notification\ValueObject;

/**
 * Явное включение/выключение каналов на один вызов (null — не переопределять настройку).
 */
final readonly class NotificationChannelOverrides
{
    public function __construct(
        public ?bool $email = null,
        public ?bool $sms = null,
    ) {}

    public function allowsEmail(): bool
    {
        return $this->email !== false;
    }

    public function allowsSms(): bool
    {
        return $this->sms !== false;
    }
}
