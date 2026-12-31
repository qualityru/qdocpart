<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification\Console;

use App\Application\Notification\DTO\SendNotificationCommand;
use App\Application\Notification\SendNotificationHandler;
use App\Domain\Notification\Exception\NotificationNotFoundException;
use App\Domain\Notification\ValueObject\NotificationRecipient;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Отправка системного уведомления (синхронно или через Messenger).
 *
 * php bin/console app:notification:send --code=test_email --to=admin@example.com
 */
final class SendNotificationConsoleCommand extends Command
{
    public function __construct(
        private SendNotificationHandler $handler,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('app:notification:send')
            ->setDescription('Отправить системное уведомление.')
            ->addOption('code', null, InputOption::VALUE_REQUIRED, 'Код из notifications_settings.name', 'reg_email_confirm')
            ->addOption('to', null, InputOption::VALUE_REQUIRED, 'Email получателя')
            ->addOption('user-id', null, InputOption::VALUE_OPTIONAL, 'ID пользователя вместо --to')
            ->addOption('async', null, InputOption::VALUE_NONE, 'Поставить в очередь Messenger');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $recipients = $this->buildRecipients($input, $io);
        if ($recipients === null) {
            return Command::FAILURE;
        }

        $command = new SendNotificationCommand(
            code: (string) $input->getOption('code'),
            variables: [],
            recipients: $recipients,
        );

        try {
            $result = $this->handler->send($command, async: (bool) $input->getOption('async'));
        } catch (NotificationNotFoundException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        if ($result->queued) {
            $io->success('Уведомление поставлено в очередь Messenger.');

            return Command::SUCCESS;
        }

        if ($result->deliveries === []) {
            $io->warning('Нет попыток отправки (каналы выключены или нет адресов).');

            return Command::FAILURE;
        }

        foreach ($result->deliveries as $delivery) {
            if (!$delivery->attempted) {
                continue;
            }

            $io->writeln(sprintf(
                '[%s] %s: %s',
                $delivery->channelCode,
                $delivery->address,
                $delivery->success ? 'OK' : 'FAIL',
            ));
        }

        if (!$result->success) {
            $io->error('Не все отправки успешны.');

            return Command::FAILURE;
        }

        $io->success('Уведомление отправлено.');

        return Command::SUCCESS;
    }

    /**
     * @return list<NotificationRecipient>|null
     */
    private function buildRecipients(InputInterface $input, SymfonyStyle $io): ?array
    {
        $userIdOption = $input->getOption('user-id');
        if (is_string($userIdOption) && $userIdOption !== '') {
            $userId = filter_var($userIdOption, FILTER_VALIDATE_INT);
            if ($userId === false || $userId <= 0) {
                $io->error('Некорректный --user-id.');

                return null;
            }

            return [NotificationRecipient::user($userId)];
        }

        $to = $input->getOption('to');
        if (!is_string($to) || $to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            $io->error('Укажите --to=email или --user-id=ID.');

            return null;
        }

        return [NotificationRecipient::email($to)];
    }
}
