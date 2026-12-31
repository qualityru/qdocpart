<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification\Sms;

use App\Application\Notification\DTO\SmsOperatorSendResult;
use App\Application\Notification\SmsOperatorInterface;
use App\Domain\Notification\Repository\NotificationProfileProviderInterface;
use App\Infrastructure\Notification\Mail\DocpartMailSmtpSettings;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * SMS-оператор docpart_sms_emulator: эмуляция SMS отправкой письма на e-mail из sms_api.parameters_values.
 */
final class DocpartSmsEmulatorOperator implements SmsOperatorInterface
{
    public const HANDLER = 'docpart_sms_emulator';
    public const PARAMETER_EMAIL = 'email';

    public function __construct(
        private TransportInterface $mailerTransport,
        private DocpartMailSmtpSettings $smtpSettings,
        private NotificationProfileProviderInterface $profiles,
    ) {}

    public function supports(string $handler): bool
    {
        return $handler === self::HANDLER;
    }

    public function send(string $phone, string $body, array $parametersValues): SmsOperatorSendResult
    {
        if (!$this->smtpSettings->isConfigured()) {
            return new SmsOperatorSendResult(false, 'notification.sms.error.smtp_not_configured');
        }

        $email = trim((string) ($parametersValues[self::PARAMETER_EMAIL] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return new SmsOperatorSendResult(false, 'notification.sms.error.emulator_email_invalid');
        }

        $phone = trim($phone);
        $body = trim($body);
        if ($phone === '' || $body === '') {
            return new SmsOperatorSendResult(false, 'notification.sms.error.invalid_payload');
        }

        $mailProfile = $this->profiles->getMailProfile();
        $sentAt = (new \DateTimeImmutable())->format('d.m.Y H:i:s');

        $htmlBody = sprintf(
            '<p><strong>Docpart SMS Emulator</strong></p>'
            .'<p><strong>Phone:</strong> %s</p>'
            .'<p><strong>Message:</strong></p>'
            .'<pre>%s</pre>'
            .'<p><strong>Sent at:</strong> %s</p>',
            htmlspecialchars($phone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            htmlspecialchars($sentAt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        );

        $message = (new Email())
            ->from(new Address($mailProfile->fromEmail, $mailProfile->fromName))
            ->replyTo(new Address($mailProfile->fromEmail, $mailProfile->fromName))
            ->to($email)
            ->subject('[Docpart SMS Emulator] '.$phone)
            ->html($htmlBody)
            ->text("SMS to {$phone}:\n\n{$body}\n\nSent at: {$sentAt}");

        try {
            $this->mailerTransport->send($message);
        } catch (TransportExceptionInterface $exception) {
            return new SmsOperatorSendResult(false, 'notification.sms.error.transport_failed');
        }

        return new SmsOperatorSendResult(true);
    }
}
