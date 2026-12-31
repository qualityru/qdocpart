<?php
declare(strict_types=1);

use PartsIndex\PartsIndexAPI;

require_once __DIR__ . '/PartsIndex.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$code = $_GET['code'] ?? '';
$brand = $_GET['brand'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !is_string($code) || !is_string($brand)
    || !preg_match('/^[\p{L}\p{N}][\p{L}\p{N} ._\/+-]{0,79}$/u', $code)
    || !preg_match('/^[^\p{C}]{1,100}$/u', $brand) || trim($brand) === '') {
    http_response_code(400);
    exit('{"error":"invalid_input"}');
}

try {
    $result = PartsIndexAPI::getEntitiesByCode($code, trim($brand));
    if (!is_array($result['list'] ?? null)) {
        throw new RuntimeException('Invalid entities');
    }
    $images = [];
    foreach ($result['list'] as $entity) {
        foreach ($entity['images'] ?? [] as $url) {
            if (is_string($url) && preg_match('~^https://(?:[a-z0-9-]+\.)?parts-index\.com/[a-zA-Z0-9/_%.-]+$~D', $url)) {
                $images[$url] = true;
            }
        }
    }
    header('Cache-Control: private, max-age=900');
    echo json_encode(['images' => array_keys($images)], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(503);
    echo '{"error":"unavailable"}';
}
