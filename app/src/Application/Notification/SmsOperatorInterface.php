<?php

declare(strict_types=1);

namespace App\Application\Notification;

use App\Application\Notification\DTO\SmsOperatorSendResult;

/**
 * Порт: отправка SMS через handler из sms_api.
 */
interface SmsOperatorInterface
{
    /** Поддерживает ли оператор указанный handler (sms_api.handler). */
    public function supports(string $handler): bool;

    /**
     * @param array<string, mixed> $parametersValues sms_api.parameters_values
     */
    public function send(string $phone, string $body, array $parametersValues): SmsOperatorSendResult;
}
