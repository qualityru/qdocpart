<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification\Mail;

use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;

/**
 * Env-процессор docpart_mailer_dsn: MAILER_DSN из DOCPART_MAIL_* для framework.mailer.
 */
final class DocpartMailerDsnEnvVarProcessor implements EnvVarProcessorInterface
{
    public function __construct(
        private DocpartMailSmtpSettings $smtpSettings,
    ) {}

    public function getEnv(string $prefix, string $name, \Closure $getEnv): string
    {
        if ($prefix !== 'docpart_mailer_dsn') {
            throw new RuntimeException(sprintf('Unsupported env prefix "%s".', $prefix));
        }

        return $this->smtpSettings->buildMailerDsn();
    }

    public static function getProvidedTypes(): array
    {
        return [
            'docpart_mailer_dsn' => 'string',
        ];
    }
}
