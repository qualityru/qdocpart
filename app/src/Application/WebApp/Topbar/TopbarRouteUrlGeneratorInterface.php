<?php

namespace App\Application\WebApp\Topbar;

interface TopbarRouteUrlGeneratorInterface
{
    public function generate(string $routeName): ?string;
}
