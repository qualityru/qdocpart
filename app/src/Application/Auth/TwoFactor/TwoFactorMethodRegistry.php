<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

/**
 * Реестр провайдеров 2FA по коду метода (аналог SmsOperatorRegistry).
 */
final class TwoFactorMethodRegistry
{
    /** @var array<string, TwoFactorMethodInterface> */
    private array $methods = [];

    /** @param iterable<TwoFactorMethodInterface> $methods */
    public function __construct(iterable $methods)
    {
        foreach ($methods as $method) {
            $this->methods[$method->getCode()] = $method;
        }
    }

    public function get(string $code): ?TwoFactorMethodInterface
    {
        return $this->methods[$code] ?? null;
    }

    /** @return list<TwoFactorMethodInterface> */
    public function all(): array
    {
        return array_values($this->methods);
    }
}
