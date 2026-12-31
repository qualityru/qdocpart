<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\TwoFactor;

use App\Application\Auth\Enum\ContactType;
use App\Application\Auth\TwoFactor\TwoFactorContext;
use App\Application\Auth\TwoFactor\TwoFactorMethodInterface;
use App\Application\Auth\TwoFactor\TwoFactorMethodSelector;
use App\Application\Auth\TwoFactor\TwoFactorSendResult;

/**
 * 2FA через код на e-mail (backend_2fa_email / client_2fa_email).
 */
final class EmailCodeTwoFactorMethod implements TwoFactorMethodInterface
{
    public function __construct(
        private TwoFactorNotificationSender $notificationSender,
    ) {}

    public function getCode(): string
    {
        return TwoFactorMethodSelector::METHOD_EMAIL_CODE;
    }

    public function isAvailable(TwoFactorContext $context): bool
    {
        return $context->loginContactType === ContactType::EMAIL
            && $context->user->getEmail() !== null
            && $context->user->isEmailConfirmed();
    }

    public function sendCode(TwoFactorContext $context, string $plainCode): TwoFactorSendResult
    {
        return $this->notificationSender->sendEmail($context, $plainCode);
    }
}
