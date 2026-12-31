<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

use App\Application\Auth\Enum\ContactType;
use App\Application\Auth\TwoFactor\DTO\InitiateTwoFactorCommand;
use App\Application\Auth\TwoFactor\DTO\InitiateTwoFactorResult;
use App\Application\User\Security\CurrentActorProviderInterface;
use App\Domain\User\Entity\User;
use App\Domain\User\Exception\UserNotFoundException;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Use case: отправка OTP-кода 2FA (первичная и повторная с rate limit).
 */
final class InitiateTwoFactorHandler
{
    public function __construct(
        private CurrentActorProviderInterface $currentActorProvider,
        private UserRepositoryInterface $users,
        private TwoFactorSessionStateInterface $sessionState,
        private TwoFactorMethodSelector $methodSelector,
    ) {}

    public function handle(InitiateTwoFactorCommand $command): InitiateTwoFactorResult
    {
        $user = $this->resolveUser();
        if ($user === null) {
            return InitiateTwoFactorResult::flash(
                'danger',
                TwoFactorAreaContext::messageKey($command->area, 'error.invalid_request'),
            );
        }

        if ($this->sessionState->isVerified($command->area)) {
            return InitiateTwoFactorResult::flash(
                'info',
                TwoFactorAreaContext::messageKey($command->area, 'error.invalid_request'),
            );
        }

        $contactType = $this->sessionState->getLoginContactType($command->area);
        if ($contactType === null) {
            return InitiateTwoFactorResult::flash(
                'danger',
                TwoFactorAreaContext::messageKey($command->area, 'error.invalid_request'),
            );
        }

        if ($command->onlyIfCodeMissing && $this->sessionState->getCodeHash($command->area) !== null) {
            return InitiateTwoFactorResult::pageReady(
                $this->hintMessageKey($command->area, $contactType),
            );
        }

        $now = time();
        if ($command->isResend) {
            $lockExpired = $this->sessionState->getSendLockExpired($command->area);
            if ($lockExpired > $now) {
                return InitiateTwoFactorResult::flash(
                    'danger',
                    TwoFactorAreaContext::messageKey($command->area, 'error.rate_limit'),
                    hintMessageKey: $this->hintMessageKey($command->area, $contactType),
                );
            }
        }

        $context = new TwoFactorContext($command->area, $user, $contactType);
        $method = $this->methodSelector->select($context);
        if ($method === null) {
            return InitiateTwoFactorResult::flash(
                'danger',
                TwoFactorAreaContext::messageKey($command->area, 'error.send_failed'),
            );
        }

        $plainCode = TwoFactorPolicy::generateCode();
        $sendResult = $method->sendCode($context, $plainCode);
        if (!$sendResult->sent) {
            return InitiateTwoFactorResult::flash(
                $sendResult->flashType,
                $sendResult->flashMessageKey,
            );
        }

        $this->sessionState->setMethod($command->area, $method->getCode());
        $this->sessionState->setCodeHash($command->area, password_hash($plainCode, PASSWORD_DEFAULT));
        $this->sessionState->setCodeTime($command->area, $now);
        $this->sessionState->setAttempts($command->area, 0);
        if ($command->isResend) {
            $this->sessionState->setSendLockExpired($command->area, $now + TwoFactorPolicy::RESEND_LOCK_SECONDS);
        }

        return InitiateTwoFactorResult::flash(
            'success',
            TwoFactorAreaContext::messageKey($command->area, 'success.sent'),
            hintMessageKey: $this->hintMessageKey($command->area, $contactType),
            sent: true,
        );
    }

    private function resolveUser(): ?User
    {
        $actor = $this->currentActorProvider->getCurrentActor();
        if (!$actor->isAuthenticated()) {
            return null;
        }

        try {
            return $this->users->findById($actor->getId());
        } catch (UserNotFoundException) {
            return null;
        }
    }

    private function hintMessageKey(WebPageArea $area, ContactType $contactType): string
    {
        return match ($contactType) {
            ContactType::EMAIL => TwoFactorAreaContext::messageKey($area, 'hint.email'),
            ContactType::PHONE => TwoFactorAreaContext::messageKey($area, 'hint.phone'),
        };
    }
}
