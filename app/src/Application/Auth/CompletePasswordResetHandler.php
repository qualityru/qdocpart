<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Application\Auth\DTO\CompletePasswordResetCommand;
use App\Application\Auth\DTO\CompletePasswordResetResult;
use App\Application\Auth\Enum\ContactType;
use App\Domain\Shared\ValueObject\Email;
use App\Domain\User\Entity\User;
use App\Domain\User\Exception\UserNotFoundException;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Use case: проверка кода и установка нового пароля (email и SMS; admin + client).
 */
final class CompletePasswordResetHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AuthPasswordHasherInterface $passwordHasher,
        private int $minPasswordLength,
    ) {}

    public function handle(CompletePasswordResetCommand $command): CompletePasswordResetResult
    {
        if (!PasswordResetAreaContext::supportsPasswordReset($command->area)) {
            return $this->invalidRequest($command);
        }

        $contact = trim($command->contact);
        $code = trim($command->code);
        $password = $command->password;
        $passwordConfirm = $command->passwordConfirm;

        if ($contact === '' || $code === '') {
            return $this->invalidRequest($command, $contact, $code);
        }

        if ($password === '' || $passwordConfirm === '') {
            return CompletePasswordResetResult::flash(
                'danger',
                PasswordResetAreaContext::messageKey($command->area, 'reset_password.error.password_required'),
                contactType: $command->contactType,
                contact: $contact,
                code: $code,
            );
        }

        if ($password !== $passwordConfirm) {
            return CompletePasswordResetResult::flash(
                'danger',
                PasswordResetAreaContext::messageKey($command->area, 'reset_password.error.password_mismatch'),
                contactType: $command->contactType,
                contact: $contact,
                code: $code,
            );
        }

        if (mb_strlen($password) < $this->minPasswordLength) {
            return CompletePasswordResetResult::flash(
                'danger',
                PasswordResetAreaContext::messageKey($command->area, 'reset_password.error.password_too_short'),
                ['%min%' => $this->minPasswordLength],
                contactType: $command->contactType,
                contact: $contact,
                code: $code,
            );
        }

        return match ($command->contactType) {
            ContactType::EMAIL => $this->completeByEmail($command->area, $contact, $code, $password),
            ContactType::PHONE => $this->completeByPhone($command->area, $contact, $code, $password),
        };
    }

    private function completeByEmail(WebPageArea $area, string $contact, string $code, string $password): CompletePasswordResetResult
    {
        try {
            $user = $this->users->findByEmail(new Email($contact));
        } catch (UserNotFoundException|\InvalidArgumentException) {
            return $this->invalidCode($area, ContactType::EMAIL, $contact, $code);
        }

        if (!$user->isEmailConfirmed()) {
            $this->clearResetState($user);

            return $this->invalidCode($area, ContactType::EMAIL, $contact, $code);
        }

        return $this->applyNewPassword($area, $user, $code, $password, ContactType::EMAIL, $contact);
    }

    private function completeByPhone(WebPageArea $area, string $contact, string $code, string $password): CompletePasswordResetResult
    {
        try {
            $user = $this->users->findByPhone($contact);
        } catch (UserNotFoundException) {
            return $this->invalidCode($area, ContactType::PHONE, $contact, $code);
        }

        if (!$user->isPhoneConfirmed()) {
            $this->clearResetState($user);

            return $this->invalidCode($area, ContactType::PHONE, $contact, $code);
        }

        return $this->applyNewPassword($area, $user, $code, $password, ContactType::PHONE, $user->getPhone());
    }

    private function applyNewPassword(
        WebPageArea $area,
        User $user,
        string $code,
        string $password,
        ContactType $contactType,
        string $contact,
    ): CompletePasswordResetResult {
        if ($user->getForgotPasswordCode() === '' || $user->getForgotPasswordTime() === 0) {
            return $this->invalidCode($area, $contactType, $contact, $code);
        }

        if (!hash_equals($user->getForgotPasswordCode(), $code)) {
            $this->clearResetState($user);

            return $this->invalidCode($area, $contactType, $contact, $code);
        }

        if ($user->getForgotPasswordTime() < time() - PasswordResetPolicy::CODE_TTL_SECONDS) {
            $this->clearResetState($user);

            return CompletePasswordResetResult::flash(
                'danger',
                PasswordResetAreaContext::messageKey($area, 'reset_password.error.code_expired'),
                contactType: $contactType,
                contact: $contact,
            );
        }

        $user
            ->setPassword($this->passwordHasher->hash($password))
            ->setForgotPasswordCode('')
            ->setForgotPasswordTime(0);

        $this->users->save($user);

        return CompletePasswordResetResult::flash(
            'success',
            PasswordResetAreaContext::messageKey($area, 'reset_password.success.password_saved'),
            redirectRoute: PasswordResetAreaContext::loginRoute($area),
        );
    }

    private function invalidRequest(
        CompletePasswordResetCommand $command,
        string $contact = '',
        string $code = '',
    ): CompletePasswordResetResult {
        return CompletePasswordResetResult::flash(
            'danger',
            PasswordResetAreaContext::messageKey($command->area, 'reset_password.error.invalid_request'),
            contactType: $command->contactType,
            contact: $contact !== '' ? $contact : $command->contact,
            code: $code !== '' ? $code : $command->code,
        );
    }

    private function invalidCode(
        WebPageArea $area,
        ContactType $contactType,
        string $contact,
        string $code,
    ): CompletePasswordResetResult {
        return CompletePasswordResetResult::flash(
            'danger',
            PasswordResetAreaContext::messageKey($area, 'reset_password.error.invalid_code'),
            contactType: $contactType,
            contact: $contact,
            code: $code,
        );
    }

    private function clearResetState(User $user): void
    {
        $user
            ->setForgotPasswordCode('')
            ->setForgotPasswordTime(0);

        $this->users->save($user);
    }
}
