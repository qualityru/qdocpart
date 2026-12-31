<?php

namespace App\Application\Shared;

interface TransactionManagerInterface
{
    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function runInTransaction(callable $callback): mixed;
}
