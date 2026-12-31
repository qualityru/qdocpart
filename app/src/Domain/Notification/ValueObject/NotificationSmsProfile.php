<?php

declare(strict_types=1);

namespace App\Domain\Notification\ValueObject;

/**
 * Профиль SMS-оператора.
 */
final readonly class NotificationSmsProfile
{
    /**
     * @param array<string, mixed> $parametersValues
     */
    public function __construct(
        public string $id,
        public string $handler,
        public bool $active,
        public array $parametersValues = [],
    ) {}
}
