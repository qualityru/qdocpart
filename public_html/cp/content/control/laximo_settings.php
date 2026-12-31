<?php
defined('_ASTEXE_') or die('No access');

function laximo_settings_values(): array
{
    $config = $_SERVER['DOCUMENT_ROOT'] . '/content/laximo/com_guayaquil/Config.php';
    if (!is_file($config)) { throw new RuntimeException('Конфигурация Laximo не найдена.'); }
    require_once $config;
    $values = ['login' => (string) \guayaquil\Config::$defaultUserLogin, 'key' => (string) \guayaquil\Config::$defaultUserKey];
    $path = dirname($_SERVER['DOCUMENT_ROOT']) . '/laximo-private/credentials.json';
    if (is_file($path)) {
        $saved = json_decode((string) file_get_contents($path), true);
        if (!is_array($saved) || !isset($saved['login'], $saved['key']) || !is_string($saved['login']) || !is_string($saved['key'])) {
            throw new RuntimeException('Не удалось прочитать настройки Laximo.');
        }
        $values = $saved;
    }
    return $values;
}

function laximo_save_settings(): void
{
    require_once $_SERVER['DOCUMENT_ROOT'] . '/content/users/dp_user.php';
    $session = DP_User::getAdminSession();
    $token = $_POST['csrf_guard_key'] ?? '';
    if (!is_array($session) || !is_string($token) || empty($session['csrf_guard_key']) || !hash_equals((string) $session['csrf_guard_key'], $token)) {
        http_response_code(403);
        exit('Ошибка проверки сессии.');
    }
    try {
        $values = laximo_settings_values();
        foreach (['login', 'key'] as $name) {
            $input = $_POST['laximo_' . $name] ?? '';
            if (!is_string($input) || strlen($input) > 512 || preg_match('/[\x00-\x1f\x7f]/', $input)) {
                throw new RuntimeException('Некорректное значение настройки.');
            }
            if ($input !== '') { $values[$name] = trim($input); }
        }
        if ($values['login'] === '' || $values['key'] === '') { throw new RuntimeException('Укажите логин и ключ Laximo.'); }
        $dir = dirname($_SERVER['DOCUMENT_ROOT']) . '/laximo-private';
        if (!is_dir($dir) || !is_writable($dir)) { throw new RuntimeException('Папка настроек Laximo недоступна для записи.'); }
        $tmp = tempnam($dir, '.laximo-');
        if ($tmp === false) { throw new RuntimeException('Не удалось сохранить настройки.'); }
        try {
            chmod($tmp, 0600);
            $json = json_encode($values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $dir . '/credentials.json')) { throw new RuntimeException('Не удалось сохранить настройки.'); }
        } finally { if (is_file($tmp)) { unlink($tmp); } }
        $statusField = 'success_message';
        $message = 'Настройки Laximo сохранены.';
    } catch (Throwable $e) { $statusField = 'error_message'; $message = $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось сохранить настройки Laximo.'; }
    $url = '/' . $GLOBALS['DP_Config']->backend_dir . '/control/config?' . $statusField . '=' . rawurlencode($message);
    echo '<script>location.href=' . json_encode($url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>';
    exit;
}

function laximo_settings_panel(array $session): void
{
    $token = htmlspecialchars((string) ($session['csrf_guard_key'] ?? ''), ENT_QUOTES, 'UTF-8');
    ?>
    <div class="col-lg-12"><div class="hpanel"><div class="panel-heading hbuilt">Laximo</div><div class="panel-body">
      <p><a class="btn btn-primary" href="/katalog-laximo?task=catalogs" target="_blank" rel="noopener">Открыть каталог Laximo</a></p>
      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf_guard_key" value="<?= $token ?>">
        <input type="hidden" name="save_laximo" value="1">
        <div class="form-group"><label>Логин Laximo</label><input class="form-control" name="laximo_login" autocomplete="off" placeholder="Оставьте пустым, чтобы сохранить текущий"></div>
        <div class="form-group"><label>Ключ Laximo</label><input class="form-control" name="laximo_key" type="password" autocomplete="new-password" placeholder="Оставьте пустым, чтобы сохранить текущий"></div>
        <button class="btn btn-success" type="submit">Сохранить настройки Laximo</button>
      </form>
    </div></div></div>
    <?php
}
