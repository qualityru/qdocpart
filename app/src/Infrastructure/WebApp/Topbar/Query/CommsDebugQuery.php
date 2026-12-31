<?php

namespace App\Infrastructure\WebApp\Topbar\Query;

use App\Domain\Notification\Repository\SmsApiRepositoryInterface;
use Doctrine\DBAL\Connection;

/**
 * Запросы топбара «Связь»: debug_results (DBAL) и активный SMS-оператор (ORM).
 */
final class CommsDebugQuery
{
    public function __construct(
        private Connection $connection,
        private SmsApiRepositoryInterface $smsApiRepository,
    ) {}

    /**
     * @return array{status: int, time: int}|null
     */
    public function findByName(string $name): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT `status`, `time` FROM `debug_results` WHERE `name` = ?',
            [$name],
        );

        if ($row === false) {
            return null;
        }

        return [
            'status' => (int) $row['status'],
            'time' => (int) $row['time'],
        ];
    }

    public function hasActiveSmsProvider(): bool
    {
        return $this->smsApiRepository->findActive() !== null;
    }
}
