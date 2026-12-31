<?php

namespace App\Infrastructure\Shared;

use App\Application\Shared\TransactionManagerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineTransactionManager implements TransactionManagerInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function runInTransaction(callable $callback): mixed
    {
        return $this->entityManager->wrapInTransaction($callback);
    }
}
