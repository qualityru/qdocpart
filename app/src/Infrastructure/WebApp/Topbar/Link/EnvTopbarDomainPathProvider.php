<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Topbar\Link;

use App\Application\WebApp\Topbar\TopbarDomainPathProviderInterface;

/**
 * URL клиентского сайта (DOCPART_DOMAIN_PATH) для ссылок топбара админки.
 */
final class EnvTopbarDomainPathProvider implements TopbarDomainPathProviderInterface
{
    public function __construct(
        private string $domainPath,
    ) {}

    public function getDomainPath(): string
    {
        return $this->domainPath;
    }
}
