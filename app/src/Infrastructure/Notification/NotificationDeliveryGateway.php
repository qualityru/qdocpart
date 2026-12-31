<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\NotificationDeliveryGatewayInterface;
use App\Domain\Notification\DTO\ChannelDeliveryResult;
use App\Domain\Notification\DTO\PreparedNotification;
use App\Domain\Notification\Repository\NotificationProfileProviderInterface;
use App\Infrastructure\Notification\Mail\DocpartMailSmtpSettings;
use App\Infrastructure\Notification\Sms\SmsOperatorRegistry;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * Доставка уведомлений: email (Symfony Mailer + Twig) и SMS (sms_api handlers).
 */
final class NotificationDeliveryGateway implements NotificationDeliveryGatewayInterface
{
    private const CHANNEL_EMAIL = 'email';
    private const CHANNEL_SMS = 'sms';

    public function __construct(
        private TransportInterface $mailerTransport,
        private DocpartMailSmtpSettings $smtpSettings,
        private NotificationProfileProviderInterface $profiles,
        private Environment $twig,
        private TranslatorInterface $translator,
        private SmsOperatorRegistry $smsOperatorRegistry,
        private string $domainPath,
    ) {}

    public function deliver(PreparedNotification $notification): array
    {
        $results = [];

        if ($notification->setting->isEmailOn() && $notification->channelOverrides->allowsEmail()) {
            foreach ($this->deliverEmail($notification) as $result) {
                $results[] = $result;
            }
        }

        if ($notification->setting->isSmsOn() && $notification->channelOverrides->allowsSms()) {
            foreach ($this->deliverSms($notification) as $result) {
                $results[] = $result;
            }
        }

        return $results;
    }

    /**
     * @return list<ChannelDeliveryResult>
     */
    private function deliverEmail(PreparedNotification $notification): array
    {
        if ($notification->emails === []) {
            return [];
        }

        $profile = $this->profiles->getMailProfile($notification->mailProfileId);
        if (!$profile->configured || !$this->smtpSettings->isConfigured()) {
            return $this->emailFailures($notification->emails);
        }

        $htmlBody = $this->twig->render('notification/email/layout.html.twig', [
            'subject' => $notification->emailSubject,
            'body_html' => $notification->emailBody,
            'sent_at' => (new \DateTimeImmutable())->format('d.m.Y H:i'),
            'site_url' => rtrim($this->domainPath, '/').'/',
        ]);

        $results = [];
        foreach ($notification->emails as $email) {
            $message = (new Email())
                ->from(new Address($profile->fromEmail, $profile->fromName))
                ->replyTo(new Address($profile->fromEmail, $profile->fromName))
                ->to($email)
                ->subject($notification->emailSubject)
                ->html($htmlBody)
                ->text($this->translator->trans('notification.email.plain_text_fallback'));

            foreach ($notification->attachments as $attachment) {
                $path = (string) ($attachment['path'] ?? '');
                if ($path === '' || !is_file($path)) {
                    continue;
                }

                $name = (string) ($attachment['name'] ?? '');
                $message->attachFromPath($path, $name !== '' ? $name : null);
            }

            try {
                $this->mailerTransport->send($message);
                $results[] = new ChannelDeliveryResult(self::CHANNEL_EMAIL, $email, true, true);
            } catch (TransportExceptionInterface) {
                $results[] = new ChannelDeliveryResult(self::CHANNEL_EMAIL, $email, true, false);
            }
        }

        return $results;
    }

    /**
     * @return list<ChannelDeliveryResult>
     */
    private function deliverSms(PreparedNotification $notification): array
    {
        if ($notification->phones === [] || $notification->smsBody === '') {
            return [];
        }

        $profile = $this->profiles->getActiveSmsProfile($notification->smsProfileId);
        if ($profile === null || !$profile->active) {
            return $this->smsSkipped($notification->phones);
        }

        $results = [];
        foreach ($notification->phones as $phone) {
            $sendResult = $this->smsOperatorRegistry->send($profile, $phone, $notification->smsBody);
            $results[] = new ChannelDeliveryResult(
                self::CHANNEL_SMS,
                $phone,
                true,
                $sendResult->success,
            );
        }

        return $results;
    }

    /**
     * @param list<string> $emails
     *
     * @return list<ChannelDeliveryResult>
     */
    private function emailFailures(array $emails): array
    {
        $results = [];
        foreach ($emails as $email) {
            $results[] = new ChannelDeliveryResult(self::CHANNEL_EMAIL, $email, true, false);
        }

        return $results;
    }

    /**
     * @param list<string> $phones
     *
     * @return list<ChannelDeliveryResult>
     */
    private function smsSkipped(array $phones): array
    {
        $results = [];
        foreach ($phones as $phone) {
            $results[] = new ChannelDeliveryResult(self::CHANNEL_SMS, $phone, false, false);
        }

        return $results;
    }
}
