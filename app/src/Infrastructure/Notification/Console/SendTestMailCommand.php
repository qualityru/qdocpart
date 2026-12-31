<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification\Console;

use App\Application\Config\MailNotificationSmtpStatusInterface;
use App\Infrastructure\Notification\Mail\DocpartMailSmtpSettings;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Smoke-тест Symfony Mailer: отправка письма с настройками DOCPART_MAIL_*.
 *
 * php app/bin/console app:notification:mail-test --to=admin@example.com
 */
final class SendTestMailCommand extends Command
{
    public function __construct(
        private TransportInterface $mailerTransport,
        private MailNotificationSmtpStatusInterface $mailNotificationSmtpStatus,
        private DocpartMailSmtpSettings $smtpSettings,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('app:notification:mail-test')
            ->setDescription('Отправить тестовое письмо через Symfony Mailer (DOCPART_MAIL_*).')
            ->addOption('to', null, InputOption::VALUE_REQUIRED, 'Адрес получателя');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->mailNotificationSmtpStatus->isConfigured()) {
            $io->error('SMTP не настроен: заполните DOCPART_MAIL_* в .env.local (режим SMTP включён, все поля заданы).');

            return Command::FAILURE;
        }

        $to = $input->getOption('to');
        if (!is_string($to) || $to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            $io->error('Укажите корректный --to=email@example.com');

            return Command::FAILURE;
        }

        $email = (new Email())
            ->from(new Address($this->smtpSettings->fromEmail, $this->smtpSettings->fromName))
            ->to($to)
            ->subject('Docpart mail test')
            ->text('Symfony Mailer smoke test (DOCPART_MAIL_*).');

        try {
            $this->mailerTransport->send($email);
        } catch (TransportExceptionInterface $exception) {
            $io->error('Ошибка отправки: '.$exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf(
            'Письмо отправлено: %s <%s> → %s',
            $this->smtpSettings->fromName,
            $this->smtpSettings->fromEmail,
            $to,
        ));
        $io->writeln('DSN (без пароля): '.$this->maskMailerDsn($this->smtpSettings->buildMailerDsn()));

        return Command::SUCCESS;
    }

    private function maskMailerDsn(string $dsn): string
    {
        return (string) preg_replace('/(:)[^:@]+(@)/', '$1***$2', $dsn);
    }
}
