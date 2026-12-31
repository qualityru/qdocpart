<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

use App\Application\Auth\TwoFactor\DTO\VerifyTwoFactorCommand;
use App\Application\Auth\TwoFactor\DTO\VerifyTwoFactorResult;
use App\Application\User\Security\CurrentActorProviderInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Use case: проверка OTP-кода 2FA.
 */
final class VerifyTwoFactorHandler
{
    public function __construct(
        private CurrentActorProviderInterface $currentActorProvider,
        private TwoFactorSessionStateInterface $sessionState,
    ) {}

    public function handle(VerifyTwoFactorCommand $command): VerifyTwoFactorResult
    {
        if (!$this->currentActorProvider->getCurrentActor()->isAuthenticated()) {
            return VerifyTwoFactorResult::flash(
                'danger',
                TwoFactorAreaContext::messageKey($command->area, 'error.invalid_request'),
                redirectRoute: TwoFactorAreaContext::loginRoute($command->area),
            );
        }

        if ($this->sessionState->isVerified($command->area)) {
            return $this->verifiedSuccessResult($command->area);
        }

        $code = trim($command->code);
        if ($code === '') {
            return VerifyTwoFactorResult::flash(
                'danger',
                TwoFactorAreaContext::messageKey($command->area, 'error.code_required'),
                code: $code,
            );
        }

        $hash = $this->sessionState->getCodeHash($command->area);
        $codeTime = $this->sessionState->getCodeTime($command->area);
        if ($hash === null || $codeTime === null) {
            return VerifyTwoFactorResult::flash(
                'danger',
                TwoFactorAreaContext::messageKey($command->area, 'error.invalid_request'),
            );
        }

        if ($codeTime + TwoFactorPolicy::CODE_TTL_SECONDS < time()) {
            $this->sessionState->clearOtpState($command->area);

            return VerifyTwoFactorResult::flash(
                'danger',
                TwoFactorAreaContext::messageKey($command->area, 'error.expired'),
            );
        }

        if (!password_verify($code, $hash)) {
            $attempts = $this->sessionState->incrementAttempts($command->area);
            if ($attempts >= TwoFactorPolicy::MAX_ATTEMPTS) {
                $this->sessionState->clearAll($command->area);

                return VerifyTwoFactorResult::flash(
                    'danger',
                    TwoFactorAreaContext::messageKey($command->area, 'error.attempts_exhausted'),
                    redirectRoute: TwoFactorAreaContext::loginRoute($command->area),
                    logoutRequired: true,
                );
            }

            return VerifyTwoFactorResult::flash(
                'danger',
                TwoFactorAreaContext::messageKey($command->area, 'error.invalid_code'),
                code: $code,
            );
        }

        $this->sessionState->setVerified($command->area, true);
        $this->sessionState->clearOtpState($command->area);

        return $this->verifiedSuccessResult($command->area);
    }

    private function verifiedSuccessResult(WebPageArea $area): VerifyTwoFactorResult
    {
        $redirectPath = $this->sessionState->takePostAuthRedirectPath($area);

        return VerifyTwoFactorResult::flash(
            'success',
            TwoFactorAreaContext::messageKey($area, 'success.verified'),
            redirectRoute: $redirectPath === null ? TwoFactorAreaContext::homeRoute($area) : null,
            redirectPath: $redirectPath,
            verified: true,
        );
    }
}
