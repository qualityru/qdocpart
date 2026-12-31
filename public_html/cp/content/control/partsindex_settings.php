<?php
defined('_ASTEXE_') or die('No access');

use PartsIndex\PartsIndexAPI;

require_once $_SERVER['DOCUMENT_ROOT'] . '/api/PartsIndex/PartsIndex.php';

function partsindex_save_settings(): void
{
    require_once $_SERVER['DOCUMENT_ROOT'] . '/content/users/dp_user.php';
    $session = DP_User::getAdminSession();
    $csrf = $_POST['csrf_guard_key'] ?? '';
    if (empty($session['csrf_guard_key']) || !is_string($csrf) || !hash_equals($session['csrf_guard_key'], $csrf)) {
        http_response_code(403);
        exit('Ошибка проверки сессии');
    }
    $key = $_POST['partsindex_key'] ?? '';
    $path = PartsIndexAPI::keyPath();
    $field = 'error_message';
    $message = 'Укажите ключ PartsIndex.';
    if (is_string($key) && preg_match('/^[!-~]{1,2048}$/D', trim($key))) {
        $message = 'Не удалось сохранить ключ PartsIndex.';
        $tmp = is_writable(dirname($path)) ? tempnam(dirname($path), '.token-') : false;
        if ($tmp !== false) {
            try {
                if (chmod($tmp, 0600) && file_put_contents($tmp, trim($key), LOCK_EX) === strlen(trim($key))
                    && rename($tmp, $path)) {
                    $field = 'success_message';
                    $message = 'Ключ PartsIndex сохранён.';
                }
            } finally {
                if (is_file($tmp)) unlink($tmp);
            }
        }
    }
    $url = '/' . $GLOBALS['DP_Config']->backend_dir . '/control/config?' . $field . '=' . rawurlencode($message);
    echo '<script>location.href=' . json_encode($url, JSON_HEX_TAG) . ';</script>';
    exit;
}

function partsindex_settings_panel(array $session): void
{
    $configured = is_readable(PartsIndexAPI::keyPath());
    ?>
    <div class="col-lg-12"><div class="hpanel"><div class="panel-heading hbuilt">PartsIndex</div>
      <div class="panel-body">
        <form method="post" autocomplete="off">
          <input type="hidden" name="csrf_guard_key" value="<?= htmlspecialchars($session['csrf_guard_key'], ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="save_partsindex" value="1">
          <div class="form-group">
            <label for="partsindex-key">Ключ PartsIndex · <?= $configured ? 'задан' : 'не задан' ?></label>
            <input id="partsindex-key" class="form-control" name="partsindex_key" type="password" required autocomplete="new-password" placeholder="Введите новый ключ">
          </div>
          <button type="submit" class="btn btn-success">Сохранить ключ PartsIndex</button>
        </form>
      </div>
    </div></div>
    <?php
}
