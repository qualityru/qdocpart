<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\TwoFactor;

use App\Application\Auth\Enum\ContactType;
use App\Application\Auth\TwoFactor\TwoFactorAreaContext;
use App\Application\Auth\TwoFactor\TwoFactorContext;
use App\Application\Auth\TwoFactor\TwoFactorSendResult;
use App\Application\Notification\DTO\SendNotificationCommand;
use App\Application\Notification\DTO\SendNotificationResult;
use App\Application\Notification\SendNotificationHandler;
use App\Domain\Notification\ValueObject\NotificationChannelOverrides;
use App\Domain\Notification\ValueObject\NotificationRecipient;

/**
 * Общая отправка OTP 2FA через SendNotificationHandler.
 */
final class TwoFactorNotificationSender
{
    public function __construct(
        private SendNotificationHandler $sendNotificationHandler,
        private string $siteName,
    ) {}

    public function sendEmail(TwoFactorContext $context, string $plainCode): TwoFactorSendResult
    {
        $email = $context->user->getEmail()?->getValue();
        if ($email === null || !$context->user->isEmailConfirmed()) {
            return TwoFactorSendResult::failure(
                TwoFactorAreaContext::messageKey($context->area, 'error.send_failed'),
            );
        }

        try {
            $result = $this->sendNotificationHandler->send(new SendNotificationCommand(
                code: TwoFactorAreaContext::notificationCode($context->area, ContactType::EMAIL),
                variables: [
                    'site_name' => $this->siteName,
                    '2fa_code' => $plainCode,
                ],
                recipients: [NotificationRecipient::email($email, confirmed: true)],
                channelOverrides: new NotificationChannelOverrides(email: true, sms: false),
            ));
        } catch (\Throwable) {
            return TwoFactorSendResult::failure(
                TwoFactorAreaContext::messageKey($context->area, 'error.send_failed'),
            );
        }

        if (!$this->isChannelDelivered($result, 'email')) {
            return TwoFactorSendResult::failure(
                TwoFactorAreaContext::messageKey($context->area, 'error.send_failed'),
            );
        }

        return TwoFactorSendResult::success(
            TwoFactorAreaContext::messageKey($context->area, 'success.sent'),
        );
    }

    public function sendSms(TwoFactorContext $context, string $plainCode): TwoFactorSendResult
    {
        $phone = $context->user->getPhone();
        if ($phone === '' || !$context->user->isPhoneConfirmed()) {
            return TwoFactorSendResult::failure(
                TwoFactorAreaContext::messageKey($context->area, 'error.send_failed'),
            );
        }

        try {
            $result = $this->sendNotificationHandler->send(new SendNotificationCommand(
                code: TwoFactorAreaContext::notificationCode($context->area, ContactType::PHONE),
                variables: [
                    '2fa_code' => $plainCode,
                ],
                recipients: [NotificationRecipient::phone($phone, confirmed: true)],
                channelOverrides: new NotificationChannelOverrides(email: false, sms: true),
            ));
        } catch (\Throwable) {
            return TwoFactorSendResult::failure(
                TwoFactorAreaContext::messageKey($context->area, 'error.send_failed_sms'),
            );
        }

        if (!$this->isChannelDelivered($result, 'sms')) {
            return TwoFactorSendResult::failure(
                TwoFactorAreaContext::messageKey($context->area, 'error.send_failed_sms'),
            );
        }

        return TwoFactorSendResult::success(
            TwoFactorAreaContext::messageKey($context->area, 'success.sent'),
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
}
