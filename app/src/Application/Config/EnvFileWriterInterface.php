<?php

declare(strict_types=1);

namespace App\Application\Config;

use App\Application\Config\Exception\EnvFileWriteException;

/**
 * Порт записи ENV-параметров в файл окружения (.env.local).
 */
interface EnvFileWriterInterface
{
    /**
     * @param array<string, string> $values имя ENV-переменной => значение
     *
     * @throws EnvFileWriteException
     */
    public function write(array $values): void;
}
