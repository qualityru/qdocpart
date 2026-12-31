<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification\Mail;

/**
 * SMTP-настройки оповещений из DOCPART_MAIL_* (единый источник для Mailer DSN и проверки готовности).
 */
final readonly class DocpartMailSmtpSettings
{
    public function __construct(
        public string $fromName,
        public string $fromEmail,
        public string $smtpMode,
        public string $smtpEncryption,
        public string $smtpHost,
        public string $smtpPort,
        public string $smtpUsername,
        public string $smtpPassword,
    ) {}

    /**
     * Все поля SMTP заполнены и режим SMTP включён (как проверки в legacy admin/communications).
     */
    public function isConfigured(): bool
    {
        return $this->isSmtpModeEnabled()
            && $this->fromName !== ''
            && $this->fromEmail !== ''
            && $this->smtpEncryption !== ''
            && $this->smtpHost !== ''
            && $this->smtpPort !== ''
            && $this->smtpUsername !== ''
            && $this->smtpPassword !== '';
    }

    /**
     * DSN для Symfony Mailer: smtp(s)://… или null://null, если отправка недоступна.
     */
    public function buildMailerDsn(): string
    {
        if (!$this->isConfigured()) {
            return 'null://null';
        }

        $user = rawurlencode($this->smtpUsername);
        $password = rawurlencode($this->smtpPassword);
        $host = rawurlencode($this->smtpHost);
        $port = trim($this->smtpPort);

        $encryption = strtolower(trim($this->smtpEncryption));

        if (in_array($encryption, ['ssl', 'smtps'], true)) {
            return sprintf('smtps://%s:%s@%s:%s', $user, $password, $host, $port);
        }

        $query = in_array($encryption, ['tls', 'starttls'], true)
            ? '?encryption=tls'
            : '';

        return sprintf('smtp://%s:%s@%s:%s%s', $user, $password, $host, $port, $query);
    }

    private function isSmtpModeEnabled(): bool
    {
        $mode = strtolower(trim($this->smtpMode));

        if ($mode === '') {
            return false;
        }

        return !in_array($mode, ['0', 'false', 'no', 'off', 'disabled'], true);
    }
}
