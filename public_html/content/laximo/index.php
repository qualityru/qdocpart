<?php
// This endpoint is mapped directly by the web server, outside Docpart's main index.php.
if (!defined('_ASTEXE_')) {
    define('_ASTEXE_', 1);
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/com_guayaquil/Config.php';
$settingsFile = dirname($_SERVER['DOCUMENT_ROOT']) . '/laximo-private/credentials.json';
if (is_file($settingsFile)) {
    $settings = json_decode((string) file_get_contents($settingsFile), true);
    if (!is_array($settings) || !isset($settings['login'], $settings['key']) || !is_string($settings['login']) || !is_string($settings['key'])) {
        http_response_code(503);
        exit('Настройки Laximo недоступны.');
    }
    \guayaquil\Config::$defaultUserLogin = $settings['login'];
    \guayaquil\Config::$defaultUserKey = $settings['key'];
}

// AJAX-ответы каталога должны оставаться без оболочки сайта.
$tabrosTheme = null;
$format = $_GET['format'] ?? '';
$view = $_GET['view'] ?? '';
// Проверяем поддержку быстрых групп до загрузки полного дерева узлов.
if (($_GET['task'] ?? '') === 'vehicle'
    && is_string($_GET['c'] ?? null) && $_GET['c'] !== ''
    && is_string($_GET['vid'] ?? null)
    && is_string($_GET['ssd'] ?? '')
    && ($_GET['checkQG'] ?? '') === '1'
    && empty($_GET['oem'])
    && !isset($_GET['cid']) && !isset($_GET['linkedWithUnit'])
    && $format === '' && $view === ''
    && \guayaquil\Config::$showGroupsToGuest
) {
    $config = \guayaquil\Config::class;
    $request = new \guayaquil\guayaquillib\data\GuayaquilRequestOEM(
        $_GET['c'], $_GET['ssd'] ?? '', $config::$catalog_data
    );
    $request->setUserAuthorizationMethod($config::$defaultUserLogin, $config::$defaultUserKey);
    $request->appendGetCatalogInfo();
    $catalog = $request->query();
    if (!empty($catalog[0]->supportquickgroups)) {
        $params = $_GET;
        $params['task'] = 'qgroups';
        unset($params['checkQG']);
        header('Location: /katalog-laximo?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986), true, 302);
        exit;
    }
}
if ($format !== 'raw' && $view !== 'checkDetailApplicability') {
    try {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
        $DP_Config = new \DP_Config();
        $db_link = new \PDO('mysql:host=' . $DP_Config->host . ';dbname=' . $DP_Config->db . ';charset=utf8', $DP_Config->user, $DP_Config->password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $stmt = $db_link->query('SELECT name, data_value FROM templates WHERE is_frontend = 1 AND `current` = 1 LIMIT 1');
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (in_array($row['name'] ?? '', ['tabros_modern', 'tabros_modern2', 'tabros_pulse'], true)) {
            $DP_Template = (object) ['data_value' => json_decode($row['data_value'] ?: '{}')];
            $tabrosTheme = $_SERVER['DOCUMENT_ROOT'] . '/templates/' . $row['name'];
            require $tabrosTheme . '/laximo_start.php';
        }
    } catch (\Throwable $e) {
        error_log('Laximo theme initialization failed: ' . get_class($e));
    }
}
require_once __DIR__ . '/com_guayaquil/index.php';
if ($tabrosTheme) {
    require $tabrosTheme . '/laximo_end.php';
}
