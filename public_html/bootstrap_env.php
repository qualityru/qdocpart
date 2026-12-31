<?php
/**
 * Загрузка DOCPART_* из .env-файлов до подключения config.php.
 *
 * $_ENV сам по себе не читает файлы — значения нужны легаси-скриптам до Symfony.
 * Полный Dotenv::bootEnv() здесь нельзя: require autoload.php до autoload_runtime.php
 * ломает Symfony Runtime (HTTP 200 с пустым телом).
 */
if (defined('DOCPART_ENV_BOOTSTRAPPED')) {
    return;
}

define('DOCPART_ENV_BOOTSTRAPPED', 1);

$appDir = __DIR__.'/../app';
if (!is_dir($appDir)) {
    return;
}

docpart_bootstrap_docpart_env($appDir);

/**
 * Читает DOCPART_* из цепочки .env-файлов (порядок как у Symfony Dotenv::loadEnv).
 */
function docpart_bootstrap_docpart_env(string $appDir): void
{
    $files = docpart_env_files_for_bootstrap($appDir);
    $systemVars = docpart_system_docpart_env_names();

    foreach ($files as $file) {
        docpart_load_docpart_vars_from_env_file($file, $systemVars);
    }
}

/**
 * @return list<string>
 */
function docpart_env_files_for_bootstrap(string $appDir): array
{
    $files = [];
    $base = $appDir.'/.env';

    if (is_file($base)) {
        $files[] = $base;
    }

    $local = $appDir.'/.env.local';
    if (is_file($local)) {
        $files[] = $local;
    }

    $appEnv = docpart_read_app_env_from_files($files) ?? 'dev';
    if ($appEnv === 'local') {
        return $files;
    }

    $envSpecific = $appDir.'/.env.'.$appEnv;
    if (is_file($envSpecific)) {
        $files[] = $envSpecific;
    }

    $envLocal = $appDir.'/.env.'.$appEnv.'.local';
    if (is_file($envLocal)) {
        $files[] = $envLocal;
    }

    return $files;
}

/**
 * @param list<string> $files
 */
function docpart_read_app_env_from_files(array $files): ?string
{
    foreach ($files as $file) {
        $lines = file($file, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            continue;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (preg_match('/^APP_ENV=(.*)$/', $line, $matches) !== 1) {
                continue;
            }

            $value = docpart_unquote_env_value(trim($matches[1]));
            if ($value !== '') {
                return $value;
            }
        }
    }

    return null;
}

/**
 * @return array<string, true> DOCPART_* из реального окружения ОС (не перезаписываем файлами)
 */
function docpart_system_docpart_env_names(): array
{
    $names = [];

    foreach ($_SERVER as $name => $value) {
        if (is_string($name) && str_starts_with($name, 'DOCPART_') && $value !== '') {
            $names[$name] = true;
        }
    }

    foreach ($_ENV as $name => $value) {
        if (is_string($name) && str_starts_with($name, 'DOCPART_') && $value !== '') {
            $names[$name] = true;
        }
    }

    return $names;
}

/**
 * @param array<string, true> $systemVars
 */
function docpart_load_docpart_vars_from_env_file(string $path, array $systemVars): void
{
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (preg_match('/^(DOCPART_[A-Z0-9_]+)=(.*)$/', $line, $matches) !== 1) {
            continue;
        }

        $name = $matches[1];
        if (isset($systemVars[$name])) {
            continue;
        }

        $_ENV[$name] = docpart_unquote_env_value(trim($matches[2]));
        $_SERVER[$name] = $_ENV[$name];
    }
}

function docpart_unquote_env_value(string $value): string
{
    if ($value === '') {
        return '';
    }

    $first = $value[0];
    $last = $value[strlen($value) - 1];

    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
        return substr($value, 1, -1);
    }

    return $value;
}
