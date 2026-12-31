<?php

namespace App\Infrastructure\Config;

use App\Application\Config\EnvFileWriterInterface;
use App\Application\Config\Exception\EnvFileWriteException;
use Symfony\Component\Dotenv\Dotenv;

/**
 * Писатель ENV-параметров в файл окружения (.env.local).
 *
 * Единая точка записи параметров конфигурации, которые должны храниться в одном месте
 * и читаться как Symfony, так и легаси-конфигом (public_html/config.php).
 *
 * Правит только переданные переменные: остальные строки файла, их порядок и комментарии
 * сохраняются без изменений (нормализуются только переводы строк и хвостовые пустые строки).
 * Запись атомарная (временный файл + rename) под межпроцессной блокировкой, а перед записью
 * результат проверяется парсером Dotenv: в файле лежат в том числе параметры подключения к БД,
 * поэтому испорченный файл означает не потерянную настройку, а недоступность сайта целиком.
 */
final class EnvFileWriter implements EnvFileWriterInterface
{
    /** Имя ENV-переменной: заглавные латинские буквы, цифры и подчеркивание (как VARNAME_REGEX в Dotenv) */
    private const string NAME_PATTERN = '/^[A-Z_][A-Z0-9_]*$/';

    /** Значения не могут содержать перевод строки и нулевой байт: это ломает формат файла */
    private const string FORBIDDEN_VALUE_PATTERN = '/[\r\n\0]/';

    public function __construct(
        private string $envFilePath,
        private string $lockFilePath,
        //Права для создаваемого файла; при перезаписи существующего файла его права сохраняются
        private int $newFileMode = 0644,
        //Копия предыдущей версии файла рядом с ним (суффикс .bak) - для восстановления вручную
        private bool $keepBackup = true,
    ) {}

    /**
     * Записывает значения переменных, создавая файл при его отсутствии.
     *
     * @param array<string, string> $values имя ENV-переменной => значение
     *
     * @throws EnvFileWriteException
     */
    public function write(array $values): void
    {
        if ($values === []) {
            return;
        }

        //Сначала проверяем весь пакет: файл не должен изменяться, если хотя бы одно значение некорректно
        foreach ($values as $name => $value) {
            $this->assertValidName($name);
            $this->assertValidValue((string) $name, $value);
        }

        $lock = $this->acquireLock();
        try {
            $contents = $this->applyValues($this->readContents(), $values);
            $this->assertValuesReadableBack($contents, $values);
            $this->replaceFile($contents);
        } finally {
            $this->releaseLock($lock);
        }
    }

    private function assertValidName(int|string $name): void
    {
        if (!is_string($name) || preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new EnvFileWriteException(
                'config.env_file.error.invalid_name',
                ['%name%' => (string) $name],
            );
        }
    }

    private function assertValidValue(string $name, string $value): void
    {
        if (preg_match(self::FORBIDDEN_VALUE_PATTERN, $value) === 1) {
            throw new EnvFileWriteException(
                'config.env_file.error.forbidden_value_characters',
                ['%name%' => $name],
            );
        }
    }

    private function readContents(): string
    {
        if (!is_file($this->envFilePath)) {
            return '';
        }

        $contents = @file_get_contents($this->envFilePath);
        if ($contents === false) {
            throw new EnvFileWriteException(
                'config.env_file.error.read_failed',
                ['%path%' => $this->envFilePath],
            );
        }

        //Переводы строк приводим к \n - так же, как их читает сам Dotenv
        return str_replace(["\r\n", "\r"], "\n", $contents);
    }

    /**
     * @param array<string, string> $values
     */
    private function applyValues(string $contents, array $values): string
    {
        $lines = $contents === '' ? [] : explode("\n", $contents);

        //Хвостовые пустые строки убираем: файл всегда заканчивается одним переводом строки
        while ($lines !== [] && trim((string) end($lines)) === '') {
            array_pop($lines);
        }

        foreach ($values as $name => $value) {
            $line = $name.'='.$this->quote($value);
            $index = $this->findLastAssignmentIndex($lines, $name);

            if ($index === null) {
                $lines[] = $line;
            } else {
                $lines[$index] = $line;
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Ищет последнее присваивание переменной: при дублировании именно оно и определяет значение в Dotenv.
     *
     * @param list<string> $lines
     */
    private function findLastAssignmentIndex(array $lines, string $name): ?int
    {
        $pattern = '/^[ \t]*(?:export[ \t]+)?'.preg_quote($name, '/').'[ \t]*=/';
        $found = null;

        foreach ($lines as $index => $line) {
            if (preg_match($pattern, $line) === 1) {
                $found = $index;
            }
        }

        return $found;
    }

    /**
     * Оборачивает значение в одинарные кавычки: в Dotenv они полностью литеральны -
     * ни интерполяции $VAR, ни экранирования обратным слешем. Это единственный способ
     * без искажений записать пароли с $, # и пробелами.
     * Саму одинарную кавычку внутри значения собираем склейкой частей, как в shell: 'it'"'"'s'
     */
    private function quote(string $value): string
    {
        return "'".str_replace("'", "'\"'\"'", $value)."'";
    }

    /**
     * Проверяет, что подготовленный файл читается парсером и переменные имеют ровно те значения,
     * которые записывались. Это защита от ошибок квотирования и от правки многострочных значений:
     * при расхождении файл на диске остается прежним.
     *
     * @param array<string, string> $values
     */
    private function assertValuesReadableBack(string $contents, array $values): void
    {
        try {
            $parsed = (new Dotenv())->parse($contents, $this->envFilePath);
        } catch (\Throwable $exception) {
            throw new EnvFileWriteException(
                'config.env_file.error.invalid_format',
                ['%error%' => $exception->getMessage()],
            );
        }

        foreach ($values as $name => $value) {
            if (($parsed[$name] ?? null) !== $value) {
                throw new EnvFileWriteException(
                    'config.env_file.error.value_not_applied',
                    ['%name%' => $name],
                );
            }
        }
    }

    private function replaceFile(string $contents): void
    {
        $exists = is_file($this->envFilePath);
        $mode = $exists ? (fileperms($this->envFilePath) & 0777) : $this->newFileMode;

        if ($exists && $this->keepBackup) {
            //Бэкап - единственный способ восстановить предыдущие значения, поэтому его отсутствие не игнорируем
            if (!@copy($this->envFilePath, $this->envFilePath.'.bak')) {
                throw new EnvFileWriteException(
                    'config.env_file.error.backup_failed',
                    ['%path%' => $this->envFilePath.'.bak'],
                );
            }
        }

        $directory = \dirname($this->envFilePath);
        $temporaryPath = @tempnam($directory, '.env.tmp.');
        if ($temporaryPath === false) {
            throw new EnvFileWriteException(
                'config.env_file.error.temporary_file_failed',
                ['%path%' => $directory],
            );
        }

        try {
            if (@file_put_contents($temporaryPath, $contents) !== \strlen($contents)) {
                throw new EnvFileWriteException(
                    'config.env_file.error.write_failed',
                    ['%path%' => $this->envFilePath],
                );
            }

            if (!@chmod($temporaryPath, $mode) || !@rename($temporaryPath, $this->envFilePath)) {
                throw new EnvFileWriteException(
                    'config.env_file.error.write_failed',
                    ['%path%' => $this->envFilePath],
                );
            }
        } catch (\Throwable $exception) {
            @unlink($temporaryPath);

            throw $exception;
        }

        clearstatcache(true, $this->envFilePath);
    }

    /**
     * @return resource
     */
    private function acquireLock()
    {
        $directory = \dirname($this->lockFilePath);
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new EnvFileWriteException(
                'config.env_file.error.lock_failed',
                ['%path%' => $this->lockFilePath],
            );
        }

        $handle = @fopen($this->lockFilePath, 'c');
        if ($handle === false) {
            throw new EnvFileWriteException(
                'config.env_file.error.lock_failed',
                ['%path%' => $this->lockFilePath],
            );
        }

        if (!flock($handle, \LOCK_EX)) {
            fclose($handle);

            throw new EnvFileWriteException(
                'config.env_file.error.lock_failed',
                ['%path%' => $this->lockFilePath],
            );
        }

        return $handle;
    }

    /**
     * @param resource $handle
     */
    private function releaseLock($handle): void
    {
        flock($handle, \LOCK_UN);
        fclose($handle);
    }
}
