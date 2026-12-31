<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\TwoFactor;

use App\Application\Auth\Enum\ContactType;
use App\Application\Auth\TwoFactor\TwoFactorContext;
use App\Application\Auth\TwoFactor\TwoFactorMethodInterface;
use App\Application\Auth\TwoFactor\TwoFactorMethodSelector;
use App\Application\Auth\TwoFactor\TwoFactorSendResult;

/**
 * 2FA через SMS-код (backend_2fa_phone / client_2fa_phone).
 */
final class SmsCodeTwoFactorMethod implements TwoFactorMethodInterface
{
    public function __construct(
        private TwoFactorNotificationSender $notificationSender,
    ) {}

    public function getCode(): string
    {
        return TwoFactorMethodSelector::METHOD_SMS_CODE;
    }

    public function isAvailable(TwoFactorContext $context): bool
    {
        return $context->loginContactType === ContactType::PHONE
            && $context->user->getPhone() !== ''
            && $context->user->isPhoneConfirmed();
    }

    public function sendCode(TwoFactorContext $context, string $plainCode): TwoFactorSendResult
    {
        return $this->notificationSender->sendSms($context, $plainCode);
    }
}
