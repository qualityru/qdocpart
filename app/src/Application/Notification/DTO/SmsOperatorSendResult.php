<?php

declare(strict_types=1);

namespace App\Application\Notification\DTO;

/**
 * Результат отправки SMS через оператор sms_api.
 */
final readonly class SmsOperatorSendResult
{
    public function __construct(
        public bool $success,
        public string $errorMessage = '',
    ) {}
}
