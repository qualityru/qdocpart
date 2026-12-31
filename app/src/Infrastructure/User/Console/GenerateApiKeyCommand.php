<?php

declare(strict_types=1);

namespace App\Infrastructure\User\Console;

use App\Domain\User\Entity\ApiKey;
use App\Domain\User\Repository\ApiKeyRepositoryInterface;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\Exception\UserNotFoundException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Генерация тестового/демо API-ключа: plain key выводится один раз, в БД — hash + prefix.
 *
 * Команда:
 * php app/bin/console app:api-key:generate --user-id=1
 *
 * Опционально:
 * php app/bin/console app:api-key:generate --user-id=1 --ip=203.0.113.42
 * или подсеть:
 * php app/bin/console app:api-key:generate --user-id=64 --ip=192.168.1.0/24
 *
 * Затем добавить ключ в БД.
 *
 * Затем можно проверить:
 * curl -s -H "Authorization: Bearer <plain_key>" -H "Accept-Language: en" https://<host>/api/v1/hello
 *
 * Вывод:
 * {"ok":true,"message":"Hello, world"}
 */
final class GenerateApiKeyCommand extends Command
{
    private const KEY_PREFIX = 'dp_test_';

    public function __construct(
        private ApiKeyRepositoryInterface $apiKeyRepository,
        private UserRepositoryInterface $userRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $rateLimitHelp = 'NULL — default из конфига; 0 — без лимита; N — max запросов за окно';

        $this
            ->setName('app:api-key:generate')
            ->setDescription('Сгенерировать API-ключ для пользователя (plain key показывается один раз).')
            ->addOption('user-id', null, InputOption::VALUE_REQUIRED, 'users.user_id владельца ключа')
            ->addOption('ip', null, InputOption::VALUE_OPTIONAL, 'Ограничение IP или CIDR; пусто — любой IP')
            ->addOption('rate-limit-per-minute', null, InputOption::VALUE_OPTIONAL, 'Лимит запросов/мин: '.$rateLimitHelp)
            ->addOption('rate-limit-per-hour', null, InputOption::VALUE_OPTIONAL, 'Лимит запросов/час: '.$rateLimitHelp)
            ->addOption('rate-limit-per-day', null, InputOption::VALUE_OPTIONAL, 'Лимит запросов/сутки: '.$rateLimitHelp)
            ->addOption('rate-limit-per-month', null, InputOption::VALUE_OPTIONAL, 'Лимит запросов/календарный месяц (timezone сайта): '.$rateLimitHelp);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $userId = filter_var($input->getOption('user-id'), FILTER_VALIDATE_INT);
        if ($userId === false || $userId <= 0) {
            $io->error('Укажите корректный --user-id (положительное целое).');

            return Command::FAILURE;
        }

        try {
            $this->userRepository->findById($userId);
        } catch (UserNotFoundException) {
            $io->error(sprintf('Пользователь user_id=%d не найден.', $userId));

            return Command::FAILURE;
        }

        $ipOption = $input->getOption('ip');
        $ip = is_string($ipOption) && $ipOption !== '' ? $ipOption : null;

        $rateLimitPerMinute = $this->parseRateLimitOption($input->getOption('rate-limit-per-minute'), 'rate-limit-per-minute', $io);
        if ($rateLimitPerMinute === false) {
            return Command::FAILURE;
        }

        $rateLimitPerHour = $this->parseRateLimitOption($input->getOption('rate-limit-per-hour'), 'rate-limit-per-hour', $io);
        if ($rateLimitPerHour === false) {
            return Command::FAILURE;
        }

        $rateLimitPerDay = $this->parseRateLimitOption($input->getOption('rate-limit-per-day'), 'rate-limit-per-day', $io);
        if ($rateLimitPerDay === false) {
            return Command::FAILURE;
        }

        $rateLimitPerMonth = $this->parseRateLimitOption($input->getOption('rate-limit-per-month'), 'rate-limit-per-month', $io);
        if ($rateLimitPerMonth === false) {
            return Command::FAILURE;
        }

        $plainKey = self::KEY_PREFIX.bin2hex(random_bytes(16));
        $keyPrefix = substr($plainKey, 0, 16);

        $apiKey = (new ApiKey())
            ->setUserId($userId)
            ->setKeyHash(hash('sha256', $plainKey))
            ->setKeyPrefix($keyPrefix)
            ->setIp($ip)
            ->setRateLimitPerMinute($rateLimitPerMinute)
            ->setRateLimitPerHour($rateLimitPerHour)
            ->setRateLimitPerDay($rateLimitPerDay)
            ->setRateLimitPerMonth($rateLimitPerMonth)
            ->setActive(true)
            ->setCreatedAt(time());

        $this->apiKeyRepository->save($apiKey);

        $io->success('API-ключ создан.');
        $io->table(
            ['Поле', 'Значение'],
            [
                ['user_id', (string) $userId],
                ['key_prefix', $keyPrefix],
                ['ip', $ip ?? '(любой)'],
                ['rate_limit_per_minute', $this->formatRateLimit($rateLimitPerMinute)],
                ['rate_limit_per_hour', $this->formatRateLimit($rateLimitPerHour)],
                ['rate_limit_per_day', $this->formatRateLimit($rateLimitPerDay)],
                ['rate_limit_per_month', $this->formatRateLimit($rateLimitPerMonth)],
                ['plain key (сохраните, больше не показывается)', $plainKey],
            ],
        );
        $io->writeln('Пример запроса:');
        $io->writeln(sprintf(
            'curl -s -H "Authorization: Bearer %s" -H "Accept-Language: en" https://<host>/api/v1/hello',
            $plainKey,
        ));

        return Command::SUCCESS;
    }

    /**
     * @return int|null|false null — не задано (default); false — ошибка ввода
     */
    private function parseRateLimitOption(mixed $value, string $optionName, SymfonyStyle $io): int|null|false
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value) && !is_int($value)) {
            $io->error(sprintf('Некорректное значение --%s.', $optionName));

            return false;
        }

        if (is_string($value) && !ctype_digit($value)) {
            $io->error(sprintf('Некорректное значение --%s: ожидается неотрицательное целое.', $optionName));

            return false;
        }

        return (int) $value;
    }

    private function formatRateLimit(?int $value): string
    {
        if ($value === null) {
            return '(default)';
        }

        if ($value === 0) {
            return '0 (без лимита)';
        }

        return (string) $value;
    }
}
