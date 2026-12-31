<?php

namespace App\Application\WebApp\Topbar;

/** URL клиентского сайта (DOCPART_DOMAIN_PATH). */
interface TopbarDomainPathProviderInterface
{
    public function getDomainPath(): string;
}
