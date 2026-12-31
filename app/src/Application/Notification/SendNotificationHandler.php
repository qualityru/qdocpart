<?php

declare(strict_types=1);

namespace App\Application\Notification;

use App\Application\Notification\DTO\SendNotificationCommand;
use App\Application\Notification\DTO\SendNotificationResult;
use App\Domain\Notification\Entity\NotificationSetting;
use App\Domain\Notification\Exception\NotificationNotFoundException;
use App\Domain\Notification\DTO\PreparedNotification;
use App\Domain\Notification\Repository\NotificationSettingRepositoryInterface;
use App\Domain\Notification\ValueObject\NotificationChannelOverrides;
use App\Domain\Notification\ValueObject\NotificationRecipient;
use App\Domain\User\Exception\UserNotFoundException;
use App\Domain\User\Repository\UserRepositoryInterface;

/**
 * Use case: подготовка и отправка системного уведомления (sync / async).
 */
final class SendNotificationHandler
{
    public function __construct(
        private NotificationSettingRepositoryInterface $settings,
        private UserRepositoryInterface $users,
        private NotificationDeliveryGatewayInterface $deliveryGateway,
        private NotificationAsyncDispatcherInterface $asyncDispatcher,
    ) {}

    public function send(SendNotificationCommand $command, bool $async = false): SendNotificationResult
    {
        if ($async) {
            $this->asyncDispatcher->dispatch($command);

            return SendNotificationResult::queued();
        }

        return $this->handle($command);
    }

    public function handle(SendNotificationCommand $command): SendNotificationResult
    {
        $prepared = $this->prepare($command);
        $deliveries = $this->deliveryGateway->deliver($prepared);

        $success = true;
        foreach ($deliveries as $delivery) {
            if ($delivery->attempted && !$delivery->success) {
                $success = false;
            }
        }

        return new SendNotificationResult($success, queued: false, deliveries: $deliveries);
    }

    private function prepare(SendNotificationCommand $command): PreparedNotification
    {
        $setting = $this->settings->findByName($command->code);
        if ($setting === null) {
            throw new NotificationNotFoundException($command->code);
        }

        [$emailSubject, $emailBody, $smsBody] = $this->renderTexts($setting, $command->variables);
        [$emails, $phones] = $this->resolveTargets($setting, $command->recipients, $command->channelOverrides);

        return new PreparedNotification(
            setting: $setting,
            emailSubject: $emailSubject,
            emailBody: $emailBody,
            smsBody: $smsBody,
            emails: $emails,
            phones: $phones,
            attachments: $command->attachments,
            channelOverrides: $command->channelOverrides,
            mailProfileId: $command->mailProfileId,
            smsProfileId: $command->smsProfileId,
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function renderTexts(NotificationSetting $setting, array $variables): array
    {
        $emailSubject = (string) ($setting->getEmailSubject() ?? '');
        $emailBody = (string) ($setting->getEmailBody() ?? '');
        $smsBody = (string) ($setting->getSmsBody() ?? '');

        foreach ($setting->getVariableDefinitions() as $definition) {
            if (($definition['type'] ?? '') !== 'text') {
                continue;
            }

            $name = (string) ($definition['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $placeholder = '%'.$name.'%';
            $value = (string) ($variables[$name] ?? '');

            $emailSubject = str_replace($placeholder, $value, $emailSubject);
            $emailBody = str_replace($placeholder, $value, $emailBody);
            $smsBody = str_replace($placeholder, $value, $smsBody);
        }

        return [$emailSubject, $emailBody, $smsBody];
    }

    /**
     * @param list<NotificationRecipient> $recipients
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function resolveTargets(NotificationSetting $setting, array $recipients, NotificationChannelOverrides $overrides): array
    {
        $recipients = $this->mergeAdditionalContacts($setting, $recipients);

        $emails = [];
        $phones = [];

        foreach ($recipients as $recipient) {
            if ($recipient->type === NotificationRecipient::TYPE_USER) {
                $this->resolveUserTargets($setting, $recipient, $overrides, $emails, $phones);
                continue;
            }

            if ($recipient->type === NotificationRecipient::TYPE_EMAIL) {
                $email = trim((string) $recipient->address);
                if ($email !== '' && $this->canSendEmail($setting, $overrides, $recipient->confirmed)) {
                    $emails[] = $email;
                }
                continue;
            }

            if ($recipient->type === NotificationRecipient::TYPE_PHONE) {
                $phone = trim((string) $recipient->address);
                if ($phone !== '' && $this->canSendSms($setting, $overrides, $recipient->confirmed)) {
                    $phones[] = $phone;
                }
            }
        }

        return [array_values(array_unique($emails)), array_values(array_unique($phones))];
    }

    /**
     * @param list<NotificationRecipient> $recipients
     *
     * @return list<NotificationRecipient>
     */
    private function mergeAdditionalContacts(NotificationSetting $setting, array $recipients): array
    {
        $additionalContactsList = trim($setting->getAdditionalContactsList());
        if ($additionalContactsList === '') {
            return $recipients;
        }

        $additionalRecipients = [];
        foreach (explode(',', $additionalContactsList) as $additionalContact) {
            $additionalContact = trim($additionalContact);
            if ($additionalContact === '') {
                continue;
            }

            if (stripos($additionalContact, '@') !== false) {
                $additionalRecipients[] = NotificationRecipient::email($additionalContact, confirmed: true);
                continue;
            }

            $additionalRecipients[] = NotificationRecipient::phone($additionalContact, confirmed: true);
        }

        if ($setting->isReplaceAdditionalContacts()) {
            return $additionalRecipients;
        }

        return array_merge($recipients, $additionalRecipients);
    }

    /**
     * @param list<string> $emails
     * @param list<string> $phones
     */
    private function resolveUserTargets(
        NotificationSetting $setting,
        NotificationRecipient $recipient,
        NotificationChannelOverrides $overrides,
        array &$emails,
        array &$phones,
    ): void {
        $userId = (int) ($recipient->userId ?? 0);
        if ($userId <= 0) {
            return;
        }

        try {
            $user = $this->users->findById($userId);
        } catch (UserNotFoundException) {
            return;
        }

        $userEmail = $user->getEmail()->getValue();
        if ($userEmail !== '' && $this->canSendEmail($setting, $overrides, $user->isEmailConfirmed())) {
            $emails[] = $userEmail;
        }

        if (!$setting->isSmsOn() || !$overrides->allowsSms()) {
            return;
        }

        $userPhone = trim($user->getPhone());
        if ($userPhone !== '' && $this->canSendSms($setting, $overrides, $user->isPhoneConfirmed())) {
            $phones[] = $userPhone;
        }
    }

    private function canSendEmail(NotificationSetting $setting, NotificationChannelOverrides $overrides, bool $confirmed): bool
    {
        return $setting->isEmailOn()
            && $overrides->allowsEmail()
            && ($confirmed || $setting->isSendForNotConfirmed());
    }

    private function canSendSms(NotificationSetting $setting, NotificationChannelOverrides $overrides, bool $confirmed): bool
    {
        return $setting->isSmsOn()
            && $overrides->allowsSms()
            && ($confirmed || $setting->isSendForNotConfirmed());
    }
}
