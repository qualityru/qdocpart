<?php
// Last verified ListCatalogs result, used if the service is unavailable.
$brands = [
    'ABARTH' => 'CFIAT84',
    'Alfa Romeo' => 'RFIAT84',
    'Audi' => 'AU1587',
    'BMW' => 'BMW202601',
    'BMW Motorrad' => 'BMWMR202601',
    'Buick' => 'GM_B201809',
    'Cadillac' => 'GM_K201809',
    'Chevrolet' => 'GM_C201809',
    'Chrysler' => 'CHRYSLER202402',
    'Citroen' => 'CITROEN00',
    'Citroen PSA' => 'PSA_C202311',
    'Dacia' => 'DACIA201910',
    'Daewoo' => 'GM_D201809',
    'Dodge' => 'DODGE202402',
    'DS Automobiles' => 'PSA_D202311',
    'Fiat' => 'FFIAT84',
    'Fiat Professional' => 'TFIAT84',
    'Ford' => 'FORD202201',
    'GMC' => 'GM_G201809',
    'Holden' => 'GM_HA201809',
    'Honda' => 'HONDA2017',
    'Hummer' => 'GM_H201809',
    'Hyundai' => 'HYUNDAI202404',
    'Infiniti' => 'INFINITI00',
    'Isuzu' => 'ISUZU201702',
    'Jaguar' => 'JAGUAR201701',
    'Jeep' => 'JEEP202402',
    'Kia' => 'KIA202404',
    'Lancia' => 'LFIAT84',
    'Land Rover' => 'LRE201412',
    'Lexus' => 'LEXUS00',
    'Mazda' => 'MAZDA2020',
    'Mercedes-Benz' => 'MB201810',
    'Mini' => 'MINI202601',
    'Mitsubishi' => 'MMC202601',
    'Nissan' => 'NISSAN00',
    'Oldsmobile' => 'GM_O201809',
    'Opel' => 'GM_OP201809',
    'Opel (PSA)' => 'PSA_O202311',
    'Peugeot' => 'PEUGEOT00',
    'Peugeot PSA' => 'PSA_P202311',
    'Pontiac' => 'GM_P201809',
    'Porsche' => 'PO799',
    'Ram' => 'RAM202402',
    'Ravon' => 'GM_R201809',
    'Renault' => 'RENAULT201910',
    'Rolls-Royce' => 'RR202601',
    'Saab' => 'GM_SB201809',
    'Saturn' => 'GM_S201809',
    'Seat' => 'SE1113',
    'Skoda' => 'SK1119',
    'Smart' => 'MBS201810',
    'SsangYong' => 'SY201502',
    'Subaru' => 'SUBARU201802',
    'Suzuki' => 'SUZUKI201905',
    'Toyota' => 'TOYOTA00',
    'Vauxhall' => 'GM_VX201809',
    'Volkswagen' => 'VW1587',
    'Volvo' => 'VOLVO201410',
    'ZAZ' => 'ZAZ',
];
$withoutSpi2 = ['Citroen PSA', 'DS Automobiles', 'Opel (PSA)', 'Peugeot PSA', 'Subaru'];
$catalogs = [];
foreach ($brands as $name => $code) {
    $catalogs[$name] = ['code' => $code, 'spi2' => in_array($name, $withoutSpi2, true) ? '' : 't'];
}

$private = dirname($_SERVER['DOCUMENT_ROOT']) . '/laximo-private';
$cache = $private . '/pulse-catalogs.json';
if (is_file($cache)) {
    $saved = json_decode((string) file_get_contents($cache), true);
    if (is_array($saved) && $saved) {
        $catalogs = $saved;
        if (filemtime($cache) > time() - 21600) return $catalogs;
    }
}
if (!is_file($private . '/credentials.json')) return $catalogs;
try {
    $credentials = json_decode((string) file_get_contents($private . '/credentials.json'), true);
    if (empty($credentials['login']) || empty($credentials['key'])) return $catalogs;
    $root = $_SERVER['DOCUMENT_ROOT'] . '/content/laximo';
    require_once $root . '/vendor/autoload.php';
    require_once $root . '/com_guayaquil/Config.php';
    $request = new \guayaquil\guayaquillib\data\GuayaquilRequestOEM('', '', \guayaquil\Config::$catalog_data);
    $request->setUserAuthorizationMethod($credentials['login'], $credentials['key']);
    $request->appendListCatalogs();
    $result = $request->query();
    $fresh = [];
    foreach ($result[0]->catalogs ?? [] as $catalog) {
        $name = trim($catalog->name);
        if ($name === '' || !$catalog->code) continue;
        $fresh[$name] = ['code' => $catalog->code, 'spi2' => $catalog->supportparameteridentification2 ? 't' : ''];
    }
    if ($fresh) {
        $catalogs = $fresh;
        $tmp = tempnam($private, 'catalogs-');
        if ($tmp && file_put_contents($tmp, json_encode($fresh))) rename($tmp, $cache);
    }
} catch (\Throwable $error) {
    error_log('Laximo ListCatalogs: ' . get_class($error));
}
return $catalogs;
