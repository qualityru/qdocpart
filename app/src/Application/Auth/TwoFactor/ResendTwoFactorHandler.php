<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

use App\Application\Auth\TwoFactor\DTO\InitiateTwoFactorCommand;
use App\Application\Auth\TwoFactor\DTO\InitiateTwoFactorResult;

/**
 * Use case: повторная отправка OTP 2FA (обёртка над InitiateTwoFactorHandler).
 */
final class ResendTwoFactorHandler
{
    public function __construct(
        private InitiateTwoFactorHandler $initiateHandler,
    ) {}

    public function handle(InitiateTwoFactorCommand $command): InitiateTwoFactorResult
    {
        return $this->initiateHandler->handle(new InitiateTwoFactorCommand(
            $command->area,
            isResend: true,
        ));
    }
}
