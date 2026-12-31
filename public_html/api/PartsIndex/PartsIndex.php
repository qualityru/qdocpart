<?php
declare(strict_types=1);

namespace PartsIndex;

use RuntimeException;

final class PartsIndexAPI
{
    private const BASE_URL = 'https://api.parts-index.com/v1';
    public const DEFAULT_LANG = 'ru';
    public const DEFAULT_TIMEOUT = 30000;

    public static function keyPath(): string
    {
        return dirname(__DIR__, 3) . '/partsindex-private/token';
    }

    private static function fetch(string $path, array $params, int $timeout = 12000): array
    {
        $file = self::keyPath();
        $key = is_readable($file) ? trim((string) file_get_contents($file)) : '';
        if ($key === '') {
            throw new RuntimeException('PartsIndex is not configured');
        }
        $url = self::BASE_URL . $path . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $key],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 4000,
            CURLOPT_TIMEOUT_MS => $timeout,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($body === false || $status !== 200) {
            throw new RuntimeException('PartsIndex request failed', $status);
        }
        $response = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($response)) {
            throw new RuntimeException('Invalid PartsIndex response');
        }
        return $response;
    }

    public static function getCarsByVin(string $vin, string $lang = self::DEFAULT_LANG): array
    {
        return self::fetch('/parts-by-vin/cars', ['q' => $vin, 'lang' => $lang]);
    }

    public static function getPartsByCarId(string $carId, string $lang = self::DEFAULT_LANG, int $timeout = self::DEFAULT_TIMEOUT): array
    {
        return self::fetch('/parts-by-vin/cars/' . rawurlencode($carId) . '/results',
            ['lang' => $lang, 'timeout' => $timeout], $timeout + 5000);
    }

    public static function getEntitiesByCode(string $code, ?string $brand = null, string $lang = self::DEFAULT_LANG): array
    {
        $params = ['code' => $code, 'lang' => $lang];
        if ($brand !== null && $brand !== '') {
            $params['brand'] = $brand;
        }
        return self::fetch('/entities', $params);
    }
}
