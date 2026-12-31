<?php

namespace App\Infrastructure\WebApp\Topbar\Link;

use App\Application\WebApp\Topbar\TopbarRouteUrlGeneratorInterface;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\RouterInterface;

final class SymfonyTopbarRouteUrlGenerator implements TopbarRouteUrlGeneratorInterface
{
    public function __construct(
        private RouterInterface $router,
    ) {}

    public function generate(string $routeName): ?string
    {
        try {
            return $this->router->generate($routeName);
        } catch (RouteNotFoundException) {
            return null;
        }
    }
}
