<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Application\Auth\DTO\RequestPasswordResetCommand;
use App\Application\Auth\DTO\RequestPasswordResetResult;
use App\Application\Auth\Enum\ContactType;
use App\Application\Notification\DTO\SendNotificationCommand;
use App\Application\Notification\DTO\SendNotificationResult;
use App\Application\Notification\SendNotificationHandler;
use App\Domain\Notification\ValueObject\NotificationChannelOverrides;
use App\Domain\Notification\ValueObject\NotificationRecipient;
use App\Domain\Shared\ValueObject\Email;
use App\Domain\User\Entity\User;
use App\Domain\User\Exception\UserNotFoundException;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Use case: запрос восстановления пароля (email и SMS; admin + client).
 */
final class RequestPasswordResetHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private ContactTypeDetector $contactTypeDetector,
        private PasswordResetAccessPolicy $accessPolicy,
        private PasswordResetLinkFactoryInterface $linkFactory,
        private SendNotificationHandler $sendNotificationHandler,
        private string $siteName,
    ) {}

    public function handle(RequestPasswordResetCommand $command): RequestPasswordResetResult
    {
        if (!PasswordResetAreaContext::supportsPasswordReset($command->area)) {
            return RequestPasswordResetResult::flash(
                'danger',
                PasswordResetAreaContext::messageKey($command->area, 'forgot_password.error.invalid_request'),
                contact: $command->contact,
            );
        }

        $contact = trim($command->contact);
        if ($contact === '') {
            return RequestPasswordResetResult::flash(
                'danger',
                PasswordResetAreaContext::messageKey($command->area, 'forgot_password.error.contact_required'),
                contact: $contact,
            );
        }

        $contactType = $this->contactTypeDetector->detect($contact);
        if ($contactType === null) {
            return $this->neutralSuccess($command->area, $contact);
        }

        return match ($contactType) {
            ContactType::EMAIL => $this->handleEmail($command->area, $contact),
            ContactType::PHONE => $this->handlePhone($command->area, $contact),
        };
    }

    private function handleEmail(WebPageArea $area, string $contact): RequestPasswordResetResult
    {
        try {
            $user = $this->users->findByEmail(new Email($contact));
        } catch (UserNotFoundException|\InvalidArgumentException) {
            return $this->neutralSuccess($area, $contact);
        }

        if (!$user->isEmailConfirmed()) {
            return $this->neutralSuccess($area, $contact);
        }

        if (!$this->accessPolicy->canRequestPasswordReset($area, $user)) {
            return $this->neutralSuccess($area, $contact);
        }

        $lockExpired = $user->getEmailCodeSendLockExpired() ?? 0;
        if ($lockExpired > time()) {
            return RequestPasswordResetResult::flash(
                'danger',
                PasswordResetAreaContext::messageKey($area, 'forgot_password.error.rate_limit'),
                contact: $contact,
            );
        }

        $code = bin2hex(random_bytes(32));
        $now = time();

        $user
            ->setForgotPasswordCode($code)
            ->setForgotPasswordTime($now)
            ->setEmailCodeSendLockExpired($now + PasswordResetPolicy::REQUEST_LOCK_SECONDS);

        $this->users->save($user);

        try {
            $result = $this->sendNotificationHandler->send(new SendNotificationCommand(
                code: PasswordResetPolicy::NOTIFICATION_CODE_EMAIL,
                variables: [
                    'site_name' => $this->siteName,
                    'forgot_password_code_href' => $this->linkFactory->buildEmailResetHref(
                        $area,
                        $code,
                        $contact,
                    ),
                ],
                recipients: [NotificationRecipient::email($contact, confirmed: true)],
                channelOverrides: new NotificationChannelOverrides(email: true, sms: false),
            ));
        } catch (\Throwable) {
            return $this->sendEmailFailed($area, $contact, $user);
        }

        if (!$this->isChannelDelivered($result, 'email')) {
            return $this->sendEmailFailed($area, $contact, $user);
        }

        return $this->neutralSuccess($area, $contact);
    }

    private function handlePhone(WebPageArea $area, string $contact): RequestPasswordResetResult
    {
        try {
            $user = $this->users->findByPhone($contact);
        } catch (UserNotFoundException) {
            return $this->neutralSuccess($area, $contact);
        }

        if (!$user->isPhoneConfirmed()) {
            return $this->neutralSuccess($area, $contact);
        }

        if (!$this->accessPolicy->canRequestPasswordReset($area, $user)) {
            return $this->neutralSuccess($area, $contact);
        }

        if ($user->getPhoneCodeSendLockExpired() > time()) {
            return RequestPasswordResetResult::flash(
                'danger',
                PasswordResetAreaContext::messageKey($area, 'forgot_password.error.rate_limit'),
                contact: $contact,
            );
        }

        $code = PasswordResetPolicy::generatePhoneCode();
        $now = time();
        $storedPhone = $user->getPhone();

        $user
            ->setForgotPasswordCode($code)
            ->setForgotPasswordTime($now)
            ->setPhoneCodeSendLockExpired($now + PasswordResetPolicy::REQUEST_LOCK_SECONDS);

        $this->users->save($user);

        try {
            $result = $this->sendNotificationHandler->send(new SendNotificationCommand(
                code: PasswordResetPolicy::NOTIFICATION_CODE_PHONE,
                variables: [
                    'forgot_password_code' => $code,
                ],
                recipients: [NotificationRecipient::phone($storedPhone, confirmed: true)],
                channelOverrides: new NotificationChannelOverrides(email: false, sms: true),
            ));
        } catch (\Throwable) {
            return $this->sendPhoneFailed($area, $contact, $user);
        }

        if (!$this->isChannelDelivered($result, 'sms')) {
            return $this->sendPhoneFailed($area, $contact, $user);
        }

        return RequestPasswordResetResult::flash(
            'success',
            PasswordResetAreaContext::messageKey($area, 'forgot_password.success.sms_code_sent'),
            contact: $storedPhone,
            redirectRoute: PasswordResetAreaContext::resetPasswordRoute($area),
            redirectRouteParams: [
                'type' => ContactType::PHONE->value,
                'contact' => $storedPhone,
            ],
        );
    }

    private function isChannelDelivered(SendNotificationResult $result, string $channelCode): bool
    {
        if ($result->queued) {
            return true;
        }

        foreach ($result->deliveries as $delivery) {
            if ($delivery->channelCode === $channelCode && $delivery->attempted && $delivery->success) {
                return true;
            }
        }

        return false;
    }

    private function sendEmailFailed(WebPageArea $area, string $contact, User $user): RequestPasswordResetResult
    {
        $user
            ->setForgotPasswordCode('')
            ->setForgotPasswordTime(0)
            ->setEmailCodeSendLockExpired(0);

        $this->users->save($user);

        return RequestPasswordResetResult::flash(
            'danger',
            PasswordResetAreaContext::messageKey($area, 'forgot_password.error.send_failed'),
            contact: $contact,
        );
    }

    private function sendPhoneFailed(WebPageArea $area, string $contact, User $user): RequestPasswordResetResult
    {
        $user
            ->setForgotPasswordCode('')
            ->setForgotPasswordTime(0)
            ->setPhoneCodeSendLockExpired(0);

        $this->users->save($user);

        return RequestPasswordResetResult::flash(
            'danger',
            PasswordResetAreaContext::messageKey($area, 'forgot_password.error.send_failed_sms'),
            contact: $contact,
        );
    }

    private function neutralSuccess(WebPageArea $area, string $contact): RequestPasswordResetResult
    {
        return RequestPasswordResetResult::flash(
            'success',
            PasswordResetAreaContext::messageKey($area, 'forgot_password.success.request_accepted'),
            contact: $contact,
        );
    }
}
