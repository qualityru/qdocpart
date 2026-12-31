<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification\Sms;

use App\Application\Notification\DTO\SmsOperatorSendResult;
use App\Application\Notification\SmsOperatorInterface;
use App\Domain\Notification\ValueObject\NotificationSmsProfile;

/**
 * Выбор SMS-оператора по handler из sms_api и делегирование отправки.
 */
final class SmsOperatorRegistry
{
    /** @param iterable<SmsOperatorInterface> $operators */
    public function __construct(
        private iterable $operators,
    ) {}

    public function send(NotificationSmsProfile $profile, string $phone, string $body): SmsOperatorSendResult
    {
        foreach ($this->operators as $operator) {
            if (!$operator->supports($profile->handler)) {
                continue;
            }

            return $operator->send($phone, $body, $profile->parametersValues);
        }

        return new SmsOperatorSendResult(
            false,
            'notification.sms.error.unsupported_handler',
        );
    }
}
