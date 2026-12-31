<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

use App\Application\Auth\Enum\ContactType;

/**
 * Выбор метода 2FA по зоне и каналу входа (MVP: email → email_code, phone → sms_code).
 */
final class TwoFactorMethodSelector
{
    public const METHOD_EMAIL_CODE = 'email_code';
    public const METHOD_SMS_CODE = 'sms_code';

    public function __construct(
        private TwoFactorMethodRegistry $registry,
    ) {}

    public function select(TwoFactorContext $context): ?TwoFactorMethodInterface
    {
        $code = match ($context->loginContactType) {
            ContactType::EMAIL => self::METHOD_EMAIL_CODE,
            ContactType::PHONE => self::METHOD_SMS_CODE,
        };

        $method = $this->registry->get($code);
        if ($method === null || !$method->isAvailable($context)) {
            return null;
        }

        return $method;
    }
}
